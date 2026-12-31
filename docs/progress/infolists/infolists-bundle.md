---
description: The infolists bundle class and the package's stylesheet entry point.
ports:
  - vendor/filament/infolists/src/InfolistsServiceProvider.php
  - vendor/filament/infolists/src/Commands/MakeEntryCommand.php
  - vendor/filament/infolists/resources/css/index.css
owns:
  - packages/infolists/assets/src/styles/index.css
  - packages/infolists/src/SylamentInfolistsBundle.php
---
# SylamentInfolistsBundle (infolists)

[`Sylament\Infolists\SylamentInfolistsBundle`](../../../packages/infolists/src/SylamentInfolistsBundle.php) ports Filament's [`InfolistsServiceProvider`](../../../vendor/filament/infolists/src/InfolistsServiceProvider.php) as a subclass of support's [`SylamentBundle`](../support/support-bundle.md).
`loadExtension()` loads the `Components/` classes as services, so `make()` builds each entry [through the container](../../internals/php.md#the-component-model), and the `Colors/Components/` policies as public services, so `ColorManager` reaches them.
The package has no `assets/package.json`, because an entry needs no JavaScript of its own.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [Bundle class, with `Components/*.php` and the classes an entry is configured with, `Components/RepeatableEntry/*.php`, loaded as container-built, non-shared services](../../../packages/infolists/src/SylamentInfolistsBundle.php) | [`InfolistsServiceProvider.php`](../../../vendor/filament/infolists/src/InfolistsServiceProvider.php) | done | — | — |
| [Stylesheet entry point](../../../packages/infolists/assets/src/styles/index.css) | [`resources/css/index.css`](../../../vendor/filament/infolists/resources/css/index.css) | in progress | — | [detail](#the-stylesheet-entry-point-imports-the-sheets-of-the-entries-that-exist) |
| [`@SylamentInfolists` template namespace](../../../packages/infolists/templates) | [`->hasViews()`](../../../vendor/filament/infolists/src/InfolistsServiceProvider.php) | done | — | [diverges](../schemas/schemas-bundle.md#the-view-namespace-is-registered-by-symfony-convention-not-by-an-explicit-provider-call) |
| [`MakeEntryCommand`, registered behind `hasKernelBundle()`](../../../packages/infolists/src/SylamentInfolistsBundle.php) | [`Commands/MakeEntryCommand.php`](../../../vendor/filament/infolists/src/Commands/MakeEntryCommand.php) | done | — | [makers.md](makers.md) |
| Stub publishing into the application (`packageBooted()`) | [`InfolistsServiceProvider::packageBooted()`](../../../vendor/filament/infolists/src/InfolistsServiceProvider.php) | skipped | — | [diverges](../support/makers.md#a-skeleton-is-a-stub-in-the-packages-stubs-directory-and-an-application-cannot-replace-it) |
| [Translations (`->hasTranslations()`)](../../../packages/infolists/translations) | [`configurePackage()`](../../../vendor/filament/infolists/src/InfolistsServiceProvider.php) | done | — | — |
| `Testable::mixin(new TestsInfolistActions)` | [`packageBooted()`](../../../vendor/filament/infolists/src/InfolistsServiceProvider.php) | skipped | — | [diverges](../actions/actions-bundle.md#livewire-specific-provider-responsibilities-are-dropped-not-ported) |

## Details

### The stylesheet entry point imports the sheets of the entries that exist

Filament's `index.css` imports `entry.css` and one sheet per entry type under `layer(components)`.
The port's imports [`entry.css`](entry.md), the sheet of the wrapper every entry shares, and the sheet of each ported entry type, such as [`text-entry.css`](text-entry.md).
Support's `index.css` imports the file, so a sheet imported here reaches the built stylesheet with no further wiring.

## Divergences

### `TextEntry` shares the column's formatting trait instead of porting the infolists copy

Filament's `TextEntry` composes `Infolists\Components\Concerns\CanFormatState`, a parallel copy of the formatting catalogue tables' `Columns\Concerns\CanFormatState` carries.
The port's [`TextEntry`](text-entry.md) composes the [`CanFormatState`](../support/can-format-state.md) that `TextColumn` composes (date, money and numeric formatting, `html()` and `markdown()`, limits and affixes) rather than a third copy beside the column's and the summarizer's.

### `CodeEntry` waits on a syntax-highlighting vendor

Filament's [`CodeEntry`](../../../vendor/filament/infolists/src/Components/CodeEntry.php) highlights through Phiki (`Phiki\Phiki`), a vendor outside the pre-approved `symfony/*` packages.
It stays unported, and blocked in the package README, until a highlighting vendor is signed off.

### Filament's infolist host and its testing mixin only forward, so neither is ported

Every member of Filament's [`InteractsWithInfolists`](../../../vendor/filament/infolists/src/Concerns/InteractsWithInfolists.php) is deprecated for the schemas and actions packages' own, and [`HasInfolists`](../../../vendor/filament/infolists/src/Contracts/HasInfolists.php) declares nothing.
A host shows an infolist through [`HasSchemas`](../schemas/has-schemas.md), as it shows any schema.
[`TestsInfolistActions`](../../../vendor/filament/infolists/src/Testing/TestsInfolistActions.php) carries no deprecation, but each of its helpers hands an entry's and a schema's name to the actions package's helper for the same step.
A test names both on the action instead, `TestAction::make('edit')->schemaComponent('title', schema: 'infolist')`, and [every action helper takes it](../actions/test-action.md).
