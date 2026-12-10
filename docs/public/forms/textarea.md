---
title: Textarea
description: A multi-line field for longer text such as messages and notes.
component: Sylament\Forms\Components\Textarea
---

`Textarea` is a multi-line form field for longer text such as messages and notes, and the forms package (`sylament/forms`) provides it.

Create one with `Textarea::make()` and the name of the state it holds.
The example shows a message field: the label "Message", taken from the field's name, above a multi-line input.

<Example name="forms/textarea/simple" />

## Setting the number of rows

`rows()` sets how many lines of text the field shows, and the field scrolls once the text passes them.
Without `autosize()`, the field is at least 5rem high, which is about three lines.
The example shows a biography field eight lines high.

<Example name="forms/textarea/rows" />

`autosize()` makes the field grow and shrink as the user types instead of scrolling, and removes the grip the user drags to resize it.
The field never goes below the height `rows()` sets, or two lines when `rows()` is not called.
The notes field starts four lines high, and the user makes it grow by typing more lines.

<Example name="forms/textarea/autosize" />

| Method | What it does |
| --- | --- |
| `cols()` | Sets the `cols` attribute, a width in characters, which has an effect only where your own CSS replaces the field's full width. |

## Turning off Grammarly

`disableGrammarly()` asks the Grammarly browser extension to leave the field alone, for text that is not prose, such as code or a list of keywords.
It writes the `data-gramm`, `data-gramm_editor` and `data-enable-grammarly` attributes with the value `false` on the field's `<textarea>`, which the extension reads.
The example turns the extension off for a keywords field, which looks like any other.

<Example name="forms/textarea/grammarly" no-preview />
