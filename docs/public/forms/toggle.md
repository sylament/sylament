---
title: Toggle
description: A switch the user turns on or off.
component: Sylament\Forms\Components\Toggle
---

`Toggle` is a form field that switches a value on or off, and the forms package (`sylament/forms`) provides it.

Create one with `Toggle::make()` and the name of the state it holds.
The state is a boolean: without a record the switch starts off, and your code receives `true` or `false`, never `null`.
The example shows a switch beside its label, off at first.
Turn it on and submit, and your code receives `true`.

<Example name="forms/toggle/simple" submit />

## Coloring the toggle

`onColor()` and `offColor()` set the color of the switch's track while it is on and while it is off.
A toggle without them is gray while off and primary while on.
Each takes a color as [Colors](../styling/colors.md#what-a-color-can-be) describes.
The example shows a switch whose track is red while off and green while on.

<Example name="forms/toggle/colors" />

| Method | What it does |
| --- | --- |
| `fixIndistinctState()` | Turns the switch off in every other item of a repeater when the user turns one on, as [Repeater](repeater.md#keeping-each-value-distinct-across-items) explains |

## Adding icons to the toggle

`onIcon()` and `offIcon()` draw an icon on the switch's thumb while it is on and while it is off.
Each takes an icon as [Icons](../styling/icons.md#naming-an-icon) describes.
The example shows a check mark on the thumb while the switch is on and a cross while it is off.

<Example name="forms/toggle/icons" />

## Placing the toggle inline

`inline()` places the switch beside the label text, and `inline(false)` places it beneath the label.
A toggle is inline by default.
The example shows the label with the switch beneath it.

<Example name="forms/toggle/inline" />

## Making the toggle required

`required()` on a toggle marks the label with an asterisk and requires only that the field has a value.
A switch turned off has one.
To require the user to turn the switch on, use `accepted()`, as [Validation](validation.md#requiring-acceptance) explains.
The example shows a required switch with an asterisk after its label.
Submit it off, and your code receives `false` with no message.

<Example name="forms/toggle/required" submit />

A resource's create and edit pages also let the user submit it off, because its input carries no native `required` attribute.

A toggle bound to a record's non-nullable `bool` property stays optional, because only `required()` makes it required.
