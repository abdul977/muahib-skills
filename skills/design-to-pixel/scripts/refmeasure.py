#!/usr/bin/env python3
"""
refmeasure.py - measure a reference design image so you can build to numbers.

Every subcommand prints raw measurements in image pixels, and (when you pass
--scale or --page-width/--target) the same numbers converted to build pixels.

    scale     work out the image->build scale factor
    bands     horizontal section boundaries (scan down one column)
    extents   left/right/width of content within a row range
    textrows  text line positions and line-height within a region
    colors    median colour of a region (median, not mode/mean - see SKILL.md)
    corners   ASCII pixel map of a box's four corners (square vs rounded)

Requires Pillow.  Install with:  python -m pip install pillow
"""

import argparse
import statistics as st
import sys

try:
    from PIL import Image
except ImportError:
    sys.exit("Pillow is required:  python -m pip install pillow")


# ---------------------------------------------------------------- helpers

def load(path):
    return Image.open(path).convert("RGB")


def is_bg(p, thr=234):
    """Near-white page background."""
    return p[0] > thr and p[1] > thr and p[2] > thr


def lum(p):
    return 0.299 * p[0] + 0.587 * p[1] + 0.114 * p[2]


def classify(p):
    """Coarse bucket, good enough to spot section boundaries."""
    if is_bg(p, 238):
        return "WHITE"
    if p[0] > 200 and 120 < p[1] < 205 and p[2] < 95:
        return "ORANGE"
    if p[1] > 85 and p[0] < 90 and 65 < p[2] < 160 and p[1] > p[0] + 20:
        return "TEAL"
    if sum(p) < 360:
        return "DARK"
    return "mid"


def scale_of(args):
    if args.scale:
        return args.scale
    if args.page_width and args.target:
        return args.target / args.page_width
    return None


def show(v, s):
    return "" if s is None else "  ->%8.1f" % (v * s)


# ---------------------------------------------------------------- commands

def cmd_scale(a):
    im = load(a.image)
    print("image size        : %dx%d" % im.size)
    if a.page_width and a.target:
        s = a.target / a.page_width
        print("mockup page width : %d px" % a.page_width)
        print("target viewport   : %d px" % a.target)
        print("SCALE FACTOR      : %.4f   (multiply every image px by this)" % s)
    else:
        print("\nPass --page-width (the desktop mockup's width in the image) and")
        print("--target (the viewport you will build at) to get the scale factor.")
        print("\nTo find the mockup width: look for the vertical gutter where the")
        print("desktop screenshot ends and any mobile column begins.")


def cmd_bands(a):
    im = load(a.image)
    W, H = im.size
    s = scale_of(a)
    x = a.x if a.x is not None else max(2, int(W * 0.02))
    y1 = a.y1 if a.y1 is not None else H
    print("scanning column x=%d  from y=%d to y=%d" % (x, a.y0, y1))
    print("%-7s %-7s %-9s %s" % ("y", "class", "hex", "build-y" if s else ""))
    prev = None
    start = None
    for y in range(a.y0, y1):
        c = classify(im.getpixel((x, y)))
        if c != prev:
            if prev is not None and start is not None:
                h = y - start
                print("        (band height %d px%s)" % (h, show(h, s)))
            p = im.getpixel((x, y))
            print("%-7d %-7s #%02x%02x%02x%s" % (y, c, p[0], p[1], p[2], show(y - a.y0, s)))
            prev, start = c, y
    if start is not None:
        h = y1 - start
        print("        (band height %d px%s)" % (h, show(h, s)))


def cmd_extents(a):
    im = load(a.image)
    W, _ = im.size
    s = scale_of(a)
    x1 = a.x1 if a.x1 is not None else W
    lo = hi = None
    for x in range(a.x0, x1):
        col = [im.getpixel((x, y)) for y in range(a.y0, a.y1)]
        if any(not is_bg(p, a.thr) for p in col):
            if lo is None:
                lo = x
            hi = x
    if lo is None:
        print("no content found in y=%d..%d" % (a.y0, a.y1))
        return
    width = hi - lo
    print("rows y=%d..%d" % (a.y0, a.y1))
    print("  left  %d%s" % (lo, show(lo, s)))
    print("  right %d%s" % (hi, show(hi, s)))
    print("  width %d%s" % (width, show(width, s)))
    print("  margins: left %d / right %d  -> %s" % (
        lo - a.x0, x1 - hi,
        "centred (container)" if abs((lo - a.x0) - (x1 - hi)) <= 3 else "NOT centred"))
    if x1 - a.x0:
        print("  container ratio %.3f of page width" % (width / float(x1 - a.x0)))


def cmd_textrows(a):
    """Group rows that contain ink into text lines."""
    im = load(a.image)
    s = scale_of(a)
    groups, cur = [], None
    for y in range(a.y0, a.y1):
        n = 0
        for x in range(a.x0, a.x1):
            p = im.getpixel((x, y))
            v = lum(p)
            ink = (v > a.bright) if a.light_text else (v < a.dark)
            if ink:
                n += 1
        if n >= a.min_px:
            cur = [y, y] if cur is None else [cur[0], y]
        else:
            if cur:
                groups.append(tuple(cur))
                cur = None
    if cur:
        groups.append(tuple(cur))
    groups = [g for g in groups if g[1] - g[0] >= a.min_h]
    print("text lines in x=%d..%d, y=%d..%d  (%s text)"
          % (a.x0, a.x1, a.y0, a.y1, "light" if a.light_text else "dark"))
    prev_top = None
    for (t, b) in groups:
        gap = "" if prev_top is None else "  line-height %d%s" % (t - prev_top, show(t - prev_top, s))
        print("  y %4d..%4d  h=%3d%s%s" % (t, b, b - t + 1, show(t, s), gap))
        prev_top = t
    if len(groups) > 1:
        steps = [groups[i + 1][0] - groups[i][0] for i in range(len(groups) - 1)]
        print("  mean line-height %.1f%s" % (st.mean(steps), show(st.mean(steps), s)))


def cmd_colors(a):
    im = load(a.image)
    x0, y0, x1, y1 = a.box
    px = [im.getpixel((x, y)) for x in range(x0, x1) for y in range(y0, y1)]
    if not px:
        print("empty box")
        return
    med = tuple(int(st.median([p[i] for p in px])) for i in range(3))
    mean = tuple(int(st.mean([p[i] for p in px])) for i in range(3))
    print("box %s   %d px sampled" % (a.box, len(px)))
    print("  MEDIAN  #%02x%02x%02x   rgb%s   <- use this" % (med + (med,)))
    print("  mean    #%02x%02x%02x   rgb%s   (skewed by antialiasing)" % (mean + (mean,)))
    dark = sorted(px, key=sum)[: max(1, len(px) // 20)]
    d = tuple(int(st.mean([p[i] for p in dark])) for i in range(3))
    print("  darkest 5%%  rgb%s  (upper bound on a small-text colour)" % (d,))
    # A warm/cool reading only means something on a near-neutral sample. On a
    # saturated brand colour R-B is just the hue, so reporting a "cast" there
    # would be noise dressed up as a finding.
    sat = (max(med) - min(med)) / float(max(max(med), 1))
    if sat < 0.22:
        warm = med[0] - med[2]
        print("  R-B %+d  -> %s" % (warm, "warm/yellow cast" if warm > 12
                                    else ("cool/blue cast" if warm < -12 else "neutral")))
    else:
        print("  saturation %.2f -> a brand/accent colour, not a white-balance sample" % sat)


def cmd_corners(a):
    im = load(a.image)
    x0, y0, x1, y1 = a.box
    n = a.size
    s = scale_of(a)
    print("box x=%d..%d y=%d..%d   ('#' = shape, '.' = background)" % (x0, x1, y0, y1))
    spots = [
        ("TOP-LEFT", range(x0, x0 + n), range(y0, y0 + n)),
        ("TOP-RIGHT", range(x1 - n + 1, x1 + 1), range(y0, y0 + n)),
        ("BOTTOM-LEFT", range(x0, x0 + n), range(y1 - n + 1, y1 + 1)),
        ("BOTTOM-RIGHT", range(x1 - n + 1, x1 + 1), range(y1 - n + 1, y1 + 1)),
    ]
    for name, xs, ys in spots:
        rows = ["".join("." if is_bg(im.getpixel((x, y)), a.thr) else "#" for x in xs)
                for y in ys]
        right_side = "RIGHT" in name
        # Inset = how far the shape is pulled back from this corner on each row.
        # A square corner starts flush and stays flush; a rounded one starts far
        # inset and marches outward. Allow a couple of px of slop because the box
        # you pass is rarely exactly on the shape's edge.
        def inset(r):
            s = r[::-1] if right_side else r
            n = 0
            for ch in s:
                if ch == "#":
                    break
                n += 1
            return n if "#" in s else len(s)
        # Only rows that actually contain the shape tell us anything; past the
        # shape's edge a row is all background, which is not "inset".
        live = [(i, inset(r)) for i, r in enumerate(rows) if "#" in r]
        bottom = "BOTTOM" in name
        if not live:
            print("\n  %-13s (no shape in this corner - check the box)" % name)
            for r in rows:
                print("    " + r)
            continue
        if all("." not in r for r in rows):
            # Nothing reads as background here. Usually the shape sits on a photo
            # or a coloured band rather than the page background, so this test
            # cannot see its edge. Crop tighter or judge this corner by eye.
            print("\n  %-13s UNRELIABLE - no background visible; shape is probably"
                  " on a photo/coloured band, not plain page background" % name)
            for r in rows:
                print("    " + r)
            continue
        # The corner-most row is the last one for a bottom corner, the first for a top.
        ci, cin = live[-1] if bottom else live[0]
        square = cin <= 2
        radius = ""
        if not square:
            order = list(reversed(live)) if bottom else live
            settled = next((n for n, (_, v) in enumerate(order) if v <= 1), len(order))
            radius = "  ~%d px radius%s" % (settled, show(settled, s))
        print("\n  %-13s %s%s" % (name, "SQUARE" if square else "rounded", radius))
        for r in rows:
            print("    " + r)
    print("\n  A corner that is filled from the first row is square.")
    print("  A staircase is rounded; radius ~= rows until the edge reaches full width%s."
          % ("" if s is None else "  (x %.3f for build px)" % s))


# ---------------------------------------------------------------- cli

def main():
    p = argparse.ArgumentParser(description=__doc__,
                                formatter_class=argparse.RawDescriptionHelpFormatter)
    sub = p.add_subparsers(dest="cmd", required=True)

    def common(q):
        q.add_argument("image")
        q.add_argument("--scale", type=float, help="image px -> build px multiplier")
        q.add_argument("--page-width", type=float, help="desktop mockup width in the image")
        q.add_argument("--target", type=float, help="viewport you will build at")

    q = sub.add_parser("scale"); common(q); q.set_defaults(f=cmd_scale)

    q = sub.add_parser("bands"); common(q)
    q.add_argument("--x", type=int, help="column to scan (default: near left edge)")
    q.add_argument("--y0", type=int, default=0)
    q.add_argument("--y1", type=int)
    q.set_defaults(f=cmd_bands)

    q = sub.add_parser("extents"); common(q)
    q.add_argument("--y0", type=int, required=True)
    q.add_argument("--y1", type=int, required=True)
    q.add_argument("--x0", type=int, default=0)
    q.add_argument("--x1", type=int)
    q.add_argument("--thr", type=int, default=234)
    q.set_defaults(f=cmd_extents)

    q = sub.add_parser("textrows"); common(q)
    q.add_argument("--x0", type=int, required=True)
    q.add_argument("--x1", type=int, required=True)
    q.add_argument("--y0", type=int, required=True)
    q.add_argument("--y1", type=int, required=True)
    q.add_argument("--light-text", action="store_true", help="white text on a dark bg")
    q.add_argument("--dark", type=float, default=200, help="ink threshold for dark text")
    q.add_argument("--bright", type=float, default=170, help="ink threshold for light text")
    q.add_argument("--min-px", type=int, default=2)
    q.add_argument("--min-h", type=int, default=1)
    q.set_defaults(f=cmd_textrows)

    q = sub.add_parser("colors"); common(q)
    q.add_argument("--box", type=lambda s: [int(v) for v in s.split(",")], required=True,
                   metavar="x0,y0,x1,y1")
    q.set_defaults(f=cmd_colors)

    q = sub.add_parser("corners"); common(q)
    q.add_argument("--box", type=lambda s: [int(v) for v in s.split(",")], required=True,
                   metavar="x0,y0,x1,y1")
    q.add_argument("--size", type=int, default=13, help="pixels per corner map")
    q.add_argument("--thr", type=int, default=234)
    q.set_defaults(f=cmd_corners)

    a = p.parse_args()
    a.f(a)


if __name__ == "__main__":
    main()
