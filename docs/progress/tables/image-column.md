---
description: The `ImageColumn`, which renders its cell state as `<img>` elements from URLs, `data:` URIs or storage paths the filesystem registry mints URLs for.
ports:
  - vendor/filament/tables/src/Columns/ImageColumn.php
  - vendor/filament/tables/resources/css/columns/image.css
owns:
  - packages/tables/assets/src/styles/components/image-column.css
  - packages/tables/src/Columns/ImageColumn.php
  - packages/tables/templates/partials/ImageColumn/
---
# ImageColumn (tables)

[`Sylament\Tables\Columns\ImageColumn`](../../../packages/tables/src/Columns/ImageColumn.php) is a [`Column`](column.md) that renders its cell state as one or more `<img>` elements: a plain URL or `data:` URI as-is, a storage path through [`FilesystemRegistry`](../support/filesystem-registry.md)'s URL minting.
Everything but the partial, the stylesheet, `limitedRemainingText()` and the default heights comes from support's `HasImageItems`, which has its rows in [has-state-items.md](../support/has-state-items.md).
It ports Filament's [`Filament\Tables\Columns\ImageColumn`](../../../vendor/filament/tables/src/Columns/ImageColumn.php).
[`column.md`](column.md) tracks what every column carries.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`limitedRemainingTextTooltip()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | [`ImageColumn::limitedRemainingTextTooltip()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | [column.md](column.md#a-tooltip-renders-as-a-native-title-and-markup-is-flattened-to-text) |
| [Which paths get a URL: `canResolveStoredFile()`](../../../packages/tables/src/Columns/ImageColumn.php) | — (Sylament-only) | done | — | [diverges](#a-column-signs-what-the-database-stores) |
| [`setStoredValues()`](../../../packages/tables/src/Columns/ImageColumn.php) | — (Sylament-only) | done | — | [diverges](#a-column-signs-what-the-database-stores) |
| [`wrap()`](../../../packages/support/src/Components/Concerns/CanWrap.php) | [`CanWrap`](../../../vendor/filament/support/src/Concerns/CanWrap.php) | done | — | — |
| [`$template`](../../../packages/tables/src/Columns/ImageColumn.php) + [the partial it names](../../../packages/tables/templates/partials/ImageColumn/index.html.twig) | [`ImageColumn::toEmbeddedHtml()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | [text-column.md](text-column.md#the-cell-renders-a-twig-partial-where-filament-emits-an-embedded-view) |
| `size()` — deprecated alias | [`ImageColumn::size()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | skipped | — | [deprecated: use `imageSize()`](../renames.md#a-deprecated-filament-member-is-not-ported) |
| `height()` / `getHeight()` — deprecated aliases | [`ImageColumn::height()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | skipped | — | [deprecated: use `imageHeight()` / `getImageHeight()`](../renames.md#a-deprecated-filament-member-is-not-ported) |
| `rounded()` / `isRounded()` — deprecated aliases | [`ImageColumn::rounded()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | skipped | — | [deprecated: use `circular()` / `isCircular()`](../renames.md#a-deprecated-filament-member-is-not-ported) |
| [The tooltip arms — `title` per image from `getTooltip($stateItem)`, and on the blank root from `getEmptyTooltip()`](../../../packages/tables/templates/partials/ImageColumn/index.html.twig) | [`ImageColumn::toEmbeddedHtml()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | [column.md](column.md#a-tooltip-renders-as-a-native-title-and-markup-is-flattened-to-text) |
| [The link arm — `getUrl($stateItem)` wrapping each image in an `<a>`](../../../packages/tables/templates/partials/ImageColumn/index.html.twig) | [`ImageColumn::toEmbeddedHtml()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | [can-open-url.md](../schemas/can-open-url.md#geturl-answers-by-argument-count-so-a-closures-parameter-name-changes-the-dom) |
| [The blank-state placeholder (`getPlaceholder()`)](../../../packages/tables/templates/partials/ImageColumn/index.html.twig) | [`ImageColumn::toEmbeddedHtml()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | [semantics](../support/has-state-items.md#a-default-image-beats-the-placeholder) |
| [`sy-inline` on the root, and the padding behind `:not(.sy-inline)`](../../../packages/tables/assets/src/styles/components/image-column.css) | [`ImageColumn::toEmbeddedHtml()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php), [`columns/image.css`](../../../vendor/filament/tables/resources/css/columns/image.css) | done | — | [color-column.md](color-column.md#the-stacked-on-mobile-rule-has-nothing-to-select) |
| [The wrapper `extraAttributes()` on the root div](../../../packages/tables/templates/partials/ImageColumn/index.html.twig) | [`Column::getExtraAttributeBag()`](../../../vendor/filament/tables/src/Columns/Column.php) | done | — | — |
| _rest not audited yet_ | — | — | — | — |

## Blocks

Each block wraps its region inside the region's condition.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `image_column_placeholder` | [`partials/ImageColumn/index.html.twig`](../../../packages/tables/templates/partials/ImageColumn/index.html.twig) | The placeholder, while the state is empty and a placeholder is set | `<p class="sy-ta-placeholder">` | no |
| `image_column_item` | [`partials/ImageColumn/index.html.twig`](../../../packages/tables/templates/partials/ImageColumn/index.html.twig) | One image with its link | `<img>`, or the `<a>` around it | no |
| `image_column_limited_remaining_text` | [`partials/ImageColumn/index.html.twig`](../../../packages/tables/templates/partials/ImageColumn/index.html.twig) | The count of images past the limit, while the limit hides some and the remaining text is shown | `<div class="sy-ta-image-limited-remaining-text">` | no |

## Divergences

### A column signs what the database stores

A row's record holds what a form wrote onto it, and an edit modal whose save the record's own validation refuses, or a transaction that rolls back, leaves it holding what the user typed.
So once a managed record [differs from the database](../schemas/stored-values.md#what-differs-from-the-database), a column whose name is a mapped place gets a URL only for what [the database stores](../schemas/stored-values.md#what-a-record-stores) there, `separator()` splitting it, and one over a getter of no mapped place, a `state()` closure or an array row gets none.
Until then the latter get one for whatever they answer.

A getter over its own column may answer other than the column holds, such as the path below an upload folder, so the stored value alone does not decide while nothing differs.
It may also read a property Doctrine does not map, `return $this->draft ?? $this->cover`, which a form writes and nothing can compare.
So in a request a client can have written it gets a URL for what it answers of [the mapped values alone](../schemas/stored-values.md#what-the-mapped-values-alone-make-of-a-record), its `default()` standing in for a blank one.
A getter that keeps its answer in an unmapped property keeps its image; one that needs a service or a value a `postLoad` listener put into the record shows none in a live request.
The copy loads a collection whole, so such a getter that asks an `EXTRA_LAZY` one for its `first()` or `count()` loads all of it there.
Where a `postLoad` listener changes a mapped field of a record on the page, that record [differs](../schemas/stored-values.md#what-differs-from-the-database) in every live request, so a column over such a getter shows nothing there.

A column needs no call, unlike [an image entry](../infolists/image-entry.md#what-a-developer-allows-and-why), and its `url()` closure is not asked about a path it refused.
A column whose name Doctrine does not map, over a getter or a property of that name, is not judged so, because what it shows may be made of what a listener or a page put there: once a form wrote an unmapped property it reads, the column signs it, so give such a column no private files.
Rows no manager holds, such as `records()` from a cache, show no image in a live request, because nothing can tell what was written onto them.
A `state()` closure that reads a property of its host, or anything else the client writes, hands the client that path.
