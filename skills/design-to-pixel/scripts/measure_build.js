/* measure_build.js — measure YOUR build and diff it against the reference spec.
 *
 * Paste into the browser console (or run via a devtools/CDP eval) on the page you
 * are building. Screenshot pixel-reading is noisy; getBoundingClientRect is exact.
 *
 * 1. Fill REF with the numbers you measured off the reference image.
 * 2. Fill SEL with a selector (and which property) for each of those numbers.
 * 3. Run. You get a REF | MINE | DELTA table.
 *
 * Reading the output:
 *   - within ~5px on a real dimension  -> done
 *   - big delta on a *top* edge but a tiny delta on the *bottom* edge is usually
 *     fine: a CSS box top sits above the glyph top by half-leading + ascent gap.
 *     Trust bottoms and widths.
 *   - every x off by the same ~7-8px  -> scrollbar, not a CSS bug.
 */

(function () {
  // ---- 1. the reference spec (build px at your target viewport) -------------
  var REF = {
    'topbar h'      : 58.9,
    'nav h'         : 88.4,
    'hero h'        : 783,
    'container left': 185,
    'h1 line1 w'    : 597.9,
    'h1 bottom'     : 505.3,
    'buttons top'   : 631.6,
    'card top'      : 808.4
  };

  // ---- 2. how to read each one off your build ------------------------------
  // kind: 'h' height | 'w' width | 'top' | 'bottom' | 'left' | 'right'
  //       'textw' width of an element's first text node (best for font sizing)
  var SEL = {
    'topbar h'      : ['.topbar',      'h'],
    'nav h'         : ['.nav',         'h'],
    'hero h'        : ['.hero',        'h'],
    'container left': ['.hero .inner', 'left'],
    'h1 line1 w'    : ['.hero h1',     'textw'],
    'h1 bottom'     : ['.hero h1',     'bottom'],
    'buttons top'   : ['.h-btns',      'top'],
    'card top'      : ['.f-card',      'top']
  };

  // ---- 3. measure ----------------------------------------------------------
  var Y  = window.scrollY || window.pageYOffset || 0;
  var SB = window.innerWidth - document.documentElement.clientWidth; // scrollbar

  function read(sel, kind) {
    var el = document.querySelector(sel);
    if (!el) return null;
    if (kind === 'textw') {
      var tn = el.firstChild;
      if (!tn || tn.nodeType !== 3) return null;
      var rg = document.createRange();
      rg.setStart(tn, 0); rg.setEnd(tn, tn.length);
      return rg.getBoundingClientRect().width;
    }
    var r = el.getBoundingClientRect();
    switch (kind) {
      case 'h':      return r.height;
      case 'w':      return r.width;
      case 'top':    return r.top + Y;
      case 'bottom': return r.bottom + Y;
      case 'left':   return r.left + SB / 2;
      case 'right':  return r.right + SB / 2;
    }
    return null;
  }

  var out = 'viewport ' + window.innerWidth + 'x' + window.innerHeight +
            '   scrollbar ' + SB + 'px\n\n';
  out += pad('ITEM', 18) + pad('REF', 9) + pad('MINE', 9) + 'DELTA\n';

  var worst = 0, missing = [];
  Object.keys(REF).forEach(function (k) {
    var spec = SEL[k];
    var mine = spec ? read(spec[0], spec[1]) : null;
    if (mine === null) { missing.push(k + ' (' + (spec ? spec[0] : 'no selector') + ')'); return; }
    var d = mine - REF[k];
    if (Math.abs(d) > Math.abs(worst)) worst = d;
    out += pad(k, 18) + pad(REF[k].toFixed(1), 9) + pad(mine.toFixed(1), 9) +
           (d >= 0 ? '+' : '') + d.toFixed(1) + '\n';
  });

  out += '\nworst delta: ' + worst.toFixed(1) + 'px  -> ' +
         (Math.abs(worst) <= 5 ? 'MATCH' : 'keep going') + '\n';
  if (missing.length) out += 'not found: ' + missing.join(', ') + '\n';

  // overflow check — catches responsive breakage the eye misses
  var cw = document.documentElement.clientWidth;
  out += 'scrollWidth ' + document.documentElement.scrollWidth + ' vs clientWidth ' + cw +
         (document.documentElement.scrollWidth > cw + 1 ? '  <- HORIZONTAL OVERFLOW' : '  (no overflow)') + '\n';

  var broken = [].slice.call(document.images)
    .filter(function (i) { return !i.complete || i.naturalWidth === 0; })
    .map(function (i) { return i.src.split('/').pop(); });
  out += 'images: ' + document.images.length + ', broken: ' + (broken.length ? broken.join(', ') : 'none') + '\n';

  function pad(s, n) { s = String(s); while (s.length < n) s += ' '; return s; }

  console.log(out);
  return out;
})();
