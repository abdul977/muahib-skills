#!/usr/bin/env bash
# media-sweep.sh <BASE_URL> [media_prefix]  — run inside OUT dir.
# Extracts EVERY media reference from all downloaded js/css and downloads the missing ones.
# media_prefix defaults to "static/media/" (CRA). For other bundlers pass e.g. "assets/" or "_next/static/".
# For large sites, invoke with run_in_background:true.
set -u
BASE="${1:?usage: media-sweep.sh <BASE> [media_prefix]}"
PREFIX="${2:-static/media/}"

# Escape prefix for regex (it contains slashes/dots)
esc=$(printf '%s' "$PREFIX" | sed 's/[.[\*^$/]/\\&/g')
EXT='(svg|png|jpe?g|webp|gif|avif|ttf|woff2?|eot|otf|mp4|webm|ico|json)'

grep -rohE "${esc}[A-Za-z0-9_./-]+\.${EXT}" static/ 2>/dev/null \
  | sort -u | sed 's#^#/#' | sed 's#^//#/#' > _allmedia.txt
echo "Distinct media refs under '${PREFIX}': $(wc -l < _allmedia.txt)"

# Download the ones we don't have, in parallel batches
count=0
while read -r path; do
  [ -z "$path" ] && continue
  [ -s ".$path" ] && continue
  mkdir -p ".$(dirname "$path")"
  ( curl -s -L --max-time 45 "$BASE$path" -o ".$path" ) &
  count=$((count+1)); [ $((count % 20)) -eq 0 ] && wait
done < _allmedia.txt
wait

# Retry any that failed / saved a 404 body
retry=0
while read -r path; do
  [ -z "$path" ] && continue
  if [ ! -s ".$path" ] || head -c 15 ".$path" | grep -qi '<!doctype\|<html>'; then
    curl -s -L --max-time 60 "$BASE$path" -o ".$path"
    head -c 15 ".$path" | grep -qi '<!doctype\|<html>' && { rm -f ".$path"; echo "  still 404: $path"; }
    retry=$((retry+1))
  fi
done < _allmedia.txt
echo "DONE_SWEEP  (attempted $count, retried $retry, have $(ls ${PREFIX}* 2>/dev/null | wc -l) files)"
