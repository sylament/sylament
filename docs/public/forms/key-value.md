---
title: Key-value
description: A field for editing a map of keys and values.
component: Sylament\Forms\Components\KeyValue
---

`KeyValue` is a form field that edits a map of keys and values as a table of rows, and the forms package (`sylament/forms`) provides it.

Create one with `KeyValue::make()` and the name of the state it holds.
The state is an array that maps each key to its value.
An empty field shows one blank row, and the user adds more.
The example shows a field for the headers of a request.
Type `Accept` as a key and `application/json` as its value, submit, and your code receives `['Accept' => 'application/json']`.

<Example name="forms/key-value/simple" submit />

A row with an empty key is left out of what your code receives, so an untouched field gives `[]`.
When two rows share a key, the last one wins.

Adding, deleting and reordering a row each send one request to your server and run the field's `afterStateUpdated()` hooks, which [Reactive fields](reactive-fields.md#running-code-when-a-field-changes) explains.

## Labeling the columns

`keyLabel()` and `valueLabel()` set the headings of the two columns, which read "Key" and "Value" otherwise.
`keyPlaceholder()` and `valuePlaceholder()` set the text an empty cell shows, and a cell has none by default.
The example names the columns "Header name" and "Header value", and the blank row suggests an `Accept` header.

<Example name="forms/key-value/labels" />

## Adding and deleting rows

`addable()` and `deletable()` set whether the user can add and delete rows, and both are on by default.
`addable(false)` removes the "Add row" link under the table, and `deletable(false)` removes the delete button of every row.

A field always shows at least one row, so deleting the last row leaves a blank one.
With `addable(false)`, that blank row is the only one the user can fill.

The example shows three headers, which `default()` only seeds for the preview, as [Field features](fields.md#setting-a-default-value) explains, and no "Add row" link.
The user can edit and delete the headers but not add another.

<Example name="forms/key-value/addable" />

## Preventing edits to the keys or the values

`editableKeys(false)` disables every key cell, and `editableValues(false)` disables every value cell.
Both are on by default.
A disabled cell keeps its value in the state, so your code still receives it.

With `editableKeys(false)`, a row the user adds has a key cell nobody can fill, so your code never receives that row's value.
Pair it with `addable(false)`.

The example fixes the keys of two headers, which `default()` seeds, and removes the link that adds rows.
Change the value of `Accept` to `text/html`, submit, and your code receives `['Accept' => 'text/html', 'Content-Type' => 'application/json']`.

<Example name="forms/key-value/editable-keys" submit />

## Reordering the rows

`reorderable()` adds a handle to each row, which the user drags to move the row.
Your code receives the map in the order of the rows.

Two visually hidden buttons, "Move up" and "Move down", move a row for users of a screen reader.

The example seeds three headers with `default()`.
Drag `Cache-Control` above `Accept`, submit, and your code receives the three headers with `Cache-Control` first.

<Example name="forms/key-value/reorderable" submit />

## Labeling the row actions

`addActionLabel()`, `deleteActionLabel()` and `reorderActionLabel()` set the text of the three row actions.
They read "Add row", "Delete row" and "Reorder row" otherwise.
The delete and reorder buttons draw only an icon, so their labels show as hover text.
The example labels the add link "Add header", the delete buttons "Remove header" and the handles "Move header".

<Example name="forms/key-value/action-labels" />

## Changing the row actions

`addAction()`, `deleteAction()` and `reorderAction()` change the action behind the add link, the delete button and the drag handle.
Each takes a closure that changes the action through its own methods, which [Action features](../actions/actions.md) explains.
The example puts a plus icon on the add link and colors the drag handle with the primary color.
It also makes the delete button ask the user to confirm, as [Modals](../actions/modals.md) explains, so deleting a row opens a modal first.

<Example name="forms/key-value/actions" />

<UtilityInjection set="field" extras="KeyValue::addAction" />

<UtilityInjection set="field" extras="KeyValue::deleteAction" />

<UtilityInjection set="field" extras="KeyValue::reorderAction" />
