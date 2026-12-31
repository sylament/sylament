---
title: Repeater
description: A field that repeats a group of fields as a list of items.
component: Sylament\Forms\Components\Repeater
---

`Repeater` is a form field that repeats a group of fields as a list of items, and the forms package (`sylament/forms`) provides it.

Create one with `Repeater::make()` and the name of its state, and list the fields of one item with `components()`.
The state is a list with one array per item, which maps each field's name to its value.
A repeater that is not filled from a record starts with one empty item, and the user adds and deletes items.
The example shows a links field whose items hold a title and a URL.
Type "Docs" and "https://symfony.com/doc" into the first item and submit, and your code receives `'links' => [['title' => 'Docs', 'url' => 'https://symfony.com/doc']]`.

<Example name="forms/repeater/simple" submit />

## Labeling the items

`itemLabel()` sets the heading of each item, and its closure builds the heading from the values of the item.
The closure receives those values as `$state`, keyed by field name.
The example labels each link with its title, and its `default()` only seeds two links for the preview.
`live(onBlur: true)` on the title field updates the heading when the user leaves the field, as [Reactive fields](reactive-fields.md#sending-the-value-on-blur-or-after-a-debounce) explains.

<Example name="forms/repeater/item-label" />

<UtilityInjection set="field" extras="Repeater::itemLabel" />

`itemNumbers()` adds the position of the item after its label, so the label "Link" reads "Link 1", "Link 2" and so on.
The example gives three items the label "Link".

<Example name="forms/repeater/item-numbers" />

`truncateItemLabel()` cuts a label wider than the header of its item and ends it with an ellipsis, which is on by default.
`truncateItemLabel(false)` wraps the label instead.
The example labels a link with a long title and wraps it.
The example's `default()` only seeds that link for the preview.

<Example name="forms/repeater/truncate-item-label" />

`itemHeaders()` shows or hides the header of each item, which holds its label and its buttons.
The example gives two items the label "Link" and hides their headers, so the items show their fields alone.

<Example name="forms/repeater/item-headers" />

## Setting the default items

`defaultItems()` sets how many empty items a repeater starts with, which is 1 by default, and a count below 1 starts it with none.
The example starts a links field with three items.

<Example name="forms/repeater/default-items" />

`default()` takes the items themselves, as a list with one array per item that maps each field's name to its value.
It sets the default of the field as [Field features](fields.md#setting-a-default-value) explains, and a field that an item leaves out starts with its own default.
The example starts the field with two links.
Submit, and your code receives both of them.

<Example name="forms/repeater/default" submit />

## Adding and deleting items

`addable()` and `deletable()` set whether the user can add and delete items, and both are on by default.
`addable(false)` removes the add button under the items, and `deletable(false)` removes the delete button of each item.
`minItems()` and `maxItems()` limit how many items the field accepts, as [Validation](validation.md#limiting-the-number-of-items) explains.
The example's `default()` seeds two links for the preview.
The example removes the add button, so the user can edit and delete the links but cannot add another.

<Example name="forms/repeater/addable" />

`addActionLabel()` sets the text of the add button, which reads "Add to links" on a field labeled "Links".
`addActionAlignment()` places the button at the start, in the center or at the end of the row, and the center is the default.
`Alignment::Start` and `Alignment::Left` place it at the start, and `Alignment::End` and `Alignment::Right` at the end.
The example labels the button "Add link" and places it at the end.

<Example name="forms/repeater/add-action" />

| Method | What it does |
| --- | --- |
| `generateUuidUsing()` | Takes a closure that returns the key of each item the form fills or the user adds, in place of a random UUID. Your code receives the items as a list without keys |
| `nullWhenBlank()` | Writes `null` in place of an empty list to the record's nullable property when the user leaves no item, as [Saving relationships](saving-relationships.md#saving-no-related-record-when-its-fields-are-blank) explains for a group; one item, even an empty one, is no blank list |

## Reordering the items

`reorderable()` lets the user reorder the items, and it is on by default.
A handle in the header of each item drags the item to a new place.
Your code receives the items in the order the user leaves them.
Two visually hidden buttons, "Move up" and "Move down", move an item for users of a screen reader.
`reorderable(false)` removes the handle and the buttons.

`reorderableWithButtons()` shows the "Move up" and "Move down" buttons, and `reorderableWithDragAndDrop(false)` removes the handle.
The example's `default()` seeds three links for the preview, and it reorders them with the buttons alone.
Click "Move down" on "Symfony" and submit, and your code receives the links in the order "Twig", "Symfony", "Doctrine".

<Example name="forms/repeater/reorderable" submit />

## Collapsing the items

`collapsible()` adds a button to the header of each item that collapses and expands it.
With two or more items, the repeater also shows "Collapse all" and "Expand all" links above them.
A collapsed item keeps its values, so your code still receives them, and an item the user adds or clones starts expanded.

`collapsed()` starts the items collapsed, and it makes the repeater collapsible.
The example's `default()` seeds three links for the preview.
The example labels the links with their titles, so the user sees only the titles until one is expanded.

<Example name="forms/repeater/collapsed" />

`collapsed()` also takes a closure that decides for each item, and the closure receives the schema of the item as `$item`.
The example's `default()` seeds three links for the preview, collapses the two that have a title and leaves the blank one open.

<Example name="forms/repeater/collapsed-closure" />

<UtilityInjection set="field" extras="Repeater::collapsed" />

| Method | What it does |
| --- | --- |
| `persistCollapsed()` | Remembers in the browser's local storage which items the user collapsed, keyed by the repeater's key and each item's key. The state carries across a reload for an item whose key does: an item saved through `relationship()`, or one keyed by a `generateUuidUsing()` closure. With `generateUuidUsing(false)`, the state stays with the position when the user reorders |

## Cloning items

`cloneable()` adds a clone button to the header of each item, which adds a copy of the item to the end of the list.
The example's `default()` seeds two links for the preview, and it makes them cloneable.
Clone "Symfony" and submit, and your code receives three links, the last a copy of "Symfony".

<Example name="forms/repeater/cloneable" submit />

## Saving the items to a relationship

`relationship()` backs a repeater with a to-many association of the record the form edits, so each item is one related record.
It takes the name of the association, which defaults to the name of the field.
The form fills the items from the records the association holds.
`getData()` updates the record of each item that is still there.
It constructs a record of the association's class for each item the user added, and removes the record of each item the user deleted.
Your code flushes the changes and then loads the items again, as [Saving relationships](saving-relationships.md#loading-the-relationships-again-after-you-flush) explains, or the next save creates the added items again.

The association must map `orphanRemoval: true`, so that Doctrine deletes a removed record at the flush, and the form refuses an association that does not.
The record needs an adder and a remover for the association, such as `addSection()` and `removeSection()` for `sections`.

`relationship()` turns reordering off, because nothing stores the order of the records.
`orderColumn()` names the property of the related class that receives the position of each item, counted from 0.
It also turns reordering on again, so call it after `relationship()`.
The association needs an `#[ORM\OrderBy]` on the same property, because Doctrine reads the order back.
The example saves the sections of a post, ordered by their `position`.

<Example name="forms/repeater/relationship" no-preview />

In an application, the edit form of a post shows one item per section in `position` order.
There `getData()` changes the `PostSection` records to match the items.

Two methods change the values of an item on their way to its record.
Each takes a closure that returns the values.
`mutateRelationshipDataBeforeCreateUsing()` changes the values of an item the user added before they reach its new record.
A closure that returns `null` creates no record.
`mutateRelationshipDataBeforeSaveUsing()` changes the values of an existing item before they reach its record.
A closure that returns `null` leaves the record as it is.
The example creates a record only for a section that has a heading, and leaves every section headed "Legal" as it is.

<Example name="forms/repeater/relationship-mutations" no-preview />

<UtilityInjection set="field" extras="Repeater::mutateRelationshipDataBeforeCreateUsing" />

<UtilityInjection set="field" extras="Repeater::mutateRelationshipDataBeforeSaveUsing" />

| Method | What it does |
| --- | --- |
| `mutateRelationshipDataBeforeFillUsing()` | Changes the values of an item read off its record, before its fields fill from them. Its closure returns the values and cannot return `null` |

## Making a simple repeater

`simple()` takes one field and repeats it, so each item is that field in a row with its buttons and has no header.
The state is a list of the values of the field instead of a list of arrays, and the label of the field is hidden.
`simple()` throws a `LogicException` beside `itemsAs()` or `relationship()`.
The example repeats a keyword field, which `default()` seeds with two keywords.
Add "doctrine" and submit, and your code receives `'keywords' => ['symfony', 'twig', 'doctrine']`.

<Example name="forms/repeater/simple-field" submit />

## Laying the items out as a table

`table()` takes a list of `TableColumn` objects and shows each item as a row of a table.
`TableColumn::make()` takes the text of the heading of its column.
Each column takes the next field of the item, in order, so give every field a column, except a `Hidden` one.
A field past the last column is not shown.
`markAsRequired()` draws an asterisk after the heading of its column.
`width()` sets the width of the column, and `alignment()` aligns its heading.
The example shows two order lines as a table, with an asterisk after "Product".
The "Quantity" column is narrow and has its heading aligned to the end.

<Example name="forms/repeater/table" />

`compact()` shrinks the padding of the cells and removes the background and the ring of the inputs.
It also draws lines between the cells, once the table has room for it.
The example shows the same kind of table, compacted.

<Example name="forms/repeater/table-compact" />

`hiddenHeaderLabel()` hides the heading of a column from sight and keeps it for screen readers.
`wrapHeader()` lets a heading that is wider than its column wrap onto a second line.
`verticalAlignment()` aligns the fields of a column to the top, the middle or the bottom of the row.
All three are methods of `TableColumn`.
The example hides the heading of "Note", wraps the narrow heading "Quantity in stock", and aligns "Product" to the top beside the taller note field.

<Example name="forms/repeater/table-columns" />

## Arranging the items in a grid

`grid()` lays the items out in columns.
`grid(2)` uses two columns from the `lg` breakpoint upward and one column below it, and `grid()` with no argument does the same.
An array maps breakpoints to column counts, such as `['default' => 1, 'md' => 2, 'xl' => 4]`.
The example shows four items in two columns on a wide screen.

<Example name="forms/repeater/grid" />

## Adding extra actions to each item

`extraItemActions()` takes a list of actions and shows each one as a button in the header of every item, before the clone and delete buttons.
A closure of such an action that takes `$schemaState` receives the values of its item as an array.
The action's methods are the ones [Action features](../actions/actions.md) explains.
The example's `default()` seeds two links for the preview, and it adds an action that opens the URL of its item in a new tab.

<Example name="forms/repeater/extra-actions" />

<UtilityInjection set="action" />

## Changing the item actions

`addAction()`, `deleteAction()` and `cloneAction()` change the add button, the delete button of each item and the clone button of each item.
Each takes a closure that receives the action as `$action` and changes it through its own methods.
A closure on an item action that takes `$arguments` finds the key of its item under `'item'`.
The example puts a plus icon on the add button and colors the clone buttons with the primary color.
It also makes the delete buttons ask the user to confirm, as [Modals](../actions/modals.md) explains, so deleting an item opens a modal first.

<Example name="forms/repeater/item-actions" />

<UtilityInjection set="field" extras="Repeater::addAction" />

<UtilityInjection set="field" extras="Repeater::cloneAction" />

<UtilityInjection set="field" extras="Repeater::deleteAction" />

`moveUpAction()` and `moveDownAction()` change the two buttons that `reorderableWithButtons()` shows, and `reorderAction()` changes the drag handle of each item.
The example colors the handle and both buttons with the primary color.

<Example name="forms/repeater/move-actions" />

<UtilityInjection set="field" extras="Repeater::reorderAction" />

<UtilityInjection set="field" extras="Repeater::moveUpAction" />

<UtilityInjection set="field" extras="Repeater::moveDownAction" />

`collapseAction()` and `expandAction()` change the button of each item that collapses and expands it.
`collapseAllAction()` and `expandAllAction()` change the "Collapse all" and "Expand all" links of the repeater.
The example makes the repeater collapsible and colors those four with the primary color.

<Example name="forms/repeater/collapse-actions" />

<UtilityInjection set="field" extras="Repeater::collapseAction" />

<UtilityInjection set="field" extras="Repeater::expandAction" />

<UtilityInjection set="field" extras="Repeater::collapseAllAction" />

<UtilityInjection set="field" extras="Repeater::expandAllAction" />

## Adding items between items

`addBetweenAction()` takes a closure that changes the button which inserts an item between two others.
The button stays hidden until the closure makes it visible.
`addBetweenActionLabel()` sets the text of the button, which reads "Insert between" by default.
The example shows the button between the two items and labels it "Insert a link here".

<Example name="forms/repeater/add-between" />

<UtilityInjection set="field" extras="Repeater::addBetweenAction" />

`labelBetweenItems()` shows a text as a divider between two items, and a visible add-between button replaces it.
The example puts "Then" between three steps.

<Example name="forms/repeater/label-between" />

## Keeping each value distinct across items

`distinct()` on a field inside a repeater requires a value that no other item holds, and your server refuses the form otherwise.
[Validation](validation.md#restricting-the-allowed-values) lists it beside the other value rules.
Each item that repeats a value shows the message "This value is already used by another item."
On a `Checkbox` or a `Toggle`, `distinct()` lets only one item be ticked and shows "Only one item may be selected." otherwise.
With `required()`, it also shows "At least one item must be selected." when no item is ticked.
The example's `default()` seeds two members with the username "ada" for the preview, so submitting shows the message on both.

<Example name="forms/repeater/distinct" submit />

`fixIndistinctState()` repairs the values as the user picks them.
When the user picks a value in one item, it takes the value away from every other item that holds it.
`Checkbox`, `Toggle`, `Radio`, `Select`, `CheckboxList` and `ToggleButtons` have it, and it also applies `distinct()` and makes the field live.
The example's `default()` seeds three members for the preview, and ticking "Primary" on one member unticks it on the member that held it.

<Example name="forms/repeater/fix-indistinct-state" />

`disableOptionsWhenSelectedInSiblingRepeaterItems()` grays out an option that another item holds, so the user cannot pick it.
`Select`, `Radio`, `CheckboxList` and `ToggleButtons` have it.
The example's `default()` seeds two members for the preview, and the role that Ada already holds shows as disabled in the item of Grace.

<Example name="forms/repeater/disable-options" />

## Receiving the items as objects

`itemsAs()` takes the name of a class, and your code then receives each item as an instance of it instead of an array.
The class is built through its constructor, which takes a parameter for each field of the item, named like the field.
When the form fills from a record, the items of the record's list are those objects.
The example declares a `Link` class with a default for each parameter, so a blank item still builds.
Submit, and your code receives a list of `Link` objects.

<Example name="forms/repeater/items-as" submit />

| Argument | What it does |
| --- | --- |
| `denormalizeUsing:` | Takes a closure that builds an item from the array of its values, in place of the constructor |
| `normalizeUsing:` | Takes a closure that turns an item into the array of its values when the form fills |

## Limiting item processing

`maxItemsForProcessing()` limits how many items your server builds the fields of, and no limit is set by default.
A live request that holds more items fails with the HTTP status 413 before the fields of one item are built, so nothing is saved.
Every item takes time and memory to build, and a request made by hand can hold thousands of them.
`maxItems()` does not stop that, since your server checks it only when it validates the form.

The limit also counts the items a record already holds, so the user cannot edit a record with more of them until you raise it.
The buttons that add or clone an item do not ask the limit, so set it well above `maxItems()`.
Each repeater counts its own items, so a repeater inside another needs a limit of its own.
The limits of nested lists multiply: 100 items that hold 100 items each are 10,000 to build.
The limit keeps a page fast, and it is no protection by itself.
`maxItemsForProcessing(null)` removes a limit set for every repeater in [Global settings](../support/global-settings.md).

The example accepts 5 links and processes at most 100, so its preview looks like any repeater.

<Example name="forms/repeater/max-items-for-processing" />
