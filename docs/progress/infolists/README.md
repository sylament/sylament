# Infolists — port trail

Ports [`filament/infolists`](../../../vendor/filament/infolists) into [`packages/infolists`](../../../packages/infolists): read-only entries and the display machinery they share with table columns.

## Files

<!-- trail-index:start -->
| File | Status | Open | Ports | Description |
| --- | --- | --- | --- | --- |
| [entry.md](entry.md) | in progress | 1 todo | `Components/Entry.php`, `Components/Concerns/HasExtraEntryWrapperAttributes.php`, `Components/Concerns/HasHelperText.php`, `resources/css/components/entry.css`, `resources/views/components/entry-wrapper.blade.php` | The base class every infolist entry extends, with the wrapper that draws its label, slots and content and the entry concerns it composes. |
| [infolists-bundle.md](infolists-bundle.md) | in progress | 1 in progress · 2 todo | `InfolistsServiceProvider.php`, `Commands/MakeEntryCommand.php`, `resources/css/index.css` | The infolists bundle class and the package's stylesheet entry point. |
| [view-entry.md](view-entry.md) | done | — | `Components/ViewEntry.php` | The `ViewEntry` escape hatch, an entry whose entire body is a Twig template the user writes. |
<!-- trail-index:end -->

## Unported

| Filament | Status | Blocked by | Detail |
| --- | --- | --- | --- |
| [`Components/CodeEntry.php`](../../../vendor/filament/infolists/src/Components/CodeEntry.php) | blocked | a syntax-highlighting vendor sign-off | [diverges](infolists-bundle.md#codeentry-waits-on-a-syntax-highlighting-vendor) |
| [`Components/ColorEntry.php`](../../../vendor/filament/infolists/src/Components/ColorEntry.php) | todo | — | — |
| [`Components/IconEntry.php`](../../../vendor/filament/infolists/src/Components/IconEntry.php) | todo | — | — |
| [`Components/ImageEntry.php`](../../../vendor/filament/infolists/src/Components/ImageEntry.php) | todo | — | — |
| [`Components/KeyValueEntry.php`](../../../vendor/filament/infolists/src/Components/KeyValueEntry.php) | todo | — | — |
| [`Components/RepeatableEntry.php`](../../../vendor/filament/infolists/src/Components/RepeatableEntry.php) | todo | — | — |
| [`Components/RepeatableEntry/TableColumn.php`](../../../vendor/filament/infolists/src/Components/RepeatableEntry/TableColumn.php) | todo | — | — |
| [`Components/TextEntry.php`](../../../vendor/filament/infolists/src/Components/TextEntry.php) | todo | — | [diverges](infolists-bundle.md#textentry-shares-the-columns-formatting-trait-instead-of-porting-the-infolists-copy) |
| [`Components/Concerns/HasAffixes.php`](../../../vendor/filament/infolists/src/Components/Concerns/HasAffixes.php) | todo | — | — |
| [`Commands/FileGenerators/EntryClassGenerator.php`](../../../vendor/filament/infolists/src/Commands/FileGenerators/EntryClassGenerator.php) | todo | — | — |
| [`Commands/FileGenerators/Concerns/CanGenerateModelInfolists.php`](../../../vendor/filament/infolists/src/Commands/FileGenerators/Concerns/CanGenerateModelInfolists.php) | todo | — | — |
| [`Concerns/InteractsWithInfolists.php`](../../../vendor/filament/infolists/src/Concerns/InteractsWithInfolists.php) | skipped | — | [diverges](infolists-bundle.md#filaments-infolist-host-and-its-testing-mixin-only-forward-so-neither-is-ported) |
| [`Contracts/HasInfolists.php`](../../../vendor/filament/infolists/src/Contracts/HasInfolists.php) | skipped | — | [diverges](infolists-bundle.md#filaments-infolist-host-and-its-testing-mixin-only-forward-so-neither-is-ported) |
| [`Testing/TestsInfolistActions.php`](../../../vendor/filament/infolists/src/Testing/TestsInfolistActions.php) | skipped | — | [diverges](infolists-bundle.md#filaments-infolist-host-and-its-testing-mixin-only-forward-so-neither-is-ported) |
| [`View/InfolistsIconAlias.php`](../../../vendor/filament/infolists/src/View/InfolistsIconAlias.php) | todo | — | — |
| [`View/Components/`](../../../vendor/filament/infolists/src/View/Components) | todo | — | — |
| [`resources/css/components/code.css`](../../../vendor/filament/infolists/resources/css/components/code.css) | blocked | a syntax-highlighting vendor sign-off | [diverges](infolists-bundle.md#codeentry-waits-on-a-syntax-highlighting-vendor) |
| [`resources/css/components/color.css`](../../../vendor/filament/infolists/resources/css/components/color.css) | todo | — | — |
| [`resources/css/components/icon.css`](../../../vendor/filament/infolists/resources/css/components/icon.css) | todo | — | — |
| [`resources/css/components/image.css`](../../../vendor/filament/infolists/resources/css/components/image.css) | todo | — | — |
| [`resources/css/components/key-value.css`](../../../vendor/filament/infolists/resources/css/components/key-value.css) | todo | — | — |
| [`resources/css/components/repeatable.css`](../../../vendor/filament/infolists/resources/css/components/repeatable.css) | todo | — | — |
| [`resources/css/components/text.css`](../../../vendor/filament/infolists/resources/css/components/text.css) | todo | — | — |
