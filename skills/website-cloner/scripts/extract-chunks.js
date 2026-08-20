#!/usr/bin/env node
/*
 * extract-chunks.js <index.html>  — parse a webpack (CRA) chunk hash-map from the HTML
 * and print the full list of JS + non-empty CSS chunk paths (one /static/... per line).
 *
 * The webpack runtime embeds two objects mapping chunk-id -> content-hash:
 *   block for CSS (e.g. {0:"591db2b6",1:"31d6cfe0",...})
 *   block for JS  (e.g. {0:"2f4feeff",1:"2bb29432",...})
 * "31d6cfe0" is the hash of an empty file -> those CSS chunks don't exist, skip them.
 *
 * Usage:  node extract-chunks.js SITE-live/index.html > _chunks.txt
 */
const fs = require("fs");
const file = process.argv[2];
if (!file) { console.error("usage: extract-chunks.js <index.html>"); process.exit(1); }
const html = fs.readFileSync(file, "utf8");

const EMPTY = "31d6cfe0";
// Find every {0:"hex",1:"hex",...} block (>=2 entries, hex hashes)
const blocks = [...html.matchAll(/\{(0:"[0-9a-f]{6,8}"(?:,\d+:"[0-9a-f]{6,8}")+)\}/g)];
if (blocks.length < 1) {
  console.error("No webpack chunk map found. This may not be a CRA/webpack build — see references/spa-builds.md");
  process.exit(2);
}
function parse(s) {
  const o = {};
  s.split(",").forEach(p => { const m = p.match(/(\d+):"([0-9a-f]+)"/); if (m) o[m[1]] = m[2]; });
  return o;
}

// Heuristic: the block containing more EMPTY hashes is the CSS map (many routes have no CSS);
// the other is JS. If only one block, treat it as JS.
let cssMap = {}, jsMap = {};
if (blocks.length >= 2) {
  const a = parse(blocks[0][1]), b = parse(blocks[1][1]);
  const emptyCount = m => Object.values(m).filter(v => v === EMPTY).length;
  if (emptyCount(a) >= emptyCount(b)) { cssMap = a; jsMap = b; } else { cssMap = b; jsMap = a; }
} else {
  jsMap = parse(blocks[0][1]);
}

const out = [];
for (const [id, h] of Object.entries(jsMap))  out.push(`/static/js/${id}.${h}.chunk.js`);
for (const [id, h] of Object.entries(cssMap)) if (h !== EMPTY) out.push(`/static/css/${id}.${h}.chunk.css`);

console.error(`JS chunks: ${Object.keys(jsMap).length} | non-empty CSS chunks: ${Object.values(cssMap).filter(v => v !== EMPTY).length}`);
console.log(out.join("\n"));
