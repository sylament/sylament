#!/bin/sh
# Turns a generated Sylli image into a page-ready one. Usage: prepare-pose.sh <generated.png> <out.png>
# 1. Shifts the dungarees' purple to Plum: only pixels in the generator's magenta-purple hue range are turned, so the fur, the wood and the pencil's eraser keep their colour.
# 2. Finds her among the ink (everything that is not white). The generator draws a black line round its own white border, about as thick as her outline
#    but never filled, and it can run straight through a prop that sticks out (the nail). So thickness decides, not position:
#    her body is what survives an opening wide enough to erase that line; ink beside the body is hers when it touches it (the tips of her fur),
#    and thinner ink a little further out is hers too (her whiskers, which are thinner than the line). The line, and its leftovers in closed gaps, are not.
# 3. Paints the rest of the ink white and gives her our own white sticker rim, the same width everywhere; outside it the picture is transparent.
# 4. Trims to her, leaving a small margin.
# ImageMagick 7 only. Sizes are for a 2048 px image and scale with the input's width. Rerunning it on the same input gives the same pixels.
set -eu
IN="$1"; OUT="$2"
T="$(mktemp -d "${TMPDIR:-/tmp}/sylli-pixels.XXXXXX")"
trap 'rm -rf "$T"' EXIT
W="$(magick identify -format %w "$IN")"
px() { awk -v w="$W" -v n="$1" 'BEGIN { printf "%.1f", n * w / 2048 }'; }

# --- Plum: hue 0.83-0.97 of the circle, saturation above 0.22, lightness 0.12-0.80
magick "$IN" -colorspace HSL -separate +channel "$T/c-%d.png"
magick "$T/c-0.png" -threshold 83% "$T/h-lo.png"
magick "$T/c-0.png" -threshold 97% -negate "$T/h-hi.png"
magick "$T/c-1.png" -threshold 22% "$T/s.png"
magick "$T/c-2.png" -threshold 12% "$T/l-lo.png"
magick "$T/c-2.png" -threshold 80% -negate "$T/l-hi.png"
magick "$T/h-lo.png" "$T/h-hi.png" -compose Multiply -composite "$T/s.png" -composite "$T/l-lo.png" -composite "$T/l-hi.png" -composite -blur 0x0.6 "$T/purple.png"
# 100 keeps a hue; 81.7 turns it by -33 degrees, from the generator's #9f3f81 towards Plum 600 #8e42a5
magick "$IN" -modulate 100,100,81.7 "$T/turned.png"
magick "$IN" "$T/turned.png" "$T/purple.png" -compose Over -composite "$T/plum.png"

# --- her shape (in a 2048 px image the generator's line is 10 to 12 px thick and 17 to 23 px off her outline; her whiskers are 5 to 8 px)
# a piece of her is large: a head on the expressions sheet covers far more than this, the generator's leftovers far less
BIG="$(awk -v w="$W" 'BEGIN { printf "%d", 20000 * w * w / 2048 / 2048 }')"
magick "$IN" -colorspace Gray -threshold 92% -negate "$T/ink.png"
magick "$T/ink.png" -morphology Open "Disk:$(px 6.5)" -define connected-components:area-threshold="$BIG" -define connected-components:mean-color=true -connected-components 8 \
  -threshold 50% "$T/body.png"
# fill her holes (eye whites, teeth, glass): whatever the corners cannot reach belongs to her
magick "$T/body.png" -fill gray50 -draw "color 0,0 floodfill" -fill white +opaque gray50 -fill black -opaque gray50 "$T/solid.png"
# ink within 4 px of her body, and ink thinner than 8 px within 16 px of it
magick "$T/solid.png" -morphology Dilate "Disk:$(px 4)" "$T/near.png"
magick "$T/solid.png" -morphology Dilate:2 "Disk:$(px 8)" "$T/far.png"
magick "$T/ink.png" \( +clone -morphology Open "Disk:$(px 4)" -negate \) -compose Multiply -composite "$T/far.png" -composite "$T/thin.png"
magick "$T/ink.png" "$T/near.png" -compose Multiply -composite "$T/thin.png" -compose Lighten -composite "$T/rest.png"
# of that, the one large piece is her; a loose piece is hers only when it is not thin (her irises are not, the line's leftovers in closed gaps are)
magick "$T/rest.png" -define connected-components:area-threshold="$BIG" -define connected-components:mean-color=true -connected-components 8 -threshold 50% "$T/large.png"
magick "$T/rest.png" \( "$T/large.png" -negate \) -compose Multiply -composite "$T/loose.png"
magick "$T/loose.png" -morphology Open "Disk:$(px 5)" -morphology Dilate "Disk:$(px 9)" "$T/loose.png" -compose Multiply -composite \
  "$T/large.png" -compose Lighten -composite "$T/her.png"
magick "$T/her.png" "$T/solid.png" -compose Lighten -composite "$T/shape.png"

# --- the rim, the cut and the trim
magick "$T/shape.png" -morphology Dilate:4 "Disk:$(px 6.5)" -blur "0x$(px 0.9)" "$T/alpha.png"
# everything of the ink that is not hers is painted white: the line, and the specks
magick "$T/ink.png" \( "$T/her.png" -negate \) -compose Multiply -composite -morphology Dilate "Disk:$(px 3)" "$T/drop.png"
magick "$T/plum.png" "$T/drop.png" -compose Lighten -composite "$T/alpha.png" -alpha off -compose CopyOpacity -composite \
  -compose Over -trim +repage -bordercolor none -border "$(px 12 | cut -d. -f1)" -strip PNG32:"$OUT"
