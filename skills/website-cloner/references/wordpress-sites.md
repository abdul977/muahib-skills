# WordPress sites (Elementor / Pagelayer / Divi / classic themes)

WordPress is the most common thing you'll be asked to clone. It serves **real HTML per URL** (so it's a multi-page/SSR mirror, not an SPA — no chunk map), but it has its own quirks that will silently break the *styling* unless you handle them. This doc is the WordPress-specific playbook; it sits on top of `multipage-sites.md`.

> The headline lesson: **a WordPress clone can look perfect while you're online and fall apart offline.** The two things that do it are (1) absolute URLs that only resolve via a server, and (2) **Google Fonts loaded from Google's CDN**. Both are invisible until the machine goes offline. Always finish with the "true offline test" at the bottom.

---

## 1. Detect WordPress

```bash
curl -sk -L "$BASE/" -o probe.html
grep -oiE 'wp-content|wp-includes|/wp-json/|generator" content="WordPress' probe.html | sort -u | head
```
Any hit ⇒ WordPress. Note the page builder too (changes asset paths):
- `wp-content/plugins/elementor/` → **Elementor**
- `wp-content/plugins/pagelayer/` → **Pagelayer** (serves combined CSS/JS via `givecss.php`/`givejs.php` — see §5)
- `wp-content/themes/Divi/` → **Divi**
- `wp-content/themes/popularfx/` → PopularFX (Pagelayer's theme)

## 2. Expired / broken TLS is common on small WP sites

Many small WordPress sites have an **expired SSL certificate**. `curl` will return `000` with `SEC_E_CERT_EXPIRED` / `certificate has expired`. This is not a dead site — **add `-k` (insecure) to every curl**, and use an unverified SSL context in Python:
```bash
curl -sk -L "$BASE/" -o probe.html          # -k = allow expired/self-signed cert
```
```python
import ssl; CTX = ssl.create_default_context(); CTX.check_hostname=False; CTX.verify_mode=ssl.CERT_NONE
```
If `curl -sk` returns 200 but plain `curl` returns 000, the cert is the only problem — proceed with `-k`.

## 3. Discover every page from the WP sitemap

Modern WP (5.5+) exposes a sitemap **index** at `/wp-sitemap.xml` that points to child sitemaps; Yoast/RankMath use `/sitemap_index.xml`.
```bash
curl -sk "$BASE/wp-sitemap.xml" | grep -oE '<loc>[^<]+</loc>' | sed 's/<[^>]*>//g'   # -> child sitemaps
# then fetch each child (posts, pages, categories) and collect all <loc> page URLs
curl -sk "$BASE/wp-sitemap-posts-page-1.xml" | grep -oE '<loc>[^<]+</loc>' | sed 's/<[^>]*>//g'
```
Skip the `users` and `?pagelayer-template=` entries (those are template stubs, not real pages). Download each real page to `<slug>/index.html` (home → `index.html`).

## 4. The offline-styling problem: absolute URLs

WordPress hard-codes **absolute** URLs everywhere: `href="https://SITE.com/wp-content/..."`. Two consequences:
1. Referenced assets point at the live domain, so a naive save leaves the clone depending on the internet.
2. Even after you rewrite them to root-relative (`/wp-content/...`), the site **only works behind a web server** — double-clicking `index.html` (a `file://` open) makes every `/...` path resolve to the drive root (`C:\wp-content\...`) and **all CSS vanishes**. This is the #1 "the styling is gone" report.

**Fix — convert to page-relative paths** so it works both ways (double-click *and* server). Use `scripts/relativize-paths.py`:
```bash
python ../scripts/relativize-paths.py "$OUT"
```
It walks every `.html`/`.css`, and for each file computes its depth and rewrites:
- `/wp-content/x.css?ver=9` → `wp-content/x.css` (root page) or `../wp-content/x.css` (a `/about-us/` page), query stripped;
- page links `/about-us/` → `../about-us/index.html` so navigation works from `file://` too;
- `url(/...)` inside CSS, `srcset`, `poster`, etc.

(If you only ever serve over HTTP, root-relative is fine — but page-relative costs nothing and makes the deliverable double-click-friendly, which non-technical clients expect.)

## 5. Page-builder `.php` pseudo-assets (Pagelayer/others)

Pagelayer serves its combined stylesheet/script through a PHP endpoint:
`.../pagelayer/css/givecss.php?give=frontend.css,animate.min.css,...`. When you save it, the file lands as `givecss.php` (a **200 with real CSS inside**). Two gotchas:
- **`file://` won't apply a `.php` file as a stylesheet** (wrong MIME by extension). **Rename `givecss.php`→`givecss.css`, `givejs.php`→`givejs.js`** and update the references. `relativize-paths.py` does this automatically for known names; for other builders, rename any `.php` referenced in a `<link rel=stylesheet>`/`<script src>` the same way.
- **The CSS-url sweep skips it.** Your media sweep keys on files ending in `.css`; a file named `.php` is skipped, so the fonts/icons it references (Font Awesome `.woff2`, lightbox icons) never download → **missing icons**. After renaming to `.css`, re-run the CSS→media sweep (§6).

## 6. Sweep CSS for fonts & icons (resolve relative `url()`)

WP theme/plugin CSS references icon fonts and background images with `url(...)` **relative to the CSS file** (e.g. `url(../fonts/fa-solid-900.woff2)`). Sweep *every* local `.css` (including the just-renamed `givecss.css`), resolve each `url()` against that file's directory, and download whatever's missing. `scripts/media-sweep.sh` covers absolute paths; for the relative-`url()` case use the loop in `multipage-sites.md` §3 or the sweep inside `localize-google-fonts.py`'s sibling logic. Typical WP finds: `fa-solid-900`, `fa-brands-400`, `fa-regular-400` (`.woff2/.woff/.ttf/.eot/.svg`), nivo/owl lightbox arrows.

## 7. **Google Fonts — the big one.** Localize them or the typography is wrong offline

Almost every WP theme loads fonts from **`fonts.googleapis.com`** (Poppins, Roboto, Open Sans, Montserrat, Comic Neue, ABeeZee…). These live on Google's CDN, not the site's domain, so a same-host asset sweep **never downloads them**. The clone then *looks correct while you're online* (the browser silently fetches Google's fonts) and **falls back to Times/Arial the moment it's offline** — the classic "some styling is missing / the fonts look wrong" the client sees.

**Fix — bundle the fonts locally** with `scripts/localize-google-fonts.py`:
```bash
python ../scripts/localize-google-fonts.py "$OUT"
```
It: (1) finds every `fonts.googleapis.com/css?family=...` link across all pages; (2) fetches each with a modern-Chrome UA so Google returns `woff2`; (3) downloads every `fonts.gstatic.com` file into `fonts-google/`; (4) rewrites the `@font-face src` to the local files; (5) repoints every page's `<link>` to the local CSS (depth-aware) and strips the now-dead `preconnect`/`preload` hints to `googleapis`/`gstatic`. Also neutralize any bare `@import url(fonts.googleapis.com/css)` placeholder (popup-maker leaves one).

Note: `fonts.googleapis.com` blocks a default `curl`/urllib UA (you'll get the wrong or no CSS) — the script sends a real Chrome UA on purpose.

## 8. What can't be mirrored (tell the client)

- **Forms** (Contact Form 7, WPForms, "request info") render but can't submit — they POST to the live PHP backend.
- **Search, comments, cart/WooCommerce, login/`wp-admin`** — all need the backend.
- **Google Maps embeds** — the iframe needs the internet (often shows blank even on the live site).
- **`/wp-json/...` POSTs** (popup analytics, etc.) — 501/blocked offline; harmless.
- A handful of assets sometimes **404 on the live site itself** (a deleted image variant, a PDF) — you can't capture what upstream doesn't have. List them in the handover.

## 9. The true offline test (do this — it's what catches fonts)

Being online hides the two failure modes above. Verify for real:
1. Serve (`python -m http.server 8099`) and load `http://127.0.0.1:8099/` in the browser.
2. In the console, confirm there are **no external font requests** and fonts resolved locally:
   ```js
   await document.fonts.ready;
   ({ poppins: document.fonts.check('700 32px Poppins'),
      external: performance.getEntriesByType('resource')
                  .filter(r=>/googleapis|gstatic/.test(r.name)).map(r=>r.name) })
   // want: poppins:true, external:[]
   ```
3. Also **double-click `index.html`** (real `file://`) and confirm it's fully styled — that proves the path-relativize worked.
4. Compare against the live site: full-page screenshot of each and diff section by section. Remember many WP hero/banner/testimonial bands are **auto-rotating sliders** — a different slide showing in each screenshot is *timing, not a bug*. Confirm via the background-image / `<img>` scan that the same asset set is present on both before calling anything "missing."

---

### WordPress quick sequence
```bash
BASE="https://SITE.com"; OUT="${SITE%%.*}-clone"      # use -k everywhere; cert may be expired
mkdir -p "$OUT"
# 1. pages from sitemap → download each to <slug>/index.html  (see multipage-sites.md)
# 2. download all wp-content/wp-includes assets referenced by the pages + CSS url() sweep
python ../scripts/relativize-paths.py "$OUT"          # absolute → page-relative, rename .php assets
python ../scripts/localize-google-fonts.py "$OUT"     # bundle Google Fonts  ← the styling fix
python -m http.server 8099                            # then run the true offline test (§9)
```
