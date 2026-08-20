# Framer sites

Framer is a hosted no-code site builder, increasingly common for agency and startup sites. It serves **real SSR'd HTML per route** (so the content is in the HTML) **plus ES modules** for interactivity, with all media on `framerusercontent.com`.

It fits neither existing playbook: it isn't a webpack SPA (no chunk map to parse, so `extract-chunks.js` finds nothing), and it isn't WordPress (no `wp-content`, no `.php` assets). Treat it as its own case.

> The headline lesson: **four of Framer's five traps produce a page that is not subtly wrong but completely blank**, and one of them (`new URL`) throws a single fatal error that kills the entire render while every asset on disk is present and correct. Do not judge a Framer clone by whether the files downloaded — judge it by whether the accessibility tree is non-empty. A dead Framer page and a healthy one look identical to a file-count check.

---

## 1. Detect Framer

```bash
curl -sk -L --compressed -A "Mozilla/5.0" "$BASE/" -o probe.html
grep -oE 'framerusercontent\.com|framerstatic\.com|__framer' probe.html | sort -u | head
```
Any hit ⇒ Framer. The `<body>` will contain real content (not an empty `#root`), and `<head>` will carry a large inline `<style>` block plus `<script type="module">` tags pointing at `framerusercontent.com/sites/<siteId>/`.

## 2. `--compressed` is mandatory, not an optimisation

Framer's CDN **resets the connection mid-transfer** for uncompressed requests. You get `curl: exit 56` and a *silently truncated* file — in one case 137 KB of a 751 KB page, cut off mid-CSS, with no error in the saved output.

```bash
curl -sk -L --compressed --max-time 60 --retry 3 -A "Mozilla/5.0 ... Chrome/126.0.0.0" "$BASE/" -o index.html
```
In Python, send `Accept-Encoding: gzip, deflate` and decompress by hand (`scripts/clone-framer.py` does). **Always check the tail of the first page you fetch** — a truncated shell is the kind of thing that surfaces four steps later as an inexplicable parse error.

## 3. Pages come from `/sitemap.xml`

Framer publishes a flat sitemap covering every route including CMS detail pages:
```bash
curl -sk --compressed "$BASE/sitemap.xml" | grep -oE '<loc>[^<]+</loc>' | sed 's/<[^>]*>//g'
```
Unlike a param-routed SPA, these detail pages (`/work/<slug>`, `/journal/<slug>`) are **real SSR'd HTML and mirror perfectly** — a genuine advantage over React SPAs, where `:slug` routes can't be captured.

## 4. Decode `&amp;` before downloading

Framer's `srcset` uses resize query strings: `image.png?scale-down-to=1024&width=2000`. In HTML those ampersands are escaped, and a regex that lifts URLs straight out of the markup carries `&amp;` into the query — the CDN then rejects every one with **HTTP 400**. This hit 326 of 879 assets on a real clone.

Decode entities *before* the request, and keep that separate from trailing-punctuation stripping — unescaping shortens the string, so folding both into one function corrupts any length-based slicing you do on the match:
```python
def strip_trail(u):     return u.rstrip(".,;:!?)]}\"'")
def decode_entities(u): return u.replace("&amp;", "&").replace("&#38;", "&")
```

## 5. **`new URL(x, BASE)` — the fatal one.** Never rewrite the base to a relative path

Framer's CMS loader builds data URLs at runtime:
```js
new URL(`./PuvR7bUan-chunk-default-0.framercms`,
        `https://framerusercontent.com/modules/A/B/PuvR7bUan.js`).href.replace(`/modules/`, `/cms/`)
```
`new URL()` **requires an absolute base**. A naive rewrite turns that second argument into `../../modules/...` and the constructor throws `TypeError: Invalid base URL`. Framer catches it and renders its "Fatal error" screen — **the entire page is blank** even though every asset downloaded cleanly.

Fix: emit a base that is still absolute at runtime.
```python
# https://cdn/modules/A/B/C.js   ->   location.origin+`/assets/cdn/modules/A/B/C.js`
NEW_URL_BASE_RE = re.compile(
    r"""(new\s+URL\(\s*(?:`[^`]*`|"[^"]*"|'[^']*')\s*,\s*)([`"'])(https://cdn/[^`"']+)\2""")
```

**Symptom to recognise:** a rendered accessibility tree of **0 bytes** while the HTML file on disk is 700 KB. Take a browser snapshot and check its size — that single number distinguishes "app crashed on boot" from "app fine, one image missing", and the two failures are indistinguishable from the filesystem.

## 6. Rewrite paths **per file type** — JS must be root-absolute

This is the subtle one, and it silently strips a site's icons and logos while the page otherwise looks fine.

| File type | Rewrite to | Why |
|---|---|---|
| `.css` | relative | `url()` resolves against the **stylesheet's** URL |
| `.html` | relative | resolves against the **document** |
| `.mjs` / `.js` | **root-absolute** (`/assets/host/...`) | a module *injects* URLs into the DOM, where they resolve against the **document**, not the module file |

A module at `assets/cdn/sites/X/main.mjs` referencing `../images/logo.svg` looks right on disk, but when that string reaches an `<img src>` the browser resolves it against the page — requesting `/images/logo.svg` and 404ing. Root-absolute paths resolve identically from any route depth.

(This is the opposite of the WordPress advice in `wordpress-sites.md` §4, which prefers page-relative for `file://` friendliness. Framer can't be opened over `file://` anyway — see §9 — so nothing is lost.)

## 7. Runtime-built URLs no static scan can find

Three kinds, each needing its own trick:

**a. Lazy route chunks — backtick imports.** Framer emits `` page: R(() => import(`./<hash>.mjs`)) `` using **template literals**. An import regex with only `["']` in its quote class misses every one, and deep pages 404 on navigation. Include the backtick:
```python
REL_IMPORT = re.compile(r"""(?:from|import)\s*\(?\s*["'`](\.{1,2}/[^"'`]+)["'`]""")
```
Then loop until no new chunks appear — chunks import chunks.

**b. CMS data chunks.** Synthesised via the `new URL(...).href.replace('/modules/','/cms/')` trick in §5, so the `.framercms` URL exists nowhere as a literal. Reconstruct it from the pattern. On one site these 6 files turned out to reference **64 more images** — all the journal and case-study artwork. Miss them and the CMS pages render with empty image slots.

**c. Icon modules.** Phosphor icons load from a base assembled at runtime (`` N=`https://framer.com/m/phosphor-icons/` `` + name + version). Mirroring all ~1500 icons × 6 weights is absurd; instead take the names from a **browser network trace** after the first pass and pass them back: `--icons Infinity,ArrowRight`. Each icon file just re-exports from `framerusercontent.com/modules/...`, so follow that one hop too.

> `.framercms` files are **binary**. If your extractor treats them as text, `\x00` bytes leak into matched URLs (`\s` in a regex does not exclude nulls). Those junk URLs fail harmlessly — their clean twins already downloaded — but exclude `\x00` from the URL character class to keep the failure log readable.

**d. Assets referenced *only* from inside the binary, and the length-preserving rewrite.** The chunk is length-prefixed JSON records holding full `src`/`srcSet` URLs — on teonak.com, **81 of 93** portfolio images appeared nowhere else on disk. Extract them with a byte regex, download them, then rewrite the URLs **inside the binary**.

That rewrite must not change the file's byte length: the loader reads the chunk by byte offset (see §9), so a shorter or longer string corrupts every record after it. Luckily the natural substitution is exact — `https://` and `/assets/` are both 8 bytes:

```python
OLD, NEW = b"https://framerusercontent.com/", b"/assets/framerusercontent.com/"
assert len(OLD) == len(NEW)                 # 30 == 30
out = raw.replace(OLD, NEW)
assert len(out) == len(raw)                 # abort if not
```
Root-absolute is also the correct target here for the same reason as §6 — these strings end up in `<img src>`.

> **`verify-clone.py` will not catch this.** It scans text files, so it happily reports "0 files citing a CDN" while the binaries still hold hundreds. Sweep **every** file as bytes before believing a clone is self-contained.

## 8. Strip Framer's phone-home tooling

Two things call Framer's servers on every page load. Neither is site content; both defeat "works offline":

- **Analytics beacon** — `<script async src="https://events.framer.com/script?v=2" data-fid="...">`. Reports every local page view back to Framer.
- **Editor bar** — `await import('https://framer.com/edit/init.mjs')`, plus a `localStorage`-guarded `modulepreload`. Replace with a local no-op stub that preserves the contract:
  ```js
  export const createEditorBar = () => () => null;
  export default createEditorBar;
  ```

Also drop `preconnect`/`dns-prefetch` hints to `gstatic`/`googleapis`/`framer` — harmless, but they keep a "0 external requests" check from ever reaching zero.

## 9. Serving: `python -m http.server` will NOT work

Three independent failures, each yielding a blank page.

**The CMS loader slices chunks with a QUERY STRING, not a `Range` header** — it requests `...framercms?range=0-216` and the CDN answers `200` with exactly those 217 bytes. A server that ignores the query returns the whole file, and the loader aborts:

```
Request failed: Unexpected response length     -> Framer "Fatal error" -> blank page
```

The trap is *when* it fires: a direct page load renders perfectly (that content is SSR'd), and the page only goes blank on **client-side navigation**, when the CMS query actually runs. So a clone can pass every file-count and first-load check and still be broken the moment someone clicks a nav link. Confirm the semantics against the CDN before assuming a header:

```bash
curl -sk -o /dev/null -w "%{http_code} %{size_download}\n" "$U?range=0-216"   # live: 200 217
```

Then two MIME failures, each blocking every module:

1. `.mjs` is served as `application/octet-stream`; browsers enforce strict MIME checking on module scripts and refuse it.
2. Framer ships **versioned filenames** like `Infinity.js@0.0.57`. The trailing `.57` defeats extension lookup, so even after fixing `.mjs` these still break. Match on the stem before `@`.

Use `scripts/framer-server.py`, which handles both plus `/about` → `about/index.html`.

**Framer clones cannot be opened via `file://` at all** — browsers block ES modules on that scheme regardless of MIME. Say so in the handover; clients expect double-click to work.

## 10. What can't be mirrored (tell the client)

- **Forms** (contact, newsletter) render and validate but have nowhere to POST.
- **Content is a snapshot** — new CMS entries won't appear.
- **Outbound social links** still point at the real destinations, by design.

## 11. Verify — file counts prove nothing

Run both halves. `scripts/verify-clone.py` is the static half: every local reference resolves, nothing still cites a CDN. Then the browser half, per page:

```js
const rs = performance.getEntriesByType('resource');
({ failed:   rs.filter(r => r.responseStatus >= 400).map(r => r.name),
   external: [...new Set(rs.filter(r => !r.name.startsWith(location.origin)).map(r => r.name))],
   broken:   [...document.images].filter(i => i.complete && !i.naturalWidth).length,
   fonts:    document.fonts.size,
   textLen:  document.body.innerText.length })
// want: failed [], external [], broken 0, fonts > 0, textLen > 0
```
Target **zero external requests** — not "only analytics left". Then click a nav link and confirm the URL changes *and* the content swaps: that proves the router and its lazy chunks work, which a direct page load does not.

Watch your checker for false positives too: a static checker that joins a root-absolute `/assets/...` ref onto a page's directory (or forgets to strip the leading `/` before `os.path.join`) reports files as missing that are present. A verifier that lies in one direction can lie in the other.

---

### Framer quick sequence
```bash
python ../scripts/clone-framer.py SITE.com site-live       # pages+assets+cms+chunks+rewrite
python ../scripts/verify-clone.py site-live                # want 0 missing, 0 CDN refs
python ../scripts/framer-server.py 8080 site-live          # then browser-verify (§11)
# feed any leftover icon names from the network trace back in:
python ../scripts/clone-framer.py SITE.com site-live --icons Infinity
```
Re-running is cheap and safe: existing files are skipped, so only gaps re-fetch.
