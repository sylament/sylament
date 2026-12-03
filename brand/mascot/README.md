# Sylli

Sylament's mascot: a beaver who builds. She is a she, and her name is said "silly".

## Files

| File | What it is |
| --- | --- |
| `sylli-coming-soon.png` | Page-ready: she nails up a sign that reads "Coming soon". Transparent ground, white rim. |
| `sylli-head.png` | Page-ready: her head and shoulders, grinning. Transparent ground, white rim. |
| `generated/master.png` | Her reference: three-quarter and side view in her work outfit. Every new pose is generated from it. |
| `generated/bare.png` | The same two views without clothes or props: the base for another outfit. |
| `generated/front-back.png` | Her front and her back. |
| `generated/expressions.png` | Six faces: grinning, concentrating, surprised, winking, proud, thinking. |
| `generated/coming-soon.png` | The coming-soon pose as the model drew it, before `prepare-pose.sh`. |
| `prepare-pose.sh` | Turns a generated image into a page-ready one. |
| `v1.png` | The first generation, kept for fun. It is not her. |

## Using her

- She belongs on the website (the coming-soon page, error pages, empty states), on the repository's README banner and social preview, and on talks and stickers.
- The banner and the social preview (`brand/png/sylament-banner-light.png`, `brand/png/sylament-banner-dark.png`, `brand/png/sylament-social-preview.png`) show the master's left figure from the belt up. It is the one place she is cut, and only because the card's edge and the picture's edge hide the cut.
- She never appears on a docs page, never inside the panel, which is the users' own application, and never in place of the logo, the favicon or the avatar.
- Keep her whole: never recolour, stretch or redraw her, never crop through her face, and keep her white rim, which is what holds her on a dark ground.
- Her head reads down to 64 px. The coming-soon sign needs about 300 px of width for its words to read.
- The sign's words are part of `sylli-coming-soon.png`, so give that image an alt text that says them: "Sylli the beaver nailing up a wooden sign that reads Coming soon".

## Her look

`generated/master.png` fixes it: orange-brown fur with a cream muzzle and belly, a tuft on her crown, small eyelashes, two front teeth, a flat scaled tail, safety goggles pushed up on her forehead, a pencil behind her ear, Plum dungarees and a tool belt with a pouch and a folding ruler.

She never wears a hard hat or a hi-vis vest, and nothing on her is lime or orange: other projects' mascots own those.

## A new pose

1. Use the model that drew her, GPT Image 2.5 sunburst, at 2K. Another model draws another beaver, so compare its first result with the master before going on.
2. Attach the sheet that fits: `master.png` for her work outfit, `bare.png` with a description of the clothes for another outfit, `front-back.png` or `expressions.png` when the view or the face needs it.
3. Describe the pose between the two fixed parts of this prompt:

    ```text
    Use the attached character sheet as the exact reference for this character and this drawing style: the same face, proportions, colours, outfit and outline, with the pencil behind her ear as on the sheet. Draw her once, <the view, what she is doing, her expression>.

    Plain white background, a plain white border around the whole drawing with a clear margin on every side, flat colour fills, no gradients, no texture, no ground shadow. No text, letters, numbers or logo anywhere.
    ```

4. Check the result against the master: the same face, eyelashes, tuft and outfit, a thumb and three fingers on each hand, two front teeth, no hard hat, no stray lettering. Check any words letter by letter.
5. Save it as `generated/<pose>.png` and make the page-ready image, from the repository root:

    ```sh
    sh brand/mascot/prepare-pose.sh brand/mascot/generated/<pose>.png brand/mascot/sylli-<pose>.png
    ```

    It needs ImageMagick 7. The model draws her dungarees magenta and a thin black line round its own white border; the script turns the dungarees to Plum, removes that line, gives her an even white rim and makes the ground transparent. It was tuned on the images here, so look at each new result on a light and on a dark ground.
