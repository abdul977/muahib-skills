#!/usr/bin/env python3
"""
compare_sheet.py - stack the reference above your build, at matched width.

Numbers only catch what you thought to measure. A side-by-side catches the rest:
a corner motif you didn't know was there, a row that isn't centred, a crop that
lost the top of someone's head.

    python compare_sheet.py ref.jpg build.png out.png \
        --ref-crop 0,7,380,260 \
        --labels "REFERENCE" "MY BUILD"

--ref-crop is the region of the reference holding the section you built
(x0,y0,x1,y1 in reference pixels). Omit it to use the whole image.

The reference crop is scaled to the build's width so the two line up, which is
what makes differences pop out instead of hiding behind a scale mismatch.

Requires Pillow.
"""

import argparse
import sys

try:
    from PIL import Image, ImageDraw, ImageFont
except ImportError:
    sys.exit("Pillow is required:  python -m pip install pillow")

BAR = 42


def font(size):
    for path in (r"C:\Windows\Fonts\arialbd.ttf",
                 "/System/Library/Fonts/Supplemental/Arial Bold.ttf",
                 "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf"):
        try:
            return ImageFont.truetype(path, size)
        except Exception:
            pass
    return ImageFont.load_default()


def main():
    p = argparse.ArgumentParser(description=__doc__,
                                formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("reference")
    p.add_argument("build")
    p.add_argument("out")
    p.add_argument("--ref-crop", type=lambda s: [int(v) for v in s.split(",")],
                   metavar="x0,y0,x1,y1")
    p.add_argument("--build-crop", type=lambda s: [int(v) for v in s.split(",")],
                   metavar="x0,y0,x1,y1")
    p.add_argument("--labels", nargs=2, default=["REFERENCE", "MY BUILD"])
    p.add_argument("--side-by-side", action="store_true",
                   help="place them left/right instead of stacked")
    a = p.parse_args()

    ref = Image.open(a.reference).convert("RGB")
    bld = Image.open(a.build).convert("RGB")
    if a.ref_crop:
        ref = ref.crop(tuple(a.ref_crop))
    if a.build_crop:
        bld = bld.crop(tuple(a.build_crop))

    # match the reference to the build's width so the two are directly comparable
    w = bld.size[0]
    ref = ref.resize((w, max(1, int(ref.size[1] * w / ref.size[0]))), Image.LANCZOS)

    if a.side_by_side:
        h = max(ref.size[1], bld.size[1])
        out = Image.new("RGB", (w * 2 + 12, h + BAR), "#11161c")
        d = ImageDraw.Draw(out)
        d.text((12, 12), a.labels[0], fill="#93a1ad", font=font(19))
        d.text((w + 24, 12), a.labels[1], fill="#f8a523", font=font(19))
        out.paste(ref, (0, BAR))
        out.paste(bld, (w + 12, BAR))
    else:
        out = Image.new("RGB", (w, ref.size[1] + bld.size[1] + BAR * 2 + 10), "#11161c")
        d = ImageDraw.Draw(out)
        d.rectangle([0, 0, w, BAR], fill="#15223c")
        d.text((14, 12), a.labels[0], fill="white", font=font(19))
        out.paste(ref, (0, BAR))
        y = BAR + ref.size[1] + 10
        d.rectangle([0, y, w, y + BAR], fill="#127064")
        d.text((14, y + 12), a.labels[1], fill="white", font=font(19))
        out.paste(bld, (0, y + BAR))

    out.save(a.out)
    print("wrote %s  %dx%d" % (a.out, out.size[0], out.size[1]))
    print("reference scaled to %dpx wide to match the build" % w)


if __name__ == "__main__":
    main()
