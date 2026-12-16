# The brand

Why the logo, the colors, the typefaces, the website's look and the mascot are what they are, and what was tried and turned down. A later design, such as the landing page, a new pose or a redraw, can then start from the reasons instead of reopening them.
The files are in `brand/`: the logo in `svg/`, `png/` and `favicon/`, and Sylli in `mascot/`, whose `README.md` holds the rules for using her and the recipe for a new pose.
How the website takes the brand is in [website.md](website.md#why-the-look-is-tokens-variables-and-a-few-rules); why the panel's default primary color is Plum is in the trail ([color.md](../progress/support/color.md#plum-is-a-palette-of-sylaments-own-listed-beside-filaments-26)).

## What the brand has to say

Sylament credits Filament in words ("Inspired by Filament's API") and borrows nothing visual from it, because the project needs an identity of its own, not a copy.
It belongs to Symfony without borrowing Symfony's marks.
Symfony's trademark policy needs written permission for any use of its logo and treats a mark containing "Symfony", "Symf" or "SF" as similar, while descriptive text such as "for Symfony" is allowed for open-source software that implies no endorsement.
No Sylament mark resembles Symfony's white script "sf" in a black circle; they were compared side by side at 128, 32 and 16 px.

The personality is precise, structured, native and productive, and it shows differently per surface.
The website and the mascot are cartoon: bright and playful, still solid.
The panel stays neutral, because it is the users' own application.
The logo stays as drawn: there is no designer, so the drawn files are the final logo and nobody polishes them later.

## Why the logo is drawn this way

The wordmark is "Sylament" with a capital S, because a lowercase "sylament" echoes Symfony's lowercase "symfony".
It is set in Quicksand Bold (OFL 1.1), whose rounded stroke endings stay friendly down to a favicon.
The y's vertical stem continues down into a tail that runs back under the S as an underline with a round end.
The tail leaves the stem at the stem's width (120 font units) and thins through its curve to 110, the thickness of Quicksand's own hook, and it takes the letters' color, since an accent color on it was tried and dropped.
The symbol is "Sy" with the same tail.
The icon is the white symbol on a Plum rounded square whose corner is 22.5% of the side (116 of 512), the app-icon proportion; the corner belongs to the icon only.
The avatar is the same square without a corner, because GitHub, Slack and X round avatars themselves.
Black in every file is `#18181b`, the panel's near-black text, never `#000`, and every file names its color.

The code SVGs (`brand/svg/*-currentcolor.svg`) use top-down coordinates and `fill="currentColor"`, with one path per letter: `.sy-logo-s`, `.sy-logo-y`, `.sy-logo-tail`, and a `.sy-logo-lament` group of `.sy-logo-l`, `-a`, `-m`, `-e`, `-n` and `-t`.
The tail is drawn under the y, whose stem ends just below the baseline, so one color shows no seam and two colors meet there.
Each code file has a center line with `pathLength="1"` (`#sy-wordmark-tail-line`, `#sy-symbol-tail-line`, distinct so both can be inlined on one page): stroke it in a mask and run `stroke-dashoffset` from 1 to 0 to draw the tail in, on the path itself, since `pathLength` does not reach through a `<use>`.
The static color SVGs merge the y and its tail into one outline, because two touching shapes of one color show an anti-aliasing seam at large sizes.

A redraw has to match Quicksand Bold's geometry.
The em is 1000 units and the stems are 120.
The y's right stem is vertical from x 402.5 to 522 down to y 49, then hooks left to y -200.
Horizontal strokes are 100 to 116: the y's hook and the e and a bowls 110, the S curves 115, the e and t crossbars 100 to 102.

The logo's clear space is half the wordmark's height on every side, measured from the ink.
The symbol's clear space is half its height, and the icon's is a quarter of its side.
The Plum wordmark goes only on white or on Plum 50 to 100, where it measures 6.05:1 and 5.17:1; on Night plum it is under 3:1.
The wordmark is never narrower than 80 px and the symbol never smaller than 16 px; below 80 px of width the symbol replaces the wordmark.

Turned down:
- a grid-built S, which reads as a Tetris piece, "54" or a menu icon;
- interlocking halves, a generic S;
- hand-drawn "sy" monograms, which read as typed text;
- the l as a text cursor, which splits the word into "Sy|ament";
- a slider knob on the t, which reads as a stray dot;
- a curled tail end, which reads as a bracket;
- the tail's thickness as the clear space, which is 3 to 4 px at header sizes.

## Why Plum

The brand color is Plum, an eleven-step OKLCH scale of Sylament's own (`Color::Plum`), whose 600, `#8e42a5`, is the brand shade.
It had to work as the panel's default primary color, and the panel's filled button keeps white text only when white reaches 4.5:1 on both its 600 background and its 500 hover; otherwise `ButtonComponentColorMap` falls back to a pale 400 with dark text, as it does for Filament's amber.
Plum keeps white on 600 at 6.07:1 in both modes, and its badge (600 text on 50) and its links (600 at 5.83:1, and 300 at 5.47:1 in dark mode) pass as well.
Blue-greens read brighter, so their scales would have to sit darker to carry white text.

Turned down:
- stock Tailwind cyan, teal and sky, on which the button falls back to the pale 400;
- Lagoon, a calm blue-green;
- Azure, beside the panel's info indigo and the most generic SaaS blue;
- Berry, 37° from the danger red that sits next to a Delete button.

## Why these typefaces

Headings are Rubik ExtraBold, body text is Inter, the panel's own font, and code is JetBrains Mono.
Quicksand is the logo's face only and sets no heading.
Luckiest Guy is never page text: it is only the template for lettering painted into Sylli's images.
Syntax colors in code are Expressive Code's default theme, and the site overrides only its frame; a Plum-based palette is not ruled.
Luckiest Guy is under the Apache 2.0 license, and Rubik, Inter, JetBrains Mono and Quicksand under the OFL 1.1.

Turned down:
- Manrope, Sora and Instrument Sans, which have no rounded endings;
- Nunito, Laravel's default welcome-page font for years;
- Comfortaa and Varela Round, too thin for a 16 px favicon;
- M PLUS Rounded 1c, less playful;
- Fredoka, whose letterforms were disliked;
- Baloo 2 and Gabarito for headings, too close to Fredoka's look side by side;
- Rubik for the lettering on Sylli's sign, too plain.

## Why the website looks like a sticker

Three looks were drawn for the coming-soon page, the docs and the landing page's direction, and the one chosen is "Sticker".
Its models were sites whose mascot carries the fun on a calm page: frankenphp.dev (an elephant in many poses, deep purple and lime, heavy display headings), bettercap.org (a plain docs site with one bold black-outlined mascot head) and modestbench.dev (a black-outlined neon sticker logo, pill buttons and cheeky copy).
What they share is thick dark outlines, flat bright fills and a page that lets the art be loud.

- **Accent:** yellow `#fed835` beside Plum, as a fill only and always under ink text.
  Its hue, 95°, sits 25° from FrankenPHP's lime and 27° from Beaver Builder's amber, the closest call of the accents tried, and it was kept after a side-by-side with both.
  Sylli's pencil keeps its own `#f0c11e`, so there are two yellows, because one would mean recoloring her.
- **Cartoon level:** 3 px outlines; hard offset shadows with no blur, 3 to 10 px; her bite marks cut into one card or section edge, as a signature and never a pattern; a yellow block behind a headline's key words; badges as tilted pills.
- **Layout:** asymmetric; on the coming-soon page she stands left and her sign is nailed onto the edge of the text card.
- **Light:** a Plum 100 ground on the coming-soon page and the landing hero, a Plum 100 header band on the docs, ink outlines and ink shadows, and a Plum 600 primary button with white text.
- **Dark, "Night plum":** grays with a Plum cast (ground `#19151b`, header and sidebar `#231d25`, card `#2c242f`, chip `#433746`, hairline `#392e3c`, structural line `#513c58`, at OKLCH hue 318 and chroma 0.012 to 0.055), Plum 300 outlines, Plum 600 shadows, and a Plum 300 shadow under the Plum button.
  There are no white lines: only Sylli keeps her white rim.

Measured contrast of the look: white on Plum 600 6.05:1; ink on yellow 12.7:1; body text (zinc 300) on the dark ground 12.2:1; muted text (zinc 400) on a dark card 5.85:1; the Plum 300 outline on the dark ground 9.0:1.
The Plum 600 shadow reaches only 2.98:1 on the dark ground, so it is decoration and never the only edge of a control.

The focus ring is a 3 px `site-link` ring whose offset equals the part's own outline width: 3 px on the landing buttons, and 2 px on the feature tags, whose outline is 2 px.
A bare link with no outline gets a 2 px ring.
The offset is the outline's width so the ring sits clear of the drawn outline at any part size.
The landing buttons lift on hover as the feature tags do, up and left 1 px with the shadow one step larger, and that is the site's one hover for an outlined part.

Radii follow the panel's scale, `--sy-radius-sm` to `--sy-radius-xl` (4, 6, 8 and 12 px), plus 16 and 24 px for landing-page surfaces and full for badges, and a nested corner's radius is the outer radius minus the padding.
The approved drawings also use 10, 14, 20 and 28 px, so a page built from them maps onto the scale: 10 becomes 8, 14 becomes 12 on a control and 16 on a frame, 20 becomes 16, and 28 becomes 24.
That gives controls 12, framed blocks 16, the hero card 24 and the current sidebar item 8.

Turned down:
- "Calm": Plum only, Quicksand headings, a plain page;
- "Blueprint": aqua `#64ebda`, Bricolage Grotesque, drafting paper with a title block;
- a dark look with white outlines and white shadows, whose chrome at 17:1 was louder than the 12:1 body text, whose shadows lighter than their cards read as a glow, and which lost the Plum;
- dark looks with only the shadows in Plum, with or without a Plum 600 header band;
- a Plum ground in dark mode, because deep purple under a mascot and a bright button is FrankenPHP's hero.

## Why Sylli is a beaver, and generated

The mascot is a female beaver who builds, named Sylli, a spin on "silly": precise, cheerful and playful, and the jokes are about the situation, never her competence.
Her coming-soon outfit is safety goggles pushed up, Plum work dungarees with a tool belt, a carpenter's pencil behind her ear and a hammer, with her tooth marks on the wooden sign.
She never wears a hard hat or a hi-vis vest: Beaver Builder, a WordPress page builder, puts a brown beaver in an orange hard hat on every logo, and fluorescent yellow-green is FrankenPHP's lime.
Her style is that of cartoon mascots that do something: a three-quarter view, a pose with a prop, a real expression (a toothy grin, brows, eye whites), tufted fur edges and whiskers, one shadow tone, hands with fingers and a white sticker rim.
Flat sketches with symmetrical fronts, dot eyes and no pose were turned down.

She is generated by an image model from her reference sheets in `brand/mascot/`, and no SVG drawing of her exists.
A drawing in code was tried first and fell short: two flat line weights where the references have a brush line, a smooth body contour, a stiff upright stance, blocky feet and a plain tail.
Generating every pose from the same sheets keeps her one character: across the sheets and the coming-soon pose her fur measures `#d48029` to `#d98127` and her dungarees' commonest purple `#94407f` to `#9a3b81`, so one hue shift brings them all to Plum.
Ideogram was turned down after it wrote "Sy_ylament" from a prompt that quoted `"sy_"`.

`brand/mascot/` holds only her sources: the reference sheets, the raw generations and `prepare-pose.sh`.
A page-ready image made from them is committed where it is used, such as the coming-soon pose in `apps/website/shell/src/assets/`, because one consumer owns it and a shared folder of finished images collects ones nothing uses.
`prepare-pose.sh` turns a generated image into a page-ready one.
It shifts the dungarees from the model's magenta to Plum.
It removes the thin black line the model draws round its own border and adds an even white rim (26 px at 2K) on a transparent ground, because she carries a white rim only and that line vanishes on a dark ground anyway.
It tells that line from her own outline by thickness, not by position, since the line runs through props such as the nail.
After the script her dungarees measure `#743d94` on the pose and `#793f94` on the head, which is Plum 700's lightness and 6° bluer, not Plum 600.
Her line is `#070709`, darker than the ink `#18181b`; her outer contour is 11 to 13 px and her inner lines 7 px on the 2048 px master.

The sign's words are painted into the image by the model, from lettering set in Luckiest Guy, so another message needs another image, and the page gives the image an alt text that says the words.
The words still read at 300 px of image width, where the sign is about 125 px wide, so the pose image is at least 300 px wide.
It is never shown larger than half its pixel width, because she is pixels and softens on a dense screen.
Text and controls keep 16 px (`space-4`) clear of her rim; only the floor and the sign's card may touch it.
She stands only on `site-ground` or `site-page`, never on a yellow fill (her fur is 2.11:1 against it) or a `plum-600` fill (her dungarees are 1.22:1).

Turned down as her name: Hazel (Helm's hedgehog mascot), Damsel (it means helpless), Ada (crowded in tech), and Sylva, Kora and Bea.

## Why the README banner is a cut

The README banner and the GitHub social preview (`brand/png/sylament-banner-light.png`, `sylament-banner-dark.png` and `sylament-social-preview.png`) are one composition.
Sylli stands left facing the text, then comes the drawn wordmark with the tagline "Admin panels for Symfony, in plain PHP." under it in Rubik ExtraBold, its last line on the yellow block.
The banner is one sticker card on the site's ground (Plum 100, or Night plum in dark) with the outline, the hard shadow and two bites in the top edge, her head rising over that edge; the social preview is the same arrangement on a full ground, with the tagline on three lines.
Her image is the master sheet's left figure cut at the belt, the one place she is cut; generating that pose from the belt up, which the rule against cropping her would ask for, was turned down in favor of the cut.
The banners are 2560 × 800 PNG files, transparent outside the card: lossless WebP would hold the same pixels in about 40% less, but it needed a folder of its own, and lossy WebP blurs her line.
The social preview is 1280 × 640, the size GitHub recommends, opaque and under GitHub's 1 MB limit, since a link card shows it at 600 px or less, so a 2x file buys nothing.
GitHub shows the README column 838 px wide on a 1440 px desktop and 309 px on a 390 px phone, so the banner's drawn parts are larger than the site's (outline 4, shadow 12, corner 32 in a 1280-wide design) and its headline is 52 px (62 in the social preview).
On the phone her head is about 46 px, under the 64 px her README gives for a head; a whole standing figure would leave it at about 33 px.
The banner links to sylament.com, because without a link of its own GitHub opens a README image's file.
