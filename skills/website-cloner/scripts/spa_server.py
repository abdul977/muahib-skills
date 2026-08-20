#!/usr/bin/env python3
"""
spa_server.py [PORT]  — static file server with SPA fallback.

Serves real files when they exist. For any path with NO file extension that
isn't a real file (e.g. /about-us, /pricing), it serves /index.html so the
client-side router can handle it. Run from inside the cloned OUT directory.

    cd SITE-live
    python spa_server.py 8080
    # then open http://127.0.0.1:8080/   (use bare "/", not /index.html)
"""
import http.server, socketserver, os, sys

PORT = int(sys.argv[1]) if len(sys.argv) > 1 else 8080

class Handler(http.server.SimpleHTTPRequestHandler):
    def do_GET(self):
        path = self.path.split("?")[0].split("#")[0]
        fs = self.translate_path(path)
        # Not a real file AND no extension => SPA route => serve index.html
        if not os.path.isfile(fs) and not os.path.splitext(path)[1]:
            self.path = "/index.html"
        return super().do_GET()

    def end_headers(self):
        # Allow the offline copy to load its own assets without cache surprises
        self.send_header("Cache-Control", "no-store")
        super().end_headers()

    def log_message(self, *a):
        pass  # quiet

socketserver.TCPServer.allow_reuse_address = True
with socketserver.TCPServer(("127.0.0.1", PORT), Handler) as httpd:
    print(f"SPA server running: http://127.0.0.1:{PORT}/  (Ctrl+C to stop)")
    try:
        httpd.serve_forever()
    except KeyboardInterrupt:
        pass
