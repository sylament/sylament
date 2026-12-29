---
description: The forms bundle class and its service and asset wiring, plus the select and repeater controllers and the shared scripts of the forms workspace.
ports:
  - vendor/filament/forms/src/FormsServiceProvider.php
  - vendor/filament/forms/src/FakerProvider.php
  - vendor/filament/forms/resources/js/components/select.js
  - vendor/filament/support/resources/js/utilities/select.js
  - vendor/filament/forms/resources/js/utilities/reordering.js
  - vendor/filament/forms/resources/js/components/repeater.js
  - vendor/filament/forms/resources/js/utilities/collapsible-item.js
owns:
  - packages/forms/assets/src/controllers/repeater_controller.ts
  - packages/forms/assets/src/controllers/select_controller.ts
  - packages/forms/assets/src/utils/select.ts
  - packages/forms/src/SylamentFormsBundle.php
---
# SylamentFormsBundle (forms)

[`Sylament\Forms\SylamentFormsBundle`](../../../packages/forms/src/SylamentFormsBundle.php) ports Filament's [`FormsServiceProvider`](../../../vendor/filament/forms/src/FormsServiceProvider.php): Spatie's `PackageServiceProvider` lifecycle becomes a Symfony `AbstractBundle` through [`SylamentBundle`](../../../packages/support/src/SylamentBundle.php).
`configure()` declares the `sylament_forms` tree that [temporary uploads](temporary-uploads.md#the-config-tree-keeps-three-of-livewires-seven-keys) read.
`loadExtension()` loads the `Components/` classes and the `Validation/*Validator.php` constraint validators as services, wires the temporary upload store, and registers [`make:sylament-field`](makers.md) only when MakerBundle is in the kernel; `FormsServiceProvider` binds no container services of its own.
`prependExtension()` registers the built assets under `@sylament/forms`, and the `@SylamentForms` Twig namespace arrives by AbstractBundle/TwigBundle convention with no call at all.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [Bundle registration + `@SylamentForms` view namespace](../../../packages/forms/src/SylamentFormsBundle.php) | [`->hasViews()`](../../../vendor/filament/forms/src/FormsServiceProvider.php) | done | — | [diverges](#the-view-namespace-is-registered-by-symfony-convention-not-by-an-explicit-provider-call) |
| [`Components/` loaded as container-built, non-shared services](../../../packages/forms/src/SylamentFormsBundle.php) (`Components/{*,Repeater/*,TextInput/Actions/*}.php`) | — | done | — | [component model](../../internals/php.md#the-component-model) · [semantics](#the-component-glob-reaches-the-affix-actions-so-their-required-setters-run) |
| [`Validation/*Validator.php` loaded as container services](../../../packages/forms/src/SylamentFormsBundle.php) | — | done | — | [diverges](probes-records.md#unique-and-exists-are-one-dql-probe-behind-a-container-service) |
| [Asset registration under `@sylament/forms`](../../../packages/forms/src/SylamentFormsBundle.php) | [`packageBooted()`](../../../vendor/filament/forms/src/FormsServiceProvider.php) — `FilamentAsset::register()` | done | — | [semantics](#each-fields-script-ships-with-its-field-and-the-bundle-registers-the-built-directory-once) |
| [`sylament--forms--select`](../../../packages/forms/assets/src/controllers/select_controller.ts) over [`utils/select.ts`](../../../packages/forms/assets/src/utils/select.ts) | [`components/select.js`](../../../vendor/filament/forms/resources/js/components/select.js) + [`utilities/select.js`](../../../vendor/filament/support/resources/js/utilities/select.js) | done | — | [diverges](#the-select-controller-binds-a-port-of-filaments-select-utility-to-the-live-host) |
| The select engine's nine vendor methods the port lacks: `setAccessibilityAttributes()`, `updateSelectionSummary()`, `syncActiveDescendant()`, `getFocusOwner()`, `setActiveOption()`, `getEnabledOptions()`, `commitSelectedDisplay()`, `destroyBadgesSortable()` and `showErrorMessage()` | [`utilities/select.js`](../../../vendor/filament/support/resources/js/utilities/select.js) | todo | — | [detail](#the-select-engine-lacks-nine-vendor-methods) |
| [`sylament--forms--repeater`](../../../packages/forms/assets/src/controllers/repeater_controller.ts) | [`Repeater.php`](../../../vendor/filament/forms/src/Components/Repeater.php) — the embedded view's Alpine object · [`components/repeater.js`](../../../vendor/filament/forms/resources/js/components/repeater.js) · [`utilities/collapsible-item.js`](../../../vendor/filament/forms/resources/js/utilities/collapsible-item.js) · [`utilities/reordering.js`](../../../vendor/filament/forms/resources/js/utilities/reordering.js) | done | — | [semantics](#collapsed-state-is-written-only-for-an-item-whose-key-survives-a-load) · [diverges](#the-repeater-controller-owns-the-items-collapse-state-and-bridges-the-drag-control-to-the-reorder-action) · [diverges](#the-repeater-controller-takes-over-a-plain-move-controls-click-to-announce-the-landed-move) |
| The `repeater` controller's sorting pause and failed-move recovery | [`utilities/reordering.js`](../../../vendor/filament/forms/resources/js/utilities/reordering.js) — `setSortingDisabled()`, `resynchronize()` | todo | — | [detail](#sorting-stays-live-through-a-repeater-move-and-a-failed-drag-keeps-its-order) |
| `FakerProvider` and its registration | [`packageRegistered()`](../../../vendor/filament/forms/src/FormsServiceProvider.php) + [`FakerProvider.php`](../../../vendor/filament/forms/src/FakerProvider.php) | blocked | the MarkdownEditor and RichEditor fakers | [detail](#the-faker-provider-returns-the-markdown-and-rich-content-fakers) |
| [`make:sylament-field`, registered behind `hasKernelBundle()`](../../../packages/forms/src/SylamentFormsBundle.php) | [`configurePackage()`](../../../vendor/filament/forms/src/FormsServiceProvider.php) — `hasCommands([MakeFieldCommand])` | done | — | [makers.md](makers.md) |
| `MakeFormCommand`, `MakeLivewireFormCommand`, `MakeRichContentCustomBlockCommand` | [`configurePackage()`](../../../vendor/filament/forms/src/FormsServiceProvider.php), [`packageBooted()`](../../../vendor/filament/forms/src/FormsServiceProvider.php) | todo | — | [detail](#the-remaining-make-commands-are-not-ported) |
| The `stubs/` publishing into the app's `stubs/filament/` | [`packageBooted()`](../../../vendor/filament/forms/src/FormsServiceProvider.php) | skipped | — | [diverges](../support/makers.md#a-skeleton-is-a-stub-in-the-packages-stubs-directory-and-an-application-cannot-replace-it) |
| [Translations (`hasTranslations`)](../../../packages/forms/translations) | [`configurePackage()`](../../../vendor/filament/forms/src/FormsServiceProvider.php) | done | — | [diverges](#the-catalogue-holds-the-keys-forms-code-reads) |
| `Livewire::component('table-select', …)` | [`packageBooted()`](../../../vendor/filament/forms/src/FormsServiceProvider.php) | blocked | the TableSelect field | [detail](#the-table-select-registration-waits-on-the-tableselect-field) |
| `Testable::mixin(new TestsForms)` / `TestsFormComponentActions` | [`packageBooted()`](../../../vendor/filament/forms/src/FormsServiceProvider.php) | skipped | — | [diverges](#livewire-specific-provider-responsibilities-are-dropped-not-ported) |

## Details

### The remaining `Make*` commands are not ported

`MakeFormCommand` and `MakeLivewireFormCommand` generate a form class and a Livewire form component, and `MakeRichContentCustomBlockCommand` a rich-content block, each from Filament's [`stubs/`](../../../vendor/filament/forms/stubs), which `packageBooted()` also publishes into the app's `stubs/filament/`.
Only [`make:sylament-field`](makers.md) is ported, and the app-level stub override is [skipped project-wide](../support/makers.md#a-skeleton-is-a-stub-in-the-packages-stubs-directory-and-an-application-cannot-replace-it); the rest are Unported rows of [the README](README.md#unported).

### The Faker provider returns the markdown and rich content fakers

`packageRegistered()` adds [`FakerProvider`](../../../vendor/filament/forms/src/FakerProvider.php) to every resolved Faker `Generator`.
Its two methods return `MarkdownFaker` and `RichContentFaker`, which live in the `MarkdownEditor` and `RichEditor` subtrees, and neither field has a port.

### Sorting stays live through a repeater move, and a failed drag keeps its order

Filament's `reordering.js` disables the list's Sortable instance from a button move's start, and from a drag's end, until the move is reconciled, and after a failed drag forces a render to recover the server's order ([`reordering.js`](../../../vendor/filament/forms/resources/js/utilities/reordering.js), in `resynchronize()`, `setSortingDisabled()` and the drag arm of its operation handling).
Support's [sortable controller](../support/sortable.md) exposes no pause, so the repeater's items stay draggable while a move's write is in flight, and a failed drag leaves them in the dragged order until the next render, as [the table's](../tables/table.md#sorting-stays-live-through-a-reorder-request-and-a-failed-drag-keeps-its-order) do.
Next step: the sortable pause and order restore the table's entry names, taken by the repeater controller around a tracked move.

### The select engine lacks nine vendor methods

Against the vendored `utilities/select.js` (filament/support v5.12.6) [`utils/select.ts`](../../../packages/forms/assets/src/utils/select.ts) lacks nine methods, and carries five of its own: `addSingleBadge()`, `hasAvailableOptions()`, `refreshLabels()`, `rememberLabels()` and `replaceOptions()`, so the port is not vendor's method list in vendor's order.
Five belong to vendor's combobox, which [select.md](select.md#the-engine-carries-the-fields-attributes-on-the-button-alone) tracks as one gap: `setAccessibilityAttributes()`, `updateSelectionSummary()`, `syncActiveDescendant()`, `getFocusOwner()` and `setActiveOption()`, because the port's search input sits inside the listbox and the active option is announced from the dropdown.
`getEnabledOptions()` is vendor's list of options a key press may land on, empty while searching or while the list is hidden, and the port reads `aria-disabled` inside its own navigation instead.
`commitSelectedDisplay()` swaps the repainted chips in one `replaceChildren()` and returns focus to the chip's button, or to the focus owner while open, so a repaint cannot drop the focus a keyboard user held on a chip; the port repaints in place and keeps no such carry.
`destroyBadgesSortable()` is a one-line helper; the port runs the same `this.sortable?.destroy()` inline at each call site.
`showErrorMessage()` shows the failed-options message (`errorMessage`, written into the dropdown message and the status region) when a search request rejects; the port logs the error to the console, restores the original options and shows the user no message.
**Next step:** port the combobox half with the select.md gap, then `getEnabledOptions()`, `commitSelectedDisplay()` and `showErrorMessage()` with their messages as server-rendered values; the sortable helper needs no port.

### The table-select registration waits on the TableSelect field

`packageBooted()` registers the `table-select` Livewire component (`Livewire::component('table-select', TableSelectLivewireComponent::class)`).
It is wanted for parity once the TableSelect field exists: the field, its `ModalTableSelect`, and a UX LiveComponent host in place of the Livewire component.

## Semantics

### Each field's script ships with its field, and the bundle registers the built directory once

Filament's `packageBooted()` registers one `AlpineComponent` per field script with `FilamentAsset::register([...], 'filament/forms')`: `builder`, `checkbox-list`, `code-editor`, `color-picker`, `date-time-picker`, `file-upload`, `key-value`, `markdown-editor`, `rich-editor`, `select`, `slider`, `tags-input` and `textarea`.
The port's translation is one [`prependExtension()`](../../../packages/forms/src/SylamentFormsBundle.php) calling the inherited [`SylamentBundle::prependAssetMapper()`](../../../packages/support/src/SylamentBundle.php), which registers `packages/forms/assets/dist` as `@sylament/forms` in AssetMapper ([support-bundle.md](../support/support-bundle.md#the-asset-prepend-is-unconditional-and-the-built-directory-imports-every-library-through-the-importmap)).
Each script is a Stimulus controller that ships with its field and needs no further wiring.
The ported ones are `checkbox-list` ([checkbox-list.md](checkbox-list.md#the-controller-is-the-only-behavior-and-no-test-in-this-repo-runs-it)), [`file-upload`](file-upload.md#the-file-upload-controller-imports-filepond-and-is-the-only-lazy-controller), `key-value` ([key-value.md](key-value.md#the-controller-is-a-reorder-bridge-and-a-focus-guard-not-a-row-store)), [`select`](#the-select-controller-binds-a-port-of-filaments-select-utility-to-the-live-host), `tags-input` ([tags-input.md](tags-input.md#the-chip-list-is-client-owned-after-the-first-paint)) and `textarea` ([textarea.md](textarea.md#the-sizer-grows-on-input-floors-at-the-initial-height-and-never-measures-a-hidden-control)).
`date-time-picker` belongs to a field that exists and waits with [the JS calendar](can-be-native.md#nativefalse-throws-rather-than-falling-back-to-the-native-control); the rest belong to fields with no port.
The `repeater` and `text-input` controllers have no entry in that list: Filament embeds the repeater's Alpine object in the component's own view, and its reveal and copy are `x-data` on the field plus an `alpineClickHandler()` per action.

Every controller builds per file, and the `select` engine builds to `dist/utils/select.js`, which the `select` controller imports relatively; the third-party libraries stay bare specifiers the application's importmap resolves, each declared under this package's `symfony.importmap` ([how a library reaches the application](../../internals/assets.md#how-does-a-library-reach-the-application)).

### Collapsed state is written only for an item whose key survives a load

A random-uuid item's key differs at the next load, so an entry stored under it can never be read back and is never removed.
The [item partial](../../../packages/forms/templates/partials/Repeater/index.html.twig) therefore renders `data-sylament--forms--repeater-persistable` on an item of a persisting repeater only when its key is stable.
In a relationship repeater only a record's key (`record-`) is stable, because an unsaved item, whatever minted its key, reloads under a `record-` key after a save and is gone without one.
Otherwise a positional key (`generateUuidUsing(false)`) or one a `generateUuidUsing()` closure mints is stable.
The controller's `#setCollapsed()` writes storage only for an item carrying the marker; the read in `#stamp()` is unchanged.
Filament writes for every item, so its storage fills with entries nothing reads.

### The engine renders at most `optionsLimit` options, groups counted by their options
The [Select partial](../../../packages/forms/templates/partials/Select/index.html.twig) emits `getOptionsLimit()` as the controller's `optionsLimit` value, and [`renderOptions()`](../../../packages/forms/assets/src/utils/select.ts) in `utils/select.ts` stops once that many options are in the list, exactly as Filament's engine does.
A group's options count one by one, and the group that crosses the limit is cut to the remaining slots, so a group heading is never rendered empty.
In a multiple select an already-selected option is skipped before it counts, so the limit caps the choosable options shown and the chips stay outside it.
A limit of `0` or less shows every option.
The cap applies to whatever the engine holds, the static options as much as a search's results; the relationship query's own `LIMIT` is a separate cap on what the server sends ([the relationship search arm](has-relationship.md#the-relationship-search-arm-runs-a-like-per-column-over-the-scoped-option-query)).

### The component glob reaches the affix actions, so their `#[Required]` setters run

`loadExtension()` registers every class matching `Components/{*,Repeater/*,TextInput/Actions/*}.php` as an autowired service.
The `TextInput/Actions/*` arm is what makes `ShowPasswordAction`, `HidePasswordAction` and `CopyAction` container-built, so their `#[Required]` icon-manager setter runs and a registered alias replaces their icon ([text-input.md](text-input.md#the-affix-actions-resolve-their-own-icons)).

## Divergences

### The view namespace is registered by Symfony convention, not by an explicit provider call

Filament calls `->hasViews()` to register its Blade namespace.
The bundle registers nothing for it: `AbstractBundle::getPath()` returns `packages/forms`, and TwigBundle auto-maps `packages/forms/templates` → `@SylamentForms`.
The wiring is therefore invisible in the bundle, which is intentional and the reason the field classes can set `$template = '@SylamentForms/partials/TextInput/index.html.twig'` with no explicit twig path config.
Same divergence as [schemas-bundle.md](../schemas/schemas-bundle.md#the-view-namespace-is-registered-by-symfony-convention-not-by-an-explicit-provider-call).

### The select controller binds a port of Filament's select utility to the live host

Filament ships a first-party select control of about 2,450 lines ([`support/…/js/utilities/select.js`](../../../vendor/filament/support/resources/js/utilities/select.js), Floating UI + SortableJS) that the forms Alpine component ([`resources/js/components/select.js`](../../../vendor/filament/forms/resources/js/components/select.js)) instantiates with `$wire.$entangle` for state and `$wire.callSchemaComponentMethod` for search.
Sylament ports that utility as [`utils/select.ts`](../../../packages/forms/assets/src/utils/select.ts), every vendor method under its own name except the [nine it does not carry](#the-select-engine-lacks-nine-vendor-methods), and replaces only the Alpine wrapper: [`select_controller.ts`](../../../packages/forms/assets/src/controllers/select_controller.ts) is the Stimulus binding that constructs the engine and joins it to the host live component.
A port beats an integration over a third-party engine such as Tom Select, because the vendor utility answers by construction what such an integration pays for by hand: the flip-and-shift positioning, the chip reorder, the max-items announcement, the `$order`/`$id` carry, and the class settings that skin a foreign DOM.
The modal escape is not the engine's doing: vendor clips inside its modals, and ours escapes them through [support's fixed positioning context](../support/modal.md#the-modal-is-a-fixed-positioning-context).

`symfony/ux-autocomplete` was weighed for the select control and declined.
Its Stimulus controller fetches results with a headerless GET, which cannot reach a live action; its one override seam would replace everything this controller exists to build; and it would put a second engine into every consumer's importmap beside the port's own libraries.
Its `{value, text}` payload shape is not adopted either: the results never leave our own JavaScript, so the option payload stays Filament's ([select.md](select.md#transformoptionsforjs-casts-a-markup-label-to-text)).

- **The engine lives in forms, and ships as `dist/utils/select.js`.**
  `utils/select.ts` is filed here because forms is its only consumer; it moves into support's shared module on the second one, under [the promotion rule](../../internals/assets.md#why-is-every-shared-utility-one-module-in-support).
  Tables' `SelectColumn` does not trigger the promotion: tables ships it [native-only](../tables/select-column.md), a plain `<select>` with no JS control of its own, so the engine has exactly one consumer.
  Vendor's `columns/select.js` does import the same utility, so the trigger returns when the searchable and relationship arms land, which is the deferral that row is blocked on, not a separate one.
  The `select` controller imports it relatively, which AssetMapper resolves as a sibling asset with no importmap entry; its bare `@floating-ui/dom` and `sortablejs` imports resolve through the entries forms declares.
- **It binds to the host by hand.**
  The JS-branch `<select>` carries no `data-model` (a `<select data-model>` under `SetValueOntoModelFieldsPlugin` writes the DOM value *back* into the value store after every render, resetting an option the render did not know about); the controller reads the Stimulus values the [Select template](../../../packages/forms/templates/partials/Select/index.html.twig) emits (`key`, `statePath`, `modelBinding`, `options`, `selectedOptions`, `canSelectPlaceholder`, `searchable`, `dynamicSearchResults`, `initialNoOptionsMessage`, `searchDebounce`, `optionsLimit`, `maxItems`, `maxItemsMessage`, `htmlAllowed`, `labelsWrap`, `position`, `reorderable`, `searchFields`, `placeholder`, `searchPrompt`, `searchingMessage`, `noSearchResultsMessage`, `noOptionsMessage`, `loadingMessage`, `badgeClass`; `maxItems` and `position` are omitted when unset, so the controller reads `hasMaxItemsValue` / `hasPositionValue`), and calls `component.set(statePath, value, render, debounce)` itself from the engine's `onStateChange`.
  `statePath` is the only string ever handed to the value store; `modelBinding` (`getDataModel()`'s directive) is parsed once for its modifiers only: `norender|` ⇒ no render, `debounce(N)|` ⇒ `parseInt`, `on(change)|` and the bare path ⇒ render at once.
  A multiple value is written as a **copy** of the engine's array (`ValueStore.set()` reports "unchanged" on reference identity, which would stop a `live()` multi-select after its first change) and a null single state as `''`.
  The engine is constructed only after [`resolveLiveHost()`](../support/javascript-module.md#resolvelivehost-throws-at-once-without-a-live-root-and-waits-at-most-2000-ms-for-its-connect) resolves the closest live root, which waits for that root's own `live:connect` when the live controller has not registered yet; the host's `ExternalMutationTracker` must be observing when the engine inserts its container, or the first morph removes it.
  There is no "before the host is reachable" fallback: a `<select>` outside any live component throws.
  Nor is there one for a missing controller: a page whose `assets/controllers.json` leaves out forms' `select` block renders a JS-branch select (`searchable()`, `multiple()`, `native(false)` or `allowHtml()`) as a plain `<select>` that neither searches nor sends what the user picked, with no error; a select that is none of those four is native, binds through its own `data-model`, and needs no JavaScript.
  The `<select>` itself stays as the inert carrier: the controller takes its `id` for the engine's combobox button and restores it on disconnect ([the id handoff](select.md#the-hidden-select-lends-its-id-to-the-combobox-button)), hides it with an inline `display: none` (the stylesheet's `select.sy-select-input` rule sets `display: block`, which outranks the UA's `[hidden]` rule), and the engine inserts its container as the `<select>`'s next sibling, so the tracker records a client-added sibling and every morph keeps it.
  When the `<select>` carries `sy-select-input-has-inline-prefix` the controller puts `sy-fo-select-ctn-has-inline-prefix` on that container, which carries the inline-prefix padding onto the engine's markup.
- **The server render is the option and selection truth.**
  The controller passes `hasDynamicOptions: false` and `getOptionsUsing` / `getOptionLabelUsing` / `getOptionLabelsUsing` all `null`, so the engine's own fetch fallbacks are never reached; only `getSearchResultsUsing` leaves the browser.
  Labels arrive through the render instead: `selectedOptions` seeds `initialOptionLabel` (single) or `initialOptionLabels` (multiple) at construction and is written into the engine's `labelRepository`, its value→label memo, by `rememberLabels()` at construction and again on every re-sync.
  That is also why [`loadingMessage()` has no render site](select.md#loadingmessage-has-no-render-site): the dynamic-options open fetch it accompanies in Filament does not exist here.
- **Every host render re-syncs the control** (`component.on('render:finished')`, plus the `sy:select-refresh-selected-option-label` browser event, accepted only when `event.target` is the host root and `detail.statePath` matches).
  The re-sync is four steps.
  `replaceOptions()` hands the engine the freshly rendered pool: it always becomes `originalOptions` and refills the label repository, but the visible list is re-rendered only when the pool actually changed *and* no search query is typed; under an active query the results on screen are left alone and the new pool waits for the next clear, and the changed-pool guard is what stops an unrelated render from dropping keyboard focus out of an open list.
  `rememberLabels()` then refills the repository from `selectedOptions`.
  The value store's entry for `statePath` is normalized to the strings the engine compares (single: `''` or `String(v)`; multiple: the non-blank entries as strings) and written onto the engine only when it differs **structurally**: as an ordered list under `reorderable()`, where the order is state and a server render holding the same values in another order must re-sync the chips, and as a multiset otherwise, so an unrelated render does not rebuild the chips over a mere reordering; after a drag the engine has already written the new order out, so the next render matches and nothing is rebuilt.
  Finally `disabled` follows the `<select>` through `disable()` / `enable()`, and the `<select>`'s `aria-describedby`, `aria-invalid` and `aria-required` are mirrored onto the combobox button (here and at construction), since the hidden `<select>` is out of the accessibility tree; Filament's engine writes these onto its button and its search input from its template's accessibility payload, and the search input's half is [unported](select.md#the-engine-carries-the-fields-attributes-on-the-button-alone).
  The refresh event runs that same re-sync and then `refreshLabels()`, which repaints the selection and its option row from the repository the render just refilled.
- **Search is a live round-trip through the schema-method seam.**
  With `dynamicSearchResults`, `getSearchResultsUsing` is `callSchemaComponentMethod(component, key, 'getSearchResultsForJs', {search})`; everything around it is the engine's, ported verbatim: the `searchDebounce` timer, the `activeSearchId` guard that drops a stale response, the searching / no-results messages, the reset to `originalOptions` when the query is emptied, the `console.error` and pool restore on a rejected call (the host has already surfaced the failure through its own error overlay), and the local `filterOptions()` over `searchableOptionFields` for a searchable select with no dynamic arm.
- **The helper is support's, imported from the shared module.**
  [`callSchemaComponentMethod`](../support/javascript-module.md#the-schema-component-method-helpers-live-in-supports-shared-module) is imported as the bare specifier `@sylament/support`, which the workspace resolves through a `"@sylament/support": "workspace:*"` devDependency and support's `sylament-source` export condition, and the application's importmap through the entry support declares.
  It ships as that verbatim specifier, so `select` and every other package reach the one module instance ([why](../../internals/assets.md#why-is-every-shared-utility-one-module-in-support)).
- **Reorder is the `reorderable` value.**
  The controller passes it as `isReorderable` at construction and, because Stimulus calls a value's changed callback on every morph that rewrites it, `reorderableValueChanged()` flips the engine's flag and rebuilds the badges (Filament re-keys the whole control on that flag instead).
  The engine does the rest: a SortableJS instance on the badges container, `animation: 150`, whose `onEnd` reads the `[data-value]` order back out of the DOM and reports it through `onStateChange`, so the drag writes straight to the value store like any other change.
- **The port corrects seven vendor defects and drops one listener.**
  The seven (the badge remove buttons' dead disabled selector, `enable()` adding the disabled class to the clear button, the un-destroyed `Sortable` and a positioning frame left queued past `destroy()`, `form.submit()` where `requestSubmit()` is meant, the label `<span>` dropped from an updated plain-text option, an option value interpolated raw into a `querySelector` selector, and an emptied search box that let an in-flight search land on it) are recorded with their reasoning in [select.md](select.md#the-engine-port-corrects-defects-the-vendor-engine-carries).
  The drop is vendor's `filament-forms::select.refreshSelectedOptionLabel` **window** listener and its `livewireId`: the refresh reaches us as a host browser event the controller matches, so the engine has no Livewire-era hook at all.
  Positioning is otherwise vendor's, including the two opt-in context classes; support's modal stamps `sy-fixed-positioning-context`, which is what lets the dropdown [flip and escape a modal's overflow](select.md#the-dropdown-flips-and-escapes-the-modal).
  An indexed read of an option goes through `elementAt()`, which throws on an index out of range, because `noUncheckedIndexedAccess` types such a read as possibly `undefined`.
- **`disconnect()`** unhooks `render:finished` and the refresh listener (the host outlives a hidden field, a removed repeater row, a closed modal), `destroy()`s the engine (which removes its own listeners, its Sortable and its container), and restores the `<select>`'s `id` and default `display`.
  No markup snapshot is needed: the engine never touches the `<select>`'s children, which is the whole reason its container is a sibling.
  It runs too late for the render that removes the field, so the re-sync itself returns once the `<select>` has left the document ([why](../../internals/assets.md#why-must-a-controller-repaint-from-the-live-components-data)).
- **Dependencies.**
  `@floating-ui/dom` and `sortablejs`, both MIT, are `devDependencies` of the workspace (their types, and the CSS build) and `symfony.importmap` entries (`^1.8.0`, `^1.15.7`), imported bare by the engine, with `@hotwired/stimulus` and `@symfony/ux-live-component` (dev **and** peer at `^3.2.0`, the actions precedent) beside them; support declares the same two names at the same ranges for its own controllers, and the application's importmap holds one entry per name, so a SortableJS plugin an application mounts reaches the engine's instances too.
  The libraries' licenses travel with the packages the application downloads; nothing of them is inlined, so no banner heads a dist file.
  `@types/sortablejs` is dev-only (sortablejs ships none).
- **No test in this repo runs the controller or the engine.**
  The [`checkbox-list` note](checkbox-list.md#the-controller-is-the-only-behavior-and-no-test-in-this-repo-runs-it) applies verbatim, and a JS rig was weighed for the engine and declined: its verification is the reviewer's method-by-method diff against vendor's `select.js` plus the demo's browser pass.

### The repeater controller owns the items' collapse state and bridges the drag control to the reorder action

[`repeater_controller.ts`](../../../packages/forms/assets/src/controllers/repeater_controller.ts) is `sylament--forms--repeater`, the port of the client half of Filament's repeater Alpine object ([`Repeater.php`'s embedded view](../../../vendor/filament/forms/src/Components/Repeater.php)).
It reads four Stimulus values, `key` (the schema component key, the only string ever handed to the host), `persist` (whether collapse state survives a reload), `movedMessage` (the [move announcement](#the-repeater-controller-takes-over-a-plain-move-controls-click-to-announce-the-landed-move)'s token message) and `locale` (the page's locale the move announcement formats its numbers in), and three targets, `item`, `reorderStatus` and `reorderDescription`.
The default-mode [Repeater partial](../../../packages/forms/templates/partials/Repeater/index.html.twig) stamps the `item` target, and the collapse actions, on every item `<li>` of a collapsible repeater; the simple and table partials bind the controller for the drag bridge and the move announcement alone.
These methods carry the behavior:

- `toggleItemFromHeader`, bound on the item header's `click`, ignores clicks that landed inside `.sy-fo-repeater-item-header-start-actions` or `.sy-fo-repeater-item-header-end-actions`, so the reorder, clone and delete buttons are not also a collapse toggle.
  The [Section controller's `toggleFromHeader()`](../../../packages/support/assets/src/controllers/section_controller.ts) is the precedent.
- `toggleItemFromButton`, bound on the collapse/expand button pair's `click`, calls `event.stopPropagation()` **by hand** rather than taking the action option: `:stop` needs Stimulus 3.2 and the workspace's peer range is `^3.0`.
  Its comment is kept for parity with the Section controller, which carries the same line for the same reason.
- `expandItem`, bound on the item's own `sy:expand` event, is the non-bubbling per-ancestor reveal the [schema root dispatches after a validation failure](../schemas/schemas-bundle.md#the-syexpand-walk-and-the-two-window-events-either-side-of-it).
  `event.currentTarget` is the element carrying the `data-action`, so the item resolves without a detail payload.
- `collapseAll` / `expandAll`, bound on the two actions-bar buttons, walk `this.itemTargets`.
  Stimulus scopes targets and actions to the nearest controller of the same identifier, so a nested repeater collapses only its own rows.
- `reorder` is the drag bridge, below.
- The capture-phase click listener `connect()` adds is the move take-over, in [its own entry](#the-repeater-controller-takes-over-a-plain-move-controls-click-to-announce-the-landed-move).

**The collapse state is an attribute the controller stamps, not a class the server owns.**
Each item carries `data-collapsed="true"|"false"` from the moment this controller sees it; the server-rendered `sy-collapsed` class is **first paint only** and is read exactly once, as the seed for that stamp.
The reason is UX LiveComponent's `ExternalMutationTracker`: it replays a client mutation over a morph only when it recorded one, and it records neither of the two writes the obvious implementation would make.
`handleGenericAttributeMutation()` bails on `newValue === oldValue`, so re-`setAttribute`ing the value already there is nothing; `handleClassAttributeMutation()` diffs the old and new token lists, so `classList.add()` of a class the element already carries is nothing either.
A `null → "true"` attribute write is the one shape the tracker reliably records, which is why `#stamp()` writes the attribute on first sight even when the value it writes is `"false"`, and why `#setCollapsed()` never touches the class.
The stamp is guarded on `hasAttribute()`, so an item the morph patched **in place** keeps whatever the user last chose, while an item the morph **re-created** arrives unstamped and is re-seeded from its server class.
`#isCollapsed()` mirrors that fallback order (attribute, then class).

Items are stamped from two places, and the redundancy is deliberate: `itemTargetConnected()` covers rows the server adds later, and the `connect()` loop is the belt-and-braces pass.
On Stimulus 3.2.2 the `connect()` loop always runs second, because `Context.connect()` starts the target observer *before* it calls `controller.connect()`, but `#stamp()` is idempotent, so the order is not load-bearing either way.
`connect()` also `uncloak()`s the root, which is how a `persist`ing repeater avoids showing every item expanded for one frame before storage is read.

Persistence is `window.localStorage` under `repeater-<key>-<itemKey>-isCollapsed` (`itemKey` from the item's `data-item-key`), written by `#setCollapsed()` only for an item that carries the persistable marker ([semantics](#collapsed-state-is-written-only-for-an-item-whose-key-survives-a-load)), and read once per item in `#stamp()`.
Both accessors are the Section controller's `try`/`catch` helpers verbatim, including their two comments: a browser with storage disabled falls back to the server's default and still collapses, it just does not remember.

**Reorder goes through the host, not through the DOM.**
The `<ul>` / `<tbody>` carries `data-action="sy:sortable-end->sylament--forms--repeater#reorder"`, so [support's drag control](../support/sortable.md) hands this controller the new key order in the event's `detail.items`.
A non-array detail returns silently; otherwise the controller takes the host `connect()` resolved, or resolves it through `resolveLiveHost()`, which throws when there is no live root above the list, and calls `component.action("mountAction", { name: "reorder", arguments: { items }, context: { schemaComponent: this.keyValue } })`, the repeater's own `reorder` action mounted against its schema component, tracked by the announcer when the detail names the dragged item and its two indices.
Every list that drags also announces its moves, so it resolves the host at connect through [`resolveLiveHost()`](../../../packages/support/assets/src/utils/live_host.ts), which waits out the `live:connect` race, because the announcer listens for the host's errors before any request; a drag that lands before that resolve is sent without being announced.

It ships **per file**: the built `dist/controllers/repeater_controller.js` keeps `@hotwired/stimulus` and `@sylament/support` (the cloak, live-host and reorder-announcer helpers) as verbatim specifiers, which the consuming app's importmap resolves; `@symfony/ux-live-component` is both a dev and a peer dependency of this workspace, and the controller imports it for a type only.
Its `symfony.controllers` entry is `fetch: eager`.

**No test in this repo runs it**: the [`checkbox-list` note](checkbox-list.md#the-controller-is-the-only-behavior-and-no-test-in-this-repo-runs-it) applies verbatim, and verification is the reviewer's line-by-line read against the vendor Alpine object plus the demo's browser pass.

### The repeater controller takes over a plain move control's click to announce the landed move

A list rendering the [reordering layer](repeater.md#a-drag-only-list-renders-its-move-buttons-visually-hidden-and-hides-its-handle-behind-them) carries the `movedMessage` value, the catalogue's `components.repeater.reordering.moved` with `label`, `position` and `count` set to `__LABEL__`, `__POSITION__` and `__COUNT__`.
On `connect()` such a list resolves its host and builds a [`ReorderAnnouncer`](../tables/table-controller.md#a-move-is-announced-once-its-own-request-lands-from-a-token-message) over its `reorderDescription` targets, its `reorderStatus` target, that value and the `locale` value the position and count are formatted in, with `restoreFocus`, which the table leaves off; Stimulus scopes both targets to the nearest repeater, so a nested list announces only its own items.
A capture-phase click listener on the root then takes a click on one of its own move controls that is enabled, carries `data-reorder-action`, and whose own `live#action` wiring still mounts the action that attribute names: it stops the event before UX's action sees it and sends the same `mountAction` call, rebuilt from the control's `data-live-*-param` attributes as Stimulus reads them, through the announcer's `track()`, as `reordering.js` takes over a plain `mountAction(…)` control ([`reordering.js`](../../../vendor/filament/forms/resources/js/utilities/reordering.js)).
Filament's script lets the click through and recognizes its request in a Livewire message hook; UX has none, so the controller sends the request itself to hold the promise UX resolves once the re-render is morphed in.
A drag is tracked the same way from the [sortable](../support/sortable.md) `end` detail, its prior order rebuilt with `orderBeforeDrag()`, as `reordering.js` begins one on the drag's `start`.
Once the move lands, the moved message is written only when the item's index among the keys both orders share changed (`reconcile()`), and focus passes to the moved item's same-direction enabled move control, else its other one, while it is still on the pressed control or the body; a visually hidden control's press passes focus nowhere, as Filament's `data-reorder-hidden` test does.
Filament's hand-on falls back to the item itself, labeled by its description, and to the root for an item gone from the list; the announcer has neither, and a plain move always leaves its item an enabled control in a list of two or more.
Filament drops the hand-on as soon as a pointer goes down elsewhere, Tab is pressed or focus moves; the announcer reads where focus is once the move lands instead.
While a move waits, the announcer drops a further take-over, as Filament's script refuses it; a control the server left unmarked keeps its own click even then, where Filament's refuses every move control.
**No test in this repo runs the take-over or the announcement** (`no harness`): the render tests pin the hooks it reads, and the rest is the reviewer's read against `reordering.js` plus the demo's browser pass.

### Livewire-specific provider responsibilities are dropped, not ported

`packageBooted()` calls `Testable::mixin()` twice (`TestsForms`, `TestsFormComponentActions`), attaching Livewire `Testable` mixins reached through `__call()`.
The registration is not ported, because there is no Livewire `Testable` to attach to; the helpers are, as real methods: [`TestsForms`](tests-forms.md) is a trait on actions' [`Testable`](../actions/testable.md), the tester a test drives a live component through.
`TestsFormComponentActions` is a per-location adapter family over actions' helpers, which `TestAction::schemaComponent()` replaces, so its row in the [package README](README.md#unported) stays todo.

### The catalogue holds the keys forms' code reads

The bundle [wires nothing](../../internals/i18n.md#every-package-ships-its-catalogue-in-translations-which-loads-with-no-wiring), and `sylament-forms+intl-icu.en.yaml` holds every text the ported components render.
Its port-added keys and its English differences are recorded where the code using them is: [file-upload.md](file-upload.md#the-user-facing-text-is-catalogue-messages), [tags-input.md](tags-input.md) and [can-be-searchable.md](can-be-searchable.md).
Filament's keys for the unported surface ship nowhere until a host exists: `Builder`, `RichEditor`, `MarkdownEditor`, `ColorPicker` and `ModalTableSelect` (`modal_table_select.*`).
Some keys of ported fields ship nowhere because no ported branch renders them: `select.error_message`, `file_upload.placeholder` and the date-time picker's `month_select`, `year_input`, `hour_input`, `minute_input` and `second_input` labels, which belong to Filament's JS pickers and panels.
`tags_input.actions.delete.label` is replaced by a port-added key ([tags-input.md](tags-input.md)).
The one text a component renders as a literal is `Select::boolean()`'s placeholder `-`, a symbol Filament passes as a literal too.
`validators.en.yaml` holds the English id of each constraint message in `Validation/`, the `notRegex()` and `notIn()` messages, the tampering refusal ([file-upload.md](file-upload.md#the-user-facing-text-is-catalogue-messages)) and the `prohibits()` message ([can-be-validated.md](can-be-validated.md)).
*This value should not be blank.* and *This value is not a valid date.* are Symfony's own and need no entry.
Filament's `validation.distinct.*` keys word the same refusal differently, and the toolkit's English wins.
