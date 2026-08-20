#!/usr/bin/env python3
"""
Static self-containment check for any clone (not Framer-specific).

Answers two questions the browser can only answer one page at a time:
  1. Does every local asset reference actually exist on disk?
  2. Is anything still pointing at a remote host you meant to mirror?

    python verify-clone.py OUTDIR [extra.cdn.com ...]

Exit code is non-zero if either check fails, so it can gate a delivery.

NOTE: this is the static half. It cannot see URLs built at runtime (lazy
chunks, CMS data, icon modules) — for those you still need the browser loop
in SKILL.md step 8.
"""
import os, re, sys, posixpath
from urllib.parse import unquote

OUT = sys.argv[1] if len(sys.argv) > 1 else "."
EXTRA = sys.argv[2:]

MIRRORED = ["framerusercontent.com", "app.framerstatic.com",
            "fonts.gstatic.com", "fonts.googleapis.com"] + EXTRA

REF_RE = re.compile(r"""(?:src|href|poster|content)\s*=\s*["']([^"']+)["']"""
                    r"""|url\(\s*["']?([^"')]+)["']?\s*\)"""
                    r"""|["']((?:\.{0,2}/)?assets/[^"'\s]+)["']""")

SKIP = ("http://", "https://", "data:", "//", "#", "mailto:", "tel:",
        "blob:", "javascript:")

missing, remote, checked = {}, {}, 0

for root, _, files in os.walk(OUT):
    for fn in files:
        if not fn.endswith((".html", ".css", ".mjs", ".js")):
            continue
        full = os.path.join(root, fn)
        rel = os.path.relpath(full, OUT).replace(os.sep, "/")
        base = posixpath.dirname(rel)
        try:
            txt = open(full, encoding="utf-8", errors="ignore").read()
        except Exception:
            continue

        for host in MIRRORED:
            n = len(re.findall(r"https?://" + host.replace(".", r"\."), txt))
            if n:
                remote[rel] = remote.get(rel, 0) + n

        for m in REF_RE.finditer(txt):
            ref = (m.group(1) or m.group(2) or m.group(3) or "").strip()
            if not ref or ref.startswith(SKIP) or "assets/" not in ref:
                continue
            r = ref.split("#")[0]
            # root-absolute refs resolve against the served root, not `base`
            tgt = (posixpath.normpath(r) if r.startswith("/")
                   else posixpath.normpath(posixpath.join(base, r))).lstrip("/")
            if "\x00" in tgt:
                continue
            checked += 1
            if not os.path.isfile(os.path.join(OUT, unquote(tgt).replace("/", os.sep))):
                missing.setdefault(tgt, set()).add(rel)

print(f"local asset refs checked : {checked}")
print(f"MISSING local files      : {len(missing)}")
for t, srcs in list(missing.items())[:30]:
    print(f"   {t}\n       <- {sorted(srcs)[:2]}")
print(f"files still citing a CDN : {len(remote)}")
for f, n in sorted(remote.items(), key=lambda x: -x[1])[:15]:
    print(f"   {n:5d}  {f}")

sys.exit(1 if (missing or remote) else 0)
