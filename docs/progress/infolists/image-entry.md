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
| [Which stored paths get a URL: `canResolveStoredFile()`](../../../packages/infolists/src/Components/ImageEntry.php) | [`ImageEntry::getStoredFilePaths()`](../../../vendor/filament/infolists/src/Components/ImageEntry.php) | done | — | [diverges](#an-image-entry-shows-only-what-the-database-stores-unless-told-otherwise) · [semantics](#what-a-developer-allows-and-why) · [semantics](#what-nothing-here-can-see) |
| [`preventFilePathTampering()` / `shouldPreventFilePathTampering()`](../../../packages/infolists/src/Components/ImageEntry.php) | [`BaseFileUpload::preventFilePathTampering()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [diverges](#an-image-entry-shows-only-what-the-database-stores-unless-told-otherwise) |
| [The key of an item, in the path the record is asked about](../../../packages/infolists/src/Components/ImageEntry.php) | — (Sylament-only) | done | — | [semantics](#an-items-key-names-nothing) |
| [`setStoredValues()`](../../../packages/infolists/src/Components/ImageEntry.php) | — (Sylament-only) | done | — | [semantics](#what-nothing-here-can-see) |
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

### What a developer allows and why

`preventFilePathTampering(allowFilePathUsing: fn (string $file): bool => …)` answers for each path the record does not store at the entry's place, with `$file` beside the usual injections, and `preventFilePathTampering(false)` allows every path.
A path from a getter, a `state()` or `default()` closure, an array row or a class Doctrine does not map needs it, because nothing here can tell whether a client wrote it.
That is so for a getter that decorates its own column too, such as `getCover()` answering the path below an upload folder: the database stores another path there.
An allowed path still shows the default image while a managed record [holds something the database does not](../schemas/stored-values.md#what-differs-from-the-database), as after a save the record's own validation refused.

A closure that answers `false` has decided: the entry draws the default image and says nothing.
The closure is asked about the path as the storage reads it, as [the upload's is](../forms/file-upload.md#a-callback-is-asked-about-the-path-as-the-storage-reads-it); a path the record stores is not judged by it, and `preventFilePathTampering(false)` allows every path.

Where nothing was allowed and no save could ever put the path at the entry's place, the entry draws the default image and raises an `E_USER_WARNING` naming the call, once however many of its images a render refuses, which a kernel in debug throws and any other logs: the entry has a `state()` of its own, its value comes from a `default()`, its record is an array or a class Doctrine does not map, or its path names a getter or an unmapped property.
It is no exception because what the path is often depends on what a client types, and no value may break a page that works.
Where the place is mapped, a new or detached record, a record that holds what the database does not and a [state marked as the client's](../schemas/component.md) draw the default image silently, because somebody wrote there, a client or a listener or a controller.
A getter that answers another path while the record holds just what the database does raises the warning.

An item of a `RepeatableEntry` that is no record holds a part of the record around the entry, so its paths are looked up there, from the repeatable's own path on.

A refused path draws no `url()` of its own image, since that link would be the refused file's.
`defaultImageUrl()`, `alt()`, `tooltip()` and `extraImgAttributes()` still get the value, which may be what a client typed, so a `defaultImageUrl()` closure must not build a file's link from it.

### An item's key names nothing

A client picks the key of an item in a repeater or in a repeatable entry over a list it writes, so a key is no part of the path the record is asked about.
It stands for every record of an association and every entry of a column that holds a list or a map, and it never names an association or a key of its own: an item keyed `poster` in a repeater of prints would otherwise read the poster's file.
A key with a dot adds more than one segment to the path, so an entry in such an item is asked about no record at all; only a client writes one there, since a repeatable entry hashes the key of a list that has a dot.
A slot beside the items, such as `belowContent()`, stands under the same component and has no key.

### What nothing here can see

- An allowed path is the developer's to vouch for: a `state()` closure that reads `$get()`, a property of the host, `$arguments` or the request hands the client the choice of it.
- A closure that looks a record up by a key the client chose shows that record's file, as it shows any of its values.
- [What `StoredValues` cannot see](../schemas/stored-values.md#what-nothing-here-can-see).

## Divergences

### A separate remaining text is refused

Filament stores `$isSeparate` and reads it nowhere, so `limitedRemainingText()` here keeps its parameter and throws a `LogicException` for anything but `false`.

### An image entry shows only what the database stores unless told otherwise

Filament refuses a private path only when the state is marked as coming from the browser and the record does not store it, which closes a typed path in a repeater item.
A browser-written path reaches an entry unmarked through a component's own `state()` or `default()` closure, a layout's `record()` closure, a schema's `state()` over the host's properties, and a record that a refused save left holding what was typed.
Sylament also reads a file's visibility from its storage, so testing the configured visibility as Filament does would not be enough.

So a path, never a URL or a `data:` state, gets a URL when the database stores it at the entry's own place on the record that owns the state, an item's key [naming nothing](#an-items-key-names-nothing) and `separator()` splitting a stored value, or when the developer [allows it](#what-a-developer-allows-and-why).
Otherwise the image is the default one or none, before the storage is asked about the path.
A path the record does not store and nobody allowed is not an error: it is [logged or thrown by the kernel](#what-a-developer-allows-and-why).
Nothing searches what the client sent.
