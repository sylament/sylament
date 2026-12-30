---
description: The repeatable entry, a schema of entries drawn once per item of a list, as cards in a grid or as the rows of a table.
ports:
  - vendor/filament/infolists/src/Components/RepeatableEntry.php
  - vendor/filament/infolists/src/Components/RepeatableEntry/TableColumn.php
  - vendor/filament/infolists/resources/css/components/repeatable.css
owns:
  - packages/infolists/assets/src/styles/components/repeatable-entry.css
  - packages/infolists/src/Components/RepeatableEntry.php
  - packages/infolists/src/Components/RepeatableEntry/TableColumn.php
  - packages/infolists/templates/partials/RepeatableEntry/
---
# RepeatableEntry (infolists)

[`Sylament\Infolists\Components\RepeatableEntry`](../../../packages/infolists/src/Components/RepeatableEntry.php) is an [`Entry`](entry.md) over a list: `components([...])` is the schema of one item, and each item is drawn by a clone of it.
An item is a record, any other object or an array, and the entries inside read their values off it.
It is the read-only sibling of the forms [`Repeater`](../forms/repeater.md), and shares the way it [keys an item by its record](../schemas/record-key.md#surface).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`$template`](../../../packages/infolists/src/Components/RepeatableEntry.php) + [the partial it names](../../../packages/infolists/templates/partials/RepeatableEntry/index.html.twig) | [`RepeatableEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/RepeatableEntry.php) | done | — | [semantics](#an-item-carries-the-id-it-is-morphed-by) |
| [`getItems()` / `getDefaultChildSchemas()`](../../../packages/infolists/src/Components/RepeatableEntry.php): one schema per item | [`RepeatableEntry::getDefaultChildSchemas()`, `normalizeItemsState()`](../../../vendor/filament/infolists/src/Components/RepeatableEntry.php) | done | — | [semantics](#an-item-that-holds-no-values-shows-none) · [diverges](#any-object-is-the-record-of-its-item) |
| The key of an item | [`RepeatableEntry::getDefaultChildSchemas()`, `generateSafeItemStatePath()`](../../../vendor/filament/infolists/src/Components/RepeatableEntry.php) | done | — | [diverges](#an-item-is-keyed-by-its-record-and-not-by-its-place) |
| [`areCachedDefaultChildSchemasFresh()`](../../../packages/infolists/src/Components/RepeatableEntry.php) | [`RepeatableEntry::areCachedDefaultChildSchemasFresh()`](../../../vendor/filament/infolists/src/Components/RepeatableEntry.php) | done | — | [semantics](#what-an-action-changed-shows-in-the-response-of-the-action) |
| An item in the state walks of a form and a live page | — | done | — | [semantics](#its-list-is-read-to-draw-it-and-to-find-an-action-in-it) · [component.md](../schemas/component.md#a-walk-over-live-state-passes-by-the-items-a-component-only-shows) |
| [`table()` / `getTableColumns()` / `isTable()`](../../../packages/infolists/src/Components/RepeatableEntry.php) | [`RepeatableEntry::table()`, `toTableEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/RepeatableEntry.php) | done | — | [semantics](#a-table-pairs-an-items-components-with-its-columns-by-position) |
| [`TableColumn`](../../../packages/infolists/src/Components/RepeatableEntry/TableColumn.php): `make()`, `hiddenHeaderLabel()`, `wrapHeader()`, `alignment()`, `width()` | [`RepeatableEntry/TableColumn.php`](../../../vendor/filament/infolists/src/Components/RepeatableEntry/TableColumn.php) | done | — | [diverges](../forms/field.md#the-name-moves-from-the-constructor-to-a-setter) |
| `contained()`, `grid()` | [`Support\Concerns\CanBeContained`](../../../vendor/filament/support/src/Concerns/CanBeContained.php), [`HasContainerGridLayout`](../../../vendor/filament/schemas/src/Components/Concerns/HasContainerGridLayout.php) | done | — | [can-be-contained.md](../support/can-be-contained.md) · [repeater.md](../forms/repeater.md#the-items-grid-is-supports-sy_grid) |
| `placeholder()` and `emptyTooltip()` over an empty list | [`RepeatableEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/RepeatableEntry.php) | done | — | [column.md](../tables/column.md#a-tooltip-renders-as-a-native-title-and-markup-is-flattened-to-text) |
| `url()` and `action()` on the entry itself | [`Entry::wrapEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/Entry.php) | skipped | — | [diverges](#url-and-action-on-the-entry-itself-are-refused) |
| A field in an item | — | skipped | — | [diverges](#a-field-in-an-item-is-refused) |
| `maxItemsForProcessing()` | [`CanLimitItemsForProcessing`](../../../vendor/filament/schemas/src/Components/Concerns/CanLimitItemsForProcessing.php) | done | — | [can-limit-items-for-processing.md](../schemas/can-limit-items-for-processing.md) · [diverges](#a-client-written-list-is-also-counted-by-the-walks-over-live-state) · [diverges](#a-stored-list-over-the-processing-limit-can-answer-500) |
| `getItemState()`, deprecated for `getItemStateWithExistence()` | [`RepeatableEntry`](../../../vendor/filament/infolists/src/Components/RepeatableEntry.php) | skipped | — | [renames.md](../renames.md#a-deprecated-filament-member-is-not-ported) |
| `isCachedDefaultChildSchemaFresh()` / `getItemStateWithExistence()`, the freshness of one item | [`RepeatableEntry`](../../../vendor/filament/infolists/src/Components/RepeatableEntry.php) | skipped | — | [diverges](../schemas/component.md#only-the-default-child-schema-cache-is-ported) |
| `lazyLoadedState()`, `prepareChildSchemasForLookup()` | [`RepeatableEntry`](../../../vendor/filament/infolists/src/Components/RepeatableEntry.php) | todo | — | [column.md](../tables/column.md#lazy-loaded-column-state-is-not-ported) |
| [`repeatable-entry.css`](../../../packages/infolists/assets/src/styles/components/repeatable-entry.css) | [`components/repeatable.css`](../../../vendor/filament/infolists/resources/css/components/repeatable.css) | done | — | — |

## Blocks

Each block wraps its region inside the region's condition.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `repeatable_entry_placeholder` | [`partials/RepeatableEntry/index.html.twig`](../../../packages/infolists/templates/partials/RepeatableEntry/index.html.twig) | The placeholder, while the list is empty and a placeholder is set | `<p class="sy-in-placeholder">` | yes; the wrapper's content |
| `repeatable_entry_item` | [`partials/RepeatableEntry/index.html.twig`](../../../packages/infolists/templates/partials/RepeatableEntry/index.html.twig) | One item of a list, in the items loop | `<li class="sy-in-repeatable-item">` | yes; the wrapper's content |
| `repeatable_entry_table_header` | [`partials/RepeatableEntry/index.html.twig`](../../../packages/infolists/templates/partials/RepeatableEntry/index.html.twig) | The column headers (`table()`) | `<thead>` | yes; the wrapper's content |
| `repeatable_entry_table_row` | [`partials/RepeatableEntry/index.html.twig`](../../../packages/infolists/templates/partials/RepeatableEntry/index.html.twig) | One item of a table with its cells, in the items loop | `<tr>` | yes; the wrapper's content |

## Semantics

### An item that holds no values shows none

The state is read as Filament's `normalizeItemsState()` reads it: a `Traversable` as its array and any other object as its public properties.
An item that is a string or null has no value for an entry to read, so each entry of it is blank.
The item's schema is given an empty state for that, because without one the entries would read the record around the list at the item's path, where a `state()` closure's list and the record's own may differ.
A list of strings belongs in a [`TextEntry`](text-entry.md).

A state that is no list at all, such as a string, is refused with a message that names the entry, where Filament fails in `array_keys()`.
In a repeater's item, whose live state the browser may have written, it counts as an empty list.

### What an action changed shows in the response of the action

The schemas of the items are kept while the items are the same, compared with `===` as Filament compares them.
A record is the same object after an action changed it, and its entries read it anew, so nothing is built for it.
An array, or an object a closure makes anew, is another value, so its item is built again and shows what the action changed.

### Its list is read to draw it and to find an action in it

Ten jars with a supplier each run one statement for the list and ten for the suppliers, on a page load and on a live request alike, because a record is read as Doctrine loads it: an application joins what its items show in the query that loads the record.
A list that queries, such as `state(fn (Post $record) => $record->comments->matching($criteria))`, runs its statement once on a page load and once on a live request, in a form too, however often [the walks over live state](../schemas/component.md#a-walk-over-live-state-passes-by-the-items-a-component-only-shows) run.
A request that runs an action of an item reads the list once more, to find the item by its key.
`$get()` of an entry inside an item reads it as well, once per call outside the render.
In a hidden section it is never read.

### An item carries the id it is morphed by

The `<li>` or `<tr>` of an item has an `id` made of the live host, the entry and the item's key.
So where an earlier item is gone, what the browser keeps on a later one, a section a user opened or the focus, stays with it.
Filament gives the components inside an item a `wire:key` instead.
Two entries of one name on a page share their keys, as any two components of one name do, and so the ids of their items: the browser then builds the items of the first anew, and what it kept on them is lost.

### A table pairs an item's components with its columns by position

As in Filament, the first component of an item stands under the first column, a hidden one leaves an empty cell in its place, one past the last column is dropped, and an action among them is refused.
On a narrow page each row is a card with the label of each entry above its value; in a table the entries' labels are hidden, because the columns head them.
The cells carry no `x-data`, because the scope Filament puts there is Alpine's.

## Divergences

### An item is keyed by its record and not by its place

Filament keys every item by its key in the list, so when the first comment is deleted, the key of the second names the third.
An action mounted on the second comment before that is [refused](../actions/has-actions.md#a-root-or-schema-component-frames-record-key-is-compared-with-the-key-its-action-mints-and-binds-nothing), as in Filament, and where its record mints no key to compare, such as one keyed by two fields, it runs on the third.
Here a record Doctrine maps is keyed by its identity, [as a repeater's item is](../forms/repeater-relationship.md#a-record-key-holding-a-dot-keys-its-item-record-and-the-keys-escape): `comments.record-5.body` is the body of comment 5 wherever it stands, and an action whose record is gone finds no item and runs nothing.

The key names the class of the record too, except where the mapping fixes it, because an order and a draft may both be number 1, and a list can hold the one where it held the other: `state(fn (Customer $record) => $record->orders->isEmpty() ? $record->drafts : $record->orders)`.
A test types the key between the entry and what the item holds, `TestAction::make('delete')->schemaComponent('orders.record-1.total', schema: 'infolist')`:

| The list | The item of a record |
| --- | --- |
| what the associations along the entry's path lead to, `RepeatableEntry::make('orders')` or `RepeatableEntry::make('customer.orders')` | `record-1` |
| any other: one `state()` gives, or one read off an array or an object nothing maps | `App~Entity~Order~record-1` |
| a record of another class among an association's, which a `default()` or a getter may answer | `App~Entity~Draft~record-1` |

The class is the one at the root of the record's hierarchy, since that is where a number is given once, with `~` for each backslash.

Two items never share a key:

- a record given twice is `record-5` and then `repeat-2-record-5`, so both are drawn, and each action's modal shows its own item;
- a record whose key holds what no state path takes, such as a space, is `item-` and a hash of its class and its key.

A record whose identifier has no printed form, such as one holding a NUL byte, has no key, and the entry that shows it throws, as [a table does](../schemas/record-key.md#find-answers-identity-not-persistence).

An array, an object nothing maps and a record without an identity yet keep their key in the list, so an action on one runs on what stands there at the next request: such a list needs keys that stay with their items.
A key that is [no safe segment of a state path](../schemas/property-accessor.md#surface), or that could be read as a record's or as one of the entry's slots, is `item-` and its hash.
A slot nobody filled is looked up among the items, so an item keyed `below_content` would be drawn as that slot.

### Any object is the record of its item

Filament gives an item its `record()` only when it is an Eloquent model, and any other object as the item's constant state.
Here an object of any class is the item's record, which its entries read alike and which `$record` then answers in every closure of the item.
In an array item `$record` is the record around the list, as in Filament.

### `url()` and `action()` on the entry itself are refused

[The wrapper](entry.md#the-content-is-a-button-only-for-an-action-a-click-can-run) would put all of the items inside one link or button.
An item with a link, a button or a collapsible section in it closes that element early where a browser reads the page, and the root of the live component with it, after which UX Live Component refuses every response.
Filament draws it, with the same fault.

So the entry throws when it is drawn, and names what to do: give the link or the action to an entry of the item, or put an action beside the label with `hintAction()` or in a slot.
`url(null)` and `action(null)` are no call.
A `configureUsing()` that gives every `Entry` a url reaches this one too, and `url(null)` on it, or in a `configureUsing()` of `RepeatableEntry` itself, takes it back.

### A field in an item is refused

Nothing fills or saves a field there: the items are read off the record, and [no walk over live state enters them](../schemas/component.md#a-walk-over-live-state-passes-by-the-items-a-component-only-shows).
Filament refuses none.
Here the entry throws when it is drawn, at any depth of the item's schema and in the slots of its entries, and names the field, itself and the fix.
A field the item's schema declares is found before anything is drawn, a hidden one and an empty list included.
One a closure chooses is found as it is drawn itself, so not before the list has an item that shows it: [`Component::render()`](../../../packages/schemas/src/Components/Component.php) has a field ask each component around it.
The fields of an action's modal are none of an item's, and a field in one of the entry's own slots is [any entry's](entry.md#an-entry-holds-nothing-of-a-form-and-neither-does-a-field-in-its-slots).

### A client-written list is also counted by the walks over live state

Filament counts the list where it builds the items, and its walks over live state build them.
Here [the walks pass the items by](../schemas/component.md#a-walk-over-live-state-passes-by-the-items-a-component-only-shows), so the action of a request would run, and a save would store a list the repeater item around the entry keeps, before the page failed.
The entry therefore counts as a walk passes it, only a list the browser may have written and only while it and every component around it is visible.
It reads the list as it stands, without the entry's `state()` or `default()` closure and without a query; a list from the record or a closure is counted when it is built.

### A stored list over the processing limit can answer 500

An entry's items are first built while Twig draws them, and Twig wraps every exception that is not its own in a `RuntimeError`, where Laravel's view engine lets an `HttpException` through.
A panel page load still answers 413, because [`PageController` unwraps it](../panels/routing.md#a-mount-time-http-exception-is-unwrapped-from-twigs-render-error).
A live request that draws the list, and a component in a template of your own, answer 500, with the `HttpException` and its message as the previous exception.
