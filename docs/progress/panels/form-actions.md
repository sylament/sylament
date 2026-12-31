---
description: 'The row of buttons below a page''s form: InteractsWithFormActions, the form and table template variants, and the record pages'' Save, Create and Cancel actions.'
ports:
  - vendor/filament/filament/src/Pages/Concerns/InteractsWithFormActions.php
  - vendor/filament/filament/src/Resources/Pages/CreateRecord.php
  - vendor/filament/filament/src/Resources/Pages/EditRecord.php
  - vendor/filament/filament/src/Pages/BasePage.php
owns:
  - packages/panels/src/Pages/Concerns/InteractsWithFormActions.php
  - packages/panels/templates/partials/EditRecord/
  - packages/panels/templates/partials/Page/form.html.twig
---
# Form actions (panels)

[`InteractsWithFormActions`](../../../packages/panels/src/Pages/Concerns/InteractsWithFormActions.php) is the row of buttons below a page's form: the declaration hook, the bound and memoized list, the one `Actions` component that carries it, the named `formActions` page schema the template renders it through, the submit method name both the `<form>` element and the submit action read, and the process-global alignment statics.
Beside it sit the two template variants the concern exists for, [`partials/Page/form.html.twig`](../../../packages/panels/templates/partials/Page/form.html.twig) and [`partials/Page/table.html.twig`](../../../packages/panels/templates/partials/Page/table.html.twig), and the create and edit pages' own `getFormActions()`, which declare the Save, Create and Cancel buttons the toolkit ships.

It ports [`Pages/Concerns/InteractsWithFormActions.php`](../../../vendor/filament/filament/src/Pages/Concerns/InteractsWithFormActions.php) by name only: nothing in Filament composes that trait (it carries `@phpstan-ignore trait.unused`), and every real consumer hand-rolls its own protected `getFormActions()` and helpers, so the port keeps the name and fills it with the shape those consumers share.
The alignment, sticky and inline-label statics live on Filament's `BasePage`, and here on the trait.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`getFormActions()`](../../../packages/panels/src/Pages/Concerns/InteractsWithFormActions.php) | the same, `protected` on every Filament consumer | done | — | [semantics](#a-plain-page-draws-its-form-actions-only-through-the-form-variant) |
| [`getCachedFormActions()`](../../../packages/panels/src/Pages/Concerns/InteractsWithFormActions.php) + `$cachedFormActions` | no counterpart — Filament binds at boot through `cacheTraitActions()` | done | — | [diverges](custom-pages.md#header-actions-are-bound-lazily-rather-than-at-boot) |
| [`getFormActionsContentComponent()`](../../../packages/panels/src/Pages/Concerns/InteractsWithFormActions.php) | [`CreateRecord::getFormActionsContentComponent()`](../../../vendor/filament/filament/src/Resources/Pages/CreateRecord.php) | done | — | [semantics](#the-row-is-never-rendered-standalone-it-hangs-under-a-named-page-schema) |
| [`formActions(Schema): Schema`](../../../packages/panels/src/Pages/Concerns/InteractsWithFormActions.php) | no counterpart — Filament's row is a child of `content()` | done | — | [semantics](#the-row-is-never-rendered-standalone-it-hangs-under-a-named-page-schema) |
| [`hasFullWidthFormActions()`](../../../packages/panels/src/Pages/Concerns/InteractsWithFormActions.php) | the same | done | — | — |
| [`getSubmitFormLiveComponentMethodName()`](../../../packages/panels/src/Pages/Concerns/InteractsWithFormActions.php) | `getSubmitFormLivewireMethodName()` | done | — | [renamed](../translations.md#idiom) · [semantics](#one-method-name-drives-both-the-form-element-and-the-submit-action) |
| [`$formActionsAlignment`](../../../packages/panels/src/Pages/Concerns/InteractsWithFormActions.php) + `getFormActionsAlignment()` + `formActionsAlignment()` + `alignFormActionsStart()` / `Center()` / `End()` | the same six on [`BasePage.php`](../../../vendor/filament/filament/src/Pages/BasePage.php) | done | — | [semantics](#the-alignment-statics-are-process-global-exactly-as-filaments-are) · [diverges](#a-form-actions-alignment-setter-refuses-a-page-that-does-not-declare-the-static) |
| [`partials/Page/form.html.twig`](../../../packages/panels/templates/partials/Page/form.html.twig) — the `<form>`, `page_form_errors`, `page_form_schema`, `page_form_actions`, `page_after_form` | no counterpart — v5's create and edit pages have no view; `content()` returns a `Form` wrapping an `EmbeddedSchema` and the row | done | — | [diverges](#the-form-element-stays-in-twig-because-the-schemas-form-component-is-unported) |
| [`partials/Page/table.html.twig`](../../../packages/panels/templates/partials/Page/table.html.twig) — the tabs strip and `sy_render_table()` | same — `ListRecords::content()` returns an `EmbeddedTable` | done | — | [semantics](#the-table-variant-presumes-two-things-of-its-page-and-guards-neither) |
| [`partials/EditRecord/index.html.twig`](../../../packages/panels/templates/partials/EditRecord/index.html.twig) — the child of the form variant | same | done | — | [has-relation-managers.md](has-relation-managers.md#content-ships-in-a-narrow-shape) |
| [`CreateRecord::getFormActions()`](../../../packages/panels/src/Resources/Pages/CreateRecord.php) + `getCreateFormAction()` | the same two | done | — | [create-record.md](create-record.md#the-pages-texts-are-read-from-the-sylament-panels-catalogue-under-filaments-key-paths) |
| [`EditRecord::getFormActions()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) + `getSaveFormAction()` | the same two | done | — | [semantics](#one-method-name-drives-both-the-form-element-and-the-submit-action) · [diverges](edit-record.md#the-save-action-reads-save-where-filaments-catalogue-says-save-changes) |
| `getCancelFormAction()` on both record pages | the same, over `alpineClickHandler()` | done | — | [diverges](#the-cancel-action-links-to-the-index-where-filament-goes-back-in-history) · [create-record.md](create-record.md#the-pages-texts-are-read-from-the-sylament-panels-catalogue-under-filaments-key-paths) |
| `inlineLabels()` / `hasInlineLabels()` | the pair on [`BasePage.php`](../../../vendor/filament/filament/src/Pages/BasePage.php) | skipped | — | [diverges](#inlinelabels-is-not-ported-because-nothing-reads-it) |
| `hasFormWrapper()` | the same | skipped | — | [diverges](#hasformwrapper-is-not-ported-because-the-form-element-is-the-variants) |
| `alignFormActionsLeft()` / `alignFormActionsRight()` | the two `@deprecated` aliases on [`BasePage.php`](../../../vendor/filament/filament/src/Pages/BasePage.php) | skipped | — | [deprecated for `alignFormActionsStart()` / `alignFormActionsEnd()`](../renames.md#renames) |
| `Actions::sticky()` on the row (`areFormActionsSticky()`, `stickyFormActions()`) | the pair on [`BasePage.php`](../../../vendor/filament/filament/src/Pages/BasePage.php) | blocked | the Stimulus sticky controller | [schemas/actions.md](../schemas/actions.md#sticky-mode-is-not-ported) |
| `keyBindings(['mod+s'])` on the submit action | `getCreateFormAction()` / `getSaveFormAction()` | blocked | `HasKeyBindings` | [actions README](../actions/README.md) |
| `previousUrl` and the history-back cancel | `public ?string $previousUrl` | skipped | — | [diverges](manage-related-records.md#previousurl-is-not-ported-anywhere-in-the-port) |
| _rest not audited yet_ | — | — | — | — |

## Blocks

[`partials/Page/form.html.twig`](../../../packages/panels/templates/partials/Page/form.html.twig) fills the chrome's `page_content` ([custom-pages.md](custom-pages.md)) and declares four blocks inside it.
[`partials/EditRecord/index.html.twig`](../../../packages/panels/templates/partials/EditRecord/index.html.twig) declares none of its own and fills `page_after_form` with the relation managers.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `page_form_errors` | [`partials/Page/form.html.twig`](../../../packages/panels/templates/partials/Page/form.html.twig) | the record-level error list | `<ul class="sy-pa-form-errors">` inside `{% if formErrors is not empty %}` | no |
| `page_form_schema` | [`partials/Page/form.html.twig`](../../../packages/panels/templates/partials/Page/form.html.twig) | the form's schema | `sy_render_schema('form')` inside `<form class="sy-pa-form">` | no |
| `page_form_actions` | [`partials/Page/form.html.twig`](../../../packages/panels/templates/partials/Page/form.html.twig) | the button row | `sy_render_schema('formActions')` inside `{% if formActions is not empty %}` | no |
| `page_after_form` | [`partials/Page/form.html.twig`](../../../packages/panels/templates/partials/Page/form.html.twig) | the markup below the form, outside `<form>` | nothing: an empty block after `</form>` | no |

## Semantics

### The row is never rendered standalone; it hangs under a named page schema

`getFormActionsContentComponent()` returns `Actions::make($this->getCachedFormActions())->alignment(…)->fullWidth(…)->key('form-actions')`, and `formActions(Schema $schema): Schema` wraps that one component in a schema.
The template renders `{{ sy_render_schema('formActions') }}` — never the component on its own.
Three separate mechanics force that shape:

- **A keyed component needs a container.**
  The `Actions` partial reads `component.getId` on its first line, `getKey()` walks `getContainer()`, and `BelongsToContainer::$container` is a typed property no constructor fills, so a container-less `Actions` fatals on render.
- **A mounted row action resolves back through the schema's name.**
  The trigger's context reads `schemaComponent: formActions.form-actions`, which `HasActions::resolveSchemaComponentAction()` splits into the schema `formActions` and the nested key `form-actions`.
  A standalone `Actions` keyed `form-actions` would stamp `schemaComponent: form-actions`, name a schema that does not exist, and mount nothing — silently.
- **`formActions` is resolved by bare name, and never listed in `schemas()` or hydrated** — unlike [`content`](custom-pages.md#content-is-always-hydrated-though-schemas-does-not-list-it), so the row costs a live request nothing when a page declares none.

Binding is separate from all three and comes first: `getCachedFormActions()` stamps `liveComponent($this)` and registers each action through `cacheAction()` before the component is built, and that explicit binding survives the `schemaContainer` stamp the child schema applies.
An `Actions::make([...])` built inside a template would bind to nothing at all, which is why the component is minted in PHP.

The two paths are used by different callers and both are needed.
The schema path above is what a **browser** mount travels; the form-list arm of [`Page::getAction()`](page.md#the-actions-host-sits-on-the-base-because-a-trait-outranks-an-inherited-method) serves `getAction()` callers by name, running the two walks once when the trait's own lookup misses.

### One method name drives both the `<form>` element and the submit action

`getSubmitFormLiveComponentMethodName()` returns `'save'` on the trait and `'create'` on `CreateRecord`.
The form variant binds `live_action(this.getSubmitFormLiveComponentMethodName ~ ':prevent', event: 'submit')`, and each page's submit action reads the **same** getter — `Action::make('save')->submit($this->getSubmitFormLiveComponentMethodName())` on `EditRecord`, and the create page's equivalent — rather than repeating the literal.
So a page overriding the getter moves both ends together; overriding one end alone is what would give it a button that posts to a method the form does not name.

`Action::submit()` renders `type="submit"` with the click handler suppressed, and needs no `formId` because the button sits inside the `<form>`.
That keeps Enter-to-submit and native constraint validation working, which a `->action('save')` button would not, and is why the submit arm rather than the action arm is the default the record pages ship.

`live_action()` is emitted as its own expression on a `<form>` that carries only its class: it returns a `StimulusAttributes`, which prints as the `data-action` attributes, and the element has no other source for `sy_attrs()` to merge it with.

### A plain page draws its form actions only through the form variant

`Page` composes the trait so the alignment statics and the form variant share one host, but only `partials/Page/form.html.twig` renders the `formActions` schema, so a plain page's `getFormActions()` draws nothing until the page points `$template` at that variant; Filament's `Page` has no such hook, and its record pages place the row themselves.

### The table variant presumes two things of its page and guards neither

`partials/Page/table.html.twig` fills `page_content` with `this.getCachedTabs`, the tabs schema, `sy_render_table()` and the table render hooks it picks through `this.managesRelatedRecords`, so the page pointing `$template` at it must be a [`HasTabs`](has-tabs.md) host and a `Tables\Contracts\InteractsWithTable`.
`HasTabs` declares `managesRelatedRecords()` answering `false`, so every tabs host renders the list page's pair of table positions unless it overrides the getter, as [`ManageRelatedRecords`](manage-related-records.md) does ([why the getter exists](list-records.md#the-table-variant-renders-its-pages-table-positions-around-the-table)).
Both shipped pages that use it ([`ListRecords`](list-records.md) and [`ManageRelatedRecords`](manage-related-records.md)) are both.
A page that is no `InteractsWithTable` fails at render whatever the configuration, because `sy_render_table()` throws on such a `this`.
The two `HasTabs` getters fail at render only with Twig's `strict_variables` on, Symfony's default in debug; with it off, a page that is no tabs host renders no tabs strip and the list page's pair of table positions.
The presumptions are stated here rather than guarded in the template: a Twig-side `instanceof` check would only turn the loud failures into a silent page.

### The alignment statics are process-global, exactly as Filament's are

`public static string|Alignment $formActionsAlignment = Alignment::Start` and its four setters are statics declared once, through the trait, on `Pages\Page`, so `Page::alignFormActionsEnd()` moves every page that does not redeclare the static, for the rest of the process.
That is Filament's own shape, where the static sits on `BasePage`, and is kept; the cost is that a test setting one must reset it.
The setters accept only a class that declares the static, as [the divergence](#a-form-actions-alignment-setter-refuses-a-page-that-does-not-declare-the-static) says.
Call it once per kernel boot, from a [`ConfiguresDefaults`](../../../packages/support/src/Contracts/ConfiguresDefaults.php) service or a bundle's `boot()`, never from the request path, because a worker keeps the value for every later request ([where a default lives](../../internals/php.md#where-a-default-lives)).

## Divergences

### A form-actions alignment setter refuses a page that does not declare the static

`formActionsAlignment()`, `alignFormActionsStart()`, `alignFormActionsCenter()` and `alignFormActionsEnd()` each call [`assertDeclaresStatic()`](../../../packages/panels/src/Concerns/RefusesUndeclaredStatics.php) first, as [the navigation setters](page.md#a-navigation-setter-refuses-a-page-that-does-not-declare-its-static) do.
Filament's, called on a page that does not redeclare `$formActionsAlignment`, write the static on `BasePage` and move every page sharing it; here the call throws a `LogicException` naming the setter, the page and the declaration to add, which reflection reads from the static (`public static` with its union type, not the navigation statics' `protected static`).
`Page::alignFormActionsCenter()`, the call on the declaring base and the documented app-wide default, still works, and so does a setter on a page that declares its own `$formActionsAlignment`, which then changes that page alone.

### The form element stays in Twig, because the schemas `Form` component is unported

Filament v5 gives its create and edit pages no view at all: `content()` returns a schema holding a [`Form`](../../../vendor/filament/schemas/src/Components/Form.php) component wrapping an `EmbeddedSchema` and the form `Actions`, and the `<form>` element is that component's own markup, with `livewireSubmitHandler()` naming the action.
`Form` is [todo in schemas](../schemas/README.md), so the `<form>` here is written in Twig, in one variant the record pages share.

The variant is a strict subset rather than a different design: the regions a `Form` component would expose (the error list, the schema, the button row and what follows the form) are [named blocks](#blocks), so a page customizing one keeps that override when the component lands and the template's inner half is replaced.
The record-level error outlet in `page_form_errors` is required rather than decorative — a class-level violation that names no field folds onto the schema's own state path, which belongs to no input, so without it a refused submit appears to do nothing.

### The cancel action links to the index where Filament goes back in history

Filament's `getCancelFormAction()` is `alpineClickHandler('document.referrer ? window.history.back() : (window.location.href = …)')` — a client-side arm that returns the user to wherever they came from.
The port has no seam for an inline JS click handler on an action, so both record pages hand the cancel action a plain `url($this->getResourceInstance()->getIndexUrl([...$this->parentRecords]))` instead: an ordinary `<a>` to the resource's index URL, parent keys threaded, so a nested page lands where [`getIndexUrl()`'s parent arms](nested-resources.md#the-parent-arms-carry-no-relation-parameter) point: a page of its parent when the parent registers one, else the resource's own index under its parent.
Filament's `previousUrl` prop, the other half of the same idea, [is not ported anywhere](manage-related-records.md#previousurl-is-not-ported-anywhere-in-the-port).

The visible consequence is narrow: canceling from a create page reached through a modal or a deep link goes to the listing rather than back one step.
It is also what makes the button a link rather than a button, so middle-click and open-in-new-tab work where Filament's do not.

**The default cancel URL fails fast on a resource that registers no index page.**
`Resource::getIndexUrl()` mints the `index` route, and a resource without one raises a `LogicException` naming the resource and pointing at `getIndexUrl()` the moment the form row is built — before any route is consulted.
Filament fails identically — its `CanGenerateUrls::getUrl(null)` fails on the same missing route, there as a `RouteNotFoundException` — so this is parity rather than a new constraint, but it is the one shape a custom record page hits: a page whose resource has no listing overrides `getFormActions()` to return the submit action alone.

### `inlineLabels()` is not ported, because nothing reads it

Filament's `BasePage` carries `inlineLabels(bool)` / `hasInlineLabels()`, a page-level default its record pages hand to `Schema::inlineLabel()`.
No page here hands a default to its schemas, so a setter on the page would write a flag nothing consults; an application calls [`Schema::inlineLabel()`](../schemas/has-inline-label.md) in the resource's `form()`.

### `hasFormWrapper()` is not ported, because the form element is the variant's

Filament's flag lets a page render its form schema **without** the surrounding `<form>`, for a page whose submit lives elsewhere.
Here the `<form>` is the template variant's, not the schema's: a page that wants no form element points `$template` at the base chrome instead of the form variant and renders its schema from its own `page_content` block.
That is the same capability reached through a seam the port has, so a second flag would be a second way to say it.
