---
title: Input wrapper
description: Wrap an input of your own in the box Sylament's inputs sit in, with a prefix, a suffix, icons and actions.
---

`<twig:SylamentSupport:InputWrapper>` is a [Twig component](https://symfony.com/bundles/ux-twig-component/current/index.html) of the support package (`sylament/support`) that draws the box around an input.
The box has rounded corners and a thin gray ring, which turns the primary color while the input has focus.
Write it in any Twig template of your application, the template of a form field of your own included, as [Custom fields](../forms/custom-fields.md) explains.
A form's [Text input](../forms/text-input.md), [Select](../forms/select.md) and [Textarea](../forms/textarea.md) draw the same box for you.

The tag's body is the input.
Give the input the forms package's `sy-fo-input` class, which draws it without a border and padded to fill the box.
The example draws a username input with the placeholder `ada_l` inside the box.

<Example name="support/input-wrapper/input-wrapper" />

Every attribute you give the tag, such as `id`, lands on the box and not on the input.

## Adding a prefix and a suffix

`prefix` and `suffix` draw text before and after the input, each set off from it by a border.
The example draws a subdomain input between `https://` and `.example.com`.

<Example name="support/input-wrapper/affix" />

`inlinePrefix` and `inlineSuffix` draw the prefix and the suffix without that border, closer to the input.
Give the input `sy-fo-input-has-inline-prefix` or `sy-fo-input-has-inline-suffix` beside `sy-fo-input`, which drops its padding on that side.
The example draws a price input with `$` before it and `USD` after it.

<Example name="support/input-wrapper/inline-affix" />

## Drawing a select in the box

A native `<select>` in the tag's body takes the forms package's `sy-fo-select` class, as an input takes `sy-fo-input`.
The class draws the select without a border, padded to fill the box, with a chevron at its end.
The example draws a status select holding Draft and Published inside the box.

<Example name="support/input-wrapper/select" />

Give the select `sy-fo-select-has-inline-prefix` beside `sy-fo-select` when the tag has `inlinePrefix`, which drops its padding at the start.
The example draws a sort select after the inline prefix `Sort by`.

<Example name="support/input-wrapper/select-inline-prefix" />

## Adding icons

`prefixIcon` draws an icon before the prefix text, and `suffixIcon` after the suffix text, by the icon's name, as [Icons](../styling/icons.md#naming-an-icon) explains.
The example draws an email input with an envelope icon before it.

<Example name="support/input-wrapper/icon" />

`prefixIconColor` and `suffixIconColor` set the icon's color by a name, `'gray'` unless you set it, as [Colors](../styling/colors.md#what-a-color-can-be) explains.
The example draws a username input with a green check icon after it.

<Example name="support/input-wrapper/icon-color" />

| Prop | What it does |
| --- | --- |
| `prefixIconAlias`, `suffixIconAlias` | Draws the icon that replaces this alias in place of the one in `prefixIcon` or `suffixIcon`, as [Icons](../styling/icons.md#replacing-sylaments-icons) explains |

## Marking the input as invalid

`valid` marks the input as invalid when it is `false`.
The box then takes a ring in the danger color, which stays while the input has focus.
The example draws a username input marked as invalid.

<Example name="support/input-wrapper/invalid" />

## Disabling the input

`disabled` draws the box with a gray background in light mode and no focus ring.
`disabled` styles the box only, so disable the input as well.
The example draws a disabled username input holding `ada_l`.

<Example name="support/input-wrapper/disabled" />

## Adding actions

`prefixActions` and `suffixActions` take a list of actions, which [Action features](../actions/actions.md) explains, and draw their buttons in the prefix and in the suffix.

The buttons sit before the icon and the text in the prefix and after them in the suffix.

The box leaves out an action that is not visible, and draws no prefix or suffix that holds only such actions.
The example passes the actions of a field whose class takes `prefixAction()` and `suffixAction()`, as [Field features](../forms/fields.md#adding-affixes) explains.

<Example name="support/input-wrapper/actions" no-preview />
