# Troubleshooting

## Page loads blank / white
- **Assets 404ing** — the JS/CSS bundle didn't download. Check the browser console for `/static/...` 404s and download them. (This was the original Utiva symptom: the HTML shell existed but every asset was missing.)
- **Opened via `file://`** — SPAs and absolute paths (`/static/...`) don't resolve from the filesystem. Always serve over HTTP (`spa_server.py`).
- **Opened `/index.html` instead of `/`** — the client router treats `/index.html` as an unknown route and shows the app's own 404 page. Use the bare `http://127.0.0.1:PORT/`.

## Shows the site's OWN "404 / page not found"
That's the app's error route rendering — routing works, but the path didn't match. Use `/` for the homepage; for sub-pages use the real route (`/about-us`) with the SPA-fallback server so it returns index.html.

## Some images missing, most load
The JS builds those image URLs from split strings the static regex missed. **Browser-verify (step 8)** catches them: load the page, read `browser_network_requests` filtered to local 404s, download exactly those. Repeat until zero. Different routes pull different images — crawl each page.

## Downloads time out
`curl` of many/large files exceeds the foreground tool timeout. Fixes:
- Run the sweep with `run_in_background: true`, wait for the `DONE_...` marker.
- Batch with a wait-barrier every N files (the scripts do this).
- Re-run the sweep — it skips files already present, so it resumes cheaply.

## A downloaded "asset" is actually an HTML 404 page
The server returned a 404 whose body is HTML, saved into e.g. `foo.png`. Detect: `head -c 15 file | grep -qi '<html\|<!doctype'`. The scripts delete these and retry. If it still 404s from the live server, the reference was a false-positive from minified string concatenation — safe to ignore.

## External 404s / console errors that WON'T go away
These are third-party calls that can't work offline and are **expected**:
- Facebook/Meta Pixel, LinkedIn Insight, TikTok, Google Tag Manager, Clarity, HubSpot forms.
- The site's **own backend API** (course lists, blog posts, search, auth).
Distinguish them from local failures by filtering the browser network log to `127.0.0.1.*404` (or your host). Only local 404s need fixing.

## Fonts not applying
- Font files (`.woff2/.ttf`) referenced in CSS `url(...)` — make sure the media sweep includes those extensions (it does) and that the CSS's relative paths resolve. CRA uses absolute `/static/media/...`, which the server handles.
- CORS: self-hosted fonts over the same origin are fine. Cross-origin CDN fonts need the CDN online.

## CORS / mixed content when serving
Serve over the same scheme/host for all local assets. External `https://` assets loaded from an `http://localhost` page can be blocked as mixed content — either go online for them or download+localize them.

## Param routes (`/blog/:slug`) show empty
Expected — they need the live CMS/API. Cannot be statically mirrored. Document this in the handover; if the client needs those, they need the backend/data too.
