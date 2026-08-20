# Architecture & Internals

One PHP class (`Impacter_Page_CMS` in the template — rename per site) registered via `init()`. ~192KB, all inline (CSS/JS as PHP strings). No build step.

## Storage (WordPress options)
| Option | Holds |
|---|---|
| `impacter_cms_home` (`self::OPT`) | home page fixed-field content |
| `impacter_cms_c_<key>` (`CPREFIX.<key>`) | a generic page's fixed-field content |
| `impacter_cms_blocks_<key>` | that page's block list (JSON) |
| `impacter_cms_registry` | user-page key → WP post ID |
| `impacter_cms_userpages` | user-created pages: key → {title, slug} |
| `impacter_cms_rev_<key>` | last 6 version snapshots {t, c, b} |
| `impacter_cms_theme` | global brand: {navy, red, gold, hfont, bfont} |
| `impacter_cms_auth` | {email, hash} for the /admin login |
| `impacter_cms_global` | logo URLs + favicon |
| `impacter_cms_menu` | editable nav: {items:[{label,url}], cta_label, cta_url} |
| `impacter_cms_blocks_post_<id>` | a blog Post's block list (JSON) |
| `impacter_cms_c_post_<id>` | a Post's SEO/featured meta |

Blog Posts are block-driven: post meta `_impacter_cms_post=1` flags a CMS post; `render_post()` renders it branded (hooked in `maybe_render_page` on `is_singular('post')`); editor key is `post_<id>`. Menu is served by `menu_data()/nav_html()/cta_html()` (used in both home + `site_header()`). Full-page/article demo layouts live in `page_templates()` (returns `{pages, articles}`), surfaced by the editor picker `#ibPageTpl` → `loadTemplate()`. Insights page + home digest auto-list Posts (`posts_grid_section()`, `digest_cards_html()`).

Client-side only (localStorage, per browser): `ibClip` (copied block), `ibSaved` (saved-sections library), `ibAuto_<key>` (autosave recovery).

## Method map
- **Routing/render**: `init()`, `maybe_admin()` (handles all POST actions then renders login/editor), `maybe_render_page()`, `render_generic($key)` (public page: hero + `render_blocks()` + fixed sections + CTA), `render_blocks()`, `site_header()/site_footer()/gen_styles()/styles()`.
- **Block engine**: `render_block($b)` (switch per type), `render_block_w($b)` = `block_wrap($b, render_block($b))` (applies universal spacing/anim/hide/typography wrapper), `block_css()` (public block styles), `block_js()` (public runtime: tabs, gallery lightbox, scroll-animation observer), `clean_block($b)` (recursive sanitizer, called by `save_blocks()`), `rte_render()/rte_inline()` (markdown→safe HTML for text blocks).
- **Editor**: `render_editor()` (the two-pane builder HTML + all the inline-edit / sheet / FAB / device / page-manager / theme / revisions panels), `block_editor($key)` (the big builder `<script>` IIFE: `card()` builds a block's form, `serist()` serializes DOM→JSON, slash menu, TEMPLATES, undo/redo, dup/copy/save/move, autosave), `block_editor_css()`, `builder_css()`, `admin_css()`.
- **Multi-page**: `pages()` (built-in registry merged with user pages), `page_content($key)` = `gen_defaults($key)` merged with saved, `gen_schema()` (fixed editor fields), `gen_defaults($key)`.
- **Panels/actions**: `theme()/theme_css()/theme_fonts_link()/theme_panel()`, `page_manager_panel()`, `revisions_panel()`, `available_forms()` (lists CF7 + Newsletter shortcodes).

## POST actions (all in `maybe_admin`, gated on session + CSRF except login/logout)
`login`, `logout`, `save` (writes fields + `save_blocks()` + pushes a revision), `creds`, `newpage`, `theme`, `duppage`, `delpage`, `pagemeta`, `pagestatus`, `restore`.

## Block data flow
1. Editor `card(b)` renders one block's form; fields carry `data-k="<key>"`. Composite blocks (cards/stats/accordion/tabs/iconlist/gallery/pricing) use a single textarea parsed in `serist()`; containers (section/columns) hold nested `.ib-block`s in an `.ib-slist`.
2. On submit, `serist(list)` walks `:scope > .ib-block`, reads each block's own `[data-k]` (guarded by `f.closest('.ib-block')===c` so nested blocks don't leak up), applies per-type parsing, and writes JSON to hidden `#ibJson`.
3. `save_blocks()` → `clean_block()` sanitizes every field per type (recursive for children), stores JSON.
4. `render_block_w()` renders each block (nested via the same call so children also get the universal wrapper).

## Universal design keys (on ANY block, via advPanel + block_wrap)
`offset` (nudge %), `mtop`/`mbot` (spacing), `anim` (up/in/zoom), `hidem` (hide on mobile), `fsize`/`weight` (typography). Sanitized near the end of `clean_block()`.

## Known gotchas (do not reintroduce)
- **`??`-in-ternary trap**: `in_array(($b['k']??'def'),$set,true)?$b['k']:'def'` still touches `$b['k']` when unset → "Undefined array key" warning. Always split: `$v=$b['k']??'def'; ... ?$v:'def';`.
- **Inline-edit CSS specificity**: `body.imed-on a{pointer-events:none}` overrode editable links; needed `body.imed-on a.imed{pointer-events:auto}`.
- **Install runs old in-memory class** — verify new behaviour only in a fresh request (see deploy doc).
- **`opcache_reset()`** after every write, or the change may not take on the next request.
- **Menu builder**: the public header nav in `site_header()` is hardcoded; a WP-menu builder won't reflect there without rewiring the header. Original build skipped it on purpose.
