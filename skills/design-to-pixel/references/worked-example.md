# Worked example — an education theme rebuilt from a promo screenshot

Real numbers from a real job. Useful when you want to see how the phases connect
before running them yourself.

**The input:** one 474×711 JPEG promo image showing a desktop screenshot of a
homepage next to a narrow mobile column. That's it — no Figma, no CSS, no live URL.

---

## Phase 1 — coordinate system

The mobile column started around x=380, so the desktop mockup was **0–380px wide**.

Scanning the nav row for the first and last non-background pixel gave content from
**x=44 to x=337** — left margin 44, right margin 43. Equal margins, so a centred
container occupying **77%** of the page width.

77% is the giveaway. A 1230px container ÷ 0.77 ≈ 1600. So the screenshot was taken
at a **1600px viewport with a 1230px container** — and everything scales by
1600 ÷ 380 = **4.21**.

Getting this right first meant every later number landed. Guessing the viewport
would have produced deltas everywhere that no amount of CSS fiddling could fix.

---

## Phase 2 — the spec

Scanning one column down the left edge gave the section bands:

| Band | Image px | Build px @1600 |
|---|---|---|
| Top bar | y 7–21 | 59 tall |
| Nav | y 22–43 | 88 tall |
| Hero | y 44–229 | 783 tall |
| Cards overlap hero by | 30 | 126 |

Text rows inside the hero gave the type:

| | Image px | Build px |
|---|---|---|
| H1 line 1 | y 94–106 | top 366 |
| H1 line 2 | y 112–127 | top 442 |
| line-height | 19 | **76** |
| H1 line 1 width | 142 | **598** |

**Font size came from the width, not the height.** Rendering "Start Your Beautiful"
in Rubik 700 at 56px measured 542px wide against the reference's 598px, so:

```
56 × 598 ÷ 542 = 61.8  ->  62px
```

Cap-height suggested ~53px. The width-derived 62px was right; matching width is
what makes a heading *read* the same.

Colours by median sample: teal `#127064`, orange `#f8a523`, card circles `#0e7168`.
The About heading sampled a darkest-pixel average of `rgb(0,0,3)` — proof it was
near-black, not the navy `#15223c` used elsewhere. A navy can't produce pixels that
dark.

---

## Phase 3–4 — build, then measure the build

Final table for the hero:

```
ITEM              REF    MINE  DELTA
topbar h         58.9      58   -0.9
nav h            88.4      90   +1.6
hero h            783     784   +1.0
h1 line1 w      597.9   595.8   -2.1
h1 bottom       505.3   504.9   -0.4
buttons top     631.6   630.8   -0.8
white btn w     151.6   151.9   +0.3
card top        808.4     806   -2.4
```

Note `h1 top` showed −13 while `h1 bottom` showed −0.4. That's not an error — it's
half-leading plus the ascent gap above the cap height. The bottom edge and the width
both matching is what proves the heading is placed correctly.

---

## Phase 5 — the side-by-side earned its keep

The numbers all looked good, but stacking the images revealed something nobody had
measured: **each shape in the image cluster had exactly one square corner** — the
tall image bottom-right, the second image top-left, the badge top-left. An
interlocking motif, completely invisible in a table of heights and widths.

---

## Where the traps actually bit

**An upscaled copy of the reference.** A 4096px "enhanced" version looked far
easier to read, and its vertical positions were ~30px out from the original. Two
measurements disagreed for a while before the original settled it. Measure the
original; use the upscale only to *see* detail, never to measure it.

**Headless Chrome's minimum window width.** Screenshots at 414px looked catastrophically
broken — text clipped, cards overflowing. The CSS was fine. Chrome on Windows won't
go below ~500px, so it laid out at 500 and cropped to 414. Measuring the DOM showed
`scrollWidth == clientWidth == 420`, no overflow at all. Nearly "fixed" a bug that
didn't exist.

**A preview pane that never composited.** Animations and scroll handlers appeared
completely dead — `requestAnimationFrame` was never firing. In real headless Chrome
everything ran. Verify behaviour in a real browser before debugging it.

**Confident but wrong feedback.** A review said the square corner was bottom-left.
The pixel map showed top-left, filled from row one:

```
TOP-LEFT        BOTTOM-LEFT
.###########    ..##########
.###########    ...#########
.###########    ....########
```

Showing the map settled it in one exchange. When your measurement contradicts an
instruction, present the evidence — and if the person still wants it their way,
do it and note the discrepancy rather than arguing.

**Photo content masquerading as background.** One photo had a bright window in the
bottom-right corner that read as page background, so the edge-finder reported a
square corner. Zooming in showed the photo simply faded out there. Any surprising
measurement deserves a look before it becomes a change.

---

## Content notes from the same job

The reference demo shipped with a stats band reading "500 Courses / 1900 Students /
750 Lecturers / 30 Awards". Inventing equivalents for a real school would have put
false claims on a live site, so the band was rebuilt from verifiable facts instead —
the government approval number, the four class stages, the six published core values,
the campus location. Worth saying out loud which numbers are real and which need the
owner to supply them.

The supplied photography also needed work before it could carry a hero: every
high-resolution shot had a phone camera watermark burned into the corner, several
were stored two or three times under different filenames, and the originals were
2.6MB each. All three are common, and all three are worth checking early.
