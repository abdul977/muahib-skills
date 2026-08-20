#!/usr/bin/env bash
# download-direct.sh <BASE_URL>  — run from inside the OUT dir (which has index.html).
# Extracts every root-relative asset from index.html and downloads it, preserving paths.
set -u
BASE="${1:?usage: download-direct.sh https://www.example.com   (run inside OUT dir)}"

[ -f index.html ] || { echo "ERROR: no index.html in $(pwd)"; exit 1; }

grep -oE '(src|href)="/[^"]+"' index.html \
  | sed -E 's/^(src|href)="//; s/"$//' \
  | grep -vE '^//' | sort -u > _assets.txt

echo "Direct assets to fetch: $(wc -l < _assets.txt)"
while read -r path; do
  [ -z "$path" ] && continue
  mkdir -p ".$(dirname "$path")"
  code=$(curl -s -L --max-time 30 -w "%{http_code}" "$BASE$path" -o ".$path")
  echo "  $code  $path  ($(wc -c < ".$path" 2>/dev/null) bytes)"
done < _assets.txt
