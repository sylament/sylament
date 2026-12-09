---
title: Textarea
description: A multi-line field for longer text such as messages and notes.
component: Sylament\Forms\Components\Textarea
---

`Textarea` is a multi-line form field for longer text such as messages and notes, and the forms package (`sylament/forms`) provides it.

Create one with `Textarea::make()` and the name of the state it holds.

The example shows a message field: the label "Message", taken from the field's name, above a multi-line input.

<Example name="forms/textarea/simple" />

## Sizing the field

`rows()` sets how many lines of text the field shows before it scrolls, and `autosize()` makes the field grow with its content instead.

An autosized field never shrinks below the height `rows()` sets, and it measures again each time the user types.

The notes field starts four lines high and grows as the user adds lines.

<Example name="forms/textarea/autosize" />

| Method | What it does |
| --- | --- |
| `cols()` | Sets the `cols` attribute, a width in characters, which shows only where your own CSS lifts the field's full width. |

## Turning off Grammarly

`disableGrammarly()` asks the Grammarly browser extension to leave the field alone, for text that is no prose, such as code or a list of keywords.
The keywords field looks like any other, and the extension marks nothing in it.

<Example name="forms/textarea/grammarly" />
