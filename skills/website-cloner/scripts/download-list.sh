#!/usr/bin/env bash
# download-list.sh <BASE_URL> <list_file>  — download every /path in list_file (parallel),
# skipping ones already present, preserving directory structure. Run inside OUT dir.
# For big lists, call this with run_in_background:true so it doesn't time out.
set -u
BASE="${1:?usage: download-list.sh <BASE> <list_file>}"
LIST="${2:?usage: download-list.sh <BASE> <list_file>}"
BATCH="${3:-15}"   # concurrent downloads per wait-barrier

[ -f "$LIST" ] || { echo "ERROR: list file $LIST not found"; exit 1; }

count=0
while read -r path; do
  [ -z "$path" ] && continue
  [ -s ".$path" ] && continue           # already have it
  mkdir -p ".$(dirname "$path")"
  ( curl -s -L --max-time 60 "$BASE$path" -o ".$path" ) &
  count=$((count+1))
  [ $((count % BATCH)) -eq 0 ] && wait
done < "$LIST"
wait

# Verify: flag empty files or saved 404-HTML bodies
bad=0
while read -r path; do
  [ -z "$path" ] && continue
  if [ ! -s ".$path" ]; then echo "  MISSING: $path"; bad=$((bad+1))
  elif head -c 15 ".$path" | grep -qi '<!doctype\|<html>'; then
    echo "  404-BODY (removed): $path"; rm -f ".$path"; bad=$((bad+1)); fi
done < "$LIST"
echo "DONE_DOWNLOADING  ($count fetched, $bad problems)"
