---
description: The palette catalog and the colour maths every contrast policy measures with.
ports:
  - vendor/filament/support/src/Colors/Color.php
owns:
  - packages/support/src/Colors/Color.php
---
# Color (support)

`Sylament\Support\Colors\Color` is pure static, with no dependencies and no state.
The registry that holds palettes is [`color-manager.md`](color-manager.md); the objects that decide which shade an element paints with are [`color-policies.md`](color-policies.md).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [26 palette constants](../../../packages/support/src/Colors/Color.php) | [`Color::Slate` … `Color::Rose`](../../../vendor/filament/support/src/Colors/Color.php) | done | — | — |
| [`Color::Plum`](../../../packages/support/src/Colors/Color.php) | — (Sylament addition) | done | — | [diverges](#plum-is-a-palette-of-sylaments-own-listed-beside-filaments-26) |
| [Five WCAG ratio constants](../../../packages/support/src/Colors/Color.php) | [`WCAG_AA_TEXT` … `WCAG_AAA_LARGE_TEXT`](../../../vendor/filament/support/src/Colors/Color.php) | done | — | — |
| [`convertToOklch()`](../../../packages/support/src/Colors/Color.php) | [`convertToOklch()`](../../../vendor/filament/support/src/Colors/Color.php) | done | — | [diverges](#an-unparseable-colour-throws-instead-of-yielding-black) |
| [`convertToRgb()`](../../../packages/support/src/Colors/Color.php) | [`convertToRgb()`](../../../vendor/filament/support/src/Colors/Color.php) | done | — | [diverges](#an-unparseable-colour-throws-instead-of-yielding-black) |
| [`calculateContrastRatio()`](../../../packages/support/src/Colors/Color.php) | [`calculateContrastRatio()`](../../../vendor/filament/support/src/Colors/Color.php) | done | — | [semantics](#the-contrast-maths-approximates-wcags-formula-rather-than-implementing-it) |
| [`findShade()`](../../../packages/support/src/Colors/Color.php) | [`findShade()`](../../../vendor/filament/support/src/Colors/Color.php) | done | — | — |
| [`generatePalette()`](../../../packages/support/src/Colors/Color.php) | [`generatePalette()`](../../../vendor/filament/support/src/Colors/Color.php) | done | — | — |
| [`isLight()`](../../../packages/support/src/Colors/Color.php) | [`isLight()`](../../../vendor/filament/support/src/Colors/Color.php) | done | — | — |
| [`all()`](../../../packages/support/src/Colors/Color.php) | [`all()`](../../../vendor/filament/support/src/Colors/Color.php) | done | — | [diverges](#plum-is-a-palette-of-sylaments-own-listed-beside-filaments-26) |
| [`convertToHex()`, `hex()`, `rgb()`, `is*ContrastRatioAccessible()`](../../../packages/support/src/Colors/Color.php) | [same names](../../../vendor/filament/support/src/Colors/Color.php) | done | — | [semantics](#five-public-helpers-are-kept-for-migrating-callers-with-no-caller-in-the-port) · [diverges](#an-unparseable-colour-throws-instead-of-yielding-black) |
| `generateV3Palette()` | [`generateV3Palette()`](../../../vendor/filament/support/src/Colors/Color.php) | skipped | — | [diverges](#generatev3palette-is-not-ported) |

## Semantics

### Five public helpers are kept for migrating callers, with no caller in the port

`convertToHex()`, the `hex()` / `rgb()` aliases of `generatePalette()`, and the two `is*ContrastRatioAccessible()` predicates carry over verbatim so a migrating user's call still resolves, but nothing in the port calls them.
Filament's own callers are few: `hex()` / `rgb()` serve userland palette registration, which here a colour string in the `sylament.colors` node covers by going through `generatePalette()` in [`ColorManager::getColors()`](../../../packages/support/src/Colors/ColorManager.php); `convertToHex()` is called only by panels' `UiAvatarsProvider`, which the port does not ship; and the two predicates have no caller in Filament.

### The contrast maths approximates WCAG's formula rather than implementing it

`calculateContrastRatio()` raises each raw channel to the power 2.2 (`($red / 255) ** 2.2`) where [WCAG 2.1](https://www.w3.org/WAI/WCAG21/Understanding/contrast-minimum.html) specifies a piecewise sRGB transform — a linear segment below 0.03928 and a `((c + 0.055) / 1.055) ** 2.4` curve above it — before applying the same 0.2126 / 0.7152 / 0.0722 weights.
This is Filament's implementation carried over unchanged, and the difference is small but real: black on white is 21.000 either way, amber-700 on amber-50 measures 4.855 here against 4.851 by the WCAG formula, red-500 on white 3.851 against 3.808, and zinc-500 on zinc-50 4.593 against 4.625.

The consequence worth stating: a slot resolved right at the 4.5 boundary is resolved against *this* number, so a shade this class calls accessible can be marginally below AA by a strict reading, and vice versa.
Nothing in the port compensates for that: the policies, the regression tests and Filament all measure with the same function, so they agree with each other.
Replacing the formula would move shades in shipped components, which is a visual change rather than a port fix, so it stays.

`convertToRgb()`, which every contrast call runs first, does perform the piecewise transform in the other direction, on the oklch side; the approximation is only in the luminance step.

## Divergences

### Plum is a palette of Sylament's own, listed beside Filament's 26

`Color::Plum` is Sylament's brand colour, written on the same eleven-step grid and in the same `oklch()` notation as the palettes Filament ships, and it is the palette `primary` defaults to ([diverges](color-manager.md#primary-defaults-to-plum-where-filament-uses-amber)).
It is a public constant beside the others, and `all()` lists it as `plum`, between `purple` and `fuchsia`, so an application names it as it names any catalog palette.
Filament's `all()` returns its 26 alone, so a caller that walks the catalog meets one palette more here.

### An unparseable colour throws instead of yielding black

Filament's conversions run `sscanf()` and use the result unchecked: a value that does not match the format yields `null` channels, which coerce to `0`, so `Color::convertToOklch('#zzzzzz')` silently produces black and a mistyped palette registers as a black one.
Sylament routes every scan through `scanRgbChannels()` / `scanOklchChannels()`, which type-check the three channels and otherwise throw an `InvalidArgumentException` naming the offending value.
Every conversion throws, the arms that return a value unread in Filament included: `convertToRgb()` checks an `rgb(` value, a bare `r, g, b` list and a hex one, `convertToHex()` a hex one, and `convertToOklch()` an `oklch(` one, which it returns as written.
So `rgb(teal)`, `rgb(var(--brand))` and a bare name such as `teal` throw where Filament hands them back.
Failing fast beats parity here: the failure Filament produces surfaces as a black component, at render time, in a template that has no idea where the value came from.
Sylament also reads the space-separated `rgb()` and percent-lightness `oklch()` of CSS Color 4, which Filament's `sscanf()` misreads.
A check covers the whole value: `sscanf()` alone accepts a matching prefix, so each scan also compares the characters it consumed with the value's length, and `scanOklchChannels()` anchors with `\z`, which a trailing newline does not satisfy.
A hex value is three or six hex digits and nothing else, and each `oklch()` channel is a number with at most one dot, so `#0d948` and `oklch(. . .)` throw, while the hue may be negative, as CSS allows.
So `#0d9488zz`, `rgb(13,148,136); }` and `1,2,3 junk` throw rather than come back as written, and an alpha (`rgb(13 148 136 / 50%)`, `oklch(0.6 0.1 185 / 50%)`) throws instead of being dropped, since no conversion carries one.

### `generateV3Palette()` is not ported

Filament ships a second generator producing the shade curve its v3 palettes used, so a v3 application upgrading to v4 can keep its colours looking the same.
Sylament has no v3 to be compatible with, and the method's only reason to exist is that migration.
