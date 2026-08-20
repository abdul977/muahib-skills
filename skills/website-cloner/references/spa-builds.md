# SPA & bundler variations

The core method is the same everywhere: **HTML shell → find every asset → download preserving paths → media-sweep the JS/CSS → browser-verify.** Only the *asset layout* and *chunk mechanism* differ by bundler. Detect the bundler in step 1 (`probe.sh`) and adjust.

## Create React App / webpack (what the Utiva clone was)
- Assets under `/static/js/`, `/static/css/`, `/static/media/`.
- HTML embeds a webpack runtime with a `chunkId -> hash` map for JS and CSS.
- Empty CSS chunk hash = `31d6cfe0` (skip).
- Use `extract-chunks.js`. Media prefix: `static/media/`.

## Vite / Rollup
- Assets under `/assets/` with hashed names like `index-a1b2c3.js`, `index-d4e5f6.css`.
- Often a `/manifest.json` or `.vite/manifest.json` maps entry points → chunks. If present, parse it for the full file list. Otherwise, extract `assets/[\w-]+\.(js|css)` refs from the entry JS and sweep recursively (JS chunks import other chunks by name).
- Media: imported assets also land in `/assets/` (images fingerprinted). Media-sweep with prefix `assets/`.
- No webpack chunk-hash object — `extract-chunks.js` will report "no map"; instead recursively grep downloaded JS for `assets/*.js` refs until no new ones appear.

## Next.js
- Assets under `/_next/static/`. Pages may be **SSR/SSG** — the HTML per route already contains content (crawl each route's HTML like a multipage site) **and** hydrates via `/_next/static/chunks/*.js`.
- There's a `/_next/static/<buildId>/_buildManifest.js` listing per-route chunks. Fetch each route's HTML (they differ), plus all `_next/static` chunks. Media may be under `/_next/image` (an optimizer — grab the underlying `/_next/static/media/` or the original `src`).
- Media-sweep prefix: `_next/static/`.

## Angular
- Assets: `main.<hash>.js`, `polyfills.<hash>.js`, `runtime.<hash>.js`, `styles.<hash>.css`, plus lazy `NNN.<hash>.js` chunks. Fingerprinted media under `/assets/` or root.
- `<app-root>` is the mount point. Extract all `\w+\.[a-f0-9]+\.js` refs from index.html, download, then media-sweep.

## Vue
- Vue CLI (webpack) mirrors the CRA layout (`/js/`, `/css/`, `/img/`). Vite-based Vue mirrors the Vite layout (`/assets/`).

## When in doubt — the bundler-agnostic fallback
1. Download index.html.
2. Grep it for **all** local refs (`(src|href)="/..."`), download them.
3. **Recursively** grep every downloaded JS/CSS for more local asset paths (`/[\w./-]+\.(js|css|svg|png|jpe?g|webp|gif|woff2?|ttf|json|mp4)`), download new ones, repeat until the set stops growing.
4. Serve + browser-verify + sweep runtime 404s (step 8). The browser is the source of truth: whatever it requests and 404s, download.
