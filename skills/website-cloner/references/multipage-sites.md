# Multi-page / static / SSR sites

For sites that serve real HTML per URL (WordPress, plain static, Next.js SSG, Webflow, etc.), each page is its own HTML file — you download **all of them**, then sweep shared assets.

## 1. Discover all pages
Best source is the sitemap:
```bash
curl -s "$BASE/sitemap.xml"     | grep -oE '<loc>[^<]+</loc>' | sed 's/<[^>]*>//g' > _pages.txt
curl -s "$BASE/sitemap_index.xml" | grep -oE '<loc>[^<]+</loc>' | sed 's/<[^>]*>//g'   # then fetch each child sitemap
wc -l _pages.txt
```
No sitemap? Crawl internal links from the homepage (one hop, then expand):
```bash
curl -s "$BASE/" | grep -oE 'href="(/[^"#?]*|'"$BASE"'/[^"#?]*)"' \
  | sed -E 's/href="//; s/"$//' | sort -u
```
Or use `wget --spider -r` on a machine that has wget. Cap the depth so you don't crawl forever.

## 2. Download each page to its own folder/index.html
```bash
while read -r url; do
  path=$(echo "$url" | sed -E "s#^https?://[^/]+##")   # strip origin
  [ -z "$path" ] && path="/"
  dir=".${path%/}"; mkdir -p "$dir"
  curl -s -L --max-time 30 "$url" -o "$dir/index.html"
  echo "saved $path"
done < _pages.txt
```
This makes `/about/` → `about/index.html`, so a static server serves it at `/about/`.

## 3. Sweep shared assets across ALL pages
Point the media/asset sweep at every downloaded HTML + CSS + JS, not just one:
```bash
grep -rohE '(src|href|url\()="?[^")]+\.(css|js|svg|png|jpe?g|webp|gif|woff2?|ttf|mp4)' . \
  | grep -oE '/[^"() ]+' | sort -u > _assets.txt
bash ../scripts/download-list.sh "$BASE" _assets.txt
```
Also rewrite protocol-relative (`//cdn...`) and absolute-origin URLs if you want it fully self-contained (optional; external CDN assets often still load online).

## 4. Serve & verify
A plain `python -m http.server` works (no SPA fallback needed — real files exist per path). Browser-verify a sample of pages and sweep any runtime 404s.

## Note on dynamic bits
Forms, search, comments, carts, and logins call the live backend and won't function offline — that's expected for a static mirror. The *visual* pages are complete.
