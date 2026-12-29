---
description: The trait that configures an action's modal, the confirmation flag that tunes its defaults, and the ActionModal template that renders it.
ports:
  - vendor/filament/actions/src/Concerns/CanOpenModal.php
  - vendor/filament/actions/src/Concerns/CanRequireConfirmation.php
  - vendor/filament/actions/resources/views/action-modal.blade.php
  - vendor/filament/actions/src/View/ActionsRenderHook.php
owns:
  - packages/actions/assets/src/styles/components/action-modal.css
  - packages/actions/src/Concerns/CanOpenModal.php
  - packages/actions/src/Concerns/CanRequireConfirmation.php
  - packages/actions/src/Twig/ActionsRenderHook.php
  - packages/actions/templates/components/ActionModal/
---
# CanOpenModal (actions)

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| Modal rendering ([`ActionModal/index.html.twig`](../../../packages/actions/templates/components/ActionModal/index.html.twig)) | [`action-modal.blade.php`](../../../vendor/filament/actions/resources/views/action-modal.blade.php) | in progress | — | [detail](#the-action-modal-template-only-renders-part-of-the-full-action-modal) · [semantics](#the-action-modal-renders-filaments-six-render-hook-positions-under-its-hosts-class) · [semantics](#the-action-modal-forwards-no-attributes-because-it-has-no-single-target) · [diverges](#the-action-modal-is-an-anonymous-twig-component-not-an-included-view) · [diverges](#a-client-side-close-unmounts-the-frame-through-a-wrapper-element) · [diverges](#the-modal-footer-renders-real-action-instances) · [diverges](#the-action-modal-renders-the-record-errors-that-name-no-field) · [diverges](../support/modal.md#returnsfocus-stays-true-where-filaments-action-modal-hardcodes-false) · [diverges](../support/modal.md#the-form-wrapper-carries-live_action-not-wiresubmit) |
| [`CanOpenModal`](../../../packages/actions/src/Concerns/CanOpenModal.php) (the members not rowed below) | [`Concerns/CanOpenModal.php`](../../../vendor/filament/actions/src/Concerns/CanOpenModal.php) | done | — | [semantics](actions-icon-alias.md#the-group-trigger-and-the-confirmation-modal-resolve-their-alias-at-render) · [diverges](#modalwidth-takes-a-string-where-filament-also-takes-an-enum) · [diverges](../support/modal.md#the-chrome-defaults-are-literal-constants-not-modalcomponent-statics) · [semantics](#the-heading-the-description-and-the-two-button-labels-are-translated-in-their-getters) · [semantics](#a-modals-content-is-markup-and-is-never-translated) · [semantics](#a-modal-reads-copies-of-the-actions-it-was-given) |
| `unsavedChangesAlert()` / `hasUnsavedChangesAlert()` | [`Concerns/CanOpenModal.php`](../../../vendor/filament/actions/src/Concerns/CanOpenModal.php) | todo | — | — |
| The `->table()` binding in [`prepareModalAction()`](../../../packages/actions/src/Concerns/CanOpenModal.php) / `prepareModalActionGroup()` | [`Concerns/CanOpenModal.php`](../../../vendor/filament/actions/src/Concerns/CanOpenModal.php) | done | — | [semantics](#a-modals-actions-take-their-parents-table) |
| `centerModal()` / `modalActions()` / `extraModalActions()` / `modalButton()` / `modalFooter()` / `modalSubheading()` / `makeExtraModalAction()` (deprecated) | [`Concerns/CanOpenModal.php`](../../../vendor/filament/actions/src/Concerns/CanOpenModal.php) | skipped | — | [diverges](#the-deprecated-modal-aliases-are-not-ported) |
| [`CanRequireConfirmation`](../../../packages/actions/src/Concerns/CanRequireConfirmation.php) | [`Concerns/CanRequireConfirmation.php`](../../../vendor/filament/actions/src/Concerns/CanRequireConfirmation.php) | done | — | [diverges](can-open-url.md#url-refuses-a-confirmation-it-can-never-show) |
| [`ActionsRenderHook`](../../../packages/actions/src/Twig/ActionsRenderHook.php), the action modal's six positions | [`View/ActionsRenderHook.php`](../../../vendor/filament/actions/src/View/ActionsRenderHook.php) | done | — | [semantics](#the-action-modal-renders-filaments-six-render-hook-positions-under-its-hosts-class) |

## Blocks

An application overrides a block from `templates/components/SylamentActions/ActionModal.html.twig` or `templates/bundles/SylamentActionsBundle/components/ActionModal/index.html.twig`, extending `@!SylamentActions/components/ActionModal/index.html.twig` and declaring no `{% props %}` of its own.
Every block fills the support `Modal`'s `content` slot, in this order, so each is captured before `<twig:SylamentSupport:Modal>`.
The render-hook pairs sit outside the blocks they bracket, so an override of a block keeps them, and `recordErrors` is set before `action_modal_schema`, so an override of it or of `action_modal_error_messages` reads it.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `action_modal_content` | [`ActionModal`](../../../packages/actions/templates/components/ActionModal/index.html.twig) | the custom content, `modalContent()` | `getModalContent()`'s markup | yes |
| `action_modal_schema` | [`ActionModal`](../../../packages/actions/templates/components/ActionModal/index.html.twig) | the schema, inside `{% if schema is not null %}` | `action_modal_error_messages` and the rendered schema | yes |
| `action_modal_error_messages` | [`ActionModal`](../../../packages/actions/templates/components/ActionModal/index.html.twig) | the record errors that name no field, inside `action_modal_schema` and `{% if recordErrors is not empty %}` | the `.sy-ac-modal-errors` list | yes; within `action_modal_schema` |
| `action_modal_content_footer` | [`ActionModal`](../../../packages/actions/templates/components/ActionModal/index.html.twig) | the custom content footer, `modalContentFooter()` | `getModalContentFooter()`'s markup | yes |

## Details

### The action-modal template only renders part of the full action modal

The template passes Filament's whole binding list to `<twig:SylamentSupport:Modal>` except `alert`.
Filament threads `alert` (`$action->isConfirmationRequired()`, `action-modal.blade.php`) through to the modal's `role="alertdialog"`; neither `CanOpenModal`'s template nor [`Modal/index.html.twig`](../../../packages/support/templates/components/Modal/index.html.twig) carries it (support's [`alert` row](../support/modal.md#the-remaining-filament-props-wait-on-their-first-consumer)).
The three slots render in Filament's order between their [render-hook positions](#the-action-modal-renders-filaments-six-render-hook-positions-under-its-hosts-class), with the schema arriving as a `schema` prop from [`Modals`](modals.md) rather than being resolved in-template.
**Next step:** the support `Modal` takes an `alert` prop, and the template passes `isConfirmationRequired()` to it.

## Semantics

### A modal reads copies of the actions it was given

`getModalFooterActions()`, `getExtraModalFooterActions()` and `getModalActions()` copy each action or group they were handed before `prepareModalAction()` binds it, as Filament's do.
The binding holds the parent's schema component and record, and the object is shared by every copy of the parent, such as the action of each repeater item, so binding it in place would move one item's modal action to another and keep the first record read.
The object passed to `registerModalActions()` is therefore not the one `getModalAction()` answers, and a fluent call on it after the modal was read changes nothing there.
A closure that a custom action class sets in its `setUp()` takes the action as a parameter for the same reason: a captured `$this` is the object that was copied, which holds no record, no arguments and no host.

### A modal's actions take their parent's table

Filament's `prepareModalAction()` and `prepareModalActionGroup()` end with `->table($this->getTable())`, and the port's do too, after the parent action, the schema container and component, the live component and the record ([`CanOpenModal.php`](../../../packages/actions/src/Concerns/CanOpenModal.php)).
So a footer action, a registered modal action and each action of a footer group belong to the table their parent belongs to, a row action's included, and to none when it has none.
Such an action is a table action wherever one differs: a host's default hooks that map a table's actions judge it ([relation-manager.md](../panels/relation-manager.md#the-default-action-hooks-ask-nothing-of-an-action-outside-the-table-that-holds-no-record-save-a-create)), on the row it inherits unless it declares a record of its own, so a delete in a row edit's modal asks `delete` on that row.
Its record class, label, record title and relationship are the table's wherever it sets none of its own, `Action::getRecordTitle()` asking the table's `getRecordTitle()` after its own title.
When its table reads through a query, its `databaseTransaction()` opens on that query's connection, and a record it writes goes through that query's manager, as a row action's do ([can-use-database-transactions.md](can-use-database-transactions.md#the-record-manager-resolver-has-no-filament-counterpart-and-the-table-wins)).
On a manage-related page, an action nested under a table action that holds no record (a header, toolbar or bulk action) takes no default record where one outside the table takes the owner, because `ManageRelatedRecords::getDefaultActionRecord()` answers `null` for a table action, as Filament's does ([manage-related-records.md](../panels/manage-related-records.md#the-owner-is-the-page-record-so-the-hooks-split-three-ways)).
`getContext()` mints its `recordKey` from its record alone, never through the table, as Filament's does ([action.md](action.md#getcontext-drops-the-record-model-gate)), so a delete that removes its row and leaves the modal open, without `cancelParentActions()`, redraws the modal's footer with no key for that row rather than failing to mint one.
Its rate limit counts per row under a row or column action, by the row bound to that action whatever record it holds, and by its name alone under any other table action ([diverges](can-be-rate-limited.md#the-key-holds-what-the-server-resolved-and-names-the-user-before-the-address)).
Its frame still resolves through its parent's `getModalAction()`, so a `table` flag or a record key the client puts on a deeper frame names nothing, and the action runs on, and is authorized for, the record its parent hands it ([has-actions.md](has-actions.md#a-root-or-schema-component-frames-record-key-is-compared-with-the-key-its-action-mints-and-binds-nothing)).
Pinned through live requests by a delete in a row edit's modal footer, on a relation manager, its frame naming another row, and on a manage-related page, refused to a user denied `delete` on the row and run for one granted it, by such a delete without `cancelParentActions()` answering the call that removes its row with the edit still open, on both, and by a rate-limited action in a row action's modal counting per row.

### The heading, the description and the two button labels are translated in their getters

`modalHeading()` and `modalDescription()` take `string|Markup|Template|TranslatableInterface|Closure|null`; `modalSubmitActionLabel()` and `modalCancelActionLabel()` take `string|TranslatableInterface|Closure|null`, with no `Markup` arm, as in Filament.
Each getter evaluates the value and translates it through the action's translator, before any presence test, so `hasCustomModalHeading()`, `hasModalDescription()` and [`shouldOpenModal()`](../../../packages/actions/src/Concerns/CanOpenModal.php) test the text the user would read.
The two label getters keep returning a `string`, since they feed another action's `label()`, which treats a string as a literal.
A message names its own domain, so the built-in texts and a developer's own translate alike.
The built-in texts are catalogue messages: with no text of its own, `getModalDescription()` answers `modal.confirmation` on a confirmation modal, `getModalSubmitActionLabel()` answers `modal.actions.confirm.label` there and `modal.actions.submit.label` otherwise, and the cancel label falls back to `modal.actions.cancel.label`.

### The action modal renders Filament's six render-hook positions under its host's class

[`ActionModal/index.html.twig`](../../../packages/actions/templates/components/ActionModal/index.html.twig) renders `actions::modal.custom-content.before` and `.after` around the custom content, `actions::modal.schema.before` and `.after` around the schema, and `actions::modal.custom-content-footer.before` and `.after` around the content footer, in Filament's order (`action-modal.blade.php`).
The schema pair renders only when the modal has a schema, as Filament's renders only inside `mountedActionHasSchema()`.
Each hook receives Filament's data, `['action' => $action]`, and the host's class as its scope, as Filament's modal view passes `static::class` from inside the host's Livewire view.
A Twig component has no `static::class`, so [`Modals`](modals.md) reads the host's class through its `@internal` `getLiveComponentClass()` and hands it to `ActionModal` as the `renderHookScopes` prop, whose default `[]` leaves a modal rendered on its own with only the app-wide and panel hooks of the global scope.
A hook registered under the host's class therefore renders in that host's action modals only.

### A modal's content is markup and is never translated

`modalContent()` and `modalContentFooter()` take a `Markup` or a [`Template`](../support/helpers.md#template-names-a-template-that-a-getter-renders-once-per-request), as Filament's take an `Htmlable` or a view, and no translator reads either.
A developer translates inside the markup with `|trans`, in the template a `Template` names or the one that built the `Markup`, and the getter renders a `Template` to the `Markup` the modal prints.

### The action modal forwards no attributes, because it has no single target

`ActionModal` prints no `attributes`, so a class passed to `<twig:SylamentActions:ActionModal>` is dropped, as `action-modal.blade.php` forwards none; the overlay, the window and the form wrapper are each an element a class could mean, and the action's `extraModalWindowAttributes()` already reaches the window.

## Divergences

### `modalWidth()` takes a string where Filament also takes an enum

Filament types `modalWidth` as `Width | string | Closure | null` (`CanOpenModal::$modalWidth` in `vendor/filament/actions/src/Concerns/CanOpenModal.php`); the port takes `string|Closure|null`.
Support's `Width` enum exists but the support `Modal` keys its width on the bare string, a back-fill [deferred there](../support/modal.md#the-default-width-is-md-not-sm).
The defaults are Filament's: `Width::Medium` on confirmation and `Width::FourExtraLarge` otherwise (`getModalWidth()`) become `'md'` and `'4xl'`, so a confirmation stays a small box and a form modal gets room for two columns.

### The deprecated modal aliases are not ported

Filament's `@deprecated` forwards on `CanOpenModal` are `centerModal()` (use `modalAlignment(Alignment::Center)`), `modalActions()` (use `modalFooterActions()`), `extraModalActions()` (use `extraModalFooterActions()`), `modalButton()` (use `modalSubmitActionLabel()`), `modalFooter()` (use `modalContentFooter()`), `modalSubheading()` (use `modalDescription()`) and `makeExtraModalAction()` (use `makeModalSubmitAction()`).
The port ships only the replacements, as it ships no deprecated surface.

### The action modal renders the record errors that name no field

Filament's modal renders its schema and nothing about the schema's errors beyond what each field renders under itself: Laravel rules are declared per field, so there is no record-level violation to show.
Here a mounted schema's `getData()` validates the mapped record as well ([record-sourced constraints](../schemas/can-be-validated.md#record-sourced-constraints-are-validated-on-the-mapped-object)), and a violation that names no field the modal declares (a class-level constraint, an application `UniqueEntity` whose `errorPath` the modal lacks, a `before()` hook that moved a key half) folds onto the mounted schema's own state path, which belongs to no input.
Without an outlet for it, that is a 422 with the modal open and nothing on screen.

So [`ActionModal/index.html.twig`](../../../packages/actions/templates/components/ActionModal/index.html.twig), inside its `schema is not null` branch and before `sy_render_component(schema)`, reads `schema.getLiveComponent.getErrorsForSchemaStatePath(schema.getStatePath)` and, when that is not empty, renders `<ul class="sy-ac-modal-errors" data-record-errors>` with one `<li>` per message, the modal twin of panels' [record-level error outlet](../panels/create-record.md).
Its one rule lives in `assets/src/styles/components/action-modal.css`, imported from actions' `styles/index.css`, and is `@apply`-identical to `.sy-pa-form-errors`.
The list is the [`action_modal_error_messages` block](#blocks) inside `action_modal_schema`, which an application replaces by name as a page replaces panels' [`page_form_errors`](../panels/form-actions.md#blocks) block.

### The action modal is an anonymous Twig component, not an included view

Filament's `action-modal.blade.php` is a plain view: `Action::renderModal()` calls `view('filament-actions::action-modal', ['action' => $this])`, and `components/modals.blade.php` renders the result.
The port's [`ActionModal/index.html.twig`](../../../packages/actions/templates/components/ActionModal/index.html.twig) is a component, invoked from [`Modals`](../../../packages/actions/templates/components/Modals/index.html.twig) as `<twig:SylamentActions:ActionModal :action="action" :id="…" />`.
Every other rendered surface a template invokes is a `<twig:>` component, and `{% props action, id, schema = null, open = true, overlaid = false, renderHookScopes = [] %}` states the contract an include's `with {}` could only imply, so a missing prop fails by name.

One thing is lost: `only`.
ux-twig-component's `{% component %}` tag accepts it, but the `<twig:>` HTML syntax has no equivalent, so the component inherits the caller's render context where an include can be strictly isolated.
It is inert here, because the template declares every prop it reads, and it is the reason to keep the props list explicit rather than leaning on inherited variables.

### A client-side close unmounts the frame through a wrapper element

Filament's modal carries `x-on:modal-closed`, which calls `$wire.unmountAction(…)` with `getParentActionsToCancelOnClose()` when the event's id is the modal's (`action-modal.blade.php`).
The port wraps the support `Modal` in a `<div>` that binds the support controller's `sy:modal-dismissed` event to `live_action('unmountAction', { cancelParentActions: action.getParentActionsToCancelOnClose })`, so a client-side close (ESC, click-away, the close button, a `close()` action) unmounts that frame server-side, canceling as far up the stack as the action asked, and the next live re-render does not resurrect a modal the user already closed.
It is a wrapper rather than a binding on the component tag because a caller `data-action` would replace the dialog's own Stimulus wiring inside `attributes.defaults()`; the event bubbles from the dialog, so the wrapper catches it.
Its id is name-scoped where the dialog's is index-scoped ([why](modals.md#a-frame-carries-two-identities-an-index-scoped-dialog-and-a-name-scoped-wrapper)).

### The modal footer renders real Action instances

Filament's `getModalSubmitAction()` / `getModalCancelAction()` build real `Action` objects that the modal view renders through the normal action-rendering pipeline, and so does Sylament: [`ActionModal/index.html.twig`](../../../packages/actions/templates/components/ActionModal/index.html.twig) passes `getVisibleModalFooterActions()` to the support `Modal`, which renders each through `sy_render_component()`, so every footer button is a `makeModalAction()`-built `Action` rendering via `Action/Button.html.twig`.
Submit reaches `live_action('callMountedAction')` through its string click handler; cancel closes the dialog client-side via `data-action="sylament--support--modal#dismiss"` from `close()`, and the [dismissal wrapper](#a-client-side-close-unmounts-the-frame-through-a-wrapper-element) turns that into the `unmountAction` round-trip (see the [click-precedence divergence](has-action.md#string-click-handlers-are-live-action-names-and-close-dismisses-client-side)).
A third shape, `makeModalSubmitAction()`, builds a footer action whose `callParent()` handler calls the **parent** action's `callMountedAction`, ranked above `close()` in the same precedence chain; it is Filament's create-another pattern, built by `CreateAction`, `AttachAction`, `AssociateAction` and forms' `Select`, as in Filament.
`getModalSubmitAction()` matches `null` alongside `'gray'`, where Filament matches `'gray'` alone, because the port's `getColor()` answers `null` for an unset color.
