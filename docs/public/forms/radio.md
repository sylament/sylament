---
title: Radio
description: A field for choosing one option from a list of radio buttons.
component: Sylament\Forms\Components\Radio
---

`Radio` is a form field for choosing one option from a list of radio buttons, and the forms package (`sylament/forms`) provides it.

Create one with `Radio::make()` and the name of its state, the value the field holds.
The state is the value of the chosen option, and `null` while none is chosen.
Your server accepts only the value of an enabled option when it validates the form.
The example shows a status field with the options "Draft", "In review" and "Published".
Choose "In review" and submit, and your code receives `'in_review'`.

<Example name="forms/radio/simple" submit />

`options()` sets the options, as [Select](select.md) explains, and also takes the class name of an enum, as [Select](select.md#taking-the-options-from-an-enum) explains.
`disableOptionWhen()` disables some of them, as [Select](select.md#disabling-options) explains.

## Placing the options inline or in columns

`inline()` places the options in one row that wraps onto the next line when it fills, and it drops `columns()` and `gridDirection()`.
Without it, the options sit in a grid with one column, one under another.
The example shows a visibility field whose three options sit in one row.

<Example name="forms/radio/inline" />

`columns()` lays the options out in columns, and `columns(2)` makes two columns from the `lg` breakpoint up and one column on narrower windows.
Each column fills from top to bottom before the next one starts.
The example shows a category field with six options in two columns.
The first column holds "News", "Tutorial" and "Release", and the second holds "Opinion", "Interview" and "Podcast".
The preview shows two columns only once the viewport reaches the `lg` breakpoint.

<Example name="forms/radio/columns" />

`gridDirection()` sets the direction the options fill the columns in.
`GridDirection::Column` fills from top to bottom, which is the default, and `GridDirection::Row` fills from left to right.
The example shows the category field with its rows filled first: "News" and "Tutorial" in the first row, "Release" and "Opinion" in the second.
Like the columns, the rows appear only once the viewport reaches the `lg` breakpoint.

<Example name="forms/radio/grid-direction" />

| Method | What it does |
| --- | --- |
| `disableOptionsWhenSelectedInSiblingRepeaterItems()` | Disables an option that another item of the repeater holds, as [Repeater](repeater.md#keeping-each-value-distinct-across-items) explains |
| `fixIndistinctState()` | Takes a value chosen in one item of a repeater away from the items that hold it, as [Repeater](repeater.md#keeping-each-value-distinct-across-items) explains |

## Describing the options

`descriptions()` shows a line of text under the label of each option it describes.
An option the array leaves out shows no description.
The example shows a visibility field with a description under each option.

<Example name="forms/radio/descriptions" />

An enum whose cases implement `HasDescription` describes its options with no `descriptions()` call, as [Enums](../support/enums.md#describing-the-cases) explains.

## Offering a boolean choice

`boolean()` sets the options to "Yes" and "No", and the state to `true`, `false`, or `null` while nothing is chosen.
The example shows a "Comments open" field whose `trueLabel` and `falseLabel` name its options "Open" and "Closed".
Choose "Open" and submit, and your code receives `true`.

<Example name="forms/radio/boolean" submit />
