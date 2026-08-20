#!/usr/bin/env python3
"""
Local server for a Framer (or any ESM) clone.

`python -m http.server` is NOT enough for these sites — it gets two things
wrong that both produce a blank page:

  1. .mjs is served as application/octet-stream, and browsers enforce strict
     MIME checking on module scripts, so every module is blocked.
  2. Framer ships versioned module filenames like "Infinity.js@0.0.57". The
     trailing ".57" defeats extension lookup, so even a .mjs fix misses these.

It also serves HTTP Range requests (206). Framer's CMS loader reads
.framercms chunks by byte range; http.server ignores Range and returns the
whole file with 200, so the loader throws "Request failed: Unexpected
response length" -> Framer's fatal-error screen -> blank page on any
client-side navigation, while a direct page load still looks perfect.

It also maps /about -> about/index.html so the site's own links resolve.

    python framer-server.py            # serves ./ on 8080
    python framer-server.py 9000 DIR
"""
import os, re, sys, http.server, socketserver
from urllib.parse import urlsplit, parse_qs

RANGE_RE = re.compile(r"bytes=(\d*)-(\d*)\s*$")
QUERY_RANGE_RE = re.compile(r"^(\d+)-(\d+)$")

PORT = int(sys.argv[1]) if len(sys.argv) > 1 else 8080
ROOT = os.path.abspath(sys.argv[2]) if len(sys.argv) > 2 else os.getcwd()


class Handler(http.server.SimpleHTTPRequestHandler):
    extensions_map = {
        **http.server.SimpleHTTPRequestHandler.extensions_map,
        ".mjs": "text/javascript", ".js": "text/javascript",
        ".css": "text/css", ".json": "application/json",
        ".svg": "image/svg+xml", ".webp": "image/webp", ".avif": "image/avif",
        ".woff": "font/woff", ".woff2": "font/woff2",
        ".ttf": "font/ttf", ".otf": "font/otf",
        ".mp4": "video/mp4", ".webm": "video/webm", ".ico": "image/x-icon",
    }

    def guess_type(self, path):
        stem = os.path.basename(path).split("@")[0]      # Name.js@0.0.57
        if stem.endswith((".js", ".mjs")):
            return "text/javascript"
        return super().guess_type(path)

    def translate_path(self, path):
        p = super().translate_path(path)
        if not os.path.isfile(p) and not os.path.splitext(p)[1]:
            cand = os.path.join(p, "index.html")         # /about -> about/index.html
            if os.path.isfile(cand):
                return cand
        return p

    def do_GET(self):
        path = self.translate_path(self.path)
        if not os.path.isfile(path):
            return super().do_GET()
        size = os.path.getsize(path)

        # Framer's CMS loader slices .framercms chunks with a QUERY STRING —
        # "...framercms?range=0-216" — not a Range header. The CDN honours it
        # and replies 200 with just those bytes; a server that ignores the
        # query returns the whole file and the loader aborts with
        # "Unexpected response length" (blank page). Match the CDN: 200.
        qr = parse_qs(urlsplit(self.path).query).get("range", [""])[0]
        m = QUERY_RANGE_RE.match(qr)
        if m:
            start, end = int(m.group(1)), min(int(m.group(2)), size - 1)
            if start <= end:
                return self._send_slice(path, start, end, 200)

        rng = self.headers.get("Range")
        m = RANGE_RE.match(rng.strip()) if rng else None
        if not m:
            return super().do_GET()

        first, last = m.group(1), m.group(2)
        if first == "":                                  # bytes=-N  (suffix)
            start, end = max(0, size - int(last or 0)), size - 1
        else:
            start = int(first)
            end = min(int(last), size - 1) if last else size - 1
        if start > end or start >= size:
            self.send_response(416)
            self.send_header("Content-Range", "bytes */%d" % size)
            self.send_header("Content-Length", "0")
            self.end_headers()
            return
        self._send_slice(path, start, end, 206)

    def _send_slice(self, path, start, end, status):
        size = os.path.getsize(path)
        length = end - start + 1
        self.send_response(status)
        self.send_header("Content-Type", self.guess_type(path))
        if status == 206:
            self.send_header("Content-Range", "bytes %d-%d/%d" % (start, end, size))
        self.send_header("Content-Length", str(length))
        self.end_headers()
        if self.command == "HEAD":
            return
        with open(path, "rb") as f:
            f.seek(start)
            while length:
                buf = f.read(min(65536, length))
                if not buf:
                    break
                self.wfile.write(buf)
                length -= len(buf)

    def end_headers(self):
        self.send_header("Cache-Control", "no-store")
        self.send_header("Accept-Ranges", "bytes")
        super().end_headers()

    def log_message(self, fmt, *args):
        msg = fmt % args
        if " 404 " in msg or " 500 " in msg:
            sys.stderr.write("404> %s\n" % msg)


if __name__ == "__main__":
    os.chdir(ROOT)
    socketserver.TCPServer.allow_reuse_address = True
    with socketserver.TCPServer(("127.0.0.1", PORT), Handler) as httpd:
        print(f"  ->  http://127.0.0.1:{PORT}/")
        print(f"  root: {ROOT}   (Ctrl+C to stop)")
        httpd.serve_forever()
