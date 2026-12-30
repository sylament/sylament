---
description: The base class every actions-package action extends, with the members it declares itself and the concerns no other trail file documents.
ports:
  - vendor/filament/actions/src/Action.php
  - vendor/filament/actions/src/Concerns/BelongsToLivewire.php
  - vendor/filament/actions/src/Concerns/CanBeMounted.php
  - vendor/filament/actions/src/Concerns/CanBeDisabled.php
  - vendor/filament/actions/src/Concerns/CanBeHidden.php
  - vendor/filament/actions/src/Concerns/CanBeOutlined.php
  - vendor/filament/actions/src/Concerns/CanBeSorted.php
  - vendor/filament/actions/src/Concerns/CanCallParentAction.php
  - vendor/filament/actions/src/Concerns/CanRedirect.php
  - vendor/filament/actions/src/Concerns/HasArguments.php
  - vendor/filament/actions/src/Concerns/HasData.php
  - vendor/filament/actions/src/Concerns/HasExtraModalOverlayAttributes.php
  - vendor/filament/actions/src/Concerns/HasExtraModalWindowAttributes.php
  - vendor/filament/actions/src/Concerns/HasGroupedIcon.php
  - vendor/filament/actions/src/Concerns/HasLabel.php
  - vendor/filament/actions/src/Concerns/HasLifecycleHooks.php
  - vendor/filament/actions/src/Concerns/HasMountableArguments.php
  - vendor/filament/actions/src/Concerns/HasName.php
  - vendor/filament/actions/src/Concerns/HasParentActions.php
  - vendor/filament/actions/src/Concerns/HasSize.php
  - vendor/filament/actions/src/Concerns/HasTableIcon.php
  - vendor/filament/actions/src/Events/ActionCalled.php
  - vendor/filament/actions/src/Events/ActionCalling.php
  - vendor/filament/support/src/Concerns/HasIconPosition.php
owns:
  - packages/actions/src/Action.php
  - packages/actions/src/Concerns/BelongsToLiveComponent.php
  - packages/actions/src/Concerns/CanBeDisabled.php
  - packages/actions/src/Concerns/CanBeHidden.php
  - packages/actions/src/Concerns/CanBeMarkedAsRead.php
  - packages/actions/src/Concerns/CanBeMounted.php
  - packages/actions/src/Concerns/CanBeOutlined.php
  - packages/actions/src/Concerns/CanBeSorted.php
  - packages/actions/src/Concerns/CanCallParentAction.php
  - packages/actions/src/Concerns/CanRedirect.php
  - packages/actions/src/Concerns/HasArguments.php
  - packages/actions/src/Concerns/HasData.php
  - packages/actions/src/Concerns/HasExtraModalOverlayAttributes.php
  - packages/actions/src/Concerns/HasExtraModalWindowAttributes.php
  - packages/actions/src/Concerns/HasGroupedIcon.php
  - packages/actions/src/Concerns/HasLabel.php
  - packages/actions/src/Concerns/HasLifecycleHooks.php
  - packages/actions/src/Concerns/HasMountableArguments.php
  - packages/actions/src/Concerns/HasName.php
  - packages/actions/src/Concerns/HasParentActions.php
  - packages/actions/src/Concerns/HasSize.php
  - packages/actions/src/Concerns/HasTableIcon.php
  - packages/actions/src/Events/ActionCalled.php
  - packages/actions/src/Events/ActionCalling.php
  - packages/actions/templates/partials/Action/
  - packages/support/src/Components/Concerns/HasIconPosition.php
---
# Action (actions)

`Sylament\Actions\Action` extends support's [`ViewComponent`](../support/view-component.md).
Most concerns it composes have a file of their own, named after the trait or after the class that shares it, and the selected-records trio lives in [`bulk-action.md`](bulk-action.md); this file holds the members `Action` declares itself and the concerns no other file documents.
The Livewire → UX LiveComponent, Blade → Twig and `Htmlable` → `Markup` translations it leans on are recorded in [`translations.md`](../translations.md), and the `HasActions` ⇄ `InteractsWithActions` swap in [`renames.md`](../renames.md#interface-and-trait-names-are-swapped).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make()` / `getDefaultName()`](../../../packages/actions/src/Action.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | done | — | — |
| [`call()`](../../../packages/actions/src/Action.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | done | — | [semantics](bulk-action.md#the-post-call-deselect-reaches-its-host-through-the-nullable-accessor) |
| [`cancel()` / `halt()`](../../../packages/actions/src/Action.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | done | — | [cancel.md](../support/cancel.md) · [halt.md](../support/halt.md) |
| `hold()` (deprecated) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | skipped | — | [diverges](#the-deprecated-hold-and-withattributes-aliases-are-not-ported) |
| [`success()` / `failure()` / `getStatus()`](../../../packages/actions/src/Action.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | done | — | [bulk-action.md](bulk-action.md) |
| [`bulk()` / `isBulk()`](../../../packages/actions/src/Action.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | done | — | [bulk-action.md](bulk-action.md) |
| [`resolveDefaultClosureDependencyForEvaluationByName()`](../../../packages/actions/src/Action.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | in progress | — | [detail](#the-by-name-resolver-lacks-parentaction) · [diverges](#the-selected-record-injections-are-gated-on-the-access-flag) |
| `mountedParentAction()` | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | todo | — | [detail](#the-by-name-resolver-lacks-parentaction) |
| [`resolveDefaultClosureDependencyForEvaluationByType()`](../../../packages/actions/src/Action.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | done | — | [semantics](interacts-with-record.md#a-parameter-typed-with-the-records-class-receives-the-record) · [diverges](#the-selected-record-injections-are-gated-on-the-access-flag) · [diverges](#getset-resolve-by-type-as-well-as-by-name) |
| [The `table` injection, by name and by `Table::class`](../../../packages/actions/src/Action.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) (the name arm) | done | — | [diverges](#tableclass-resolves-by-type-as-well-as-by-name) · [semantics](#a-table-bound-action-titles-and-labels-through-its-table) |
| [`getSchemaComponentState()` / `getSchemaState()`](../../../packages/actions/src/Action.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | done | — | [semantics](#schemastate-is-the-mounted-items-state-for-an-extra-item-action) · [semantics](#get-and-set-throw-on-an-action-with-no-schema-component-where-filament-fatals) |
| [`badge()` / `button()` / `grouped()` / `iconButton()` / `link()` and the `is*()` predicates](../../../packages/actions/src/Action.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | done | — | [diverges](#the-view-switch-renders-through-twig-templates-not-tohtml-fast-paths) |
| [`shouldClearRecordAfter()` / `clearRecordAfter()`](../../../packages/actions/src/Action.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | done | — | [diverges](#the-base-shouldclearrecordafter-answers-false-without-filaments-unsaved-record-arm) |
| [`getContext()`](../../../packages/actions/src/Action.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | done | — | [diverges](#getcontext-drops-the-record-model-gate) |
| [`getMountParameters()`](../../../packages/actions/src/Action.php), what a click sends the host to mount the action | [`getJsClickHandler()`](../../../vendor/filament/actions/src/Action.php) | done | — | [diverges](#action-invocation-is-a-php-side-seam-only) |
| [`getClone()`](../../../packages/actions/src/Action.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | done | — | [action-group.md](action-group.md#getclone-rebuilds-the-flat-map-from-the-cloned-members-rather-than-cloning-it-separately) · [diverges](#a-closure-an-action-stores-on-itself-takes-the-action-as-a-parameter-so-a-clone-runs-on-itself) · [semantics](#a-clone-reads-its-modal-actions-anew) |
| [`toArray()` / `fromArray()`](../../../packages/actions/src/Action.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | done | — | [diverges](#the-serialized-enum-values-flatten-to-scalars-and-a-scalableicon-crosses-unflattened) · [semantics](#the-serialized-key-list-drops-alpineclickhandler-and-shouldposttourl) · [semantics](#fromarray-restores-only-the-five-built-in-templates) · [semantics](#fromarray-degrades-a-to-dispatch-with-no-target-component-to-a-plain-dispatch) |
| [`nestingIndex()` / `getNestingIndex()` / `parentAction()` / `getParentAction()`](../../../packages/actions/src/Action.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | done | — | [diverges](#getcontext-drops-the-record-model-gate) |
| [`getLiveComponentCallMountedActionName()`](../../../packages/actions/src/Action.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) (`getLivewireCallMountedActionName()`) | done | — | [can-open-modal.md](can-open-modal.md) |
| [Click-handler resolution](../../../packages/actions/templates/partials/Action/) (the trigger templates' precedence) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) (`getLivewireClickHandler()`, `getLivewireEventClickHandler()`, `getJsClickHandler()`) | done | — | [diverges](has-action.md#string-click-handlers-are-live-action-names-and-close-dismisses-client-side) |
| `alpineClickHandler()` / `actionJs()` / `getAlpineClickHandler()` / `getCustomAlpineClickHandler()` / `hasAlpineClickHandler()` | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | skipped | — | [diverges](has-action.md#string-click-handlers-are-live-action-names-and-close-dismisses-client-side) |
| `livewireTarget()` / `getLivewireTarget()` / `hasLivewireTarget()` | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | todo | — | — |
| `withAttributes()` (deprecated) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | skipped | — | [diverges](#the-deprecated-hold-and-withattributes-aliases-are-not-ported) |
| [Trigger rendering](../../../packages/actions/templates/partials/Action/) (five templates) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) (`CanGenerate*Html`) | done | — | [semantics](#an-uncolored-badge-or-link-action-renders-primary-not-gray) · [semantics](#a-disabled-url-action-renders-its-link-without-an-href) · [diverges](#the-view-switch-renders-through-twig-templates-not-tohtml-fast-paths) |
| `toHtml()` / `toOptimized*Html()` / `renderModal()` / `toModalHtmlable()` / `hasCustomLivewireClickHandler()` | [`Action.php`](../../../vendor/filament/actions/src/Action.php) | skipped | — | [diverges](#the-view-switch-renders-through-twig-templates-not-tohtml-fast-paths) |
| `HasBadge` / `HasBadgeTooltip` on `Action` | [`Concerns/HasBadge.php`](../../../vendor/filament/support/src/Concerns/HasBadge.php) | todo | — | [diverges](#the-view-switch-renders-through-twig-templates-not-tohtml-fast-paths) |
| [`HasColor`](../../../packages/support/src/Components/Concerns/HasColor.php) (support) | [`Concerns/HasColor.php`](../../../vendor/filament/support/src/Concerns/HasColor.php) | done | — | [component.md](../support/component.md) |
| [`HasExtraAttributes`](../../../packages/support/src/Components/Concerns/HasExtraAttributes.php) (support) | [`Concerns/HasExtraAttributes.php`](../../../vendor/filament/support/src/Concerns/HasExtraAttributes.php) | done | — | [view-component.md](../support/view-component.md) |
| [`HasIcon`](../../../packages/support/src/Components/Concerns/HasIcon.php) (support) | [`Concerns/HasIcon.php`](../../../vendor/filament/support/src/Concerns/HasIcon.php) | done | — | [has-icon.md](../support/has-icon.md) |
| [`HasIconPosition`](../../../packages/support/src/Components/Concerns/HasIconPosition.php) (support) | [`Concerns/HasIconPosition.php`](../../../vendor/filament/support/src/Concerns/HasIconPosition.php) | done | — | [diverges](#an-unknown-icon-position-string-throws) |
| [`HasIconSize`](../../../packages/support/src/Components/Concerns/HasIconSize.php) (support) | [`Concerns/HasIconSize.php`](../../../vendor/filament/support/src/Concerns/HasIconSize.php) | done | — | [view-component.md](../support/view-component.md) |
| [`HasTooltip`](../../../packages/support/src/Components/Concerns/HasTooltip.php) (support, through the actions tier's) | [`Concerns/HasTooltip.php`](../../../vendor/filament/support/src/Concerns/HasTooltip.php) | done | — | [view-component.md](../support/view-component.md) · [semantics](can-be-authorized.md#an-unauthorized-action-is-hidden-unless-a-tooltip-or-a-notification-shows-its-message) |
| [`BelongsToLiveComponent`](../../../packages/actions/src/Concerns/BelongsToLiveComponent.php) | [`Concerns/BelongsToLivewire.php`](../../../vendor/filament/actions/src/Concerns/BelongsToLivewire.php) | done | — | [diverges](#the-live-component-chain-narrows-inline-instead-of-through-a-second-getter) |
| [`CanBeDisabled`](../../../packages/actions/src/Concerns/CanBeDisabled.php) | [`Concerns/CanBeDisabled.php`](../../../vendor/filament/actions/src/Concerns/CanBeDisabled.php) | done | — | [semantics](can-be-authorized.md#an-unauthorized-action-is-hidden-unless-a-tooltip-or-a-notification-shows-its-message) |
| [`CanBeHidden`](../../../packages/actions/src/Concerns/CanBeHidden.php) | [`Concerns/CanBeHidden.php`](../../../vendor/filament/actions/src/Concerns/CanBeHidden.php) | in progress | — | [detail](#canbehidden-omits-the-tables-visibility-cache) · [semantics](can-be-authorized.md#an-unauthorized-action-is-hidden-unless-a-tooltip-or-a-notification-shows-its-message) |
| [`CanBeMounted`](../../../packages/actions/src/Concerns/CanBeMounted.php) (`mount()` / `mountUsing()` / `getMountUsing()` / `fillForm()`) | [`Concerns/CanBeMounted.php`](../../../vendor/filament/actions/src/Concerns/CanBeMounted.php) | done | — | [diverges](#fillform-forwards-the-mounted-schema-to-its-data-closure) |
| [`CanBeMarkedAsRead`](../../../packages/actions/src/Concerns/CanBeMarkedAsRead.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) (`markAsRead()` and its five siblings) | in progress | — | [detail](#canbemarkedasread-carries-the-flags-nothing-reads-them-yet) |
| [`CanBeOutlined`](../../../packages/actions/src/Concerns/CanBeOutlined.php) | [`Concerns/CanBeOutlined.php`](../../../vendor/filament/actions/src/Concerns/CanBeOutlined.php) | done | — | [button.md](../support/button.md#the-outlined-variant-is-selected-by-a-prop-and-by-a-second-policy-class) |
| [`CanBeSorted`](../../../packages/actions/src/Concerns/CanBeSorted.php) (`sort()` / `getSort()`) | [`Concerns/CanBeSorted.php`](../../../vendor/filament/actions/src/Concerns/CanBeSorted.php) | done | — | — |
| [`CanCallParentAction`](../../../packages/actions/src/Concerns/CanCallParentAction.php) | [`Concerns/CanCallParentAction.php`](../../../vendor/filament/actions/src/Concerns/CanCallParentAction.php) | done | — | [diverges](has-action.md#string-click-handlers-are-live-action-names-and-close-dismisses-client-side) |
| [`CanRedirect`](../../../packages/actions/src/Concerns/CanRedirect.php) | [`Concerns/CanRedirect.php`](../../../vendor/filament/actions/src/Concerns/CanRedirect.php) | done | — | [diverges](#redirect-records-a-pending-url-instead-of-redirecting-the-host) · [diverges](#the-hosts-default-redirect-yields-to-a-redirect-the-closure-made) |
| [`HasArguments`](../../../packages/actions/src/Concerns/HasArguments.php) | [`Concerns/HasArguments.php`](../../../vendor/filament/actions/src/Concerns/HasArguments.php) | done | — | — |
| [`data()` / `mutateDataUsing()` / `resetData()` / `getData()` / `getRawData()`](../../../packages/actions/src/Concerns/HasData.php) | [`Concerns/HasData.php`](../../../vendor/filament/actions/src/Concerns/HasData.php) | done | — | [diverges](#data-checks-the-mutated-array-and-keeps-the-unmutated-one) |
| `getValidatedData()` / `fillData()` | [`Concerns/HasData.php`](../../../vendor/filament/actions/src/Concerns/HasData.php) | todo | — | [detail](#hasdata-lacks-getvalidateddata-and-filldata) |
| `mutateFormDataUsing()` / `formData()` / `resetFormData()` / `getFormData()` / `getRawFormData()` (deprecated for the names without `Form`) | [`Concerns/HasData.php`](../../../vendor/filament/actions/src/Concerns/HasData.php) | skipped | — | [deprecated](../README.md#statuses) |
| [`HasExtraModalOverlayAttributes`](../../../packages/actions/src/Concerns/HasExtraModalOverlayAttributes.php) | [`Concerns/HasExtraModalOverlayAttributes.php`](../../../vendor/filament/actions/src/Concerns/HasExtraModalOverlayAttributes.php) | in progress | — | [detail](#the-modal-attribute-setters-register-a-repeated-array-twice) · [modal](../support/modal.md#the-modal-is-re-architected-onto-native-dialog) |
| [`HasExtraModalWindowAttributes`](../../../packages/actions/src/Concerns/HasExtraModalWindowAttributes.php) | [`Concerns/HasExtraModalWindowAttributes.php`](../../../vendor/filament/actions/src/Concerns/HasExtraModalWindowAttributes.php) | in progress | — | [detail](#the-modal-attribute-setters-register-a-repeated-array-twice) · [modal](../support/modal.md#the-form-wrapper-carries-live_action-not-wiresubmit) |
| [`HasGroupedIcon`](../../../packages/actions/src/Concerns/HasGroupedIcon.php) | [`Concerns/HasGroupedIcon.php`](../../../vendor/filament/actions/src/Concerns/HasGroupedIcon.php) | done | — | — |
| [`HasTableIcon`](../../../packages/actions/src/Concerns/HasTableIcon.php): `tableIcon()`, `getTableIcon()`, `hasTableIcon()`; read by the badge, button, icon-button and link triggers inside a table | [`Concerns/HasTableIcon.php`](../../../vendor/filament/actions/src/Concerns/HasTableIcon.php) | done | — | — |
| [`label()` / `getLabel()`](../../../packages/actions/src/Concerns/HasLabel.php) | [`Concerns/HasLabel.php`](../../../vendor/filament/actions/src/Concerns/HasLabel.php) | done | — | [semantics](#the-name-derived-label-is-the-names-segment-before-the-first-dot) · [semantics](#a-label-is-a-string-a-markup-or-a-message-translated-in-the-getter) · [translations.md](../translations.md#symfonys-kebab-and-title-differ-from-laravels-on-acronyms-a-leading-separator-and-hyphens) |
| [`hiddenLabel()` / `isLabelHidden()` / `hasLabelHidden()`](../../../packages/actions/src/Concerns/HasLabel.php) | [`Concerns/HasLabel.php`](../../../vendor/filament/actions/src/Concerns/HasLabel.php) | done | — | — |
| [`translateLabel()` / `shouldTranslateLabel`](../../../packages/actions/src/Concerns/HasLabel.php) | [`Concerns/HasLabel.php`](../../../vendor/filament/actions/src/Concerns/HasLabel.php) | done | — | [semantics](#a-label-is-a-string-a-markup-or-a-message-translated-in-the-getter) |
| `disableLabel()` (deprecated) | [`Concerns/HasLabel.php`](../../../vendor/filament/actions/src/Concerns/HasLabel.php) | skipped | — | [diverges](#the-deprecated-disablelabel-alias-is-not-ported) |
| [`ActionCalling`](../../../packages/actions/src/Events/ActionCalling.php) / [`ActionCalled`](../../../packages/actions/src/Events/ActionCalled.php) | [`Events/ActionCalling.php`](../../../vendor/filament/actions/src/Events/ActionCalling.php) · [`Events/ActionCalled.php`](../../../vendor/filament/actions/src/Events/ActionCalled.php) | done | — | [diverges](#the-lifecycle-events-are-dispatched-as-objects-where-filament-dispatches-a-class-string) |
| [`HasLifecycleHooks`](../../../packages/actions/src/Concerns/HasLifecycleHooks.php) | [`Concerns/HasLifecycleHooks.php`](../../../vendor/filament/actions/src/Concerns/HasLifecycleHooks.php) | done | — | [diverges](#the-lifecycle-events-are-dispatched-as-objects-where-filament-dispatches-a-class-string) · [has-actions.md](has-actions.md#callmountedaction-runs-filaments-pipeline-in-filaments-order) |
| [`HasMountableArguments`](../../../packages/actions/src/Concerns/HasMountableArguments.php) | [`Concerns/HasMountableArguments.php`](../../../vendor/filament/actions/src/Concerns/HasMountableArguments.php) | done | — | [diverges](#action-invocation-is-a-php-side-seam-only) |
| [`HasName`](../../../packages/actions/src/Concerns/HasName.php) | [`Concerns/HasName.php`](../../../vendor/filament/actions/src/Concerns/HasName.php) | done | — | [diverges](#getname-tightens-its-return-type-to-non-nullable-string) |
| [`HasParentActions`](../../../packages/actions/src/Concerns/HasParentActions.php) | [`Concerns/HasParentActions.php`](../../../vendor/filament/actions/src/Concerns/HasParentActions.php) | done | — | [semantics](#three-of-hasparentactions-accessors-have-no-reader-in-either-codebase) |
| [`HasSize`](../../../packages/actions/src/Concerns/HasSize.php) | [`Concerns/HasSize.php`](../../../vendor/filament/actions/src/Concerns/HasSize.php) | done | — | — |
| `hasSmallSizeDefault()` | [`Concerns/HasSize.php`](../../../vendor/filament/actions/src/Concerns/HasSize.php) | skipped | — | [diverges](#hassize-drops-the-optimized-render-fast-path-helper) |

## Blocks

An application overrides a block of one trigger shape from `templates/bundles/SylamentActionsBundle/partials/Action/<Shape>.html.twig`, extending `@!SylamentActions/partials/Action/<Shape>.html.twig`.
`IconButton.html.twig` declares no block, because its label is the support `IconButton`'s `label` prop rather than a region the trigger template renders.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `action_label` | [`partials/Action/Badge.html.twig`](../../../packages/actions/templates/partials/Action/Badge.html.twig) | the label, `getLabel()` falling back to the name | the support `Badge`'s slot content, which it prints in `.sy-badge-label` | yes; before `<twig:SylamentSupport:Badge>` |
| `action_label` | [`partials/Action/Button.html.twig`](../../../packages/actions/templates/partials/Action/Button.html.twig) | the label, inside `{% if not component.isLabelHidden %}` | the support `Button`'s slot content | yes; before `<twig:SylamentSupport:Button>` |
| `action_label` | [`partials/Action/Grouped.html.twig`](../../../packages/actions/templates/partials/Action/Grouped.html.twig) | the label, `getLabel()` falling back to the name | the support `DropdownItem`'s slot content, which it prints in `.sy-dropdown-item-label` | yes; before `<twig:SylamentSupport:DropdownItem>` |
| `action_label` | [`partials/Action/Link.html.twig`](../../../packages/actions/templates/partials/Action/Link.html.twig) | the label, `getLabel()` falling back to the name | the support `Link`'s slot content, which it prints in `.sy-link-label` | yes; before `<twig:SylamentSupport:Link>` |

## Details

### The by-name resolver lacks `parentAction`

Filament's by-name resolver answers `arguments`, `data`, `livewire`, `model`, `mountedActions`, `parentAction`, `record`, `selectedRecords`/`records`, `selectedRecordsQuery`/`recordsQuery`, `schema`, `schemaComponent`/`component`, `schemaOperation`/`context`/`operation`, `schemaGet`/`get`, `schemaSet`/`set`, `schemaComponentState`/`state`, `schemaState` and `table`.
The port's [`resolveDefaultClosureDependencyForEvaluationByName()`](../../../packages/actions/src/Action.php) answers all of them but `parentAction`, with `livewire` as `liveComponent` and `model` as `recordClass` under the [record vocabulary](../renames.md#the-model-vocabulary-collapses-onto-record).
`recordClass` resolves [`getRecordClass()`](#the-record-chain-reaches-the-schema-the-component-and-the-host), so a closure can name the class an action creates into before any record exists.
`data` resolves [`HasData`](../../../packages/actions/src/Concerns/HasData.php)'s `getData()`, so a mounted action's callback reads its submitted form state as `$data`.
The two selected-record names sit behind the [access-flag gate](#the-selected-record-injections-are-gated-on-the-access-flag), and they resolve the [individually authorized](bulk-action.md#per-record-authorization-leaves-a-denied-record-out-of-records) selection, as Filament's do.

`mountedActions` is the host's [`getMountedActions()`](../../../packages/actions/src/Contracts/InteractsWithActions.php), so a closure reads the stack it runs in.
`schemaOperation`/`context`/`operation` read [`getOperation()`](../schemas/has-operation.md) off the bound schema container, falling back to the component's container, and are `null` on an action with neither.

The one missing name is `parentAction`, which resolves `$this->mountedParentAction ?? $this->getParentAction()` in Filament, where the host's `resolveActions()` stamps `mountedParentAction()` on each nested action it resolves, and `truncateCachedMountedActions()` (on unmount) and `updatedInteractsWithActions()` (when the client replaces the stack) clear it.
The port has `getParentAction()` but neither the setter nor the host stamp.

Pinned by a case per injection name and type, `liveComponent` included, a real table host answering the two selected-record names, a form's action answering the mounted stack and the schema's operation, and an action outside a schema answering no operation.

### CanBeHidden omits the table's visibility cache

**In:** `hidden()`, `visible()`, `isHidden()`, `isHiddenInGroup()` and `isVisible()`, resolved as Filament's are: `isHidden()` is true when the action's group answers `baseIsHidden()`, the trait's `isHidden()` under Filament's alias on [`ActionGroup`](action-group.md#the-visibility-answers-are-not-cached-and-a-groups-child-walk-is-an-override), and asks `isHiddenInGroup()` otherwise, where an evaluated `$isHidden` that is true wins, then `! evaluate($isVisible)`, then the [authorization fallback](can-be-authorized.md#an-unauthorized-action-is-hidden-unless-a-tooltip-or-a-notification-shows-its-message) `! isAuthorizedOrNotHiddenWhenUnauthorized()`.
Pinned through the render: a hidden or not visible action is left out of it; and through live requests: a row action of a group its user may not see is refused ([has-actions.md](has-actions.md#a-hidden-group-field-or-column-refuses-its-action)).

**Missing vs Filament:** for an action with a table, both answers are cached per record for the length of one table render (`Action::withVisibilityCache()`, `prepareVisibilityCache()`, keyed by `Action::getVisibilityCacheRenderPass()` and `getCurrentVisibilityRecordKey()`), as `isAuthorized()` and `isAuthorizedOrNotHiddenWhenUnauthorized()` are, and dropped when `arguments()` changes the arguments (`clearVisibilityCache()`).
The port caches nothing, so every call asks the voters afresh.

**Next step:** the cache can key on `getRecord()` and `hasTable()` as they stand, and needs a render pass opened around the table's render, as Filament's `Action::withVisibilityCache()` opens one, so no answer outlives the render.

### CanBeMarkedAsRead carries the flags; nothing reads them yet

**In:** [`CanBeMarkedAsRead`](../../../packages/actions/src/Concerns/CanBeMarkedAsRead.php) ports, body for body, the six members Filament declares inline on its `Action` class: the `markAsRead()` / `markAsUnread()` setters, their `shouldMarkAsRead()` / `shouldMarkAsUnread()` evaluate-and-cast getters, and the `hasMarkAsRead()` / `hasMarkAsUnread()` `!== false` pair.
It is a trait here because that is where this port files a single-purpose member group, as it does for `CanClose`; the surface is identical either way.
Both flags round-trip through [`toArray()`/`fromArray()`](#the-serialized-key-list-drops-alpineclickhandler-and-shouldposttourl), which a notification action needs: it declares `->markAsRead()` on the sending side, and the flag has to survive the flash bag.

**Out:** the behavior.
Filament reads the pair in `getAlpineClickHandler()`, which emits the literal `markAsRead()` / `markAsUnread()` Alpine expressions against the database-notifications panel's Livewire component, and its `has*()` getters join the no-customization test in `canRenderOptimizedLink()` and `canRenderOptimizedGrouped()`.
Neither exists here: there is no database-notifications panel to mark anything read in, and the port's click wiring is the trigger templates' precedence rather than a resolved handler expression ([diverges](has-action.md#string-click-handlers-are-live-action-names-and-close-dismisses-client-side)).
So `->markAsRead()` changes nothing a user can see.

**Next step:** wire both flags into the click precedence when the database-notifications panel exists, alongside the notification-side surface [`notifications/README.md`](../notifications/README.md) tracks.

### HasData lacks `getValidatedData()` and `fillData()`

Filament's `getValidatedData()` validates the mounted action's schema, and an `ExposesStateToActionData` schema component's child schemas, and returns their state without running the action; `fillData()` fills only the state paths that fields of those schemas map.
The port's [`HasData`](../../../packages/actions/src/Concerns/HasData.php) has neither, nor the `getMountedDataNestingIndex()` and `fillSchemaData()` helpers behind them.
`ExposesStateToActionData` is unported too ([schemas README](../schemas/README.md#unported)).

### The modal attribute setters register a repeated array twice

`extraModalOverlayAttributes()` and `extraModalWindowAttributes()` replace or merge, and their getters fold every entry through support's `ComponentAttributeBag` onto the `<dialog>` and the `.sy-modal-window` element.
Filament's setters return early when a merged array is strictly equal to one already in the list ([`HasExtraModalOverlayAttributes::extraModalOverlayAttributes()`](../../../vendor/filament/actions/src/Concerns/HasExtraModalOverlayAttributes.php), [`HasExtraModalWindowAttributes::extraModalWindowAttributes()`](../../../vendor/filament/actions/src/Concerns/HasExtraModalWindowAttributes.php)); the port's append it again, the same gap support's trait carries ([has-extra-attributes.md](../support/has-extra-attributes.md#merging-the-same-array-twice-registers-it-twice)).

## Semantics

### A clone reads its modal actions anew

`getClone()` forgets the cached modal actions, footer actions and extra footer actions, as Filament's does, because each was stamped with the schema component and record of the action it was read on.

### The record chain reaches the schema, the component and the host

[`Action::getRecord(bool $withDefault = true)`](../../../packages/actions/src/Action.php) walks Filament's full chain: its **own** record, its **group**, its [**schema container**](belongs-to-schema-component.md), its **schema component**, and finally the host's `getDefaultActionRecord()`, running whatever it reaches through `ensureCorrectRecordType()`.
The last hop is the only one `$withDefault: false` switches off, which makes it a question about *bindings* rather than about what the action would resolve at run time.
`getRecordClass()` carries the same gate over its own chain — custom class → [`getTable()?->getRecordClass()`](../tables/has-query.md#the-record-class-is-read-off-the-base-querys-root-entity) → the resolved record's class → group → schema container → schema component → host `getDefaultActionRecordClass()` — so a create action inside a table resolves the class it will create into without a record existing yet.
The table hop sits **above** the record hop, in Filament's order: a `records()`-lane table answers `null` (it has no root entity), so only the query lane contributes.
The label, plural-label, title and title-attribute chains hop through the bound table too ([below](#a-table-bound-action-titles-and-labels-through-its-table)), and where a bound own record stops the walk is the trait's rule ([interacts-with-record.md](interacts-with-record.md#a-bound-record-stops-the-walk-even-when-the-record-class-guard-drops-it)).
The trait and `ActionGroup` carry shorter chains, which is the split Filament gets from gating its walk on `$this instanceof Action` ([action-group.md](action-group.md#actiongroupgetrecord-restates-the-traits-group-fallback-to-satisfy-phpstan)).

### A table-bound action titles and labels through its table

`Action`'s four record chains each hop through `getTable()?->…` before their other fallbacks, in Filament's order: `getRecordLabel()` is custom → **table** → record class → host hook; `getPluralRecordLabel()` is custom → **table** → `plural(getRecordLabel())`; `getRecordTitle()` is custom → **table** → host hook → record label; `getRecordTitleAttribute()` is custom → **table**.

Two of those hops are terminal for a table-bound action, and that is the part a reader is likely to misread as a bug.
`Table::getRecordLabel()` and `Table::getRecordTitle()` both return `string`, because each falls back to the table's own record label ([table.md](../tables/table.md#the-record-title-reads-the-attribute-through-the-accessor-and-falls-back-to-the-label)).
So once a table is bound, `getRecordLabel()` never reaches its class or host branch and `getRecordTitle()` never reaches [`getDefaultActionRecordTitle()`](interacts-with-actions.md): those branches serve **table-less** hosts — a page header action, a schema-hosted action — and are unreachable, not dead.
Filament behaves identically, which is why its `Resource::configureTable()` pushes the resource's labels and title attribute *onto the table*; panels' `ListRecords::table()` does the same for the same reason, and a resource row action reads its record title through the table rather than through the page hook.

The reads are all null-safe (`getTable()?->…`) because `sylament/tables` is a `suggest` of this package, not a `require` — the [guarded soft dependency](belongs-to-table.md).
An action body may still call methods on the table `getTable()` returns, since such a body only runs mounted from a table.

### `$schemaState` is the mounted item's state for an extra item action

[`getSchemaState()`](../../../packages/actions/src/Action.php) carries Filament's leading branch: when the bound schema component implements schemas' [`HasExtraItemActions`](../../../packages/schemas/src/Components/Contracts/HasExtraItemActions.php) and the action's arguments carry a non-empty `item`, `$schemaState` is that item's state rather than the container walk's, which is how a repeater's extra item actions see the row they were mounted on.
The key is stringified before the call, so a numeric item key from the wire reaches `getItemState(string $key)` intact.
The guard is a bare `!== ''` rather than [`filled()`](../support/helpers.md): the key is already narrowed to `int|string` there, and `filled()`'s only static assertion is a null check, so calling it is an `alreadyNarrowedType` error at level max.
Otherwise the walk returns the first state-path-bearing container's `getState()`, which is the port's equivalent of Filament's `getStateSnapshot()` ([`HasState`](../../../packages/schemas/src/Concerns/HasState.php)).
`getSchemaComponentState()` walks the other way, up to the nearest parent component with a state path, and falls back to the bound component's own state.
Pinned for `$state` and `$schemaState` on a schema's action and on a repeater item's extra action, an item keyed by a number included.

### `$get` and `$set` throw on an action with no schema component, where Filament fatals

The `get` and `set` arms keep Filament's non-null-safe reach for the schema component, routed through [`getSchemaComponentOrFail()`](belongs-to-schema-component.md#getschemacomponentorfail-throws-where-filament-fatals), whose `?? throw` is what satisfies level max.
A schema-less action evaluating a `$get` or `$set` closure therefore stops the request where Filament's does, on a `LogicException` naming the class rather than a fatal on null, which a case pins.
An action declared inside a mounted-action schema throws the same way, as it fails in Filament, because that schema is a root schema with no parent component ([has-actions.md](has-actions.md#set-and-get-are-unavailable-to-an-action-inside-a-mounted-action-schema)).

Both arms chain `->skipComponentsChildSchemasWhileSearching(false)` onto the returned [`Get`](../schemas/get.md) or [`Set`](../schemas/set.md), as Filament's do.
Without it, the utility's default self-skip keeps it out of the bound component's own child schema, so a container-hosted action's `$get` or `$set` (a `Section` action reading a field nested inside that same `Section`) would fall back to a raw, uncast `PropertyAccessor` read or write instead of going through the owning field's `getState()` or `state()`.

### The serialized key list drops `alpineClickHandler` and `shouldPostToUrl`

[`toArray()`](../../../packages/actions/src/Action.php) writes 21 keys where Filament's writes 23, and the two missing ones read as an oversight only until you check what they would carry.
**`alpineClickHandler`** is Filament's `getCustomAlpineClickHandler()`, an Alpine expression evaluated in the browser against the component that renders it.
The port's translation of a custom click handler is a **live action name bound to a host** ([diverges](has-action.md#string-click-handlers-are-live-action-names-and-close-dismisses-client-side)), and a live action name means nothing to whatever host rehydrates the action on the far side of the hop, so there is no value worth writing.
**`shouldPostToUrl`** has no getter to call at all, because POST-to-url is [not ported](can-open-url.md#post-to-url-support-is-not-ported).
Every other key is present, with vendor's `view` named `template` (the Blade → Twig translation in [`translations.md`](../translations.md)), though present is not the same as identical: four of them carry a different **value shape** than Filament writes ([diverges](#the-serialized-enum-values-flatten-to-scalars-and-a-scalableicon-crosses-unflattened)).

Nothing closure-bearing is written either, and that *is* Filament-exact rather than a port decision: `action`, the modal configuration, the lifecycle hooks and the visibility closures are absent from both key lists, because a `Closure` does not survive a session.
An action restored from an array is the **trigger** (label, color, icon, url, dispatch, template), not the behavior behind it.
The label is written as `getLabel()` answers it, already translated, and `fromArray()` restores a string or a `Markup`, while `shouldTranslateLabel` is not written, so a persisted action keeps its label in the locale it was serialized in.

### `fromArray()` restores only the five built-in templates

The `template` key crosses a trust boundary: a serialized action rides the session flash bag, and its restored value is handed to `$twig->render()` by [`ViewComponent::render()`](../../../packages/support/src/Components/ViewComponent.php).
So [`fromArray()`](../../../packages/actions/src/Action.php) admits it only when it is one of `Action`'s own five `*_TEMPLATE` constants (`BADGE_TEMPLATE`, `BUTTON_TEMPLATE`, `GROUPED_TEMPLATE`, `ICON_BUTTON_TEMPLATE`, `LINK_TEMPLATE`).
Anything else is **dropped, not rejected**: the setter is never called, `getTemplate()` falls through to `$defaultTemplate`, and the action renders as a button.
The whitelist is `static::`-qualified, so a subclass that overrides a constant whitelists its own value.

Filament gates the same key with `isViewSafe()`, a `Str::startsWith($view, 'filament::')` prefix test, which admits any view in the package namespace including ones a user registered there.
That arm is not ported: with five templates and no custom-template surface, a prefix test would only widen what a tampered payload can name.
It returns with a custom template surface.

### `fromArray()` degrades a `to` dispatch with no target component to a plain dispatch

Filament restores the dispatch trio with `dispatchTo($data['dispatchToComponent'] ?? null, …)`, passing a possible `null` straight into a non-nullable `string $component` parameter, which Laravel tolerates and `declare(strict_types=1)` does not.
The port guards the arm instead (`$direction === 'to' && is_string($to)`), so a payload claiming direction `to` without a usable component falls through to the `default` arm and dispatches the event **plainly** rather than throwing a `TypeError` mid-render.
The event and its data still travel; only the targeting is lost.
Pinned by a serialization case, over a restored payload that names no component.

### An uncolored badge or link action renders primary, not gray

`getColor()` is `null` for an action nobody called `->color()` on, and the `Badge`, `Button`, `IconButton` and `Link` triggers pass it as `:color="component.getColor ?? 'primary'"`.
The fallback is load-bearing: `{% props %}` compiles to `array_key_exists('color', $context['__props'])` ([`PropsNode.php`](../../../vendor/symfony/ux-twig-component/src/Twig/PropsNode.php)), so an explicitly passed `null` **replaces** the primitive's `'primary'` default rather than falling back to it, and a bare getter would render every uncolored action with no color classes at all.
An uncolored badge or link action therefore emits `sy-color sy-color-primary` and renders through the primitive's `.sy-color` branch; `:not(.sy-color)` is unreachable from these triggers.

That is Filament's behavior, not a divergence: `badge.blade.php` and `link.blade.php` both default `'color' => 'primary'`.
The one trigger where the gray branch *is* reachable is `Grouped`, which passes the bare getter on purpose: [`DropdownItem`](../support/dropdown-item.md) defaults to `'gray'`, matching `dropdown/list/item.blade.php`, and its color policy emits nothing for either `gray` or `null`, so the two render the same.

### A disabled url action renders its link without an href

Filament's `toButtonHtml()`, `toLinkHtml()`, `toIconButtonHtml()`, `toBadgeHtml()` and `toGroupedHtml()` each pass `href: ($isDisabled || $shouldPostToUrl) ? null : $url` and keep the `a` tag, so a disabled url action is an `<a>` with no `href`.
The five partials pass `:href="component.getUrl"` and `:tag="component.getUrl ? 'a' : 'button'"` unconditionally, and the support tags they render write `href` only when the control is not disabled ([a disabled anchor drops its href](../support/button.md#a-disabled-anchor-drops-its-href)).
A disabled url action therefore renders `<a aria-disabled="true" class="… sy-disabled">` with no `href`, which neither the pointer nor the keyboard follows.
An action that a denial disables under `authorizationTooltip()` answers no URL, so it [renders a disabled button](can-be-authorized.md#an-unauthorized-action-is-hidden-unless-a-tooltip-or-a-notification-shows-its-message) instead.
Filament's `$shouldPostToUrl` arm has no counterpart, because [post to URL is not ported](can-open-url.md#post-to-url-support-is-not-ported).
A notification action drawn disabled, such as a hidden one the toast still delivers, is inert through the same rule.
Pinned by a case over the five looks with a disabled `url()` action.

### A label is a string, a Markup or a message, translated in the getter

`label()` takes `string|Markup|Template|TranslatableInterface|Closure|null`, and `getLabel()` evaluates it, renders a `Template` through `renderTemplate()` and then translates it through the action's translator, so a template or a PHP reader always receives a string or a `Markup`.
A plain string stays a literal, as in Filament, unless `translateLabel()` is on: then a string label, the [name-derived one](#the-name-derived-label-is-the-names-segment-before-the-first-dot) included, is handed to the translator as a key in the default `messages` domain, Filament's `__($label)`.
A message already names its own domain and is translated either way.
[`ActionGroup`](action-group.md#getlabel-falls-back-to-a-catalogue-message-not-a-literal) re-declares `getLabel()` and translates the same way.
An action built with `new` and handed a message or a `translateLabel()` key throws a `LogicException` naming its class, because it has no translator.

### The name-derived label is the name's segment before the first dot

`getLabel()` falls back to `u($name)->before('.')->kebab()->replace('-', ' ')->title()`, the port of Filament's actions-side chain, which takes the segment **before the first dot**.
`Field`'s label takes the segment after the last one (`afterLast('.')`), also as its Filament source does, so the two differ on purpose.

### Three of `HasParentActions`' accessors have no reader in either codebase

`shouldCancelParentActionsOnClose()`, `shouldCancelAllParentActionsOnClose()` and `getParentActionToCancelToOnClose()` are read nowhere in `packages/` or in `vendor/filament/`.
They are kept as Filament's declared API rather than trimmed, and the rest of the trait is ported member for member.

## Divergences

### The label and title chains differ from Filament's at the host arm and for a passed record

Where the action's record class *is* the host's own `getDefaultActionRecordClass()`, [`getRecordLabel()`](../../../packages/actions/src/Action.php) takes the host's label, which is how a resource page names its records once instead of at every action.
Filament returns the host's answer flatly there, so a host that owns the class but answers no label yields `null`; the port falls through to the label derived from the class, because a silent host is the common case (every host that has not overridden the hook) and `null` would leave a heading empty where the class name is at hand.
`getRecordTitle()`'s host arm is `getDefaultActionRecordTitle($this) ?? $this->getRecordLabel()` where Filament wraps it in `filled()`, so a host answering `''` stops the title chain where Filament falls through to the label; its custom and table arms test `filled()` as Filament's do.
Filament's `getRecordTitle()` also nulls a `$record` argument that is not of the custom record class before using it; the port passes the caller's argument straight to `getCustomRecordTitle()`, on the reading that an explicitly passed record is the caller's assertion, while `ensureCorrectRecordType()` still guards every record the chain resolves.

### The base `shouldClearRecordAfter()` answers false, without Filament's unsaved-record arm

Filament's base `shouldClearRecordAfter()` answers true when the action's own record is an Eloquent model whose `exists` flag is false, so an action holding a record it never saved drops it after the run.
The port's [`shouldClearRecordAfter()`](../../../packages/actions/src/Action.php) answers false, and `clearRecordAfter()` returns without touching anything, so an action that never opts in keeps the record it was mounted with.
Doctrine has no flag meaning "this record has a row" ([the same gap](../schemas/component-belongs-to-record.md#the-exists-guarded-members-are-not-ported)), so clearing is an opt-in override: [`CreateAction::shouldClearRecordAfter()`](create-action.md) answers true, as Filament's does, and nothing else overrides either method.

### `fillForm()` forwards the mounted schema to its data closure

Filament's `fillForm()` closure is `static`, declares `Action $action, ?Schema $schema` and calls `$action->evaluate($data)`; the port's declares the same and calls `$action->evaluate($data, ['form' => $schema, 'schema' => $schema])`.
The parameter, never a captured `$this`, is what lets a clone fill from its own record ([diverges](#a-closure-an-action-stores-on-itself-takes-the-action-as-a-parameter-so-a-clone-runs-on-itself)).
The `form` and `schema` injections let `fillForm(fn (Schema $schema) => …)` read the modal's own schema, which the port's fill closures need because they read the record through [`Schema::getStateFromRecord()`](../schemas/belongs-to-record.md) where Filament's call `$record->attributesToArray()`.
Without them, a `Schema` parameter resolves by name to the containing schema through `resolveDefaultClosureDependencyForEvaluationByName()`: the page's form on a record page, and `null` on a table row or a page header.

### A closure an action stores on itself takes the action as a parameter, so a clone runs on itself

`getClone()` is a shallow `clone`, as Filament's is, and [`Invoker::call()`](../../../packages/support/src/Evaluation/Invoker.php) never rebinds a closure, so a closure that captured `$this` keeps acting on the action it was cloned from.
A host that mounts a clone (the docs site's action host mounts a clone of the action its example file returns) would then fill and write through the original, whose `data()` is empty and whose record the mount never bound.
A create would persist a record without the form's values (an `after()` hook seeing no record), an edit bound by its key would refuse at mount for want of a bound record, and a replicate would save an unchanged copy.
So `fillForm()`'s mount closure takes `Action $action`, as Filament's does, and every closure the twelve prebuilt actions (`CreateAction`, `EditAction`, `ReplicateAction`, `ViewAction`, `DeleteAction`, `AttachAction`, `AssociateAction`, `DetachAction`, `DissociateAction`, `DeleteBulkAction`, `DetachBulkAction` and `DissociateBulkAction`) store in `setUp()` (label, modal heading, footer actions, fill, `action()` body) is `static` and takes its own class as `$action`, where Filament's capture `$this`.
The `action` evaluation identifier hands the parameter whichever instance evaluates the closure.
Pinned by a clone case in each of the twelve classes' tests: the view case reads the modal heading of a clone bound to its own record, and every other case mounts or calls a clone of the action and asserts what it wrote or removed (the delete case also reads the heading).

### `data()` checks the mutated array and keeps the unmutated one

Filament's `data()` stores whatever `mutateDataUsing()` returns; the port's passes it through `assertFieldKeyedData()`, which throws a `TypeError` naming the hook unless the result is an array keyed by field name.
`mutateDataUsing` is a bare `?Closure`, so PHPStan cannot type its result, and the check is what gives `$data` its declared `array<string, mixed>`.
`data()` also keeps the array it was handed, read through the `@internal` `getUnmutatedData()` and cleared by `resetData()`: the default write closures of `CreateAction`, `EditAction`, `ReplicateAction` and forms' `Select` option actions compare it with the mutated array to refuse a path the mutation added that no schema component maps ([create-action.md](create-action.md)).
`getRawData()` reads the host's per-frame bag through [`InteractsWithActions::getMountedActionData()`](interacts-with-actions.md) where Filament reads `mountedActions.{i}.data` directly ([why](has-actions.md#per-mount-form-state-lives-in-a-sibling-bag-not-in-the-stack-descriptor)).

### The lifecycle events are dispatched as objects, where Filament dispatches a class-string

[`callBefore()`](../../../packages/actions/src/Concerns/HasLifecycleHooks.php) dispatches `new ActionCalling($this)` before evaluating its closure, and `callAfter()` dispatches `new ActionCalled($this)` from a `finally`, so it fires even when the after-closure throws, in Filament's positions.
What crosses the wire is not Filament's.
Filament calls `Event::dispatch(ActionCalling::class, $this)`: Laravel's `parseEventAndPayload()` takes the object branch only when the *event* is an object, so a class-string event leaves the payload as `[$action]` and the event class is never constructed, and a listener registered on `ActionCalling::class` receives an `Action`.
Symfony's `EventDispatcherInterface::dispatch(object $event, ?string $eventName = null)` requires a real object, so the port constructs one, and its listeners receive what Filament's own class shape implies: [`ActionCalling`](../../../packages/actions/src/Events/ActionCalling.php) / [`ActionCalled`](../../../packages/actions/src/Events/ActionCalled.php), open as Filament's are and `readonly` where Filament's are not, one promoted `protected Action`, one `getAction()`.
Neither is stoppable or cancellable, as in Filament, and `halt()` / `cancel()` remain the control channel.
The dispatcher is a nullable `Symfony\Contracts\EventDispatcher\EventDispatcherInterface` on a `#[Required]` setter, the [`EvaluatesClosures` pattern](../support/component.md): an action built with `new` rather than through the container dispatches nothing, and the nullsafe call skips constructing the event at all.
Covered by the lifecycle-hook cases, an action built with `new` dispatching nothing included.

The other four hooks (`beforeFormFilled`/`afterFormFilled`, `beforeFormValidated`/`afterFormValidated`) are Filament's, each a stored closure evaluated through `EvaluatesClosures` and a `null` no-op when unset; where the host fires them is [`callMountedAction()`](has-actions.md#callmountedaction-runs-filaments-pipeline-in-filaments-order)'s business.

### The selected-record injections are gated on the access flag

Filament's selected-record arms (`selectedRecords`/`records` and `selectedRecordsQuery`/`recordsQuery` by name, `Builder::class` by type) call the readers unconditionally, so *any* action whose closure names a `$records` parameter throws the `accessSelectedRecords()` `LogicException` instead of resolving.
That is tolerable in Filament, where `$records` is a bulk-action idiom; it is not here, because the same name reads naturally on a plain action that means *its own* collection of something.
So all of these arms are wrapped in `hasCanAccessSelectedRecords()` (the **presence** test, not the evaluated flag, so a closure-valued `accessSelectedRecords(fn () => …)` still counts) and fall through to `parent::resolveDefaultClosureDependencyForEvaluationBy*()` when it is false.
The parameter then resolves the ordinary way: an injection, the container, its own default, or `null`.
Filament's by-type resolver also maps `EloquentCollection::class` and `Collection::class` to the individually authorized selected records; the port has no collection arm, because a Doctrine read returns a plain `list` and the `records` name carries it.

The gate is deliberately *not* `canAccessSelectedRecords()`: evaluating the flag to decide whether to resolve would run a user closure on every parameter of every action, and a flag that evaluates false would silently hand the parameter a container service rather than raising the gate the caller asked for.
Pinned by the selected-record names resolving as any other parameter unless the action reads the selection, a flag given as a closure included.

### `$get`/`$set` resolve by type as well as by name

Filament binds the state utilities to closure **parameter names** only: `'schemaGet', 'get'` and `'schemaSet', 'set'` in [`Action`](../../../vendor/filament/actions/src/Action.php)'s by-name resolver, with nothing for `Get::class`/`Set::class` in its by-type one.
Its [schema `Component`](../../../vendor/filament/schemas/src/Components/Component.php), by contrast, resolves both by type.
So upstream `fn (Get $anything)` works inside a field closure and fails inside an action closure, purely because of the parameter's name.

The port keeps both by-name arms and **adds** `Get::class`/`Set::class` to the by-type resolver on `Action` (and `Get::class` on [`ActionGroup`](action-group.md), matching that class's narrower by-name surface: upstream gives the group `get` and no `set`, and the port does not invent one).
A closure parameter typed `Get` or `Set` resolves under any name, on an action exactly as on a component.

The reason is internal consistency: the port's own component tier accepts a typed `Get`, and having the same type-hint silently fail one tier up is a difference users hit as a bug rather than a design.
Nothing upstream depends on the omission, since this only widens what resolves, so every Filament-shaped closure keeps working unchanged.

The cost is that `getSchemaComponentOrFail()` fires for a `Get`/`Set`-typed parameter on an action rendered outside a schema, where without the arms that closure would die on an unresolved-parameter `RuntimeException`.
Both are exceptions at the same call, and the `LogicException` names the actual problem.
Reversible by deleting the two arms if upstream ever gives its own reason for the split.

### `Table::class` resolves by type as well as by name

Filament resolves the bound table only by the parameter name `table` (the `'table'` arm of `resolveDefaultClosureDependencyForEvaluationByName()`).
The port keeps that arm and adds `Table::class` to the by-type resolver, resolving [`getTable()`](belongs-to-table.md) the same way.
The reason is the port's [`Invoker`](../../../packages/support/src/Evaluation/Invoker.php), which falls back to the DI container for an unresolved class-typed parameter where Laravel's does not: a `fn (Table $table)` closure would otherwise be handed a **fresh, unconfigured** `Table` service instead of the action's own.
Explicit injections resolve before the container, so with the arm a table-less action answers `null`, which a case pins beside a table row's action handed its table.
It costs nothing at the seam: a `match` over a `::class` constant compares compile-time strings and never autoloads, so the [guarded soft dependency](belongs-to-table.md#the-table-reference-is-a-guarded-soft-dependency-not-a-declared-one) on `sylament/tables` holds.

### The view switch renders through Twig templates, not toHtml() fast paths

Filament's five-way view switch is ported: `badge()`/`button()`/`grouped()`/`iconButton()`/`link()` each point `template()` at one of the five template constants (`BADGE_TEMPLATE`/`BUTTON_TEMPLATE`/`GROUPED_TEMPLATE`/`ICON_BUTTON_TEMPLATE`/`LINK_TEMPLATE`, the `*_VIEW` → `*_TEMPLATE` translation), with the `isBadge()`/`isButton()`/`isIconButton()`/`isLink()` predicates comparing `getTemplate()` against them (no `isGrouped()`, as Filament has none).
The default is `BUTTON_TEMPLATE` via `$defaultTemplate`, so `ActionGroup` can push `GROUPED_TEMPLATE` as a default while an explicit switcher call survives the push, Filament's precedence, which a render inside a group pins.
Each shape has its own template under [`partials/Action/`](../../../packages/actions/templates/partials/Action), and each is a thin composition over the support primitive Filament's corresponding `*_VIEW` constant points at: [`Badge`](../support/badge.md), [`Button`](../support/button.md), [`DropdownItem`](../support/dropdown-item.md), [`IconButton`](../support/icon-button.md) and [`Link`](../support/link.md), invoked as `<twig:>` tags.
Each builds its mount wiring with `stimulus_action('live', 'action', …)` and spreads it into the tag with `{{ ...map }}`, which is byte-equivalent to what `live_action()` emits inline.
`actions` owns no trigger CSS: the class list on every trigger root is the primitive's, plus the bare `sy-ac` marker the template contributes.
All five are rendered by a trigger case, one row per look.
`ActionGroup`'s [`GroupedTrigger`](../../../packages/actions/templates/partials/ActionGroup/GroupedTrigger.html.twig) composes the same `DropdownItem` primitive, and `->color()` reaches a grouped action and a grouped group, as [`toGroupedHtml()`](../../../vendor/filament/actions/src/Action.php) and [`toGroupedTriggerHtml()`](../../../vendor/filament/actions/src/ActionGroup.php) pass it.

What stays divergent:

- **No string fast paths:** Filament's `toHtml()` dispatch, the `toBadgeHtml()`/`toButtonHtml()`/… renderers of the `CanGenerate*Html` traits, their `toOptimizedLinkHtml()`/`toOptimizedGroupedHtml()` hand-built variants with the `has*()` probes that guard them, and the `toEmbeddedHtml()` fallback have no counterpart; every shape renders through Twig via `ViewComponent::render()`.
- **`badge()` is argless:** Filament's `badge(string|Closure|null $badge = null)` doubles as the badge-*text* setter via `func_num_args()`.
  `Action` does not compose support's [`HasBadge`](../../../packages/support/src/Components/Concerns/HasBadge.php) and `HasBadgeTooltip`, so the overload widens when it does.
- **No `renderModal()`/`toModalHtmlable()`:** the confirmation modal ([`ActionModal/index.html.twig`](../../../packages/actions/templates/components/ActionModal/index.html.twig)) is rendered host-side, driven by [`CanOpenModal`](can-open-modal.md)'s getters, not by an `Action` method.

### The serialized enum values flatten to scalars, and a `ScalableIcon` crosses unflattened

Filament's `toArray()` writes whatever its getters return, objects included: `getIconPosition(): IconPosition` is non-nullable, so `iconPosition` is *always* an enum instance in the payload, and `iconSize` / `size` are `IconSize` / `Size` instances whenever the setter was handed one.
[`Action::toArray()`](../../../packages/actions/src/Action.php) writes `->value` for all three: `iconPosition` unconditionally (no `instanceof` check, because there is nothing else it can be), `iconSize` and `size` only when the value is an enum, because those two getters return a union and a plain string passes straight through.
Those three keys are scalar, which is what lets them cross a session or a JSON hop without depending on how PHP serializes enums; the payload as a whole is not, because `color` carries a shade map, `eventData` and `extraAttributes` carry arrays, `label` and `tooltip` carry `Markup`, and `icon` carries a `ScalableIcon` unflattened.

Nothing is lost on the way back.
`iconPosition` re-resolves exactly: `fromArray()` hands `'before'` to `iconPosition()` and the getter runs it through `IconPosition::from()`, returning the same case.
`iconSize` and `size` restore as the **string** rather than the enum, and every consumer takes it: [`sy_generate_icon_html()`](../../../packages/support/src/Twig/Extension/IconExtension.php) calls `IconSize::tryFrom()` on a string size, and the support primitives' `size` props are strings, which is what the trigger templates pass literally as `component.getSize ?? 'md'`.
So the divergence is one of wire format, not of what renders.

`icon` diverges the other way, and for exactly the reason [notifications' does](../notifications/notification.md#a-scalableicon-crosses-the-session-unflattened-and-resolves-at-render-size).
Filament resolves a scalable icon *at serialization time*: `$icon instanceof ScalableIcon` takes `getIconForSize($this->getIconSize() ?? IconSize::Medium)`, a size chosen before anyone knows how the action will render, and only a plain `BackedEnum` falls through to `->value`.
The port inverts those two arms: a `BackedEnum` implementing [`ScalableIcon`](../../../packages/support/src/Contracts/ScalableIcon.php) is kept **as the enum** (the session PHP-serializes enums, and `fromArray()` admits a `BackedEnum` back through `icon()`), and only a plain enum flattens to its value.
Resolution then happens where every other icon resolves, in `sy_generate_icon_html()`'s `ScalableIcon` → `BackedEnum` cascade, at the size the trigger template passes, so a scalable icon is size-correct on the serialized path where Filament's is pinned to whatever `iconSize()` said at `toArray()` time.
Pinned by a serialization case, over a scalable icon.

### The live-component chain narrows inline instead of through a second getter

Filament's `getLivewire()` is a multi-step resolver (explicit `$livewire`, then `getSchemaContainer()?->getLivewire()`, `getSchemaComponent()?->getLivewire()`, `getTable()?->getLivewire()`, `getGroup()?->getLivewire()`), plus a second method, `getHasActionsLivewire()`, narrowing the generic result to `Contracts\HasActions`.
Sylament's [`getLiveComponentOrNull()`](../../../packages/actions/src/Concerns/BelongsToLiveComponent.php) walks the same hops in Filament's order, each narrowed inline by a private `asActionsHost()` guard rather than by a second method, so a host implementing only schemas' `InteractsWithSchemas` never satisfies the chain.
The two schema hops read through the schemas side's Sylament-only `getLiveComponentOrNull()` peeks (schemas' primary getters throw, see [`schemas/belongs-to-live-component.md`](../schemas/belongs-to-live-component.md)); the table hop reads [`Table::getLiveComponent()`](../../../packages/tables/src/Table/Concerns/BelongsToLiveComponent.php), which is non-nullable there because `Table::make()` always binds one, and is narrowed by the same guard, so a table host that interacts with tables but not with actions resolves nothing.

`getLiveComponent()` keeps a non-nullable `InteractsWithActions` return and throws when nothing resolves, the fail-fast stand-in for Filament's nullable return plus separate narrowing step.
The chain itself lives in the Sylament-only `getLiveComponentOrNull()` peek (named after the schemas-side precedent), which `prepareModalAction()`/`prepareModalActionGroup()` use to bind footer actions without forcing an unbound owner to throw.

The group hop is kept even though [`ActionGroup::liveComponent()`](../../../packages/actions/src/ActionGroup.php) eagerly propagates the host to child actions at set time: the eager push only fires at `liveComponent()`-call time, so an action added to an already-bound group afterwards resolves through this lazy hop and nothing else.
Pinned for each hop, its own binding, its schema's, its component's, its table's and its group's.

### `getContext()` drops the record model gate

Filament's `getContext()` assembles up to four entries: `recordKey` (via `resolveRecordKey()`, guarded by table-model type checks), an early return carrying only `recordKey` for child modal actions (`getParentAction()`), `table`/`bulk` flags, and `schemaComponent`.
The port's [`getContext()`](../../../packages/actions/src/Action.php) emits them in the same order: `recordKey`, then (past the child-frame return) `table` and `bulk`, then `schemaComponent`, the key of the bound schema container falling back to the bound schema component.

One entry diverges.
The **model gate** around `recordKey` is dropped: Filament only emits a key when the record has no table, is not an Eloquent `Model`, the table declares no model, or the record's class matches it, a guard against a table whose rows are a different model than the action's own record.
Sylament has no model class to compare, so the key is emitted whenever *something* yields one, but **which** something depends on the table.

A table action with no parent action takes its record into the key as a record action of the table that is no bulk action, found by its name among `getFlatRecordActions()` because each row draws a clone of it, where Filament's does, and as a column's action: the two [`resolveTableAction()`](has-actions.md#a-client-supplied-record-key-is-type-checked-before-the-lookup) binds a client's key to.
Any other, a header, toolbar or empty-state action included, mints no `recordKey` whatever record it holds, so the context its trigger sends mounts it, where a key would be refused.
The column arm is the port's, and tells the action a column holds by identity, as `resolveTableAction()` does: Filament's column trigger, as the port's table cell does, writes its row's key itself and never asks `getContext()`, so the arm keys only a column's action drawn through an action's own trigger.
A header action that shares its name with a record action, as `SharedNameProductTable`'s does, passes the name test, so one holding a record mints a key that `resolveTableAction()`, telling the two apart by identity, refuses, as Filament's does.
When such a record or column action's record is an instance of the table's [record class](../tables/has-query.md#the-record-class-is-read-off-the-base-querys-root-entity), `getContext()` asks the table: `Table::getRecordKey()`, the host's own read, which goes through [`RecordKey::of()`](../schemas/record-key.md) on the query lane.
Only otherwise does it fall back to [`resolveRecordKey()`](interacts-with-record.md#resolverecordkey-reads-id-and-answers-null-for-a-record-with-no-usable-key)'s literal `id`.
The parent condition is Filament's, whose `getContext()` takes its table arm only for an action with no parent action (`! $this->getParentAction()`): an action in another action's modal, which [takes its parent's table](can-open-modal.md#a-modals-actions-take-their-parents-table), reads `id` as an action outside a table does, since its frame resolves through its parent's `getModalAction()` and its key is never read back.
That is the gap [has-table.md](../tables/has-table.md#object-records-are-keyed-by-a-readable-id-rather-than-an-eloquent-key) names, closed the way it proposes: the actions layer is handed the table's key rather than taught Doctrine, so a row action on a `Book`, a `Shortcut` or a `Residency` mounts **with** its record.
An action with no table, or over a record that is not the table's entity (a `SELECT NEW` projection, a DTO), reads `id`, and only where **one scalar field** is the record's whole identity, which is the shape a single property read can name.
A private `isRecordKeyedByOneScalarField()` asks `ClassMetadata` for the identifier and answers true where it holds one field and that field is not an association, whatever the field is called, so a record keyed by a `sku` or a slug mints its key.
For a **composite** identifier and for an **association** one, `getContext()` mints no `recordKey` at all, so the action's declared record stands.
What the gate prevents is a key on the wire that names no record: the partial `"5"` of an `id`-plus-`locale` identifier, and the stray non-identifier `id` of a composite entity.
Outside a table no host resolves the key: the root frame's, and a schema component frame's at any depth, is at most [compared with the key its action mints](has-actions.md#a-root-or-schema-component-frames-record-key-is-compared-with-the-key-its-action-mints-and-binds-nothing), which is this one.
It lives on `Action` rather than in the trait because `ActionGroup` composes `InteractsWithRecord` **without** the manager registry the question needs, and it keeps the literal reading wherever no mapping answers: an anonymous class, which Doctrine refuses to describe at all, and a class no manager maps, which is also the arm an action built outside the container takes, holding no registry to ask.
In each of those, the literal reading is the only identity there is; an **array** record never reaches the gate at all, the `is_object()` test in front of it leaving `ArrayRecord`'s `__key` entry to the literal read.

One shape the gate deliberately does not catch, because the mapping cannot tell it apart from the ordinary one: a record keyed by one scalar field whose readable `id` is something else, such as a legacy serial beside a natural key, mints that `id`.
It names no record, but the frame that sends it back still matches the key its action mints, so the action mounts on its own record, as on a resource keyed by a [`$recordRouteKeyName`](../panels/resource.md#a-custom-recordroutekeyname-names-one-column-and-the-codec-never-sees-it).

The table read can **throw** where `resolveRecordKey()` would omit `recordKey`: a record of the table's own class whose identifier is incomplete (an explicitly set, not yet persisted entity, or a removed one, whose generated identifier Doctrine unsets on flush) makes `RecordKey::of()` refuse.
That is deliberate, and it is the same record the table could never resolve on the way back; the record-action condition keeps every header, toolbar and empty-state action that shares no record action's name out of that path, whatever record it holds, a row or column action holds a row its table lists, and the parent condition keeps out an action in a row action's modal, which may remove that row and redraw with the modal still open, as a delete without `cancelParentActions()` does, its `id` then reading as none, so no shipped path reaches that throw; a header, toolbar or empty-state action an application gives a record action's name reaches it while it holds such an incomplete record of the table's class.

The record it resolves the key from is read with [`withDefault: false`](#the-record-chain-reaches-the-schema-the-component-and-the-host), so a record the *host* supplied as a default never becomes a `recordKey` on the wire: the host answers it again on the way back, and sending it would only hand the host its own state.
The **`bulk` flag** is Filament's, in Filament's position and with Filament's double table test: a bulk action with no table emits neither key, which routes it to the record-action registry rather than the bulk one ([bulk-action.md](bulk-action.md)).

The **child-frame short-circuit** is Filament's: `if ($this->parentAction instanceof self) { return $context; }` runs after the `recordKey` branch and before the table and schema branches, so a modal action declared by another action carries its record identity up and nothing else, neither the schema binding it inherited from `prepareModalAction()` nor the table binding it inherited from its parent.
Without it, a nested frame would carry a `schemaComponent` key up to the host and, but for the host's own [deeper-frame gate](has-actions.md#resolution-stops-at-the-first-null-frame-and-a-deeper-frame-reaches-schema-context-only-through-the-cache), try to resolve against the host's schema instead of its parent's declared modal actions.
`parentAction()` is stamped by [`prepareModalAction()`](can-open-modal.md) on every action an action declares, and `nestingIndex()` by `resolveActions()` per frame.
Pinned by the context a trigger puts on the wire, the record key per identifier shape, the schema key beside it and a declared modal action's record key alone, and over a real `Table` for the arms that need one: a row's composite key, which is the table's own, an action in a row action's modal keyed by its record alone, under a row action's name too, a header action holding a record, which mounts and runs from the context its trigger sends, over a composite key and over one generated id, a column's action holding a row, which carries the key its table mints, a header action holding a row under a column's action's name, which carries none, and the `table` and `bulk` flags.
Pinned through live requests too, by a delete in a row edit's modal footer that leaves the edit open, on a relation manager and on a manage-related page, answering the call that removes its row.

### The deprecated `disableLabel()` alias is not ported

Filament's `HasLabel` carries a `@deprecated disableLabel()` alias whose replacement Filament names as `hiddenLabel()`.
A fresh codebase has no reason to ship the alias when `hiddenLabel()` exists, so Sylament drops it.

### Action invocation is a PHP-side seam only

`HasMountableArguments` is Filament's: `$action(['id' => 5])` clones the action, binds the arguments through `arguments()`, and records them as `invokedArguments`, so a per-render binding never mutates a host-cached instance.
`getMountParameters()`, which all five trigger templates and infolists' [`EntryWrapper`](../infolists/entry.md) write as the parameters of `live#action`, serializes **only** `getInvokedArguments()` into the mount emission, as Filament's `getJsClickHandler()` does, and carries no `arguments` param when the action was never invoked.
The divergence is the call site: Blade is PHP, so Filament templates can invoke `($action)(['id' => 5])` inline; Twig has no call syntax for invokable objects, so the invocation seams are PHP-side configuration and the `sy_render_action()` Twig helper's argument binding (`sy_render_action(name, arguments)`, the Twig-facing wrapper for `__invoke`).
Permanent: a Twig-side call syntax would require a helper function anyway, which `sy_render_action()` already is.

### `getName()` tightens its return type to non-nullable `string`

Filament types `getName(): ?string` even though the method throws `LogicException` before returning when the name is `blank()`, so the nullable signature never surfaces a `null`.
The port's [`getName()`](../../../packages/actions/src/Concerns/HasName.php) declares `: string`, matching the trait's real behavior rather than Filament's vestigial nullability.
A type-signature tightening with no behavioral change (both throw on a blank name); reverse by widening back to `?string` if a caller needs to distinguish "no name" from "threw" without a try/catch.

### HasSize drops the optimized-render fast-path helper

Filament's `HasSize` carries `hasSmallSizeDefault(): bool` (`$this->size === null && $this->defaultSize === Size::Small`), read only by `Action::canRenderOptimizedLink()` and `canRenderOptimizedGrouped()`, the guards of a Blade-bypass fast path that hand-builds link and grouped-item HTML when the action carries no non-default styling.
The port has [no string fast paths](#the-view-switch-renders-through-twig-templates-not-tohtml-fast-paths), so the helper would have no reader; the rest of the trait (`size()`, `defaultSize()`, `getSize()`, `getDefaultSize()`, `hasSize()`) is Filament's, and a render pins a given size over the default.

### `redirect()` records a pending URL instead of redirecting the host

Filament's `redirect(string|Closure $url, ?bool $navigate = null)` calls the Livewire component's `redirect()`, with SPA-mode navigation read from the `FilamentView` facade.
The port's [`redirect(string|Closure $url)`](../../../packages/actions/src/Concerns/CanRedirect.php) evaluates the URL into a pending URL that `getPendingRedirectUrl()` exposes and `resetPendingRedirect()` clears, because [a redirect leaves the pipeline as a returned response](has-actions.md#a-redirect-leaves-the-pipeline-as-a-returned-response-not-through-a-framework-side-bag); `$navigate` goes with the SPA facade.
`dispatchSuccessRedirect()` and `dispatchFailureRedirect()` resolve the action's own URL first and the host's [default-URL hooks](has-actions.md#the-getdefaultaction-host-override-hooks-default-to-null-on-the-trait) second, through the nullable `getLiveComponentOrNull()` where Filament dereferences `getHasActionsLivewire()` unguarded, so a detached action dispatches nothing rather than failing.
No `instanceof` re-check is written, because the accessor already returns the contract that carries both hooks, and one would be provably always true and fail level max.
Pinned end to end through a live host: the action's own URL, else the host's, for a success and a failure.
A `halt()` after `redirect()` therefore drops the redirect: `callMountedAction()` returns on the `Halt` before it reads the pending URL, where Filament's redirect already sits in Livewire's request store and still navigates, so the response redirects there and answers no redirect here.
The unread URL stays on the action, so a later run of the same cached action object on one host object would navigate to it; a live request hydrates a fresh host, so only a host kept across two runs meets it.

### The host's default redirect yields to a `redirect()` the closure made

Filament's `redirect()` writes Livewire's redirect store, and `dispatchSuccessRedirect()` and `dispatchFailureRedirect()` then write the host's default URL over it, so the host's default beats a `redirect()` the closure made.
The port skips the host's default hook while a [pending URL](#redirect-records-a-pending-url-instead-of-redirecting-the-host) is set, because a fallback that beats an explicit call is a wrong result; the action's own `successRedirectUrl()` or `failureRedirectUrl()` still replace it.
Pinned by a host whose default success URL is `/home` and whose action's closure calls `redirect('/target')`, and by one whose default failure URL is `/oops` for an action that redirects to `/target` and then fails: both responses go to `/target`.

### The deprecated `hold()` and `withAttributes()` aliases are not ported

Filament marks `hold()` `@deprecated` in favor of `halt()`, and `withAttributes()` in favor of `extraAttributes()`.
The port ships both replacements and neither alias, as it does for [`disableLabel()`](#the-deprecated-disablelabel-alias-is-not-ported).

### An unknown icon position string throws

Filament's support [`HasIconPosition::getIconPosition()`](../../../vendor/filament/support/src/Concerns/HasIconPosition.php) falls back to `IconPosition::Before` for a string that names no position.
[`HasIconPosition::getIconPosition()`](../../../packages/support/src/Components/Concerns/HasIconPosition.php) reads the string through `IconPosition::from()`, so `iconPosition('sideways')` throws the enum's `ValueError` naming the value when the component is drawn, on an action and on every other component that composes the trait.
A blank value, `null`, `'before'`, `'after'` and an `IconPosition` case behave as in Filament.
