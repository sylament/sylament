---
description: 'The tables bundle class, its sy_render_table() Twig extension, the TablesIconAlias slots, the TablesRenderHook positions, the package manifest, the translation catalogue and the asset registration.'
ports:
  - vendor/filament/tables/src/TablesServiceProvider.php
  - vendor/filament/tables/src/View/TablesIconAlias.php
  - vendor/filament/tables/src/View/TablesRenderHook.php
  - vendor/filament/tables/resources/js/index.js
  - vendor/filament/tables/resources/css/index.css
owns:
  - packages/tables/assets/src/styles/index.css
  - packages/tables/src/SylamentTablesBundle.php
  - packages/tables/src/Twig/Extension/TableExtension.php
  - packages/tables/src/Twig/TablesIconAlias.php
  - packages/tables/src/Twig/TablesRenderHook.php
---
# SylamentTablesBundle (tables)

[`Sylament\Tables\SylamentTablesBundle`](../../../packages/tables/src/SylamentTablesBundle.php) ports Filament's [`TablesServiceProvider`](../../../vendor/filament/tables/src/TablesServiceProvider.php): Spatie's `PackageServiceProvider` lifecycle becomes a Symfony `AbstractBundle` through [`SylamentBundle`](../../../packages/support/src/SylamentBundle.php).
This file also documents the Twig-side pieces beside it, [`TableExtension`](../../../packages/tables/src/Twig/Extension/TableExtension.php) (the `sy_render_table()` template helper), [`TablesIconAlias`](../../../packages/tables/src/Twig/TablesIconAlias.php) (the overridable icon slots) and [`TablesRenderHook`](../../../packages/tables/src/Twig/TablesRenderHook.php) (the render-hook positions), both under the [`View\` → `Twig\`](../translations.md#namespace-segments) segment, and the package manifest that declares what `src/` needs.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Columns\` (with `Columns\Summarizers\`), `Filters\`, `Grouping\` and `Colors\Components\` globs + the `Table` and `PluralSamples` services](../../../packages/tables/src/SylamentTablesBundle.php) | — (Sylament-only; Filament's provider binds no services) | done | — | [diverges](#the-bundle-registers-container-services-which-filaments-provider-has-no-counterpart-for) |
| [`TableExtension` → `twig.extension`](../../../packages/tables/src/SylamentTablesBundle.php) (`sy_render_table()`) | — (Sylament-only; mirrors schemas' [`sy_render_schema()`](../../../packages/schemas/src/Twig/Extension/SchemaExtension.php)) | done | — | [diverges](#the-bundle-registers-a-sy_render_table-twig-extension-which-filament-has-no-counterpart-for) |
| [`TablesIconAlias`](../../../packages/tables/src/Twig/TablesIconAlias.php) — every alias whose icon the port renders | [`TablesIconAlias`](../../../vendor/filament/tables/src/View/TablesIconAlias.php) | done | — | [prefix](../renames.md#icon-alias-values-drop-filaments-package-prefix) · [semantics](#an-alias-resolves-where-its-icon-is-chosen) |
| `TablesIconAlias::FILTERS_QUERY_BUILDER_CONSTRAINTS_*` | [`TablesIconAlias`](../../../vendor/filament/tables/src/View/TablesIconAlias.php) | skipped | — | [deprecated for `QueryBuilderIconAlias::CONSTRAINTS_*`](../README.md#statuses) |
| `TablesIconAlias::COLUMNS_COLLAPSE_BUTTON` | [`TablesIconAlias`](../../../vendor/filament/tables/src/View/TablesIconAlias.php) | blocked | the layout columns (`Columns\Layout\`) | [detail](#an-alias-lands-with-the-component-that-reads-it) |
| `TablesIconAlias::ACTIONS_OPEN_BULK_ACTIONS` | [`TablesIconAlias`](../../../vendor/filament/tables/src/View/TablesIconAlias.php) | skipped | — | [action-group.md](../actions/action-group.md#bulkactiongroup-sets-its-icon-explicitly-and-re-homes-its-label-key) |
| [`TablesRenderHook`](../../../packages/tables/src/Twig/TablesRenderHook.php) — every position the table partial renders | [`TablesRenderHook`](../../../vendor/filament/tables/src/View/TablesRenderHook.php) | done | — | [semantics](#the-table-partial-renders-filaments-render-hook-positions-under-its-hosts-class) · [diverges](#the-header-and-toolbar-hooks-render-in-the-ports-containers-and-order) |
| `TablesRenderHook::FILTER_INDICATORS` | [`TablesRenderHook`](../../../vendor/filament/tables/src/View/TablesRenderHook.php) | todo | — | [detail](#filter_indicators-waits-for-filaments-indicator-data) |
| `TablesRenderHook::TOOLBAR_TOGGLE_COLUMN_TRIGGER_AFTER` / `_BEFORE` | [`TablesRenderHook`](../../../vendor/filament/tables/src/View/TablesRenderHook.php) | skipped | — | [deprecated for `TOOLBAR_COLUMN_MANAGER_TRIGGER_*`](../README.md#statuses) |
| [`ext-mbstring` on the package manifest](../../../packages/tables/composer.json) | — (Sylament-only; Filament's manifest declares no extensions) | done | — | [diverges](#the-manifest-declares-ext-mbstring) |
| [`sylament/forms` on the package manifest](../../../packages/tables/composer.json) | [`filament/forms` on Filament's](../../../vendor/filament/tables/composer.json) | done | — | [diverges](#the-manifest-declares-sylamentforms) |
| [`ext-intl`, `symfony/html-sanitizer` and `symfony/validator` on the package manifest](../../../packages/tables/composer.json) | [`ext-intl` on `filament/support`'s](../../../vendor/filament/support/composer.json); the two Symfony packages have no Filament counterpart | done | — | [diverges](#the-manifest-requires-ext-intl-and-two-symfony-packages-where-the-call-is-and-only-suggests-leaguecommonmark) |
| [`league/commonmark` as a `suggest`](../../../packages/tables/composer.json) | [`Str::markdown()`, which Laravel requires outright](../../../vendor/filament/tables/src/Columns/Concerns/CanFormatState.php) | done | — | [diverges](#the-manifest-requires-ext-intl-and-two-symfony-packages-where-the-call-is-and-only-suggests-leaguecommonmark) · [can-format-state.md](../support/can-format-state.md#markdown-throws-for-the-package-it-suggests-rather-than-falling-through) |
| [`symfony/maker-bundle` as a `suggest`](../../../packages/tables/composer.json) | — (Sylament-only; Filament registers its `make:*` commands on Laravel's console unconditionally) | done | — | [makers.md](makers.md#the-maker-registers-only-in-a-kernel-that-runs-makerbundle) |
| [`@SylamentTables` view namespace](../../../packages/tables/templates) | [`->hasViews()`](../../../vendor/filament/tables/src/TablesServiceProvider.php) | done | — | [diverges](../schemas/schemas-bundle.md#the-view-namespace-is-registered-by-symfony-convention-not-by-an-explicit-provider-call) |
| [`prependExtension()` — `assets/dist` in AssetMapper as `@sylament/tables`](../../../packages/tables/src/SylamentTablesBundle.php) | [`packageBooted()`](../../../vendor/filament/tables/src/TablesServiceProvider.php) (`Js::make('tables')` + the column `AlpineComponent`s), [`resources/js/index.js`](../../../vendor/filament/tables/resources/js/index.js) | done | — | [semantics](#leaving-sylamenttables-out-of-controllersjson-disables-every-controller-without-an-error) · [diverges](#the-assets-register-through-assetmapper-as-stimulus-controllers-not-as-alpine-components) |
| [`make:sylament-column`, registered behind `hasKernelBundle()`](../../../packages/tables/src/SylamentTablesBundle.php) | [`configurePackage()`](../../../vendor/filament/tables/src/TablesServiceProvider.php) — `hasCommands([MakeColumnCommand])` | done | — | [makers.md](makers.md) |
| `MakeTableCommand`, `MakeLivewireTableCommand` | [`configurePackage()`](../../../vendor/filament/tables/src/TablesServiceProvider.php), [`packageBooted()`](../../../vendor/filament/tables/src/TablesServiceProvider.php) | todo | — | [detail](#the-remaining-make-commands-are-not-ported) |
| The `stubs/` publishing into the app's `stubs/filament/` | [`packageBooted()`](../../../vendor/filament/tables/src/TablesServiceProvider.php) | skipped | — | [diverges](../support/makers.md#a-skeleton-is-a-stub-in-the-packages-stubs-directory-and-an-application-cannot-replace-it) |
| [Translations — `translations/` holds the `sylament-tables` catalogue](../../../packages/tables/translations) | [`->hasTranslations()` in `configurePackage()`](../../../vendor/filament/tables/src/TablesServiceProvider.php) | done | — | [diverges](#the-catalogue-is-filaments-table-lang-file-under-the-sylament-tables-domain) |
| `Testable::mixin(...)` — the tables testing mixins | [`packageBooted()`](../../../vendor/filament/tables/src/TablesServiceProvider.php) | skipped | — | [diverges](#livewire-specific-provider-responsibilities-are-dropped-not-ported) |
| [Stylesheet entry point](../../../packages/tables/assets/src/styles/index.css) | [`resources/css/index.css`](../../../vendor/filament/tables/resources/css/index.css) | in progress | — | [detail](#the-stylesheet-entry-imports-only-the-stylesheets-of-components-that-exist) |

## Details

### The stylesheet entry imports only the stylesheets of components that exist

Filament's `index.css` imports one stylesheet per concern, among them the `columns/layout/` stylesheets of the layout columns.
The port's [`index.css`](../../../packages/tables/assets/src/styles/index.css) imports the stylesheets of the components that exist, named after them, so a stylesheet of a component the package does not render has no import until its component lands.

### An alias lands with the component that reads it

An alias is overridable only once something resolves it, so each `TablesIconAlias` constant lands in the same change as the component or feature that renders its icon, the growth order [`SupportIconAlias`](../support/support-icon-alias.md#an-alias-constant-lands-with-the-template-that-reads-it) follows too.
The absent constant waits on a feature the package does not build: `COLUMNS_COLLAPSE_BUTTON` collapses a `Columns\Layout\Stack`, which this package does not render.
`ACTIONS_OPEN_BULK_ACTIONS` is the exception whose feature ships: Filament's actions package reads it from `BulkActionGroup::setUp()`, and the port keeps actions from reaching into tables for its icon ([action-group.md](../actions/action-group.md#bulkactiongroup-sets-its-icon-explicitly-and-re-homes-its-label-key)), so nothing would read the constant.
Each new alias needs its default glyph in [the fixture icon set](../../../tests/Fixtures/assets/icons/heroicons), because ux-icons resolves a missing local icon by throwing rather than by rendering nothing.

### `FILTER_INDICATORS` waits for Filament's indicator data

Filament's `tables::filter.indicators` replaces the active filters' indicators when a hook fills it, and hands the hook `filterIndicators`, the list of `Indicator` objects (`generateFilterIndicatorsHtml()` in `HasFilterIndicators.php`).
The port's `getFilterIndicators()` yields [carriers](indicator.md) pairing each `Indicator` with the live action that removes it, so a hook ported as it is would receive data of another shape than a hook written for Filament reads, and the constant is not in the class.
**Next step:** hand the hook the carriers' `Indicator` objects under `filterIndicators`, render it in place of `table_filter_indicators` when it fills, and add the constant.

### The remaining `Make*` commands are not ported

`->hasCommands([MakeColumnCommand, MakeLivewireTableCommand, MakeTableCommand])` generates a user column class, a Livewire table component and a table class from Filament's [`stubs/`](../../../vendor/filament/tables/stubs) (`ColumnView.stub`, `LivewireTableView.stub`), which `packageBooted()` also publishes into the app's `stubs/filament/`.
Only [`make:sylament-column`](makers.md) is ported, and the app-level stub override is [skipped project-wide](../support/makers.md#a-skeleton-is-a-stub-in-the-packages-stubs-directory-and-an-application-cannot-replace-it); `MakeTableCommand` and `MakeLivewireTableCommand` are Unported rows of [the README](README.md#unported).

## Semantics

### An alias resolves where its icon is chosen

A template reads an alias where the markup renders the icon: the table partial for the sort chevrons, the group header's collapse button, the reorder handle and the empty state, the [`SearchField`](../../../packages/tables/templates/components/SearchField/index.html.twig) component for `SEARCH_FIELD`, and the column manager's item list for its own reorder handle.
PHP reads the rest, because the icon is chosen before any template runs: the filter, remove-all-filters, column-manager, grouping and reorder triggers are `Action` objects whose icon is set where the action is built ([`HasFilters`](../../../packages/tables/src/Table/Concerns/HasFilters.php), [`HasColumnManager`](column-manager.md), [`CanGroupRecords`](grouping.md), [`CanReorderRecords`](../../../packages/tables/src/Table/Concerns/CanReorderRecords.php)), and [`IconColumn`](icon-column.md)'s `getTrueIcon()` / `getFalseIcon()` resolve the boolean pair through the icon manager because the fallback has to yield to a `trueIcon()` the caller set.
Either way the alias is overridable end to end.

### The table partial renders Filament's render-hook positions under its host's class

Every position passes the host's class as its one scope, as Filament's pass `$livewire::class`, read through `Table::getLiveComponentClass()` (`@internal`), since Twig has no `::class`; so a hook registered under a host class renders in that host's table only.
`tables::content.before` and `.after` hand the hook `hasPagination` (Filament's `hasRenderPagination()`: a total above zero, or records on the page of a simple paginator, so `false` past a simple paginator's last page, where the port's footer [still renders](table.md#getrecords-unwraps-the-paginator-and-getpaginator-is-the-only-seam-to-it)), `records` (`null` until a lazy-loaded table loads) and `table`, and `tables::header.cell` hands it `column` and `isReordering` and, when it fills, replaces the column's header cell, so a replacement brings its own sort control, as Filament's does.
A pair renders wherever the element holding it renders, whatever the region it brackets shows: `tables::header.before` and `.after`, `tables::toolbar.before` and `.after` and `tables::content.before` and `.after` render on every table, inside `.sy-ta-ctn`; `tables::toolbar.start` and `.end` and the search and column-manager-trigger pairs render inside the toolbar, each only while that element renders; the reorder-trigger and grouping-selector pairs render inside its start group, which renders wherever the toolbar does while it holds a reorder trigger, a toolbar action or the grouping selector, or a hook at one of those four positions is registered under the host's class, as Filament's group renders with every toolbar, an empty group aside; and the selection actions' pair renders inside the banner's second child, the wrapper Filament gives the actions.

### Leaving `@sylament/tables` out of `controllers.json` disables every controller without an error

A consuming app that leaves `@sylament/tables` out of its `assets/controllers.json` gets markup whose controllers never connect, and nothing reports it.
Filament needs Alpine the same way, but the cost here is graded, and some of it is worse than inert:

- **Selection** renders its checkboxes and does nothing, and a `limitList()` cell renders its Show-more and Show-less toggles inert ([text-column.md](text-column.md#the-expand-toggles-render-only-where-there-is-something-to-expand)).
- **A `lazyLoaded()` table** renders its loading indicator and nothing else, forever: the second request that fetches the records is the table controller's `loadTable` call on `connect()`.
- **An editable cell** lets the user change its control and writes nothing, with no request and no error, because the commit is the [editable-cell controller](has-columns.md#one-editable-cell-controller-stands-in-for-filaments-four-column-components)'s `change` action.
- **A grouping selector** never fires, and on a table with `collapsedGroupsByDefault()` the rows the server painted collapsed can never expand ([grouping.md](grouping.md#the-server-paints-the-collapsed-state-where-vendors-alpine-flashes-it-open)).

No test in this repo can enforce the app's `controllers.json`.

## Divergences

### The header and toolbar hooks render in the port's containers and order

Filament renders its header and toolbar containers on every table and hides them on the client ([table.md](table.md#the-partial-emits-no-header-scaffolding-and-only-its-content-wrapper-scrolls)), so a hook inside its toolbar renders on a table with nothing in the toolbar, where the port's toolbar, and every hook inside it, renders only while something goes in it.
Filament's `.fi-ta-header-ctn` holds the header and toolbar pairs, and the port has no such container, so their output lands as children of `.sy-ta-ctn`.
The port keeps its own order and renders the filters above the content after `tables::toolbar.after`, where Filament renders them before `tables::toolbar.before`.

### The bundle registers container services, which Filament's provider has no counterpart for

`TablesServiceProvider` binds nothing into the Laravel container: a Filament `Table` or `Column` is constructed with `new` inside its own `make()`, and Laravel's `app()->make()` fills any constructor dependency by reflection without a registration.
Symfony's container cannot do that, so [`loadExtension()`](../../../packages/tables/src/SylamentTablesBundle.php) registers the tier explicitly, `autowire()` + `autoconfigure()` throughout: a `Columns/{*,Summarizers/*}.php` glob (the brace form reaches the summarizers one directory down and keeps every `Concerns/` out without an exclude list), a `Filters/*.php` glob, a `Grouping/*.php` glob and `->set(Table::class)`.
[`PluralSamples`](../../../packages/tables/src/Translation/PluralSamples.php) is a plain `->set()`, since it has no dependency to autowire and is no component; it is registered because `Table`'s `#[Required]` `setTablePluralSamples()` takes it for the selection banner's plural map ([has-actions.md](has-actions.md#the-selection-count-is-rendered-once-per-plural-category-of-the-catalogues-locale)).

Two more registrations ride along on the same mechanism for a different reason: the `Colors/Components/` globs — `*/*.php` and `*/*/*.php`, one per directory level the policies nest to, since [`TextColumnComponent\ItemComponent\IconComponent`](../translations.md#namespace-segments) sits a level below its item — are `autowire()` + **`public()`**, not `autoconfigure()`.
A color policy is not a component and wants no `sylament.component` tag; what it needs is to survive `Container::get()`, because [`ColorManager`](../support/color-manager.md) resolves a policy from the container by the class-string a template names, and a private service is not reachable that way.
Same rule and same comment as schemas' policy glob.

That is what makes three things work, and each of them is silently wrong without it:

- `autoconfigure()` applies support's `sylament.component` tag, so [`ComponentResolverPass`](../support/component.md#newinstance-routes-every-make-through-a-locator) marks the definitions non-shared and collects them into the class-keyed `ServiceLocator` that `Component::newInstance()` resolves through.
  `make()` therefore returns a container-built, autowired, **non-shared** instance.
- `#[Required]` setters fire on that instance: [`CanAccessProperties::setPropertyAccessor()`](../../../packages/schemas/src/Components/Concerns/CanAccessProperties.php) receives the real `PropertyAccessor` service instead of the `new PropertyAccessor(…)` fallback the trait builds when the setter never ran, and `EvaluatesClosures::setInvoker()` receives the container's `Invoker` instead of one wrapping an empty container.
- Because of the second point, a `records()` closure can type-hint a service — the arm [`has-table.md`](has-table.md#a-records-closure-resolves-public-container-services-by-type) records, together with its one boundary (the `Invoker` holds `service_container`, so only **public** ids resolve).

The `Filters/*.php` glob carries the only `exclude()` in this bundle: [`FilterIndicator`](../../../packages/tables/src/Filters/FilterIndicator.php) is a readonly carrier whose `string` and `array` constructor arguments cannot be autowired, so leaving it in fails the container compile rather than registering something harmless.
`BaseFilter` is **concrete** and registers normally.

The registration is the Symfony-idiom replacement for Laravel's reflective container, not a temporary scaffold.
It is filed as a provider row because the provider is where the responsibility would sit if Laravel needed one, which is also why the row's Ports cell names no Filament source.

### The bundle registers a `sy_render_table()` Twig extension, which Filament has no counterpart for

Filament host templates render a table by handing over the object itself — `Table` extends a `ViewComponent` that implements `Htmlable` ([`ViewComponent.php`](../../../vendor/filament/support/src/Components/ViewComponent.php)), so echoing it in Blade calls `toHtml()`, and a PHP caller calls `render()` directly the way [`EmbeddedTable`](../../../vendor/filament/schemas/src/Components/EmbeddedTable.php) does (`$livewire->getTable()->render()`).
Either way the provider wires nothing.
Twig has no equivalent implicit-render path, so the bundle registers [`TableExtension`](../../../packages/tables/src/Twig/Extension/TableExtension.php) (`sylament_tables.table_extension`, tagged `twig.extension`) supplying `sy_render_table()` — the tables twin of schemas' [`sy_render_schema()`](../../../packages/schemas/src/Twig/Extension/SchemaExtension.php) and actions' [`sy_render_action()`](../actions/actions-bundle.md#the-bundle-registers-a-sy_render_action-twig-extension-which-filament-has-no-counterpart-for), with the wiring mirrored deliberately: support's `sylament_support.component_extension` is constructor-injected, and the function registers with `needs_environment` + `needs_context`.
It reads the host from the render context (`context['this']`, the UX LiveComponent that owns the table), throws a `RuntimeException` when that is missing or is not an [`InteractsWithTable`](../../../packages/tables/src/Contracts/InteractsWithTable.php), and delegates to support's `ComponentExtension::renderComponent()`.

One shape difference from its two siblings, and it is not an omission: **there is no name argument**.
`sy_render_schema(name = 'schema')` and `sy_render_action(name)` select one of many, where a host has exactly one table — [`HasTable::getTable()`](has-table.md) takes no key and caches a single instance.
Adding a parameter nothing could vary would be API noise.
It is recorded in the [translations table](../translations.md#names-with-no-filament-source) as a name with no Filament source, alongside the reason `sy_render_schema()`/`sy_render_action()` are not renames either.

### The manifest declares `ext-mbstring`

`packages/tables/composer.json` requires `ext-mbstring`, which Filament's tables manifest does not (it declares no extensions at all, inheriting whatever the Laravel app has).
`src/` calls the `mb_*` functions throughout — [`Concerns\CanSearchRecords::getTableSearch()`](../../../packages/tables/src/Concerns/CanSearchRecords.php) trims the raw search term with `mb_trim()`, and the debounce and poll-interval parsers, the summarizers and the column formatters call them too.
Support requires `ext-mbstring` as well, so the root graph always has it, but the [split-repo dependency rule](../actions/actions-bundle.md#every-package-declares-what-its-own-source-needs-transitives-notwithstanding) counts what this package's own source calls, since each package is published standalone and inheriting an extension through a sibling is exactly how a split repo breaks.
`mb_trim()` is used rather than `trim()` deliberately: it is the same [NBSP-and-em-space](../support/helpers.md) semantics `blank()` already applies to user input, so a search box containing only a non-breaking space reads as empty.

### The manifest requires `ext-intl` and two Symfony packages where the call is, and only suggests `league/commonmark`

`ext-intl` is declared on the same grounds as `ext-mbstring`: [`TextColumn`](text-column.md)'s `money()` and `numeric()` and the summarizers format through `NumberFormatter`, which is intl's, so the package that calls it is the package that declares it; the shipped catalogue is the second reason, with the other requires [every catalogue brings](../../internals/dependencies.md#why-a-package-declares-what-a-sibling-already-pulls-in).
Filament declares `ext-intl` too, but on **`filament/support`** rather than on `filament/tables`, and inheriting an extension through a sibling is the shape the split-repo rule exists to stop.
The alternative considered and rejected was a guard around `NumberFormatter` with the two families throwing when intl is absent: a formatting column that throws at render time is worse than a manifest a composer install refuses.

`symfony/html-sanitizer` and `symfony/validator` are required under the [blanket `symfony/*` approval](../../../CLAUDE.md), and both are reached unconditionally — the sanitizer by the `#[Required]` setter of support's [`CanFormatValue`](../support/can-format-state.md#html-sanitizes-in-php-and-markdown-converts-before-it-does), which the column and the summarizers compose, the validator by [`CanBeValidated`](has-columns.md#validation-speaks-symfony-constraints-and-rules-is-not-ported)'s.
Neither is reachable through a sibling: forms requires the validator, but the split-repo rule counts what this package's own `src/` imports.

`league/commonmark` is a **suggest** rather than a require, one of the toolkit's [guarded optional integrations](../../internals/dependencies.md#the-guarded-optionals-and-their-pins).
The guard is a `class_exists()` around the one conversion call, and its failure mode is a `LogicException` naming the package rather than a silent fall-through to raw text ([can-format-state.md](../support/can-format-state.md#markdown-throws-for-the-package-it-suggests-rather-than-falling-through)), which is what makes the softer link safe: `markdown()` is opt-in, and a column that never calls it never reaches the branch.
Upgrading to a require is one line if infolists' `TextEntry` wants markdown too.

### The manifest declares `sylament/forms`

Filament's `filament/tables` requires `filament/forms` and so does ours: a filter's control is a form field, and the editable columns compose forms' concerns (`HasOptions`, `HasStep`, `HasToggleColors` and their kin).
[`Filters\Concerns\HasForm`](../../../packages/tables/src/Filters/Concerns/HasForm.php) types `getFormField(): ?Sylament\Forms\Components\Field` and [`Filter`](base-filter.md) builds a `Checkbox`, so the symbol is imported unconditionally by `src/` — the test the [split-repo dependency rule](../../../.claude/rules/repository/manifests.md) sets for a `require`, not a `suggest`.
No cycle: `sylament/forms` requires `actions`, `schemas`, `support`, `doctrine/orm`, `league/flysystem` and Symfony packages, and nothing in forms references tables.

The `require` buys no CSS classes: `TextInputColumn` and `SelectColumn` render their controls inside support's `InputWrapper` wearing support's `sy-input` and `sy-select-input` skins, and `ToggleColumn` wears support's `sy-toggle*`, [all three filed in support](../forms/styles.md#the-input-select-toggle-and-radio-skins-live-in-support-because-tables-renders-them-too) because tables renders them.
Tables' emitters reach the input skins through support alone, so the `require` of forms buys no CSS class.

The root suite's kernel registers `SylamentFormsBundle` with every other bundle, without which a filter form cannot be built at all.

### Livewire-specific provider responsibilities are dropped, not ported

`packageBooted()` registers six `Testable` mixins — `TestsActions`, `TestsBulkActions`, `TestsColumns`, `TestsFilters`, `TestsRecords`, `TestsSummaries` — whose every method drives a mounted Livewire component through `$this->call()` / `$this->set()`.
The registration is not ported, because there is no Livewire `Testable` to attach to, as actions' [is not](../actions/actions-bundle.md#livewire-specific-provider-responsibilities-are-dropped-not-ported).
The helpers port as real methods on tables' [`Testable`](testable.md), the tester a test drives a live component through; Filament's [`src/Testing`](../../../vendor/filament/tables/src/Testing) files keep their rows in the package README's [Unported table](README.md#unported) until each lands there.

### The assets register through AssetMapper as Stimulus controllers, not as Alpine components

Filament's `packageBooted()` calls `FilamentAsset::register([...], 'filament/tables')` with `Js::make('tables', __DIR__ . '/../dist/index.js')`, whose [`index.js`](../../../vendor/filament/tables/resources/js/index.js) registers the `filamentTable` and `filamentTableColumnManager` Alpine data, plus four `AlpineComponent`s for the editable columns.
Sylament's translation is a [`prependExtension()`](../../../packages/tables/src/SylamentTablesBundle.php) calling the inherited [`SylamentBundle::prependAssetMapper()`](../../../packages/support/src/SylamentBundle.php), which maps `packages/tables/assets/dist` to `@sylament/tables` ([support-bundle.md](../support/support-bundle.md#the-asset-prepend-is-unconditional-and-the-built-directory-imports-every-library-through-the-importmap)).
`packages/tables/assets` is a JS-only pnpm workspace: `dist/` holds the controllers its `package.json` declares, all `fetch: eager`, while `src/styles/` reaches the browser through support's single stylesheet compile.

Each Alpine registration becomes a Stimulus controller: [`table`](table-controller.md) for `filamentTable`, [`column-manager`](column-manager.md) for `filamentTableColumnManager`, [`editable-cell`](has-columns.md#one-editable-cell-controller-stands-in-for-filaments-four-column-components) for the four column components, and [`limited-list`](text-column.md#the-expand-toggles-render-only-where-there-is-something-to-expand) for the inline `x-data` a `TextColumn` list carries, whose state has to survive a morph an Alpine scope minted per render does not.

Every file in [`build-js.mjs`](../../../packages/support/assets/scripts/build-js.mjs)'s output builds per file and unbundled, and the tree's only imports beyond Stimulus are `@symfony/ux-live-component` and `@sylament/support`: `table`, `editable-cell` and `column-manager` import `resolveLiveHost()` from it, and `table` its reorder announcer, so the consuming app's importmap resolves both, exactly as schemas' does ([support's shared module](../support/javascript-module.md#every-package-imports-the-shared-module-bare-so-the-browser-holds-one-instance)).

### The catalogue is Filament's table lang file under the `sylament-tables` domain

`translations/sylament-tables+intl-icu.en.yaml` holds the texts the package renders under Filament's `filament-tables::table.*` key paths, and [loads with no wiring](../../internals/i18n.md#every-package-ships-its-catalogue-in-translations-which-loads-with-no-wiring); `validators.en.yaml` ships the one tables-own validator message, `The value is invalid.`.
Filament's `table.fields.search.indicator` ships nowhere, because the search chips read port-added keys ([the global chip](host-can-search-records.md#search-is-the-global-term-and-one-term-per-column), [the column chips](host-can-search-records.md#the-column-search-chips-follow-the-bags-key-order-and-carry-the-trimmed-term)).
The port-added keys and the English that differs from Filament's are recorded where the code using them is: [has-actions.md](has-actions.md), [table.md](table.md#the-table-partial-renders-no-in-flight-loading-indicator), [column-manager.md](column-manager.md#the-item-list-is-server-rendered-where-vendors-is-an-alpine-x-for), [can-search-records.md](can-search-records.md#a-per-column-search-field-is-named-search-column), [base-filter.md](base-filter.md#the-default-chip-is-one-indicator-state-message), [select-filter.md](select-filter.md#the-options-and-the-placeholder-may-be-messages), [grouping.md](grouping.md#a-groups-label-title-and-description-may-be-messages-and-the-boundaries-compare-the-translated-titles) and [color-column.md](color-column.md#an-unsanitizable-value-paints-nothing-and-a-plain-swatch-names-nothing); the keys it reads from forms and support are [ternary-filter.md](ternary-filter.md#the-arm-labels-and-the-placeholder-may-be-messages)'s and color-column.md's.
