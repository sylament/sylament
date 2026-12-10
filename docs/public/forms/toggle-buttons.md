---
title: Toggle buttons
description: A field for choosing one or several options by clicking buttons.
component: Sylament\Forms\Components\ToggleButtons
---

`ToggleButtons` is a form field that shows its options as buttons, and the forms package (`sylament/forms`) provides it.

Create one with `ToggleButtons::make()` and the name of its state, the value the field holds.

The user chooses an option by clicking its button, and choosing another option replaces the choice.
The state is the value of the chosen option, or `null` while nothing is chosen.
`options()` sets the buttons, as [Select](select.md) explains, and `disableOptionWhen()` disables some of them, as [Select](select.md#disabling-options) explains.
Your server accepts only the value of an enabled option when it validates the form.
The example shows a priority field with the buttons "Low", "Medium" and "High".
Choose "High" and submit, and your code receives `'high'`.

<Example name="forms/toggle-buttons/simple" submit />

`columns()` and `gridDirection()` lay the buttons out in a grid, as [Radio](radio.md#placing-the-options-inline-or-in-columns) explains.
Without them the buttons sit in one column, one under another.

## Placing the buttons inline

`inline()` places the buttons of a `ToggleButtons` field in one row that wraps when it fills, in place of the grid.
It drops `columns()` and `gridDirection()`.
The example shows a status field whose three buttons sit in one row.

<Example name="forms/toggle-buttons/inline" />

| Method | What it does |
| --- | --- |
| `fixIndistinctState()` | Takes a value chosen in one item of a repeater away from the items that hold it, as [Repeater](repeater.md#keeping-each-value-distinct-across-items) explains |
| `disableOptionsWhenSelectedInSiblingRepeaterItems()` | Disables a button that another item of the repeater holds, as [Repeater](repeater.md#keeping-each-value-distinct-across-items) explains |

## Coloring the options

`colors()` sets the color of each option's button while the user has chosen it, from a map of option values to colors.
Each color is a name, a palette constant or a shade map, as [Colors](../styling/colors.md#what-a-color-can-be) describes.
A button the map leaves out takes the primary color.
The example gives "Draft" the gray color, "In review" the warning color and "Published" the success color.
`default()` chooses "In review" only so the preview shows a painted button, and choosing another button paints it in its own color.

<Example name="forms/toggle-buttons/colors" />

The options of an enum that implements `HasColor` take its colors without `colors()`, as [Enums](../support/enums.md#coloring-the-cases) explains.

## Giving the options icons

`icons()` draws an icon before the label of each option's button, from a map of option values to icons.
Each icon is named as [Icons](../styling/icons.md#naming-an-icon) describes.
The example gives each layout option an icon beside its label.

<Example name="forms/toggle-buttons/icons" />

The options of an enum that implements `HasIcon` take its icons without `icons()`, as [Enums](../support/enums.md#giving-the-cases-icons) explains.

`hiddenButtonLabels()` hides the labels, so each button shows only its icon, and a screen reader still announces the label as the button's name.
The example shows the same layout field with icons alone.

<Example name="forms/toggle-buttons/hidden-labels" />

## Selecting multiple options

`multiple()` lets the user choose several options, and the field's state becomes the list of their values.
A new field starts with an empty list, and clicking a chosen button again removes its option from the list.
Your server accepts only a list whose values are enabled options.
The example shows a channels field with three buttons.
Choose "Email", then "Push", and submit, and your code receives `['email', 'push']`.

<Example name="forms/toggle-buttons/multiple" submit />

## Offering a boolean choice

`boolean()` sets the options to "Yes" and "No".
It colors them with the success and danger colors, and draws a check mark and a cross on them.
The field's state is `true` or `false`, or `null` while nothing is chosen.
Its `trueLabel` and `falseLabel` arguments replace the two labels.
The example shows a "Featured" field with the buttons "Yes" and "No".
Choose "Yes" and submit, and your code receives `true`.

<Example name="forms/toggle-buttons/boolean" submit />

## Grouping the buttons

`grouped()` joins the buttons into one segmented row with no gap between them.
A group is always one row, so it drops `inline()`, `columns()` and `gridDirection()`.
The example shows a status field whose three buttons are joined.

<Example name="forms/toggle-buttons/grouped" />

## Adding tooltips to the options

`tooltips()` sets a text for each option's button, from a map of option values to texts.
The browser shows the text as the button's `title` when the user hovers it, so the text takes no formatting.
A text can be a message made by Symfony's `t()`, which the field translates, as [Text](../support/text.md#translating-a-text) explains.
The example gives each status button a sentence on what the status means.

<Example name="forms/toggle-buttons/tooltips" />
