#!/usr/bin/env python3
"""Localize Google Fonts in a cloned site so the correct typography renders OFFLINE.

WordPress/most themes load fonts from fonts.googleapis.com — a different host that
same-origin asset sweeps never capture. The clone then looks right online but falls
back to Times/Arial offline. This downloads the font CSS + woff2 files, rewrites them
to local paths, and repoints every page.

Usage:  python localize-google-fonts.py <clone-dir>

Idempotent-ish: skips font files already downloaded. Safe to re-run.
Requires internet (it fetches from Google once, to make the clone not need it later).
"""
import os, re, ssl, sys, time, hashlib
from urllib.request import Request, urlopen
from urllib.error import HTTPError, URLError

if len(sys.argv) < 2:
    sys.exit("usage: localize-google-fonts.py <clone-dir>")
OUT = os.path.abspath(sys.argv[1])
FDIR = os.path.join(OUT, "fonts-google"); os.makedirs(FDIR, exist_ok=True)
CTX = ssl.create_default_context(); CTX.check_hostname = False; CTX.verify_mode = ssl.CERT_NONE
# A real Chrome UA is REQUIRED — Google serves woff2 (and valid CSS) only to modern UAs.
UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"

def fetch(u, binary=False):
    req = Request(u, headers={"User-Agent": UA})
    for _ in range(3):
        try:
            with urlopen(req, timeout=40, context=CTX) as r:
                return r.read() if binary else r.read().decode("utf-8", "replace")
        except HTTPError as e:
            if e.code in (404, 403, 410): return None
            time.sleep(1)
        except (URLError, TimeoutError, ssl.SSLError, ConnectionError):
            time.sleep(1)
    return None

html_files, urls = [], {}
for root, _, files in os.walk(OUT):
    for fn in files:
        if fn.lower().endswith((".html", ".htm")):
            fp = os.path.join(root, fn); html_files.append(fp)
            t = open(fp, encoding="utf-8", errors="replace").read()
            for m in re.findall(r'https://fonts\.googleapis\.com/css2?\?[^"\'\s>]+', t):
                clean = m.replace("&#038;", "&").replace("&amp;", "&")
                fam = re.search(r'family=([^&]+)', clean)
                urls.setdefault(fam.group(1) if fam else clean, clean)

if not urls:
    print("no fonts.googleapis.com references found — nothing to localize"); sys.exit(0)
print(f"{len(urls)} unique Google Font families to localize")

gstatic_re = re.compile(r'url\((https://fonts\.gstatic\.com/[^)]+)\)')
slug_map = {}
for key, url in urls.items():
    css = fetch(url)
    if css is None:
        print("  FAILED css", url[:60]); continue
    name = re.sub(r'[^a-zA-Z]', '', key.split('%3A')[0].split(':')[0].split('%7C')[0])[:16].lower() or "font"
    slug = f"{name}-{hashlib.md5(key.encode()).hexdigest()[:8]}"
    for furl in set(gstatic_re.findall(css)):
        ext = os.path.splitext(furl.split("?")[0])[1] or ".woff2"
        fname = slug + "-" + hashlib.md5(furl.encode()).hexdigest()[:8] + ext
        fpath = os.path.join(FDIR, fname)
        if not (os.path.exists(fpath) and os.path.getsize(fpath) > 0):
            data = fetch(furl, binary=True)
            if data is None: print("   font FAIL", furl[-40:]); continue
            open(fpath, "wb").write(data)
        css = css.replace(furl, fname)          # url() now relative to the css in fonts-google/
    cssname = slug + ".css"
    open(os.path.join(FDIR, cssname), "w", encoding="utf-8").write(css)
    slug_map[key] = cssname
    print(f"  {key[:40]:40s} -> fonts-google/{cssname}")

def prefix_for(fp):
    rel = os.path.relpath(fp, OUT).replace("\\", "/")
    return "../" * (len(rel.split("/")) - 1)

link_re = re.compile(r'https://fonts\.googleapis\.com/css2?\?[^"\'\s>]+')
# strip dead preconnect/preload hints and the popup-maker placeholder import
hint_re = re.compile(r'<link\b[^>]*(?:googleapis|gstatic)[^>]*>', re.I)
placeholder_re = re.compile(r'@import\s+url\(\s*["\']?(?:https?:)?/*fonts\.googleapis\.com/css[^)]*["\']?\s*\);?', re.I)

changed = 0
for fp in html_files:
    t = open(fp, encoding="utf-8", errors="replace").read(); orig = t
    pre = prefix_for(fp)
    def repl(m):
        clean = m.group(0).replace("&#038;", "&").replace("&amp;", "&")
        fam = re.search(r'family=([^&]+)', clean)
        css = slug_map.get(fam.group(1) if fam else clean)
        return f"{pre}fonts-google/{css}" if css else m.group(0)
    t = link_re.sub(repl, t)                                  # stylesheet links -> local
    t = hint_re.sub(lambda m: '' if 'stylesheet' not in m.group(0).lower() else m.group(0), t)  # drop preconnect/preload
    t = placeholder_re.sub('', t)                             # popup-maker bare @import
    if t != orig:
        open(fp, "w", encoding="utf-8").write(t); changed += 1

print(f"rewrote {changed} html files; fonts saved in fonts-google/")
print("verify offline: load via server, then in console:")
print("  await document.fonts.ready; performance.getEntriesByType('resource').filter(r=>/googleapis|gstatic/.test(r.name))  // want []")
