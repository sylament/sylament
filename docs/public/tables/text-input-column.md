---
title: Text input column
description: Let the user type a value in its cell and write it to the record.
---

`TextInputColumn` is a table column of the tables package (`sylament/tables`) that shows its value in a text input.
The table writes the text the user types to the record.

Create one with `TextInputColumn::make()` and the name of a property of the table's records, and list it in the table's `columns()`, as [Table](table.md) explains.
[Column features](columns.md) explains the names every column has, such as sorting, searching and a tooltip.
It also explains those the editable columns share, such as validating the value, disabling the cell and running code after a write.

The column sets `disabledClick()`, which [Column features](columns.md#running-an-action-from-a-cell) explains.

The table writes the text when the user leaves the input after changing it, or presses Enter, never on each keystroke.
The input is disabled while the write runs.
The example lists the title of each post as an input.
Changing a title and leaving the input saves the post.

<Example name="tables/text-input-column/simple" record="Post" />

The preview binds the table to the posts, writes to its own database, and keeps a change until the page reloads.

`extraInputAttributes()` adds HTML attributes to the `<input>`, as [Field features](../forms/fields.md#adding-attributes-to-the-input) explains for fields.

## Choosing the kind of input

`type()` sets the `type` attribute of the input, `text` by default, which picks the control the browser draws.
The input posts text, and the table writes a numeric text to an `int` or `float` property as a number.
`step()` sets the interval of a `number` input, as [Field features](../forms/fields.md#setting-the-step) explains for fields.
The table writes a value off the step, such as `983`, as the user typed it.
To refuse one, add `constraint(new DivisibleBy(10))`, as [Column features](columns.md#validating-an-editable-column) explains.
[`DivisibleBy`](https://symfony.com/doc/current/reference/constraints/DivisibleBy.html) is Symfony's constraint.
The example lists the title of each post and a number input for its views, whose arrows change the value by 10.

<Example name="tables/text-input-column/type" record="Post" />

The preview binds the table to the posts, writes to its own database, and keeps a change until the page reloads.

| Method | What it does |
| --- | --- |
| `inputMode()` | Sets the `inputmode` attribute of the input, which picks the keyboard a touch device shows |

## Adding affixes

`prefix()` and `suffix()` place text before and after the input, and `prefixIcon()` and `suffixIcon()` place an icon there, named as [Icons](../styling/icons.md#naming-an-icon) explains.
`prefixIconColor()` and `suffixIconColor()` color the icon, which is gray without them.
[Colors](../styling/colors.md#what-a-color-can-be) explains the colors they take.
The example lists the name of each author.
It draws an envelope icon in the primary color before the email, and the text "Edited by" before the editor.

<Example name="tables/text-input-column/affixes" record="Author" />

The preview binds the table to the authors, writes to its own database, and keeps a change until the page reloads.

`inlinePrefix()` drops the line between the prefix and the input, so the prefix sits beside the typed text.
`inlineSuffix()` does the same for the suffix.
The `isInline` argument of `prefix()`, `suffix()`, `prefixIcon()` and `suffixIcon()` sets the same choice.
Call `inlinePrefix()` or `inlineSuffix()` after those methods, since each of them resets it.
The example draws the envelope beside the typed email, with no line between them.

<Example name="tables/text-input-column/inline-affix" record="Author" />

The preview binds the table to the authors, writes to its own database, and keeps a change until the page reloads.

## Adding a placeholder

`placeholder()` sets the text the input shows while it is empty.
The example lists the name of each author and an input for the editor.
It reads "Add an editor" for every author, because none has one.

<Example name="tables/text-input-column/placeholder" record="Author" />

The preview binds the table to the authors, writes to its own database, and keeps a change until the page reloads.
