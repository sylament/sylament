---
title: Badge
description: Draw a badge in any Twig template, with a color, an icon or a delete button.
---

`<twig:SylamentSupport:Badge>` is a [Twig component](https://symfony.com/bundles/ux-twig-component/current/index.html) of the support package (`sylament/support`) that draws a badge, a small pill holding a short label such as a status.
Write it in any Twig template of your application, a panel page's included.
An action shown as a badge draws the same badge for you, as [Action features](../actions/actions.md#drawing-the-action-as-a-button-or-a-link) explains.

The tag's body is the badge's label.
The example draws a Published badge in the primary color.

<Example name="support/badge/badge" />

## Coloring the badge

`color` sets the badge's color by a name, `'primary'` unless you set it, as [Colors](../styling/colors.md#what-a-color-can-be) explains.
`'gray'` draws a neutral badge.
The example draws a green Published badge, an amber In review badge and a neutral Draft badge.

<Example name="support/badge/color" />

## Adding an icon

`icon` draws an icon beside the label, by the icon's name, as [Icons](../styling/icons.md#naming-an-icon) explains.
The icon sits before the label.
The example draws a Published badge with a check icon.

<Example name="support/badge/icon" />

`iconPosition="after"` draws the icon after the label.
The example draws a Needs review badge with a warning icon after its label.

<Example name="support/badge/icon-position" />

`iconSize` sets the icon's size, from `'xs'` to `'2xl'`, `'sm'` unless you set it.
The example draws a Published badge with a larger check icon.

<Example name="support/badge/icon-size" />

| Prop | What it does |
| --- | --- |
| `iconAlias` | Draws the icon that replaces this alias in place of the one in `icon`, which must still be set, as [Icons](../styling/icons.md#replacing-sylaments-icons) explains |

## Sizing the badge

`size` makes the badge smaller, with `'xs'` or `'sm'`; the default is `'md'`.
The example draws a New badge in each size, from the smallest to the default.

<Example name="support/badge/size" />

## Making the badge deletable

`deletable` draws a delete button, a small cross, inside the badge after its label.
It takes the place of an icon set to `iconPosition="after"`.
The example draws a deletable symfony badge.

<Example name="support/badge/deletable" />

The delete button does nothing by itself.
`deleteAttributes` passes it the attributes that make it act, such as the `live_action()` of a [Live Component](https://symfony.com/bundles/ux-live-component/current/index.html) or the `stimulus_action()` of [StimulusBundle](https://symfony.com/bundles/StimulusBundle/current/index.html).
The example removes a tag by calling the Live Component's `removeTag` action when the user clicks the cross.

<Example name="support/badge/delete-attributes" no-preview />

Leave `tag` at its default `span` on a deletable badge, because a button or a link cannot hold the delete button.

| Prop | What it does |
| --- | --- |
| `deleteLabel` | Sets the delete button's accessible name, `Remove` unless you set it |

## Hiding the label

`labelSrOnly` hides the label from view and keeps its text in a visually hidden `<span>` inside the badge, so a screen reader still reads it.
Pair it with `icon`, since the badge then shows nothing else.
The example draws a badge that shows only a check icon.

<Example name="support/badge/label-sr-only" />

## Rendering the badge as a link or a button

`tag="a"` renders the badge as a link to the URL in `href`.
`target="_blank"` opens the URL in a new tab.
The example draws a badge that opens Symfony's documentation in a new tab.

<Example name="support/badge/link" />

`tag="button"` renders the badge as a button.
The example draws an Archived badge that is a button.

<Example name="support/badge/button" />

A link or a button badge runs an action on a click as [Button](button.md#running-an-action-on-a-click) explains.

`disabled` dims the badge and stops the user from pressing it.
The example draws a disabled Archived badge that is a button.

<Example name="support/badge/disabled" />

A button badge takes the native `disabled` attribute, and every disabled badge takes `aria-disabled="true"`.
A disabled link renders without its `href`, so neither a click nor the keyboard follows it.

| Prop | What it does |
| --- | --- |
| `type` | Sets the `type` of a `tag="button"` badge, `'button'` unless you set it; `'submit'` makes it submit the form it sits in |
| `formId` | Makes a `tag="button"` badge with `type="submit"` outside a form submit the form whose `id` it names |
