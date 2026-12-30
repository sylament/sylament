---
description: The `ImageEntry`, which shows its state as images, and the rule by which a stored path gets a URL.
ports:
  - vendor/filament/infolists/src/Components/ImageEntry.php
  - vendor/filament/infolists/resources/css/components/image.css
owns:
  - packages/infolists/assets/src/styles/components/image-entry.css
  - packages/infolists/src/Components/ImageEntry.php
  - packages/infolists/templates/partials/ImageEntry/
---
# ImageEntry (infolists)

[`Sylament\Infolists\Components\ImageEntry`](../../../packages/infolists/src/Components/ImageEntry.php) is an [`Entry`](entry.md) that draws its state as one or more `<img>` elements.
The sources, the settings and the item list come from support's [`HasImageItems`](../support/has-state-items.md), which [`ImageColumn`](../tables/image-column.md) composes too.
The entry adds the partial, the stylesheet, its default heights and `limitedRemainingText()`, and decides which stored paths get a URL.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`disk()` … `checkFileExistence()`, `alt()`, `defaultImageUrl()`, `extraImgAttributes()`, `limitedRemainingTextTooltip()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | [`ImageEntry`](../../../vendor/filament/infolists/src/Components/ImageEntry.php) | done | — | [has-state-items.md](../support/has-state-items.md) |
| [`wrap()` / `canWrapByDefault()`](../../../packages/support/src/Components/Concerns/CanWrap.php) | [`ImageEntry::canWrapByDefault()`](../../../vendor/filament/infolists/src/Components/ImageEntry.php) | done | — | — |
| [`getDefaultImageHeight()`](../../../packages/infolists/src/Components/ImageEntry.php): `8rem`, stacked `2.5rem` | [`ImageEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/ImageEntry.php) | done | — | — |
| [`limitedRemainingText()`](../../../packages/infolists/src/Components/ImageEntry.php) | [`ImageEntry::limitedRemainingText()`](../../../vendor/filament/infolists/src/Components/ImageEntry.php) | done | — | [diverges](#a-separate-remaining-text-is-refused) |
| `limitedRemainingTextSeparate()` / `isLimitedRemainingTextSeparate()` | [`ImageEntry::limitedRemainingTextSeparate()`](../../../vendor/filament/infolists/src/Components/ImageEntry.php) | skipped | — | [diverges](#a-separate-remaining-text-is-refused) |
| `height()` / `width()` / `size()` / `getHeight()` / `getWidth()` | [`ImageEntry::height()`](../../../vendor/filament/infolists/src/Components/ImageEntry.php) | skipped | — | [deprecated: use `imageHeight()` and its siblings](../renames.md#a-deprecated-filament-member-is-not-ported) |
| `getCustomVisibility()` | [`ImageEntry::getCustomVisibility()`](../../../vendor/filament/infolists/src/Components/ImageEntry.php) | skipped | — | [diverges](../support/has-state-items.md#url-minting-is-the-registrys-and-visibility-defers-to-the-storage) |
| [Which stored paths get a URL: `canResolveStoredFile()`](../../../packages/infolists/src/Components/ImageEntry.php) | [`ImageEntry::getStoredFilePaths()`](../../../vendor/filament/infolists/src/Components/ImageEntry.php) | done | — | [diverges](#a-path-gets-a-url-only-when-the-database-or-nothing-a-client-sent-vouches-for-it) · [semantics](#a-preview-of-a-picked-path-shows-nothing-until-it-is-saved) · [semantics](#what-the-rule-cannot-see) |
| [The partial: a link and a tooltip per image, the placeholder and the empty tooltip](../../../packages/infolists/templates/partials/ImageEntry/index.html.twig) | [`ImageEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/ImageEntry.php) | done | — | [column.md](../tables/column.md#a-tooltip-renders-as-a-native-title-and-markup-is-flattened-to-text) |
| [`image-entry.css`](../../../packages/infolists/assets/src/styles/components/image-entry.css) | [`components/image.css`](../../../vendor/filament/infolists/resources/css/components/image.css) | done | — | [diverges](../support/has-state-items.md#the-sy-size-base-css-arm-is-not-ported) |

## Blocks

Each block wraps its region inside the region's condition, and all are captured before the wrapper's tag.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `image_entry_placeholder` | [`partials/ImageEntry/index.html.twig`](../../../packages/infolists/templates/partials/ImageEntry/index.html.twig) | The placeholder, while there is no image and a placeholder is set | `<p class="sy-in-placeholder">` | yes |
| `image_entry_item` | [`partials/ImageEntry/index.html.twig`](../../../packages/infolists/templates/partials/ImageEntry/index.html.twig) | One image with its link | `<img>`, or the `<a>` around it | yes |
| `image_entry_limited_remaining_text` | [`partials/ImageEntry/index.html.twig`](../../../packages/infolists/templates/partials/ImageEntry/index.html.twig) | The count of images past the limit, while the limit hides some and the remaining text is shown | `<div class="sy-in-image-limited-remaining-text">` | yes |

## Semantics

### A preview of a picked path shows nothing until it is saved

`ImageEntry::make('preview')->state(fn (Get $get) => $get('logo'))` shows the path the record stores, and no image once the user picks another, because the new one stands only in what the browser sent.
A preview of a picked file is a closure that answers the URL itself, after it has checked that this user may see the path: a URL state is no path and is drawn as it is.

After a save that the record's own validation refused, a path the database does not hold at the entry's own path, such as one a getter computes, shows the default image in that one response.

### What the rule cannot see

The rule follows the values a client wrote, never what the application's code makes of them.

- A closure that builds a path out of `$get()`, such as `'covers/' . $get('file')`, hands the client every file in that folder.
- A closure that reads a path from `$arguments` or from the request lets the client choose it.
- A closure that looks a record up by a key the client chose shows that record's file, as it shows any of its values; whether the user may see that record is the application's to decide.
- A component's `saveRelationshipsUsing()` hook that throws after a form has written part of the record leaves the form's write unflagged, so only the search of what the client sent protects a computed path in that response.

## Divergences

### A separate remaining text is refused

Filament stores `$isSeparate` and reads it nowhere, so `limitedRemainingText()` here keeps its parameter and throws a `LogicException` for anything but `false`.

### A path gets a URL only when the database or nothing a client sent vouches for it

Filament refuses a private path only when the state is marked as coming from the browser and the record does not store it, which closes a typed path in a repeater item.
A browser-written path reaches an entry unmarked through a component's own `state()` or `default()` closure, a layout's `record()` closure, a schema's `state()` over the host's properties, and a record that a refused save left holding what was typed.
Sylament also reads a file's visibility from its storage, so testing the configured visibility as Filament does would not be enough.

So a path, never a URL or a `data:` state, gets a URL when one of these holds, and else the default image or none, before the storage is asked about it.

1. The database stores it at the entry's own path: [Doctrine's original data](../schemas/stored-values.md) of the record that owns the state, an item's key matching any and `separator()` splitting a stored value.
2. Nothing the client sent can have made it: it stands nowhere in what the host's writable props hold, or in what a field's state casts make of its value, except where the database holds the same path at that same place; a state [marked as the client's](../schemas/component.md) was found there; and no form has written onto a record in this request while a managed record still differs from what is stored, or while the entry's own record is one the database does not hold.

A record Doctrine does not manage stores nothing, so after any save a computed path over one shows the default image in that response.
The rule searches every writable `LiveProp` rather than the schemas' state alone, so a path `$get()` reads from a property of the host that no schema holds is covered.
