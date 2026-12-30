---
description: The color entry, a color or a list of colors drawn as swatches, each optionally copyable or linked.
ports:
  - vendor/filament/infolists/src/Components/ColorEntry.php
  - vendor/filament/infolists/resources/css/components/color.css
owns:
  - packages/infolists/assets/src/styles/components/color-entry.css
  - packages/infolists/src/Components/ColorEntry.php
  - packages/infolists/templates/partials/ColorEntry/
---
# ColorEntry (infolists)

[`Sylament\Infolists\Components\ColorEntry`](../../../packages/infolists/src/Components/ColorEntry.php) is an [`Entry`](entry.md) that shows its state as swatches, one per value.
Its swatch list comes from support's `HasColorItems` ([has-state-items.md](../support/has-state-items.md)), as [`ColorColumn`](../tables/color-column.md)'s does.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`$template`](../../../packages/infolists/src/Components/ColorEntry.php) + [the partial it names](../../../packages/infolists/templates/partials/ColorEntry/index.html.twig) | [`ColorEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/ColorEntry.php) | done | — | [diverges](text-entry.md#the-partial-draws-the-columns-shape) |
| The sanitized `background-color` | [`ColorEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/ColorEntry.php) | done | — | [diverges](../support/has-state-items.md#only-a-string-or-a-backed-enums-value-reaches-the-sanitizer) |
| The swatch's accessible name, its tooltip else its color | [`ColorEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/ColorEntry.php) | done | — | [semantics](#a-swatch-is-named-by-its-tooltip-else-its-color) |
| `copyable()`, `copyableState()`, `copyMessage()`, `copyMessageDuration()` | [`CanBeCopied`](../../../vendor/filament/support/src/Concerns/CanBeCopied.php) | done | — | [copyable.md](../support/copyable.md) · [diverges](../tables/color-column.md#the-copyable-swatch-is-named-and-operable-server-side-where-filament-binds-both-client-side) · [semantics](#a-copyable-swatch-in-a-link-copies-on-a-click) |
| `tooltip()` per swatch | [`Concerns\HasTooltip`](../../../vendor/filament/infolists/src/Components/Concerns/HasTooltip.php) | done | — | [state-decorations.md](../support/state-decorations.md) |
| `url()` per swatch | — (Sylament-only) | done | — | [diverges](#a-url-over-the-state-links-each-swatch) |
| [`canWrapByDefault()`](../../../packages/infolists/src/Components/ColorEntry.php) and `wrap()` | [`ColorEntry::canWrapByDefault()`](../../../vendor/filament/infolists/src/Components/ColorEntry.php) | done | — | — |
| [`color-entry.css`](../../../packages/infolists/assets/src/styles/components/color-entry.css) | [`components/color.css`](../../../vendor/filament/infolists/resources/css/components/color.css) | done | — | [diverges](#a-linked-swatch-keeps-its-size) |

## Blocks

Each block wraps its region inside the region's condition.
An application overrides one in `templates/bundles/SylamentInfolistsBundle/partials/ColorEntry/index.html.twig`.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `color_entry_placeholder` | [`partials/ColorEntry/index.html.twig`](../../../packages/infolists/templates/partials/ColorEntry/index.html.twig) | The placeholder, while the state is blank and a placeholder is set | `<p class="sy-in-placeholder">` | yes |
| `color_entry_item` | [`partials/ColorEntry/index.html.twig`](../../../packages/infolists/templates/partials/ColorEntry/index.html.twig) | One swatch with its copy control and link | `<span class="sy-in-color-item">`, or the `<a>` around it | yes |

## Semantics

### A swatch is named by its tooltip, else its color

A swatch says its color by its paint alone, so it is a `role="img"` named by its tooltip's text, else by the sanitized color, as in Filament, where [a column's swatch](../tables/color-column.md) is named by its color alone.
A value that is no color paints nothing and, without a tooltip, announces nothing.
The link a `url()` over the state draws around such a swatch takes the entry's label as its name.
The one link or button a `url()` or an `action()` draws around the whole entry has only what it holds for a name, so over values that show nothing it has none, as in Filament.
A copyable swatch is a button named *Copy* and the color, or the entry's name where the value is no color.

### A copyable swatch in a link copies on a click

With `copyable()` and a `url()` over the state, the swatch fills its link.
So a click always copies, and the keyboard follows the link or copies, whichever of the two has the focus.

## Divergences

### A url over the state links each swatch

Filament's `ColorEntry` asks no url of a value, so `url(fn ($state) => …)` links nothing there.
Here each swatch stands in its own `<a>`, [as a column's does](../tables/color-column.md#the-swatch-honors-the-column-wide-url-where-filaments-ignores-it).

### A linked swatch keeps its size

The sheet gives the swatch's size to one inside an `<a>` too, and sets it `display: block`, because an inline element takes no size.
