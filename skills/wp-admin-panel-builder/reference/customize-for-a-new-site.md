# Customize the Template for a New Site

Copy `page-cms.template.php` → `<new-slug>.php` and change ONLY these points. The block engine, editor, and feature set stay as-is.

## 1. Plugin identity
- The `/* Plugin Name: ... */` header block at the top → new name/description/version.
- **Class name** `Impacter_Page_CMS` → a site-specific name (e.g. `Acme_Page_CMS`). Rename **every** occurrence (it's referenced as `self::`, `Impacter_Page_CMS::`, and in the activation/deactivation/init hooks at the bottom). Grep to be exhaustive.
- Plugin **folder + file slug**: `impacter-page-cms/impacter-page-cms.php` → `<new-slug>/<new-slug>.php`.

## 2. Option prefixes (only if two installs share one WordPress)
Constants/strings: `impacter_cms_home`, `impacter_cms_c_`, `impacter_cms_blocks_`, `impacter_cms_registry`, `impacter_cms_userpages`, `impacter_cms_rev_`, `impacter_cms_theme`, `impacter_cms_auth`, `impacter_cms_global`. Change the `impacter_cms_` stem so installs don't collide. (Single install: leave as-is.)

## 3. Brand palette
The CSS `:root` variables in `styles()`:
```
--navy:#0f235d; --red:#8b0000; --gold:#eab526; --ink:#16203a; --muted:#5b6478; --line:#e3e6ee; --bg:#f4f6fb; --cream:...
```
Set `--navy` (primary), `--red` (accent), `--gold` (highlight) to the client's brand. These also seed the defaults in `theme()`/`theme_panel()` (`#0f235d`/`#8b0000`/`#eab526`) and the section-block default colours in the editor `card()` (`b.bg||'#0f235d'` etc.) — update those literals too so new sections default to brand colours. `admin_css()`/`builder_css()` have their own `:root` for the editor chrome — optional to match.

## 4. Fonts
- The Google Fonts `<link>` in `render_generic()` head loads `Fraunces` (headings) + `Inter` (body). Swap for the client's fonts.
- `font-family:Fraunces,...serif` and `Inter,...sans-serif` occur throughout the CSS — replace both.
- The global-theme font pickers in `theme_css()`/`theme_fonts_link()`/`theme_panel()` offer Fraunces/Playfair/Poppins/Merriweather (heading) + Inter/Roboto/Open Sans/Lato (body). Keep or re-curate.

## 5. Logos & header/footer
- `logos()` default URLs (`.../2026/07/impacter-logo.png` + `-white.png`) → the client's uploaded logo attachment URLs (color for header, white for footer). Or set option `impacter_cms_global`.
- `site_header()` — the nav links (`/v2/about/`, `/v2/services/`…) and the "Book a Discovery Call" CTA. **This nav is hardcoded** — edit it here (no menu-builder).
- `site_footer()` — columns, tagline, links, copyright.

## 6. Pages & starter content
- `pages()` built-in registry → the client's fixed pages (key → title → slug, and `parent` for sub-pages). User-created pages are handled automatically.
- `gen_defaults($key)` → per-page starter content (hero, intro, cards, CTA, SEO title/desc). This is what a new/blank page shows before editing.
- `gen_schema()` → the fixed editor fields (usually leave as-is: SEO/hero/intro/checklist/cards/secondary/CTA).
- Each managed page needs a real WP page whose meta `_impacter_cms_key = <key>` (and home gets `_impacter_cms_render = 1`). The template's `activate()`/routing sets this up — confirm on the new site.

## 7. Admin credentials
After deploy, set `impacter_cms_auth`:
```php
update_option('impacter_cms_auth', ['email'=>'client@site.com', 'hash'=>wp_hash_password('<strong-password>')]);
```
Show the password to the user ONCE; only the hash is stored. They can change it in the editor's "Login & security" panel.

## 8. Optional
- `available_forms()` auto-detects Contact Form 7 + Newsletter; if the client uses different form plugins, extend the whitelist in `available_forms()` and the `render_block()` `case 'form'` shortcode regex.
- Section templates (`TEMPLATES` object in `block_editor()`) — the ready-made hero/CTA/features presets. Re-theme their default colours/copy to the client.

## Verify after customizing
`php -l` + `node --check` the editor IIFE, deploy, then in a fresh call confirm: `render_generic()` of each page returns brand colours, `/admin` login works, and a test block round-trips (add → save → render). See `deploy-and-verify.md`.
