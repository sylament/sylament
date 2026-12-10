---
title: Tags input
description: A field for entering a list of tags.
component: Sylament\Forms\Components\TagsInput
---

`TagsInput` is a form field for a list of short free-text tags, and the forms package (`sylament/forms`) provides it.

Create one with `TagsInput::make()` and the name of the state it holds.

The user types a tag into the box and presses Enter, or leaves the box.
Text the user pastes ends a tag as well.
The text becomes a tag with a button that removes it.
A tag the list already holds is not added twice.
The example shows a keywords field.
Add `php` and `symfony`, submit, and your code receives the tags as a list of strings, such as `['php', 'symfony']`.

<Example name="forms/tags-input/simple" submit />

The empty box reads "New tag", which `placeholder()`, as [Field features](fields.md#adding-a-placeholder) explains, replaces.

`color()` colors the tags, as [Colors](../styling/colors.md#coloring-a-component) describes.

A live tags input sends its list to your server as soon as a tag is added, removed or moved.
It ignores the `onBlur` option of `live()`, which [Reactive fields](reactive-fields.md#sending-the-value-on-blur-or-after-a-debounce) explains.

## Suggesting tags

`suggestions()` offers the strings you pass while the user types in the box, through the browser's own list of suggestions.
A tag already in the list is left out of the suggestions.
The example suggests four keywords.
Type `s` in the box, and the browser offers `symfony`.

<Example name="forms/tags-input/suggestions" />

## Separating the tags in one string

`separator()` makes the field hand your code its tags as one string, joined with the separator you pass, `,` when it is given none.
A field that fills from a record reads the string back into tags, so a text column can hold the list.
The example joins the tags with a comma.
Add `php` and `symfony`, submit, and your code receives `'keywords' => 'php,symfony'`.

<Example name="forms/tags-input/separator" submit />

With no tags, your code receives an empty string.

## Reordering the tags

`reorderable()` lets the user drag a tag to a new place, and the field's state keeps that order.
The keywords field starts with three tags, which `default()` sets only for the preview, and you can drag them into a new order.
Submit it, and your code receives the tags in the order they show, such as `['twig', 'symfony', 'php']`.

<Example name="forms/tags-input/reorderable" submit />

`reorderAnimationDuration()` times the movement, as [Field features](fields.md#timing-the-reorder-animation) explains.

## Splitting tags on more keys

`splitKeys()` sets the keys that end a tag, beside Enter, which always does.
Name each key as the browser's `KeyboardEvent.key` does, such as `' '` for the space bar, and the key itself does not reach the box.
Text the user pastes is split at the same keys, and each part becomes a tag.
Type `php` and a comma, then `twig` and a semicolon, and each word becomes a tag.
Paste `php, twig; doctrine` into the box, and three tags appear.

<Example name="forms/tags-input/split-keys" />

## Adding a prefix and a suffix to each tag

`tagPrefix()` writes text before each tag's label, and `tagSuffix()` writes text after it.
Only the tag shows them: the tag your code receives is the text the user typed.
The hashtags field shows `#php` for the tag `php`, and the versions field shows `8.x` for the tag `8`.
Add `php` to the hashtags and `8` to the versions, submit, and your code receives `['php']` and `['8']`.

<Example name="forms/tags-input/affixes" submit />
