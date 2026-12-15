---
description: The schemas bundle class, its asset workspace and utilities, the icon aliases, and the Stimulus controllers that replace Filament's schemas Alpine scripts.
ports:
  - vendor/filament/schemas/src/SchemasServiceProvider.php
  - vendor/filament/schemas/src/View/SchemasIconAlias.php
  - vendor/filament/schemas/resources/js/index.js
  - vendor/filament/schemas/resources/js/components/actions.js
  - vendor/filament/schemas/resources/js/components/tabs.js
  - vendor/filament/schemas/resources/js/components/wizard.js
owns:
  - packages/schemas/assets/src/controllers/
  - packages/schemas/src/SylamentSchemasBundle.php
  - packages/schemas/src/Twig/SchemasIconAlias.php
---
# SylamentSchemasBundle (schemas)

[`Sylament\Schemas\SylamentSchemasBundle`](../../../packages/schemas/src/SylamentSchemasBundle.php) ports Filament's [`SchemasServiceProvider`](../../../vendor/filament/schemas/src/SchemasServiceProvider.php) (recorded rename `SchemasServiceProvider` → `SylamentSchemasBundle`; Spatie's `PackageServiceProvider` lifecycle becomes a Symfony `AbstractBundle` via [`SylamentBundle`](../../../packages/support/src/SylamentBundle.php)).
It registers the components and `Schema` as autowired services, the two colour policies, the [`SchemaExtension`](schema-extension.md) Twig extension, the state [`PropertyAccessor`](property-accessor.md), the [`RecordTypeReader`](record-type-reader.md), the [`AssociationReader`](association-reader.md) and, only when MakerBundle is in the kernel, the [`make:sylament-component`](makers.md) maker, maps the built JS under `@sylament/schemas`, and inherits the `@SylamentSchemas` Twig namespace by AbstractBundle/TwigBundle convention.
The reader rows live in their own files.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [SchemaExtension → `twig.extension`](../../../packages/schemas/src/SylamentSchemasBundle.php) | [`configurePackage()`](../../../vendor/filament/schemas/src/SchemasServiceProvider.php) | done | — | — |
| [state PropertyAccessor service](../../../packages/schemas/src/SylamentSchemasBundle.php) | — | done | — | [diverges](#the-bundle-wires-a-state-propertyaccessor-that-filaments-provider-never-had) |
| [`Components/`, `Tabs/`, `Wizard/` and `Schema` as autowired services](../../../packages/schemas/src/SylamentSchemasBundle.php) | — | done | — | [component.md](../support/component.md#newinstance-routes-every-make-through-a-locator) |
| [`Colors/Components/` policies as public services](../../../packages/schemas/src/SylamentSchemasBundle.php) | — | done | — | — |
| [`@SylamentSchemas` view namespace](../../../packages/schemas/src/SylamentSchemasBundle.php) | [`->hasViews()`](../../../vendor/filament/schemas/src/SchemasServiceProvider.php) | done | — | [diverges](#the-view-namespace-is-registered-by-symfony-convention-not-by-an-explicit-provider-call) |
| [Asset registration](../../../packages/schemas/src/SylamentSchemasBundle.php) (the `@sylament/schemas` workspace + `prependExtension()`) | [`packageBooted()`](../../../vendor/filament/schemas/src/SchemasServiceProvider.php) | done | — | [semantics](#the-asset-prepend-needs-the-built-dist-to-exist) · [diverges](#the-schemas-package-has-a-js-workspace-of-its-own) |
| [`sylament--schemas--schema`](../../../packages/schemas/assets/src/controllers/schema_controller.ts) — the root schema's validation-error reveal and client-state reset | [`resources/js/index.js`](../../../vendor/filament/schemas/resources/js/index.js) (`filamentSchema`) | done | — | [diverges](#the-controllers-are-the-alpine-data-objects-rewritten-as-stimulus) · [semantics](#no-test-in-this-repo-runs-the-controllers) · [template protocol](#template-protocol) · [semantics](#the-syexpand-walk-and-the-two-window-events-either-side-of-it) |
| [The document `invalid` listener](../../../packages/schemas/assets/src/controllers/schema_controller.ts) — a hidden invalid control reveals its containers | [`resources/js/index.js`](../../../vendor/filament/schemas/resources/js/index.js) (the capture-phase `invalid` listener) | done | — | [semantics](#a-hidden-invalid-control-reveals-its-containers-before-the-browser-reports-it) · [semantics](#no-test-in-this-repo-runs-the-controllers) |
| [`sylament--schemas--tabs`](../../../packages/schemas/assets/src/controllers/tabs_controller.ts) — the active tab, the overflow dropdown, the lazy-loaded badges | [`resources/js/components/tabs.js`](../../../vendor/filament/schemas/resources/js/components/tabs.js) | done | — | [diverges](#the-controllers-are-the-alpine-data-objects-rewritten-as-stimulus) · [semantics](#no-test-in-this-repo-runs-the-controllers) · [template protocol](#template-protocol) |
| [`sylament--schemas--wizard`](../../../packages/schemas/assets/src/controllers/wizard_controller.ts) — the active step, per-step validation on next | [`resources/js/components/wizard.js`](../../../vendor/filament/schemas/resources/js/components/wizard.js) | done | — | [diverges](#the-controllers-are-the-alpine-data-objects-rewritten-as-stimulus) · [diverges](#two-deliberate-deltas-from-vendors-runtime-behaviour) · [semantics](#no-test-in-this-repo-runs-the-controllers) · [template protocol](#template-protocol) · [semantics](#a-morph-reverts-the-wizards-per-step-status-text) |
| `actions` AlpineComponent (the sticky actions row) | [`resources/js/components/actions.js`](../../../vendor/filament/schemas/resources/js/components/actions.js) | todo | — | [actions.md](actions.md#sticky-mode-is-not-ported) |
| [`SchemasIconAlias`](../../../packages/schemas/src/Twig/SchemasIconAlias.php): `COMPONENTS_TABS_DROPDOWN_TRIGGER_BUTTON`, `COMPONENTS_TABS_MORE_TABS_BUTTON`, `COMPONENTS_WIZARD_COMPLETED_STEP` | [`View/SchemasIconAlias.php`](../../../vendor/filament/schemas/src/View/SchemasIconAlias.php) | done | — | [diverges](#the-icon-alias-values-drop-filaments-schema-prefix) |
| `SchemasIconAlias::COMPONENTS_CALLOUT_DANGER` / `_INFO` / `_SUCCESS` / `_WARNING` | [`View/SchemasIconAlias.php`](../../../vendor/filament/schemas/src/View/SchemasIconAlias.php) | blocked | the unported `Callout` component | — |
| `composer.json` requires `sylament/actions` | — | done | — | — |
| [`make:sylament-component`, registered behind `hasKernelBundle()`](../../../packages/schemas/src/SylamentSchemasBundle.php) | [`configurePackage()`](../../../vendor/filament/schemas/src/SchemasServiceProvider.php) — `hasCommands([MakeComponentCommand])` | done | — | [makers.md](makers.md) |
| `MakeSchemaCommand`, `MakeLivewireSchemaCommand` | [`configurePackage()` / `packageBooted()`](../../../vendor/filament/schemas/src/SchemasServiceProvider.php) | todo | — | [detail](#the-remaining-make-commands-are-not-ported) |
| The `stubs/` publishing into the app's `stubs/filament/` | [`packageBooted()`](../../../vendor/filament/schemas/src/SchemasServiceProvider.php) | skipped | — | [diverges](../support/makers.md#a-skeleton-is-a-stub-in-the-packages-stubs-directory-and-an-application-cannot-replace-it) |
| [Translations (`hasTranslations`)](../../../packages/schemas/translations) | [`configurePackage()`](../../../vendor/filament/schemas/src/SchemasServiceProvider.php) | done | — | [semantics](#the-catalogue-holds-only-the-keys-schemas-code-reads) |
| `validate` / `validateOnly` call abort (`on('call')`) | [`packageBooted()`](../../../vendor/filament/schemas/src/SchemasServiceProvider.php) | skipped | — | [diverges](#livewire-specific-provider-responsibilities-are-dropped-not-ported) |
| File-upload restriction hook (`on('call')` abort) | [`packageBooted()`](../../../vendor/filament/schemas/src/SchemasServiceProvider.php) | skipped | — | [diverges](#livewire-specific-provider-responsibilities-are-dropped-not-ported) |
| `Testable::mixin(new TestsSchemas)` | [`packageBooted()`](../../../vendor/filament/schemas/src/SchemasServiceProvider.php) | skipped | — | [diverges](#livewire-specific-provider-responsibilities-are-dropped-not-ported) |

## Details

### The remaining `Make*` commands are not ported

`MakeSchemaCommand` and `MakeLivewireSchemaCommand`, and the `stubs/` publishing loop, have no counterpart.
Only [`make:sylament-component`](makers.md) is ported, and the app-level stub override is [skipped project-wide](../support/makers.md#a-skeleton-is-a-stub-in-the-packages-stubs-directory-and-an-application-cannot-replace-it).
Next step: port the schema maker with the rest of the `Commands/` subtree.

## Semantics

### The catalogue holds only the keys schemas' code reads

The bundle [wires nothing](../../internals/i18n.md#every-package-ships-its-catalogue-in-translations-which-loads-with-no-wiring), and `sylament-schemas+intl-icu.en.yaml` holds the [wizard's](wizard.md#the-default-back-and-next-labels-and-the-step-status-texts-come-from-the-catalogue) texts and the [Tabs overflow controls'](tabs.md#the-active-overflow-trigger-names-itself-with-a-port-added-message).
Filament's other keys have no host here and ship nowhere until one exists: `components.callout.statuses.*` and the support-namespace `loading.*`, which Filament's lazy schemas and JS-rendered components read.
The Section collapse and expand labels, and the Tabs navigation label, are support's own keys in the `sylament` domain, because support's templates render them.
`validators.en.yaml` holds *This value cannot be changed.*, the record-key refusal Symfony's own catalogue lacks; *This value is already used.* and *This value should not be blank.* are Symfony's and need no entry.

### The asset prepend needs the built `dist` to exist

Filament's `packageBooted()` calls `FilamentAsset::register([...])` with the schemas `index.js` plus the `actions`/`tabs`/`wizard` `AlpineComponent`s.
Sylament's translation is a [`prependExtension()`](../../../packages/schemas/src/SylamentSchemasBundle.php) calling the inherited [`SylamentBundle::prependAssetMapper()`](../../../packages/support/src/SylamentBundle.php), which registers `packages/schemas/assets/dist` as `@sylament/schemas` ([support-bundle.md](../support/support-bundle.md#the-asset-prepend-is-unconditional-and-the-built-directory-imports-every-library-through-the-importmap)).
The hook and the built `dist` must stay together: `AssetMapperRepository::getDirectories()` throws `InvalidArgumentException` in debug for an absolute path that does not exist, and in prod registers a bogus `0 => '@sylament/schemas'` entry — there is no skip-if-missing branch, and git cannot track an empty directory.

### The `sy:expand` walk, and the two window events either side of it

Three event names cross the PHP/JS boundary here, and only one of them is a `@window` event in both directions.

- **`sy:form-validation-error@window`** — dispatched by the host after a failed `validateSchema()`, with no payload the controller reads.
  The root controller checks that `event.target` is its own `[data-controller~="live"]` root, then `queueMicrotask`s (the 422 re-render has to land first) and works on the first `[data-validation-error]` in its subtree: the `sy:expand` walk, then a 200 ms `setTimeout` scrolling `error.closest('[data-field-wrapper]') ?? error` into view.
  The `?? error` is ours — vendor calls `.scrollIntoView()` straight off a `closest()` that can be `null`.
- **`sy:expand`** — the reveal itself, and the one that is neither a `@window` event nor a bubbling one.
  The root controller walks `error.parentNode` to the top of the document and dispatches a **fresh, non-bubbling** `CustomEvent('sy:expand')` on every node on the way (vendor's shape in `index.js`).
  Every ancestor that can conceal answers it on its own element with a `data-action` of its own — a Tab panel with `sy:expand->sylament--schemas--tabs#expand`, a Wizard step panel with `sy:expand->sylament--schemas--wizard#expand`, support's Section with `sy:expand->sylament--support--section#reveal`, and forms' collapsible Repeater item with `sy:expand->sylament--forms--repeater#expandItem`.
  Per-node dispatch rather than one bubbling event is what keeps the listener on the concealing element itself: a bubbling `sy:expand` would also fire those same handlers for any *other* descendant that dispatched one.
- **`sy:reset-schema-component-state@window`** — dispatched by the host after a client-side state reset, carrying `{schemaKey}`.
  The root, tabs and wizard controllers listen, each with the same two-part guard (`event.target` is its own live root, and `detail.schemaKey` equals its `schemaKey` value): the root controller refocuses the first visible `[autofocus]` field, the tabs controller returns to `activeTab` (unless the tab is persisted or in the query string), and the wizard controller returns to `startStep` (unless it is in the query string).

### A hidden invalid control reveals its containers before the browser reports it

Fields render their native `required`, `min`, `max`, `minlength` and `maxlength` wherever they sit, as Filament's do, so a control inside a collapsed section, an inactive tab, a step not yet shown or a collapsed repeater item blocks its form's submission like any other.
The browser cannot focus such a control or anchor its validation bubble to it, so `schema_controller.ts` registers Filament's document-level, capture-phase `invalid` listener (an `invalid` event does not bubble), once per document when the module loads, which the eager schema controller does on every page that enables it.
The listener ports Filament's line by line, save that it first reads the target as a native form control, which TypeScript needs before `closest()` and `form`, so a form-associated custom element Filament would also handle is left to the browser:

- it handles only a control inside a `[data-field-wrapper]`, so other forms on the page keep their own validation;
- it leaves a visible control to the browser's own bubble, reading a control as hidden when its `offsetParent` is `null` (a collapsed Section's content, a Wizard step and a collapsed repeater item are `display: none`) or its computed `visibility` is `hidden` (an inactive Tab panel);
- it suppresses the browser's report for a hidden one, and reveals nothing while any visible control of the form is still invalid, reading `validity` so no further `invalid` event fires;
- it dispatches the [`sy:expand` walk](#the-syexpand-walk-and-the-two-window-events-either-side-of-it) from the control up to the document, then calls `form.reportValidity()` once, two animation frames later, so the browser focuses the revealed control and shows its bubble;
- a flag stands down every further `invalid` event of that burst, and clears 100 ms after the retry, so a control that stays hidden cannot loop.

A Wizard step answers `sy:expand` only while it is accessible, as Filament's does: the wizard is `skippable()`, or the step comes before the current one, so a required field in a later step of a wizard that is not skippable stays hidden and blocks the submit with no visible report.

It is Filament's replacement for `Component::isConcealed()` and the `CanConcealComponents` contract, which it deprecates and the port does not ship ([renames.md](../renames.md#a-deprecated-filament-member-is-not-ported)): they identified the containers inside which fields dropped those attributes; server-side validation runs either way.
A component hidden on the client by `visibleJs()` or `hiddenJs()` cannot be revealed on demand, so Filament bars its controls from native validation with a `disabled` `<fieldset>` instead, which waits on those methods ([can-be-hidden.md](can-be-hidden.md#the-js-visibility-variants-wait-on-the-live-component-state-runtime)).

### No test in this repo runs the controllers

The [`checkbox-list` note](../forms/checkbox-list.md#the-controller-is-the-only-behaviour-and-no-test-in-this-repo-runs-it) applies verbatim: there is no JS test rig, so the controllers' verification is a reviewer's method-by-method diff against vendor's `tabs.js`, `wizard.js` and `index.js`, plus the demo's browser pass.
What *is* pinned from PHP is everything either side of them — the DOM contract the templates emit (the Tabs, Wizard and Schema render tests) and the AssetMapper path the built files resolve through.

### A morph reverts the wizard's per-step status text

The wizard's per-step status text (`Completed` / `Not completed`, `sr-only`) is written with `textContent`, and UX Live's `ExternalMutationTracker` observes `childList`/`attributes` but **not** `characterData`, and keeps only `Element` nodes from a childList mutation — so a morph that re-renders the header reverts the status text to the server's start-step values while the classes, `aria-current` and `disabled` (all attributes) survive.
`headerStepTargetConnected` repairs it whenever the morph *replaces* the `li`, not when it morphs it in place.
It is recorded rather than worked around.

## Divergences

### The bundle wires a state PropertyAccessor that Filament's provider never had

`SylamentSchemasBundle` registers `sylament_schemas.property_accessor` (aliased to [`State\PropertyAccessor`](../../../packages/schemas/src/State/PropertyAccessor.php)) — a service with no counterpart in `SchemasServiceProvider`.
It exists because Sylament reads and writes component state through Symfony's PropertyAccess component instead of Livewire's data entanglement.
This is bundle-visible fallout of the state-layer divergence; the accessor itself is audited under [property-accessor.md](property-accessor.md).

### The view namespace is registered by Symfony convention, not by an explicit provider call

Filament calls `->hasViews()` to register its Blade namespace.
Sylament registers nothing in the bundle file: `AbstractBundle::getPath()` returns `packages/schemas`, and TwigBundle auto-maps `packages/schemas/templates` → `@SylamentSchemas`.
The wiring is therefore invisible in the bundle — intentional, and the reason component templates can reference `@SylamentSchemas/...` with no explicit twig path config.

### Livewire-specific provider responsibilities are dropped, not ported

The provider's `Testable::mixin(new TestsSchemas)` and its two `on('call', ...)` hooks are Livewire-runtime concerns.
The `Testable` mixin is replaced by composition: `TestsSchemas` is a trait on actions' `Testable`, the testing API's tester, since Sylament tests are Pest/`KernelTestCase` and not Livewire `Testable`.
The first hook aborts a browser call to `validate` / `validateOnly` on a schema host, because Livewire lets the client call any public method; UX Live calls only a `#[LiveAction]`, and [`HasSchemas`](has-schemas.md)' validation methods are not live actions, so there is nothing to fence.
The second hook aborts unauthorized `_startUpload` / `_finishUpload` / `_uploadErrored` / `_removeUpload` calls; uploads reach a schema component through a single `#[LiveAction]`, [`uploadSchemaComponentFile()`](interacts-with-schemas.md#uploadschemacomponentfile-carries-the-bytes-beside-the-seam), which is gated on the `AcceptsUploadedFiles` contract and reads one named multipart part.
There are no `_startUpload` / `_finishUpload` / `_uploadErrored` / `_removeUpload` endpoints to abort, so the hook — and `RestrictsFileUploadsToSchemaComponents`, the flag it reads — fence a surface that does not exist here.

### The schemas package has a JS workspace of its own

`packages/schemas/assets/` is a pnpm workspace (`@sylament/schemas`, `private`), and it is where the schemas Stimulus controllers live.
Filament's equivalent JS ships from `filament/schemas` too, so the placement is parity — and the split follows the seams: support ships the chrome (`Tabs`/`TabsItem`/`LoadingIndicator` + `tabs.css`), and the *switching* controller is here, beside the schemas seam its lazy-loaded badges call through support's [shared module](../support/javascript-module.md#the-schema-component-method-helpers-live-in-supports-shared-module).

- **It builds with support's `scripts/build-js.mjs`, as every workspace does**, so every `src/**/*.ts` builds per file and unbundled, import specifiers shipping verbatim to the browser ([how a workspace's JavaScript is built](../../internals/assets.md#how-is-a-workspaces-javascript-built)).
  `@hotwired/stimulus` and `@symfony/ux-live-component` are peer **and** dev dependencies (the actions/forms shape: `autoInstallPeers: false` and `strictPeerDependencies: true` mean `tsc` only sees a peer that is also a dev dependency), and both stay bare specifiers the consuming app's importmap resolves.
  The package imports `@sylament/support` bare for the shared helpers (live host, schema-component-method, cloak), through a `"@sylament/support": "workspace:*"` dev dependency and support's `sylament-source` export condition ([why one module](../../internals/assets.md#why-is-every-shared-utility-one-module-in-support)); the package declares no `exports` map of its own.
- **`.gitattributes` export-ignores `/assets/scripts`** beside the `/assets/src/controllers` and `/assets/tsconfig.json` lines, mirroring actions'.
  `assets/package.json` is deliberately **not** export-ignored — StimulusBundle's `UxPackageReader` reads its `symfony` key out of the installed composer package.
- **A consuming app opts the controllers in** through its `assets/controllers.json`:

  ```json
  "@sylament/schemas": {
      "schema": { "enabled": true, "fetch": "eager" },
      "tabs": { "enabled": true, "fetch": "eager" },
      "wizard": { "enabled": true, "fetch": "eager" }
  }
  ```

  All three are `fetch: eager` like every other Sylament controller — a lazily fetched tabs controller would leave the server's tab active until the chunk arrived, and `sy-cloak` hides the Tabs root meanwhile when `persistTab()` is on.

### The controllers are the Alpine data objects rewritten as Stimulus

Filament's schemas JS is four Alpine pieces: the `filamentSchema` root data in `index.js`, and the `tabs`/`wizard`/`actions` `AlpineComponent`s.
The first three are ported here, method by method (with [two named deltas](#two-deliberate-deltas-from-vendors-runtime-behaviour)), keeping vendor's names wherever a name survives the translation (`updateTabsWithinDropdown`, `findOverflowIndex`, `calculateAvailableWidth`/`ContainerGap`/`DropdownIconWidth`/`TabItemGap`/`TabItemPadding`, `isDropdownButtonVisible`, `getStepIndex` → `#stepIndex`, `isStepAccessible`, `goToNextStep`/`goToPreviousStep`/`goToStep`, `updateQueryString`, `autofocusFields` → `#autofocus`).
The systematic translations:

- **`x-data` state becomes private fields, `x-bind`/`x-show` become imperative writes.**
  Alpine re-evaluates its bindings when `tab`/`step` changes; Stimulus has no reactivity, so `#apply()` is the single place that writes every class, ARIA attribute and inline `display` for the current state.
  It is called from `connect()`, from every setter, and from the target-connected callbacks.
- **`$watch('tab')` / `$watch('step')` become the setter's own tail.**
  `#setTab()` is `#apply()` + `#updateQueryString()` + `#persistTab()` + `#autofocus()`; `#setStep()` is `#apply()` + `#updateQueryString()` + `#autofocus()` + `#scroll()` — the last of those being one of the [two deltas](#two-deliberate-deltas-from-vendors-runtime-behaviour), since vendor scrolls from its `goTo*` paths rather than from the assignment.
- **`$nextTick` becomes `queueMicrotask`** in the places vendor defers (the autofocus scan, the wizard's header scroll, the root controller's two handlers).
- **`Livewire.interceptMessage` becomes the target callbacks.**
  `tabTargetConnected`/`Disconnected` and `stepTargetConnected`/`Disconnected` re-validate the remembered key against what the server just rendered and fall back to `activeTab`/`startStep`, which is vendor's post-message hook without a message hook; `panelTargetConnected` and `headerStepTargetConnected` re-assert the state onto elements the morph *replaced* rather than morphed (UX Live's `ExternalMutationTracker` replays a client class/attribute change only onto a node it morphs in place).
  All four are inert until `connect()` has run, because Stimulus fires them for pre-existing targets *before* `connect()`.
- **`this.$refs.tabsData` / `stepsData` (a hidden input holding a JSON blob) is dropped.**
  The keys are read off the `tab`/`step` targets' `data-tab-key` / `data-step-key` in DOM order, so there is no second copy of the key list to keep in sync.
- **The `livewireId` half of every guard is dropped**, because no producer of a live component id exists on this side: `sy:reset-schema-component-state` and `sy:form-validation-error` are matched by `event.target === this.element.closest('[data-controller~="live"]')` — the host that dispatched is the host that owns this schema — plus, for `sy:reset-schema-component-state`, the `schemaKey` payload it carries; `sy:form-validation-error` is matched by the target alone.
- **`window.tippy` is dropped**: a lazy-loaded badge's `badgeTooltip` renders as a native `title`, the house tooltip shape.

Three details worth naming:

- **The lazy-loaded badge DOM is built by hand, then frozen.**
  The tabs controller calls `getLazyLoadedTabBadges` once on connect through [`callSchemaComponentMethod`](../support/javascript-module.md#the-schema-component-method-helpers-live-in-supports-shared-module), and for each `badgePlaceholder` target replaces the loading indicator with support's Badge markup (`sy sy-badge sy-size-sm` + the server's colour classes and inline styles, `sy-badge-label-ctn`/`sy-badge-label` inside) — the badge text through `textContent`, only the server-generated `badgeIconHtml` through `insertAdjacentHTML`.
  The placeholder is then stamped `data-live-ignore` so later morphs leave the client-built DOM alone; an appended sibling would be duplicated instead, since UX Live inserts the server's node *after* a client-added one.
  A placeholder the morph replaces re-applies from the cached map through `badgePlaceholderTargetConnected`, and a rejected call empties every placeholder instead of leaving it spinning, which is what the `finally` in vendor's inline `x-data` does.
  `disconnect()` bumps a `#generation` counter so an in-flight answer to a disconnected controller is dropped.
  An entry's `badge` is read only when it is a string, matching Filament's `?string` typing of the property — a numeric badge would be dropped rather than coerced.
- **The overflow measurement runs synchronously.**
  Vendor's `updateTabsWithinDropdown()` awaits `$nextTick` before measuring, because Alpine has to flush the `x-show` bindings it just reset; ours writes the same inline `display` values itself, so it measures straight after `#apply()`.
  Everything else is vendor's: force every inline tab visible, read `offsetHeight` for the reflow, compute the four widths, walk `findOverflowIndex`, restore the original `display` strings, and debounce the window `resize` by 150 ms.
  It is skipped entirely without a `nav` and a `moreButton` target (i.e. under the default `scrollable(true)`), and the `nav` carries `sy-invisible` from `connect()` until the first measurement completes — added by the controller, never by the server, so a no-JS page keeps a visible nav.
- **Enter advances a wizard step.**
  Filament gets this from `alpineSubmitHandler()`/`formWrapper()`, which wrap a step in its own `<form>`; a nested `<form>` inside the host's is invalid HTML, so the behaviour is the controller's instead: a `keydown` Enter from an `<input>` whose `type` is in an allowlist (`text`, `email`, `number`, `password`, `search`, `tel`, `url`, `date`, `datetime-local`, `month`, `time`, `week`), inside the active step, on a non-last step, `preventDefault()`s and calls `requestNextStep()`.
  Textareas, buttons, checkboxes and `defaultPrevented`/`isComposing` events are left alone, and the last step falls through to the enclosing form's implicit submission.

### Two deliberate deltas from vendor's runtime behaviour

The controllers are otherwise method-by-method ports, so the places where the behaviour differs are worth naming rather than leaving to a diff:

1. **A client-state reset scrolls the wizard header.**
   `#scroll()` sits in `#setStep()`, so every step change scrolls the header `li` into view, the reset included; vendor's reset handler assigns `step` without scrolling, and only its `goTo*` paths scroll.
   Moving `#scroll()` out to the three `goTo*` callers is the vendor-exact shape if the difference ever matters.
2. **`#goToStep()` on an unknown key is a no-op.**
   Vendor guards with `getStepIndex(stepKey) <= -1`, which can never be true, because its own `getStepIndex()` maps a miss to `0` — so vendor silently jumps to the first step.
   Ours compares the key against `#stepKeys()` with `indexOf` and returns.

### The icon alias values drop Filament's `schema::` prefix

Filament's values are namespaced, `schema::components.tabs.dropdown-trigger-button`; ours are the bare `components.tabs.dropdown-trigger-button`.
The constant names are Filament's, and the bare value follows the scheme [renames.md](../renames.md#icon-alias-values-drop-filaments-package-prefix) records, so an app registering overrides under `sylament.icons` reads one scheme rather than two.

## Template protocol

What the templates emit for the three controllers, the Tabs and Wizard partials for the two component controllers and the Schema partial for the root one; every name here is Internal (row J10 of [stability.md](../../internals/stability.md#javascript-and-the-live-protocol)), because only these templates write it and the window events it binds are dispatched by the host that owns the schema, so nothing here is for application markup or JavaScript to drive.
Names below are the Stimulus spellings; the markup carries them kebab-cased under the controller identifier (`data-sylament--schemas--tabs-active-tab-value`, `data-sylament--schemas--tabs-target="tab"`).

**`sylament--schemas--schema`** — on the Schema partial's root `<div>`, and only when the schema is a root schema *and* a live component sits above it (a nested schema carries nothing, so the walk runs once per host).

| Kind | Name | Meaning |
| --- | --- | --- |
| value | `schemaKey` (String) | this schema's key, matched against the `schemaKey` payload of `sy:reset-schema-component-state` |
| action | `sy:form-validation-error@window` → `onValidationError` | reveal + scroll to the first `[data-validation-error]` |
| action | `sy:reset-schema-component-state@window` → `onStateReset` | refocus the first *visible* `[autofocus]` field |

It declares no targets: both handlers `querySelector` over their own subtree.
Its module also registers the [document `invalid` listener](#a-hidden-invalid-control-reveals-its-containers-before-the-browser-reports-it) when it loads, whether or not any element carries the controller, and dispatches `sy:expand` on each ancestor of the hidden control it reveals.

**`sylament--schemas--tabs`** — on the Tabs component's root, in client mode only.

| Value | Type | Meaning |
| --- | --- | --- |
| `activeTab` | Number, default `1` | the server's active tab, 1-based; the fallback on connect and on every revalidation |
| `key` | String | the Tabs component's key — the second argument to `callSchemaComponentMethod` |
| `schemaKey` | String | the owning schema's key — the `sy:reset-schema-component-state` guard |
| `persist` | Boolean | `persistTab()`: read on connect, written on every change |
| `persistId` | String | the `localStorage` key's suffix (`tabs-<persistId>`) |
| `queryStringKey` | String | non-empty ⇒ read on connect (highest priority) and `history.replaceState`d on change |
| `scrollable` | Boolean, default `true` | `false` ⇒ run the overflow measurement and the visibility rules |
| `lazyLoadedBadges` | Boolean | `true` ⇒ call `getLazyLoadedTabBadges` once on connect |

| Target | What it is |
| --- | --- |
| `nav` | the `<nav>` holding the inline tabs followed by the dropdown root; the measured container, and it carries `sy-invisible` until the first measurement completes |
| `tab` | one per inline tab button; toggled `sy-active` + `aria-selected`, and its `data-tab-key` is the key list's only source of truth |
| `panel` | one per tab panel; toggled `sy-active` |
| `badgePlaceholder` | one per lazy-loaded-badge slot; its `data-tab-key` selects the entry |
| `dropdown` | the overflow dropdown's root; declared because the template emits it, never dereferenced (the measurement leaves out the `nav`'s last child, as vendor does) |
| `triggerTab` | one per tab, rendered inside the dropdown trigger; mirrors `sy-active`/`aria-selected` |
| `moreButton` | the dropdown's trigger button; its icon width feeds the overflow maths, and its absence (with `nav`'s) is what makes the measurement a no-op under `scrollable(true)` |
| `dropdownItem` | one per tab, inside the dropdown panel; toggled `sy-selected` |

| Action | On | Effect |
| --- | --- | --- |
| `click` → `select` | each inline tab button | `#setTab(dataset.tabKey)` |
| `click` → `selectFromDropdown` | each dropdown item (paired with `click->sylament--support--dropdown#close`) | the same, then the dropdown closes itself |
| `sy:expand` → `expand` | each panel | the root controller's reveal walk |
| `sy:reset-schema-component-state@window` → `resetState` | the root | back to `activeTab`, unless persisted or in the query string |
| `resize@window` → `resize` | the root, emitted only under `scrollable(false)` | the 150 ms-debounced re-measurement |

**`sylament--schemas--wizard`** — on the Wizard component's root.

| Value | Type | Meaning |
| --- | --- | --- |
| `key` | String | the Wizard component's key — the second argument to `callSchemaComponentMethod`, and the match for both window events' `key` payload |
| `schemaKey` | String | the owning schema's key — the `sy:reset-schema-component-state` guard |
| `startStep` | Number, default `1` | the server's active step, 1-based; the server has already resolved the query string into it, so the controller never reads the URL on connect |
| `skippable` | Boolean | `true` ⇒ every step is reachable from the header; otherwise only steps before the current one are |
| `queryStringKey` | String | non-empty ⇒ `history.replaceState`d on change (and the reset handler stands down) |
| `completedText` | String | the text the status span of a completed step shows; the controller has no default |
| `notCompletedText` | String | the text the status span of an upcoming step shows; the controller has no default |

| Target | What it is |
| --- | --- |
| `header` | the header `<ol>`; absent when the header is not rendered, and the element `#scroll()` reads the current step off (its child at the step index, as vendor does) |
| `headerStep` | one `<li>` per step; toggled `sy-active`/`sy-completed` |
| `headerButton` | one `<button>` per step; `aria-current` + `disabled` |
| `stepStatus` | one `sr-only` span per step (`Completed` / `` / `Not completed`) |
| `step` | one per step panel; its `data-step-key` is the key list's source of truth, and it is toggled `sy-active` + `tabIndex` |
| `previousSlot` | the previous action's wrapper; hidden on the first step, and its `data-action` presence is what tells `#apply()` whether the action is enabled |
| `cancelSlot` | the cancel action's wrapper; hidden after the first step |
| `nextSlot` | the next action's wrapper; hidden on the last step |
| `submitSlot` | the submit action's wrapper; hidden before the last step |

| Action | On | Effect |
| --- | --- | --- |
| `click` → `goToStepFromHeader` | each header button | `#goToStep(dataset.stepKey)` |
| `click` → `goToPreviousStep` | `previousSlot`, unless the action is disabled | one step back |
| `click` → `requestNextStep` | `nextSlot`, unless the action is disabled | `nextStep` through the seam; the advance itself arrives as `sy:next-wizard-step` |
| `sy:expand` → `expand` | each step panel | the reveal walk, guarded by `#isStepAccessible()` |
| `sy:next-wizard-step@window` → `onNextStepEvent` | the root | dispatched on its own live root and `key` match ⇒ advance ([wizard.md](wizard.md#a-wizard-step-event-moves-only-the-wizards-of-the-host-that-dispatched-it)) |
| `sy:go-to-wizard-step@window` → `onGoToStepEvent` | the root | dispatched on its own live root and `key` match ⇒ go to `detail.step` ([wizard.md](wizard.md#a-wizard-step-event-moves-only-the-wizards-of-the-host-that-dispatched-it)) |
| `sy:reset-schema-component-state@window` → `resetState` | the root | back to `startStep`, unless in the query string |
| `keydown` → `onKeydown` | the root | the Enter rule above |
