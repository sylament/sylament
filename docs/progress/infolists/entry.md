---
description: The base class every infolist entry extends, with the wrapper that draws its label, slots and content and the entry concerns it composes.
ports:
  - vendor/filament/infolists/src/Components/Entry.php
  - vendor/filament/infolists/src/Components/Concerns/HasExtraEntryWrapperAttributes.php
  - vendor/filament/infolists/src/Components/Concerns/HasHelperText.php
  - vendor/filament/infolists/resources/css/components/entry.css
  - vendor/filament/infolists/resources/views/components/entry-wrapper.blade.php
owns:
  - packages/infolists/assets/src/styles/components/entry.css
  - packages/infolists/src/Components/Concerns/HasExtraEntryWrapperAttributes.php
  - packages/infolists/src/Components/Concerns/HasHelperText.php
  - packages/infolists/src/Components/Entry.php
  - packages/infolists/templates/components/EntryWrapper/
---
# Entry (infolists)

[`Sylament\Infolists\Components\Entry`](../../../packages/infolists/src/Components/Entry.php) is the base every entry extends, on top of the schemas [`Component`](../schemas/component.md), as Filament's is: an infolist is a `Schema`, and an entry stands in any schema, a form's included.
It shows what its schema was given at the entry's own path, which is the schema's [constant state](../schemas/component.md#a-component-reads-its-constant-state-anew-each-time-and-its-items-carry-their-records), and holds none of the host's.
It adds the name with its state path, the humanized label, the state setters, and the wrapper, and composes the shared concerns its Surface rows list.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make()` / `getDefaultName()`](../../../packages/infolists/src/Components/Entry.php) | [`Entry::make()`](../../../vendor/filament/infolists/src/Components/Entry.php) | done | — | [diverges](../forms/field.md#the-name-moves-from-the-constructor-to-a-setter) |
| [`getLabel()`](../../../packages/infolists/src/Components/Entry.php) humanization | [`Entry::getLabel()`](../../../vendor/filament/infolists/src/Components/Entry.php) | done | — | [translations.md](../translations.md#symfonys-kebab-and-title-differ-from-laravels-on-acronyms-a-leading-separator-and-hyphens) |
| [`state()` / `getStateUsing()` / `getState()`](../../../packages/infolists/src/Components/Entry.php) | [`Entry::state()` …](../../../vendor/filament/infolists/src/Components/Entry.php) | done | — | [semantics](#a-render-draws-one-read-of-the-state) · [semantics](#a-closure-over-state-that-is-asked-outside-the-render-reads-the-state-again) · [semantics](#set-at-an-entrys-path-gives-it-a-state-for-that-response) |
| [`isStateBound()` / `isDehydrated()` / `callAfterStateHydrated()`](../../../packages/infolists/src/Components/Entry.php) | [`Entry::isDehydrated()`](../../../vendor/filament/infolists/src/Components/Entry.php), [`HasState::hydrateState()`](../../../vendor/filament/schemas/src/Concerns/HasState.php) | done | — | [semantics](#an-entry-holds-nothing-of-a-form-and-neither-does-a-field-in-its-slots) · [component.md](../schemas/component.md#a-component-that-only-displays-is-not-state-bound) |
| [`EntryWrapper`](../../../packages/infolists/templates/components/EntryWrapper/index.html.twig), with the `contentPrefix` / `contentSuffix` slots | [`Entry::wrapEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/Entry.php) | done | — | [semantics](#the-label-column-is-drawn-only-when-it-holds-something) · [semantics](#the-wrapper-takes-what-stands-beside-its-link-or-button-apart) · [has-entry-wrapper.md](../schemas/has-entry-wrapper.md) |
| `url()` and `action()` on the content | [`Entry::wrapEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/Entry.php) | done | — | [diverges](#the-content-is-a-button-only-for-an-action-a-click-can-run) · [diverges](../schemas/can-open-url.md#a-column-url-is-sanitized-where-filament-only-warns) |
| [`HasSlotSchemas`](../../../packages/schemas/src/Components/Concerns/HasSlotSchemas.php) (schemas): the eight label and content slots | [`Entry::aboveLabel()` …](../../../vendor/filament/infolists/src/Components/Entry.php) | done | — | [has-slot-schemas.md](../schemas/has-slot-schemas.md) |
| [`HasHint`](../../../packages/schemas/src/Components/Concerns/HasHint.php) (schemas) | [`HasHint`](../../../vendor/filament/infolists/src/Components/Concerns/HasHint.php) | done | — | [has-hint.md](../schemas/has-hint.md) |
| [`HasHelperText`](../../../packages/infolists/src/Components/Concerns/HasHelperText.php) | [`HasHelperText`](../../../vendor/filament/infolists/src/Components/Concerns/HasHelperText.php) | done | — | [diverges](../forms/field.md#hint-and-helper-text-are-judged-by-their-translated-text) |
| [`HasExtraEntryWrapperAttributes`](../../../packages/infolists/src/Components/Concerns/HasExtraEntryWrapperAttributes.php) | [`HasExtraEntryWrapperAttributes`](../../../vendor/filament/infolists/src/Components/Concerns/HasExtraEntryWrapperAttributes.php) | done | — | — |
| `getExtraEntryWrapperAttributesBag()`, deprecated for `getExtraEntryWrapperAttributeBag()` | [`HasExtraEntryWrapperAttributes`](../../../vendor/filament/infolists/src/Components/Concerns/HasExtraEntryWrapperAttributes.php) | skipped | — | [renames.md](../renames.md#a-deprecated-filament-member-is-not-ported) |
| `inlineLabel()` on an entry, a layout or a schema | [`Entry::wrapEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/Entry.php) | done | — | [has-inline-label.md](../schemas/has-inline-label.md) |
| [`HasStateTooltip`](../../../packages/support/src/Components/Concerns/HasStateTooltip.php) (support) | [`HasTooltip`](../../../vendor/filament/infolists/src/Components/Concerns/HasTooltip.php) | done | — | [semantics](#the-wrapper-draws-neither-tooltip-placeholder-nor-extra-attributes) · [state-decorations.md](../support/state-decorations.md) |
| [`HasRelatedRecord`](../../../packages/support/src/Components/Concerns/HasRelatedRecord.php), [`HasAlignment`](../../../packages/support/src/Components/Concerns/HasAlignment.php) and [`HasPlaceholder`](../../../packages/support/src/Components/Concerns/HasPlaceholder.php) (support) | [`Entry`](../../../vendor/filament/infolists/src/Components/Entry.php) | done | — | [has-related-record.md](../support/has-related-record.md) · [semantics](#the-wrapper-draws-neither-tooltip-placeholder-nor-extra-attributes) |
| [`setManagerRegistry()`](../../../packages/infolists/src/Components/Entry.php) | — | done | — | [diverges](../actions/delete-action.md#the-manager-registry-is-an-optional-required-injection) |
| `$viewIdentifier = 'entry'` | [`Entry`](../../../vendor/filament/infolists/src/Components/Entry.php) | skipped | — | [diverges](../support/view-component.md#the-instance-is-always-exposed-as-component) |
| `lazyLoadedState()` with its groups, `loadState()` and the placeholder | [`Support\Concerns\CanLazyLoadState`](../../../vendor/filament/support/src/Concerns/CanLazyLoadState.php) | todo | — | [column.md](../tables/column.md#lazy-loaded-column-state-is-not-ported) |
| [`entry.css`](../../../packages/infolists/assets/src/styles/components/entry.css) | [`components/entry.css`](../../../vendor/filament/infolists/resources/css/components/entry.css) | done | — | [diverges](#an-inline-label-lays-out-its-own-content-column-alone) |

## Blocks

An application overrides a block in `templates/components/SylamentInfolists/EntryWrapper.html.twig`, which extends `@!SylamentInfolists/components/EntryWrapper/index.html.twig` and declares no `{% props %}`.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `entry_wrapper_label` | [`EntryWrapper`](../../../packages/infolists/templates/components/EntryWrapper/index.html.twig) | the visible label (`label()`) with the label schemas (`aboveLabel()`, `belowLabel()`, `beforeLabel()`, `afterLabel()`) and the hint, the column empty when an inline label has nothing to show | `<div class="sy-in-entry-label-col">`, inside its `{% if %}`; the screen-reader-only label of a hidden label stays outside | no |
| `entry_wrapper_content` | [`EntryWrapper`](../../../packages/infolists/templates/components/EntryWrapper/index.html.twig) | what the entry shows, as the link, the button or the plain element its `url()` and `action()` ask for, with the content schemas (`aboveContent()`, `belowContent()`, `beforeContent()`, `afterContent()`), the `contentPrefix` and `contentSuffix` slots and the helper text | `<div class="sy-in-entry-content-col">` | no |

## Semantics

### A render draws one read of the state

[`Entry::render()`](../../../packages/infolists/src/Components/Entry.php) keeps the first read of the state and its related records until it returns, and everything the render asks answers from it: the template, the label, hint and url closures over `$state`, and [each value's `$relatedRecord`](../support/has-related-record.md).
Two reads could differ, because a getter may build its collection or its objects on every call, and a value would then stand beside the record of another; a getter that queries would also run its statement once per closure.
Filament keeps the related records of the last read on the component instead, and reads the state again for each closure that asks.

Nothing is kept past the render, an exception included, so an entry whose record an action changed shows the change in the response of the action, and one entry drawn twice shows what each draw found.
A clone taken during a render starts with nothing kept.
`state()` drops what was kept as well, `$set()` at the entry's path included, so a closure that gives the entry a state during its render changes what the render asks for after it; the content is drawn before the label and the slots, so a hint's closure comes too late for it.

So on a live page an entry over a getter that queries runs its statement once per page load and once per live request, whatever its template, `label()`, `tooltip()`, `url()` and attributes ask of it, as long as no closure of it [is asked outside the render](#a-closure-over-state-that-is-asked-outside-the-render-reads-the-state-again).

### A closure over `$state` that is asked outside the render reads the state again

Each of these reads for itself, every time it is asked, as every closure over `$state` does in Filament:

- `visible()` and `hidden()`, which the schema around the entry asks twice as it renders, to learn whether to draw it;
- `columnSpan()`, `columnStart()`, `columnOrder()` and `gridContainer()`, by which that schema places it, and `grow()` in a [`Flex`](../schemas/flex.md), once each;
- `$get()` of another component at the entry's path, once per call;
- on a live page, a closure that answers what a slot holds: `hint()`, `helperText()`, a closure among `hintActions()`, and one given to `aboveLabel()`, `belowContent()` or any other of the eight slots.

A slot is built by whoever walks the components of a schema, and a live host walks them [before and after the render](../schemas/has-schemas.md#livewires-updatingupdated-state-hooks-become-a-predehydrateposthydrate-snapshot-and-diff) to find the fields whose state it keeps.
Each such closure therefore reads five more times on a page load and three more on a live request, and more often where a form around it is filled or saved.
The walk is the cause and not the entry: a closure given to a [`Section`](../schemas/section.md)'s `afterHeader()`, `footer()` or slots runs as often.
`hintIcon()`, `hintIconTooltip()`, `hintColor()` and the closures of a hint action are asked as the hint is drawn, so they add no read, and neither does a component given to a slot outright whose own closures read the entry's state.

### An entry holds nothing of a form, and neither does a field in its slots

An entry in a form is neither filled, sent to the browser nor saved, so a field of the same name keeps what is typed and the entry beside it shows what is stored.
`isDehydrated()` answers `false` as Filament's does, which covers what is inside the entry too: a field in one of its slots (`belowContent(TextInput::make('note'))`) lies beneath the entry's path, is shown and filled, and its value is dropped from the saved state, so it never writes over the value the entry shows.
The field is still validated, as in Filament, so an empty `required()` one stops the save of the form although nothing of it would be saved; `validatedWhenNotDehydrated(false)` on the entry leaves out what is in its slots, and on the field it changes nothing, because the field itself counts as dehydrated.

`callAfterStateHydrated()` runs no hook, because Filament's fill skips an entry.
The component's own `formatStateUsing()` is such a hook, and it writes through `state()`, which on an entry sets what is shown: run at the fill it would change the page until the next request, which fills nothing.

### `$set()` at an entry's path gives it a state for that response

[`Set`](../schemas/set.md) writes through the `state()` of the component at a path, and an entry's `state()` sets what it shows.
So `$set('total', 12)` where an entry `total` stands and no field does shows 12 in that response, writes nothing to the host, and the next request shows the record's value again, as in Filament.
A field at the path, or beneath it, takes the value instead.

### The label column is drawn only when it holds something

`EntryWrapper` ports the PHP `wrapEmbeddedHtml()`, which Filament renders unless the wrapper view was replaced; the Blade view beside it always prints the column.
The column is there for a visible label, for one of the four label slots that shows something, a hint among them, and for an inline label, whose column keeps the entry in line with its neighbors.
The four slots are drawn before the column is decided, as in Filament, because a slot whose components are all hidden draws nothing.
So `hiddenLabel()` without a hint, or beside a hint action the user may not run, leaves the label to a screen reader alone and no gap above the content.
The label is `role="term"` and the element around the content `role="definition"`, as in Filament.

### The wrapper takes what stands beside its link or button apart

The content element is a link or a button for an entry with a `url()` or an `action()`, so an entry's template hands a control of its own to the `contentPrefix` or `contentSuffix` slot rather than to `content`.
Each filled slot is drawn in a `sy-in-entry-affix` element on its side of the content element.
[`TextEntry`](text-entry.md#affix-actions-stand-beside-the-entrys-link-or-button) draws its affix actions there.

### The wrapper draws neither tooltip, placeholder nor extra attributes

The three belong to what an entry shows, so its own template applies them, per value where it draws several, as a column's partial does.
`extraEntryWrapperAttributes()` is the call that reaches the wrapper's root.

## Divergences

### The content is a button only for an action a click can run

Filament's wrapper turns the content into a `<button>` for any `action()`, a hidden or disabled one included, and into a link only for the entry's own `url()`.
Here a hidden, unauthorized or disabled action leaves the plain element, because a control that does nothing misleads whoever reaches it.

An action with a `url()` of its own has no click handler in Filament, so its entry is a button that does nothing.
Here the content is the link the action's own trigger would be, in a new tab where the action says so, its address [checked as any action's is](../actions/can-open-url.md#an-actions-url-is-sanitized-where-filament-only-warns).
An action that asks for a confirmation such a link can never show [is refused](../actions/can-open-url.md#url-refuses-a-confirmation-it-can-never-show), as its trigger refuses it.

It takes no `data-loading`, as the actions' own triggers take none, where Filament disables it while a request runs: a browser drops the focus of a button that becomes disabled, so a modal could not hand it back, and any request of the host took it away.
A second click before the first is answered therefore mounts the action again, as on any trigger.

The button carries the click of [the action's triggers](../actions/has-action.md), arm for arm: a method of the host, a browser event, a call of the parent action, a close, a submit, else the mount, whose parameters all of them read from `Action::getMountParameters()`.

The entry's `url()` wins over its action, as in Filament, and a blank or refused one leaves the action.
Where the `url()` answers per value, the template draws the links inside the content, so the wrapper is no button around them, as a table's cell is none.

On a page without a live host the button is drawn and a click on it does nothing, as any action's there.

### An inline label lays out its own content column alone

Filament gives every `.fi-in-entry-content-col` below an entry with an inline label two of the three columns.
[`entry.css`](../../../packages/infolists/assets/src/styles/components/entry.css) selects the column that is the entry's own child, as [`field.css` does](../forms/styles.md#the-inline-label-arms-select-the-wrappers-own-columns), so an entry shown inside another keeps the layout it asks for.
Each part is styled by its own class rather than below the root's, [as a field's are](../forms/styles.md#field-css-is-flat-where-filament-nests).
