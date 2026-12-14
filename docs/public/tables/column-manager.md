---
title: Column manager
description: Let the user hide, show and reorder a table's columns through a panel in the table's toolbar.
---

The column manager is a panel of the tables package (`sylament/tables`) that lets the user hide, show and reorder a table's columns.
A button in the table's toolbar opens it.
The button appears once a column is `toggleable()`, which [Column features](columns.md#letting-the-user-toggle-a-column) explains.
The panel lists the table's columns with a checkbox each, and a column that is not toggleable has its checkbox disabled.
The user ticks the columns to show and clicks Apply columns, and Reset returns the columns to their declared visibility and order.
The example lets the user hide the author column, and starts with the status column hidden.

<Example name="tables/column-manager/simple" record="Post" />

The preview binds the table to the posts.

## Letting the user reorder the columns

`reorderableColumns()` adds a drag handle beside each column in the column manager, so the user can reorder the table's columns.
The button appears even when no column is toggleable, and the panel then lists the handles with no checkboxes.
The table follows the user's order only while `reorderableColumns()` holds, and the declared order returns when you remove the call.
Every column must have a label that is not blank, or the table throws a `LogicException` when it mounts.
The example lets the user drag the title, author and status columns into another order, which the table shows after the user clicks Apply columns.

<Example name="tables/column-manager/reorderable" record="Post" />

The preview binds the table to the posts.

## Deferring the column manager's changes

`deferColumnManager()` decides whether the user's choices wait for the Apply columns button.
The manager is deferred by default: ticking and dragging change a draft, and the table changes when the user clicks Apply columns.
`deferColumnManager(false)` applies each tick and drag at once, with a request to the server, and removes the Apply columns button.
The example applies each change at once, so unticking the author column hides it from the table.

<Example name="tables/column-manager/defer" record="Post" />

The preview binds the table to the posts.

## Laying out the column manager

`columnManagerLayout()` takes a `ColumnManagerLayout` case that chooses where the manager's list sits.
`ColumnManagerLayout::Dropdown`, the default, opens the list in a panel under the button.
`ColumnManagerLayout::Modal` opens it in a modal with the heading Columns, and puts Reset and, while the manager is deferred, Apply columns in the modal's footer.
The example opens the manager in a modal.

<Example name="tables/column-manager/modal-layout" record="Post" />

The preview binds the table to the posts.

`columnManagerResetActionPosition()` takes a `ColumnManagerResetActionPosition` case that places Reset in the dropdown panel.
`ColumnManagerResetActionPosition::Header`, the default, draws Reset as a link beside the panel's heading.
`ColumnManagerResetActionPosition::Footer` draws it as a button in the footer beside Apply columns.
The example moves Reset from the heading into the footer of the dropdown.

<Example name="tables/column-manager/reset-footer" record="Post" />

The preview binds the table to the posts.

`columnManagerColumns()` sets how many columns the list flows into, filling the first column before the next.
A number gives that many columns from the `lg` breakpoint up, and one column below it.
`columnManagerWidth()` takes a CSS length as the width of the dropdown panel, which is `20rem` without a call.
In the modal layout, the length caps the width of the modal instead.
The example flows the list of five columns into two columns in a panel of `30rem`.

<Example name="tables/column-manager/columns-width" record="Post" />

The preview binds the table to the posts, and shows two columns only once your browser window reaches the `lg` breakpoint.

`columnManagerMaxHeight()` takes a CSS length as the greatest height of the dropdown panel, which scrolls when its content is taller.
The example limits the panel to `10rem`, so the panel scrolls through its heading and the five columns.

<Example name="tables/column-manager/max-height" record="Post" />

The preview binds the table to the posts.

| Method | What it does |
| --- | --- |
| `columnManager()` | With `false`, removes the manager's button whatever the columns allow, and a column that starts hidden stays hidden |
| `persistColumnsInSession()` | Stores, without a call, which columns the user shows and their order in the session, and the table restores them on the next visit. `false` neither stores nor restores them |

## Customizing the column manager actions

`columnManagerTriggerAction()` customizes the action behind the button that opens the manager, and `columnManagerApplyAction()` the Apply columns button.
Each closure receives the action as `$action` and returns it, changed through the action's own methods.
[Action features](../actions/actions.md) explains those methods, such as `button()` and `label()`.
The trigger is a gray icon button, and it opens the manager without a request to the server.
The example draws the trigger as a button with the label Choose columns.

<Example name="tables/column-manager/trigger-action" record="Post" />

The preview binds the table to the posts.

<UtilityInjection set="table" extras="Table::columnManagerTriggerAction" />

`columnManagerApplyAction()` changes the Apply columns button, which shows only while the manager is deferred.
The example labels it Show these columns.

<Example name="tables/column-manager/apply-action" record="Post" />

The preview binds the table to the posts.

<UtilityInjection set="table" extras="Table::columnManagerApplyAction" />
