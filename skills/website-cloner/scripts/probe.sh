#!/usr/bin/env bash
# probe.sh <domain>  — detect reachable domain, site type, and build hashes.
# Usage: bash probe.sh utiva.io
set -u
DOMAIN="${1:?usage: probe.sh <domain, e.g. example.com>}"
BARE="${DOMAIN#www.}"

echo "=== Reachability ==="
for url in "https://www.$BARE" "https://$BARE" "http://www.$BARE" "http://$BARE"; do
  code=$(curl -s -o /dev/null -w "%{http_code}" -L --max-time 15 "$url" 2>/dev/null)
  echo "  $code  $url"
done

BASE="https://www.$BARE"
echo ""
echo "=== Fetching $BASE/ ==="
tmp=$(mktemp)
curl -s -L --max-time 30 "$BASE/" -o "$tmp"
echo "  bytes: $(wc -c < "$tmp")"

echo ""
echo "=== Site type ==="
if grep -qE '<div id="(root|app)"></div>' "$tmp"; then
  echo "  Likely SPA (empty root/app div — content rendered by JS)."
else
  bodylen=$(grep -oE '<body[^>]*>.*</body>' "$tmp" | wc -c)
  echo "  Likely static/SSR (body has content). Body-ish length: $bodylen"
fi

echo ""
echo "=== Bundler hints ==="
grep -oE 'static/js/main\.[a-z0-9]+\.chunk\.js' "$tmp" | head -1 | sed 's#^#  webpack (CRA): #'
grep -oE 'assets/index-[A-Za-z0-9]+\.js'        "$tmp" | head -1 | sed 's#^#  vite/rollup: #'
grep -oE '_next/static/[^"]+'                   "$tmp" | head -1 | sed 's#^#  next.js: #'
grep -oiE 'ng-version="[^"]+"'                  "$tmp" | head -1 | sed 's#^#  angular: #'
echo "  (blank lines above = that bundler not detected)"

echo ""
echo "=== Directly-referenced local assets ==="
grep -oE '(src|href)="/[^"]+"' "$tmp" | sed -E 's/^(src|href)="//; s/"$//' | grep -vE '^//' | sort -u
rm -f "$tmp"
