#!/usr/bin/env python3
"""
Clone a Framer-hosted site into a self-contained offline mirror.

Framer sites are SSR'd HTML per route + ES modules and media on
framerusercontent.com. There is no webpack chunk map to parse (so the SPA
recipe in the main SKILL doesn't apply); instead the work is:

    pages -> assets -> assets referenced by assets -> runtime CMS chunks
          -> lazy route chunks (backtick imports) -> rewrite -> strip tooling

Usage:
    python clone-framer.py SITE [OUTDIR] [--icons Infinity,ArrowRight]

    python clone-framer.py eggcorndigital.com
    python clone-framer.py www.example.com example-live --icons Infinity

--icons localizes Phosphor icon modules, whose URLs Framer builds at runtime
(see references/framer-sites.md §7). Get the names from a browser network
trace after the first pass; omit on the first run.
"""
import os, re, sys, gzip, zlib, time, ssl, posixpath, threading, urllib.request
from concurrent.futures import ThreadPoolExecutor
from urllib.parse import urlparse, urljoin

# ---------------------------------------------------------------- config -----
argv = [a for a in sys.argv[1:] if not a.startswith("--")]
flags = [a for a in sys.argv[1:] if a.startswith("--")]
if not argv:
    sys.exit(__doc__)

HOST = argv[0].replace("https://", "").replace("http://", "").strip("/")
SITE = "https://" + HOST
OUT = argv[1] if len(argv) > 1 else HOST.replace("www.", "").split(".")[0] + "-live"
ASSETS = "assets"

ICONS = []
for f in flags:
    if f.startswith("--icons"):
        ICONS = [x for x in re.split(r"[=,\s]+", f)[1:] if x]

# Hosts mirrored locally. Everything else (socials, analytics) stays remote.
MIRROR_HOSTS = {
    "framerusercontent.com",
    "app.framerstatic.com",
    "fonts.gstatic.com",
    "fonts.googleapis.com",
}

UA = ("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36")

CTX = ssl.create_default_context()
CTX.check_hostname = False
CTX.verify_mode = ssl.CERT_NONE

lock = threading.Lock()
seen, failed = set(), {}
counter = [0]

# ----------------------------------------------------------------- fetch -----
def fetch(url, tries=4):
    """GET with gzip handling + retries.

    Framer resets connections mid-transfer (curl exit 56) unless the request
    advertises compression, so Accept-Encoding here is load-bearing, not an
    optimisation.
    """
    last = None
    for attempt in range(tries):
        try:
            req = urllib.request.Request(url, headers={
                "User-Agent": UA,
                "Accept": "*/*",
                "Accept-Encoding": "gzip, deflate",
                "Accept-Language": "en-US,en;q=0.9",
                "Referer": SITE + "/",
            })
            with urllib.request.urlopen(req, timeout=60, context=CTX) as r:
                raw = r.read()
                enc = (r.headers.get("Content-Encoding") or "").lower()
                ctype = r.headers.get("Content-Type", "")
            if enc == "gzip":
                raw = gzip.decompress(raw)
            elif enc == "deflate":
                try:    raw = zlib.decompress(raw)
                except: raw = zlib.decompress(raw, -zlib.MAX_WBITS)
            return raw, ctype
        except Exception as e:
            last = e
            time.sleep(0.6 * (attempt + 1))
    raise last

# ------------------------------------------------------------ url helpers ----
TRAIL_CHARS = ".,;:!?)]}\"'"
URL_RE = re.compile(
    r"https://(?:" + "|".join(h.replace(".", r"\.") for h in MIRROR_HOSTS) +
    r")/[^\s\"'`)<>\\\x00]+")

def strip_trail(u):
    return u.rstrip(TRAIL_CHARS)

def decode_entities(u):
    """&amp; in HTML attributes must be decoded or the CDN 400s on the query."""
    return u.replace("&amp;", "&").replace("&#38;", "&")

def clean_url(u):
    return decode_entities(strip_trail(u))

def extract_urls(text):
    return {clean_url(m.group(0)) for m in URL_RE.finditer(text)}

def local_path_for(url):
    """https://host/a/b.png?w=9 -> assets/host/a/b__w_9.png"""
    p = urlparse(url)
    path = p.path or "/index"
    if path.endswith("/"):
        path += "index"
    rel = posixpath.join(ASSETS, p.netloc, path.lstrip("/"))
    if p.query:
        safe = re.sub(r"[^A-Za-z0-9._-]", "_", p.query)[:40]
        root, ext = posixpath.splitext(rel)
        rel = f"{root}__{safe}{ext}"
    return rel

def local_to_url(rel):
    p = rel.split("/")
    return f"https://{p[1]}/" + "/".join(p[2:])

# -------------------------------------------------------------- download -----
TEXTUAL = (".mjs", ".js", ".css", ".json", ".map", ".svg")
REL_IMPORT = re.compile(r"""(?:from|import)\s*\(?\s*["'`](\.{1,2}/[^"'`]+)["'`]""")

def is_textual(path, ctype):
    return (path.endswith(TEXTUAL) or "text/" in ctype
            or "javascript" in ctype or "json" in ctype)

def download_asset(url):
    rel = local_path_for(url)
    dest = os.path.join(OUT, rel)
    found = set()
    if os.path.exists(dest) and os.path.getsize(dest) > 0:
        if is_textual(rel, ""):
            try:
                found = extract_urls(open(dest, encoding="utf-8", errors="ignore").read())
            except Exception:
                pass
        return rel, found
    try:
        data, ctype = fetch(url)
    except Exception as e:
        with lock:
            failed[url] = str(e)[:110]
        return rel, found
    os.makedirs(os.path.dirname(dest), exist_ok=True)
    with open(dest, "wb") as f:
        f.write(data)
    if is_textual(rel, ctype):
        try:
            txt = data.decode("utf-8", "ignore")
            found = extract_urls(txt)
            # Relative imports use BACKTICKS in Framer output — import(`./x.mjs`).
            # Miss those and every lazy route chunk goes undiscovered.
            for imp in REL_IMPORT.findall(txt):
                found.add(clean_url(urljoin(url, imp)))
        except Exception:
            pass
    with lock:
        counter[0] += 1
        if counter[0] % 50 == 0:
            print(f"  ... {counter[0]} assets", flush=True)
    return rel, found

def crawl(seed_urls, max_rounds=10):
    queue = {u for u in seed_urls if urlparse(u).netloc in MIRROR_HOSTS}
    with lock:
        seen.update(queue)
    total = 0
    for rnd in range(max_rounds):
        if not queue:
            break
        print(f"[assets] round {rnd+1}: {len(queue)}", flush=True)
        nxt = set()
        with ThreadPoolExecutor(max_workers=16) as ex:
            for _, disc in ex.map(download_asset, sorted(queue)):
                for d in disc:
                    if urlparse(d).netloc in MIRROR_HOSTS and d not in seen:
                        seen.add(d); nxt.add(d)
        total += len(queue)
        queue = nxt
    return total

# --------------------------------------------------------------- rewrite -----
# `new URL(x, BASE)` needs an ABSOLUTE base. Framer's CMS loader passes a CDN
# module URL there, so it cannot become a relative path — doing so throws
# "Invalid base URL" and kills the whole app render.
NEW_URL_BASE_RE = re.compile(
    r"""(new\s+URL\(\s*(?:`[^`]*`|"[^"]*"|'[^']*')\s*,\s*)"""
    r"""([`"'])(https://(?:""" +
    "|".join(h.replace(".", r"\.") for h in MIRROR_HOSTS) + r""")/[^`"']+)\2""")

def rewrite_text(text, from_rel, kind):
    """kind='css'  -> relative to the stylesheet (correct url() semantics)
       kind='html' -> relative to the document
       kind='js'   -> ROOT-ABSOLUTE: URLs a module injects into the DOM resolve
                      against the *document*, not the module file."""
    base_dir = posixpath.dirname(from_rel.replace(os.sep, "/"))
    if kind == "js":
        text = NEW_URL_BASE_RE.sub(
            lambda m: f"{m.group(1)}location.origin+`/{local_path_for(decode_entities(m.group(3)))}`",
            text)
        def repl_js(m):
            raw = strip_trail(m.group(0))
            return "/" + local_path_for(decode_entities(raw)) + m.group(0)[len(raw):]
        return URL_RE.sub(repl_js, text)
    def repl(m):
        raw = strip_trail(m.group(0))
        trail = m.group(0)[len(raw):]
        rel = posixpath.relpath(local_path_for(decode_entities(raw)), base_dir or ".")
        return rel + trail
    return URL_RE.sub(repl, text)

BEACON = re.compile(r'[ \t]*<script[^>]*src="https://events\.framer\.com[^"]*"[^>]*>\s*</script>\s*\n?', re.I)
EDITOR = re.compile(r'[ \t]*<script>try\{if\(localStorage\.getItem\("__framer_force_showing_editorbar_since"\).*?</script>\s*\n?', re.I | re.S)
PRECONNECT = re.compile(r'[ \t]*<link[^>]+(?:preconnect|dns-prefetch)[^>]*>\s*\n?', re.I)

EDITOR_STUB = (
    "// Offline stub. The live site loads Framer's editor bar from\n"
    "// https://framer.com/edit/init.mjs — dev tooling a mirror doesn't need.\n"
    "export const createEditorBar = () => () => null;\n"
    "export default createEditorBar;\n")

# ------------------------------------------------------------------ main -----
def save(rel, data):
    dest = os.path.join(OUT, rel.replace("/", os.sep))
    os.makedirs(os.path.dirname(dest), exist_ok=True)
    if isinstance(data, bytes):
        open(dest, "wb").write(data)
    else:
        open(dest, "w", encoding="utf-8").write(data)
    return rel

def discover_pages():
    try:
        xml, _ = fetch(SITE + "/sitemap.xml")
        locs = re.findall(rb"<loc>([^<]+)</loc>", xml)
        routes = []
        for l in locs:
            p = urlparse(l.decode()).path or "/"
            routes.append(p if p == "/" else "/" + p.strip("/"))
        return sorted(set(routes)) or ["/"]
    except Exception as e:
        print(f"[pages] no sitemap ({e}); cloning / only", flush=True)
        return ["/"]

def main():
    os.makedirs(OUT, exist_ok=True)
    routes = discover_pages()
    print(f"[pages] {len(routes)} routes from sitemap", flush=True)

    def get_page(route):
        rel = "index.html" if route == "/" else route.strip("/") + "/index.html"
        try:
            data, _ = fetch(SITE + route)
        except Exception as e:
            print(f"  FAIL {route}: {str(e)[:60]}", flush=True)
            return None
        save(rel, data)
        print(f"  ok {route} ({len(data)//1024}kb)", flush=True)
        return rel, data.decode("utf-8", "ignore")

    pages, seeds = {}, set()
    with ThreadPoolExecutor(max_workers=6) as ex:
        for res in ex.map(get_page, routes):
            if res:
                pages[res[0]] = res[1]
                seeds |= extract_urls(res[1])
    print(f"[pages] {len(pages)} saved, {len(seeds)} seed assets", flush=True)

    n = crawl(seeds)
    print(f"[assets] {n} files", flush=True)

    # --- runtime CMS chunks -------------------------------------------------
    # Built at runtime as: new URL('./X.framercms', '<cdn>/modules/A/B/C.js')
    #                        .href.replace('/modules/','/cms/')
    # so no static scan finds them. Synthesise and fetch.
    cms_re = re.compile(
        r"""new\s+URL\(\s*[`"'](\.\/[^`"']+\.framercms)[`"']\s*,\s*"""
        r"""[`"'](https://framerusercontent\.com/modules/[^`"']+\.js)[`"']""")
    cms = set()
    for root, _, files in os.walk(os.path.join(OUT, ASSETS)):
        for fn in files:
            if fn.endswith((".mjs", ".js")):
                try:
                    txt = open(os.path.join(root, fn), encoding="utf-8", errors="ignore").read()
                except Exception:
                    continue
                for chunk, mod in cms_re.findall(txt):
                    cms.add(urljoin(mod, chunk).replace("/modules/", "/cms/"))
    if cms:
        print(f"[cms] {len(cms)} runtime CMS chunks", flush=True)
        crawl(cms - seen)

    # --- close the lazy-chunk graph ----------------------------------------
    for rnd in range(1, 9):
        want = {}
        for root, _, files in os.walk(os.path.join(OUT, ASSETS)):
            for fn in files:
                if not fn.endswith((".mjs", ".js")):
                    continue
                full = os.path.join(root, fn)
                rel = os.path.relpath(full, OUT).replace(os.sep, "/")
                try:
                    txt = open(full, encoding="utf-8", errors="ignore").read()
                except Exception:
                    continue
                for imp in REL_IMPORT.findall(txt):
                    tgt = posixpath.normpath(posixpath.join(posixpath.dirname(rel), imp))
                    if (tgt.startswith(ASSETS + "/")
                            and not os.path.isfile(os.path.join(OUT, tgt.replace("/", os.sep)))):
                        want[tgt] = local_to_url(tgt)
        if not want:
            print(f"[chunks] graph closed after {rnd-1} round(s)", flush=True)
            break
        print(f"[chunks] round {rnd}: {len(want)} lazy chunks", flush=True)
        if not crawl(set(want.values()) - seen, max_rounds=3):
            break

    # --- phosphor icons (runtime-built URLs) --------------------------------
    for name in ICONS:
        src = f"https://framer.com/m/phosphor-icons/{name}.js@0.0.57"
        try:
            body = fetch(src)[0].decode("utf-8", "ignore")
        except Exception as e:
            print(f"  FAIL icon {name}: {str(e)[:50]}", flush=True)
            continue
        for dep in set(re.findall(r'https://framerusercontent\.com/modules/[^"\'\s]+\.js', body)):
            rel = "assets/" + dep.split("://", 1)[1]
            if not os.path.isfile(os.path.join(OUT, rel.replace("/", os.sep))):
                try:    save(rel, fetch(dep)[0])
                except Exception: pass
        body = body.replace("https://framerusercontent.com/", "/assets/framerusercontent.com/")
        save(f"assets/framer.com/m/phosphor-icons/{name}.js@0.0.57", body)
        print(f"  icon {name}", flush=True)

    save("assets/framer.com/edit/init.mjs", EDITOR_STUB)

    # --- rewrite everything -------------------------------------------------
    print("[rewrite]", flush=True)
    SUBS = [("https://framer.com/m/phosphor-icons/", "/assets/framer.com/m/phosphor-icons/"),
            ("https://framer.com/edit/init.mjs",     "/assets/framer.com/edit/init.mjs")]
    n_a = n_p = 0
    for root, _, files in os.walk(OUT):
        for fn in files:
            base = fn.split("@")[0]
            if base.endswith((".mjs", ".js", ".css", ".json", ".map")):
                kind = "css" if base.endswith(".css") else "js"
            elif fn.endswith(".html"):
                kind = "html"
            else:
                continue
            full = os.path.join(root, fn)
            rel = os.path.relpath(full, OUT).replace(os.sep, "/")
            try:
                txt = open(full, encoding="utf-8", errors="ignore").read()
            except Exception:
                continue
            new = rewrite_text(txt, rel, kind)
            for a, b in SUBS:
                new = new.replace(a, b)
            if kind == "html":
                new = EDITOR.sub("", BEACON.sub("", new))
                new = PRECONNECT.sub(
                    lambda m: "" if re.search(r"gstatic|googleapis|framer", m.group(0), re.I)
                    else m.group(0), new)
                for d in (HOST, HOST.replace("www.", "")):
                    new = new.replace(f'href="https://{d}/', 'href="/')
            if new != txt:
                open(full, "w", encoding="utf-8").write(new)
                n_p += kind == "html"
                n_a += kind != "html"
    print(f"[rewrite] {n_a} assets, {n_p} pages", flush=True)

    real = {u: e for u, e in failed.items() if "\x00" not in u}
    if real:
        print(f"\n[failed] {len(real)}:", flush=True)
        for u, e in list(real.items())[:20]:
            print(f"   {e}  {u}", flush=True)
    print(f"\n[done] -> {OUT}", flush=True)

if __name__ == "__main__":
    main()
