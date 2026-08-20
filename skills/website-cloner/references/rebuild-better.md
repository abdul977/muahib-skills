# Clone → Rebuild Better

Most client "clone this site" jobs really mean: **"build me something as good as / better than that, but mine."** The clone is your reference and asset source; the rebuild is the deliverable. This keeps you out of copyright trouble (see `legal-and-ethics.md`) and is what the client actually pays for.

## Workflow
1. **Clone the reference** (this skill) — gives you the exact design, layout, spacing, and a full asset inventory to study. Keep it as a private reference, not the deliverable.
2. **Extract the design system** from the clone:
   - Colors: grep the CSS for hex/rgb/hsl values; identify the palette.
   - Type: the font families + weights (from `@font-face` / CSS).
   - Spacing/radius/shadows: recurring values.
   - Layout: section structure, grid, breakpoints.
   - Components: nav, hero, cards, testimonial, pricing, footer, forms.
3. **Rebuild clean** in the client's preferred stack (their existing project, or a fresh Next/Vite/React/plain-HTML build) using **their** brand:
   - Replace logo, name, colors, fonts with the client's brand kit.
   - Replace all copy with the client's content.
   - Replace all imagery with client-provided or properly-licensed assets.
   - Keep only structure/UX patterns (not protected the way assets/copy are).
4. **Improve** — this is the "better" they're buying. Common wins:
   - Performance: ship less JS, lazy-load images, modern formats (webp/avif), fewer trackers.
   - Responsive/mobile polish, accessibility (alt text, contrast, focus states, semantic HTML).
   - SEO: proper meta/OG tags, sitemap, structured data.
   - Real CMS so the client can edit content.
   - Modern, maintainable code instead of a minified black-box bundle.
5. **Deliver** with the handover doc: what was referenced, what was rebuilt, what was improved, what brand assets were swapped.

## Do NOT ship
- The original brand's logo/name/photos/copy.
- The minified vendor bundle as "the site" (it's a black box you can't maintain or edit).
- Third-party assets you don't have a license for.

## Selling "better"
Frame the proposal around measurable upgrades: "Same look and structure as [reference], rebuilt on [stack] with your brand — plus 2× faster load, mobile-first, accessible, SEO-ready, and editable via a CMS." That's a product, not a copy.
