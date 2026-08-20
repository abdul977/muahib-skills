# Project Handover — [SITE NAME] Clone

> Fill this in at delivery. Gives the client (and future-you) a clear record of what was
> built, what works offline, what needs a backend, and how to run/deploy it.

**Project:** ____________________  **Delivered:** ____________  **By:** [YOUR NAME]
**Source site:** ____________________  **Deliverable folder:** `______-live/`

## 1. What was delivered
A self-contained copy of the site that renders offline.

| Item | Count / Size |
|------|--------------|
| HTML shell / pages | ____ |
| JS bundles | ____ |
| CSS files | ____ |
| Images / fonts / media | ____ |
| Total size | ____ MB |

## 2. Pages included
- ✅ Fully working offline: ______________________________________________
- ⚠️ Frame loads but needs live backend/data (e.g. blog posts, product pages, search): ______________________
- ⚠️ Needs authentication/backend (login, dashboard, checkout): ______________________

## 3. How to run it locally
```bash
cd ______-live
python spa_server.py 8080        # SPA-fallback server (needed for deep links)
# or, for a plain static site:  python -m http.server 8080
```
Then open **http://127.0.0.1:8080/** — use the bare `/`, **not** `/index.html`
(the app's router shows its own 404 page on `/index.html`).

## 4. What does NOT work offline (and why)
These call live third-party services or the site's own backend, which a static copy can't include:
- Analytics/tracking (Google, Meta Pixel, LinkedIn, TikTok, HubSpot) — cosmetic errors only.
- Dynamic content (course/blog/product lists, search) — needs the original API/CMS + data.
- Forms, login, payments — need a backend to process.

## 5. If this is a rebuild
- Brand assets replaced: logo ☐  name ☐  colors ☐  fonts ☐  images ☐  copy ☐
- Improvements made: ______________________________________________
- Tech stack: ____________________

## 6. Deploying it live
- Static host (Vercel/Netlify/Cloudflare Pages/S3): drag-drop the `______-live` folder or connect the repo.
- For SPA routing on the host, add a catch-all rewrite to `/index.html` (e.g. Netlify `_redirects`: `/* /index.html 200`, or Vercel `rewrites`).
- Point the client's domain at the host; reconnect their own analytics/form/payment accounts.

## 7. Notes / follow-ups
______________________________________________________________________
