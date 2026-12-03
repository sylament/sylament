---
title: Textarea
description: A multi-line field for longer text such as messages and notes.
---

`Textarea` is a multi-line form field for longer text such as messages and notes, and the forms package (`sylament/forms`) provides it.
Create one with `Textarea::make()` and the name of the state it holds.
The example shows a required message field that has a placeholder and accepts at most 500 characters.

<Example name="forms/textarea/simple" />

## Sizing the field

`rows()` sets how many lines of text the field shows before it scrolls, and `autosize()` makes the field grow with its content instead.
An autosized field never shrinks below the height `rows()` sets, and it measures again each time the user types.
The notes field starts four lines high and grows as the user adds lines.

<Example name="forms/textarea/autosize" />

## More options

| Method | What it does |
| --- | --- |
| `cols()` | Sets the width of the field in characters. |
| `disableGrammarly()` | Asks the Grammarly browser extension to leave the field alone. |
| `minLength()` | Sets the fewest characters the field accepts. See [Text input](text-input.md#validating-the-value). |
| `maxLength()` | Sets the most characters the field accepts. See [Text input](text-input.md#validating-the-value). |
| `length()` | Requires an exact length. |
| `autocomplete()` | Sets the browser's autocomplete hint for the field. |
| `readOnly()` | Shows the value without letting the user change it. |
| `readOnlyOn()` | Makes the field read-only during the operations you name, such as `edit`. |
| `trim()` | Removes the whitespace around the value before it is validated and saved. |
| `stripCharacters()` | Removes the given characters from the value before it is validated and saved. |
| `extraInputAttributes()` | Adds HTML attributes to the `<textarea>` element. |
