# Recipe: Add a New Block Type

Every block touches the same places. Follow all that apply; simple blocks skip steps 4 and 7. Do it as a small Python `rep()` transform, then deploy + verify (see `deploy-and-verify.md`). This is the exact pattern used to add columns/accordion/tabs/testimonial/gallery/iconlist/pricing/form.

Worked example below = a **"quote"** block `{type:'quote', text, cite}`.

### 1. `render_block()` — add a `case` (before `case 'section':`)
```php
case 'quote':
    $q=esc_html($b['text']??''); if($q==='') return '';
    $cite=esc_html($b['cite']??'');
    return '<blockquote class="ib-quote"'.$ost.'>&ldquo;'.$q.'&rdquo;'.($cite?'<cite>'.$cite.'</cite>':'').'</blockquote>';
```
`$ost` (nudge offset) and `$align` are already computed at the top of `render_block()`. Return `''` for empty so nothing renders.

### 2. `block_css()` — append public styles (before the closing `</style>';`)
```
.ib-quote{border-left:4px solid var(--red);padding:6px 0 6px 20px;margin:18px 0;font-family:Fraunces,serif;font-size:20px;color:var(--navy)}.ib-quote cite{display:block;font-size:14px;color:var(--muted);font-style:normal;margin-top:8px}
```

### 3. `block_editor()` `card()` — add the editor UI branch (in the if/else chain, before `body=body+advPanel(b);`)
```js
else if(t=='quote') body=fld('Quote','<textarea data-k="text">'+esc(b.text)+'</textarea>')+fld('Attribution','<input data-k="cite" value="'+esc(b.cite)+'">')+'<div class="ib-set">'+fld('Align',al(b.align||'left',b.offset))+'</div>';
```
`fld(label,input)`, `al(align,offset)`, `o(val,cur)`, `esc()` are helpers already in scope. Simple fields with `data-k` are picked up automatically by `serist()` — no step 4 needed.

### 4. `serist()` parser — ONLY for composite blocks (one textarea → array)
If the block stores a list in a single textarea (like cards/accordion), add a parse line where the other `if(ob.type=='...')` parsers are:
```js
if(ob.type=='faqish'){ob.items=(ob.items||'').split('\n').filter(function(l){return l.trim();}).map(function(l){var p=l.split('::');return {q:(p[0]||'').trim(),a:(p.slice(1).join('::')||'').trim()};});}
```
Containers (holding nested blocks) instead get `ob.children = serist(c.querySelector('.ib-slist'))` and must be added to the `if(t=='section'||t=='columns')` child-init condition + given an `.ib-slist` + `.ib-sadd` in step 3.

### 5. `clean_block()` — add a sanitizer branch (before `else return null;`)
```php
elseif ($t=='quote'){ $x['text']=sanitize_textarea_field($b['text']??''); $x['cite']=sanitize_text_field($b['cite']??''); $x['align']=$align; }
```
Always sanitize: `sanitize_text_field` / `sanitize_textarea_field` / `esc_url_raw` / `(int)` / whitelist via `in_array`. For rich HTML use `wp_kses` with a tight allowlist. Never store raw input.

### 6. Register it in the pickers
- Slash menu `TYPES` array: `{t:'quote',l:'Quote',d:'Highlighted quote'},`
- "Add element" row in `block_editor()` HTML: `<button type="button" class="ib-addbtn" data-t="quote">＋ Quote</button>`

### 7. `block_js()` — ONLY for interactive blocks
Tabs, sliders, lightboxes, countdowns need a runtime handler. Add inside the existing IIFE in `block_js()`:
```js
document.querySelectorAll('.ib-myblock').forEach(function(el){ /* wire events */ });
```
Prefer native HTML where possible (accordion uses `<details>` → zero JS).

### Verify
`node --check` the editor IIFE, then in a fresh `execute-php` call:
```php
$r=$C::render_block(['type'=>'quote','text'=>'Hi','cite'=>'Me']);
echo json_encode(['ok'=>strpos($r,'ib-quote')!==false, 'editor'=>strpos($C::block_editor('about'),'data-t="quote"')!==false]);
```
Check the result's `errors` array is empty (no undefined-key warnings).
