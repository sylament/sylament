# Infolists — port trail

Ports [`filament/infolists`](../../../vendor/filament/infolists) into [`packages/infolists`](../../../packages/infolists): read-only entries and the display machinery they share with table columns.

## Files

<!-- trail-index:start -->
| File | Status | Open | Ports | Description |
| --- | --- | --- | --- | --- |
| [color-entry.md](color-entry.md) | done | — | `Components/ColorEntry.php`, `resources/css/components/color.css` | The color entry, a color or a list of colors drawn as swatches, each optionally copyable or linked. |
| [entry.md](entry.md) | in progress | 1 todo | `Components/Entry.php`, `Components/Concerns/HasExtraEntryWrapperAttributes.php`, `Components/Concerns/HasHelperText.php`, `resources/css/components/entry.css`, `resources/views/components/entry-wrapper.blade.php` | The base class every infolist entry extends, with the wrapper that draws its label, slots and content and the entry concerns it composes. |
| [icon-entry.md](icon-entry.md) | done | — | `Components/IconEntry.php`, `View/InfolistsIconAlias.php`, `View/Components/IconEntryComponent/`, `resources/css/components/icon.css` | The icon entry, a value or a list of values drawn as colored icons with a screen-reader name, and a boolean mode that draws a check or a cross. |
| [infolists-bundle.md](infolists-bundle.md) | in progress | 1 in progress | `InfolistsServiceProvider.php`, `Commands/MakeEntryCommand.php`, `resources/css/index.css` | The infolists bundle class and the package's stylesheet entry point. |
| [key-value-entry.md](key-value-entry.md) | done | — | `Components/KeyValueEntry.php`, `resources/css/components/key-value.css` | The key-value entry, the pairs of an array, a Traversable or a JSON object drawn as a table of two columns. |
| [makers.md](makers.md) | done | — | `Commands/MakeEntryCommand.php`, `Commands/FileGenerators/EntryClassGenerator.php` | The make:sylament-entry maker on MakerBundle, which writes an infolist entry class and its Twig template where the application's PSR-4 map and templates directory say. |
| [text-entry.md](text-entry.md) | in progress | 1 blocked · 3 todo | `Components/TextEntry.php`, `Components/Concerns/HasAffixes.php`, `View/Components/TextEntryComponent/`, `resources/css/components/text.css` | The text entry, a value or a list of values formatted and drawn with badges, links, copy controls and affix actions. |
| [view-entry.md](view-entry.md) | done | — | `Components/ViewEntry.php` | The `ViewEntry` escape hatch, an entry whose entire body is a Twig template the user writes. |
<!-- trail-index:end -->

## Unported

| Filament | Status | Blocked by | Detail |
| --- | --- | --- | --- |
| [`Components/CodeEntry.php`](../../../vendor/filament/infolists/src/Components/CodeEntry.php) | blocked | a syntax-highlighting vendor sign-off | [diverges](infolists-bundle.md#codeentry-waits-on-a-syntax-highlighting-vendor) |
| [`Components/ImageEntry.php`](../../../vendor/filament/infolists/src/Components/ImageEntry.php) | todo | — | — |
| [`Components/RepeatableEntry.php`](../../../vendor/filament/infolists/src/Components/RepeatableEntry.php) | todo | — | — |
| [`Components/RepeatableEntry/TableColumn.php`](../../../vendor/filament/infolists/src/Components/RepeatableEntry/TableColumn.php) | todo | — | — |
| [`Commands/FileGenerators/Concerns/CanGenerateModelInfolists.php`](../../../vendor/filament/infolists/src/Commands/FileGenerators/Concerns/CanGenerateModelInfolists.php) | todo | — | — |
| [`Concerns/InteractsWithInfolists.php`](../../../vendor/filament/infolists/src/Concerns/InteractsWithInfolists.php) | skipped | — | [diverges](infolists-bundle.md#filaments-infolist-host-and-its-testing-mixin-only-forward-so-neither-is-ported) |
| [`Contracts/HasInfolists.php`](../../../vendor/filament/infolists/src/Contracts/HasInfolists.php) | skipped | — | [diverges](infolists-bundle.md#filaments-infolist-host-and-its-testing-mixin-only-forward-so-neither-is-ported) |
| [`Testing/TestsInfolistActions.php`](../../../vendor/filament/infolists/src/Testing/TestsInfolistActions.php) | skipped | — | [diverges](infolists-bundle.md#filaments-infolist-host-and-its-testing-mixin-only-forward-so-neither-is-ported) |
| [`resources/css/components/code.css`](../../../vendor/filament/infolists/resources/css/components/code.css) | blocked | a syntax-highlighting vendor sign-off | [diverges](infolists-bundle.md#codeentry-waits-on-a-syntax-highlighting-vendor) |
| [`resources/css/components/image.css`](../../../vendor/filament/infolists/resources/css/components/image.css) | todo | — | — |
| [`resources/css/components/repeatable.css`](../../../vendor/filament/infolists/resources/css/components/repeatable.css) | todo | — | — |
