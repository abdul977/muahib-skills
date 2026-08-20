#!/usr/bin/env python3
"""Convert root-relative (/...) URLs in a cloned site to PAGE-RELATIVE paths so it
works both behind a web server AND when opened directly from disk (file://).

Also renames page-builder ".php" pseudo-stylesheets/scripts (e.g. Pagelayer's
givecss.php / givejs.php) to real .css/.js so file:// applies them, and rewrites
page links (/about-us/ -> ../about-us/index.html) so navigation works offline.

Usage:  python relativize-paths.py <clone-dir> [extra-host-to-strip ...]

Idempotent: re-running is safe (already-relative refs no longer start with '/').
Run this AFTER all HTML/CSS/JS + assets are downloaded, and (ideally) after any
absolute https://THIS-SITE URLs have been reduced to root-relative '/...'.
"""
import os, re, sys

if len(sys.argv) < 2:
    sys.exit("usage: relativize-paths.py <clone-dir> [host-to-strip ...]")
OUT = os.path.abspath(sys.argv[1])
STRIP_HOSTS = sys.argv[2:]  # optional absolute hosts still present, e.g. www.site.com

# 0) reduce any leftover absolute self-host URLs to root-relative first
if STRIP_HOSTS:
    host_re = re.compile(r'https?:(?:\\?/\\?/|//)(?:www\.)?(?:%s)' %
                         "|".join(re.escape(h.replace("www.", "")) for h in STRIP_HOSTS), re.I)

# Known page-builder combined-asset endpoints that must become real .css/.js
PHP_ASSET_RENAMES = {"givecss.php": "givecss.css", "givejs.php": "givejs.js"}

def prefix_for(fp):
    rel = os.path.relpath(fp, OUT).replace("\\", "/")
    return "../" * (len(rel.split("/")) - 1)

def rename_php(path):
    for a, b in PHP_ASSET_RENAMES.items():
        path = path.replace(a, b)
    return path

def transform(url, prefix, is_css=False):
    """url starts with '/'. Return a page-relative replacement."""
    frag = ""
    if not is_css and "#" in url:
        url, f = url.split("#", 1); frag = "#" + f
    if "?" in url:
        url = url.split("?", 1)[0]
    if url in ("", "/"):
        return prefix + "index.html"
    url = rename_php(url)
    base = url.rsplit("/", 1)[-1]
    if not is_css and (url.endswith("/") or "." not in base):
        return prefix + url.strip("/") + "/index.html"   # page/dir link
    return prefix + url.lstrip("/") + frag               # asset

attr_re   = re.compile(r'(?P<a>href|src|poster|data-src|data-lazy-src|data-bg)=(?P<q>["\'])(?P<u>/[^"\']*)(?P=q)', re.I)
srcset_re = re.compile(r'(?P<a>srcset|data-srcset)=(?P<q>["\'])(?P<u>[^"\']*)(?P=q)', re.I)
url_re    = re.compile(r'url\(\s*(["\']?)(/[^)"\']+)\1\s*\)', re.I)
import_re = re.compile(r'@import\s+(["\'])(/[^"\']+)\1')

html_n = css_n = 0
for root, _, files in os.walk(OUT):
    for fn in files:
        fp = os.path.join(root, fn); low = fn.lower()
        if low.endswith((".html", ".htm")):
            prefix = prefix_for(fp)
            txt = open(fp, encoding="utf-8", errors="replace").read(); orig = txt
            if STRIP_HOSTS:
                txt = host_re.sub("", txt)
            txt = attr_re.sub(lambda m: f'{m.group("a")}={m.group("q")}{transform(m.group("u"), prefix)}{m.group("q")}', txt)
            def ss(m):
                out = []
                for item in m.group("u").split(","):
                    item = item.strip()
                    if not item: continue
                    bits = item.split()
                    if bits[0].startswith("/"): bits[0] = transform(bits[0], prefix)
                    out.append(" ".join(bits))
                return f'{m.group("a")}={m.group("q")}{", ".join(out)}{m.group("q")}'
            txt = srcset_re.sub(ss, txt)
            txt = url_re.sub(lambda m: f'url({transform(m.group(2), prefix, is_css=True)})', txt)
            if txt != orig:
                open(fp, "w", encoding="utf-8").write(txt); html_n += 1
        elif low.endswith(".css"):
            prefix = prefix_for(fp)
            txt = open(fp, encoding="utf-8", errors="replace").read(); orig = txt
            txt = url_re.sub(lambda m: f'url({transform(m.group(2), prefix, is_css=True)})', txt)
            txt = import_re.sub(lambda m: f'@import "{transform(m.group(2), prefix, is_css=True)}"', txt)
            if txt != orig:
                open(fp, "w", encoding="utf-8").write(txt); css_n += 1

# physically rename the .php pseudo-assets
for src, dst in PHP_ASSET_RENAMES.items():
    for root, _, files in os.walk(OUT):
        if src in files:
            s = os.path.join(root, src); d = os.path.join(root, dst)
            if os.path.exists(d): os.remove(d)
            os.rename(s, d); print("renamed", os.path.relpath(s, OUT), "->", dst)

print(f"relativized {html_n} html, {css_n} css")
