---
title: Icon button
description: Draw a button that shows only an icon in any Twig template, as a link or as the submit button of a form.
---

`<twig:SylamentSupport:IconButton>` is a [Twig component](https://symfony.com/bundles/ux-twig-component/current/index.html) of the support package (`sylament/support`) that draws a button holding an icon and no text.
Write it in any Twig template of your application, a panel page's included.

`icon` names the icon, as [Icons](../styling/icons.md#naming-an-icon) explains, and `label` names the button for a screen reader.
The example draws a button with a pencil icon.

<Example name="support/icon-button/icon-button" />

To run an action on a click, give the tag the attributes that [Button](button.md#running-an-action-on-a-click) takes.

| Prop | What it does |
| --- | --- |
| `iconAlias` | Draws the icon that replaces this alias, and the one in `icon` while nothing replaces it, as [Icons](../styling/icons.md#replacing-sylaments-icons) explains |

## Labeling the button

`label` is the button's accessible name, because the icon alone tells a screen reader nothing.
It also sets the button's `title`, so the browser shows it as a tooltip when the user rests the pointer on the button.
The example draws a search button and a filter button, and resting the pointer on either shows its label.

<Example name="support/icon-button/label" />

## Coloring the button

`color` sets the icon's color by a name, `'primary'` unless you set it, as [Colors](../styling/colors.md#what-a-color-can-be) explains.
`'gray'` draws a neutral icon.
The example draws a red delete button beside a neutral close button.

<Example name="support/icon-button/color" />

## Sizing the button

`size` makes the button smaller or larger, from `'xs'` through `'sm'`, the default `'md'` and `'lg'` to `'xl'`.
The icon follows the size: small on `'xs'`, large on `'lg'` and `'xl'`, and medium on `'sm'` and `'md'`.
The example draws the same button at `'xs'`, `'md'` and `'xl'`.

<Example name="support/icon-button/size" />

`iconSize` sets the icon's size apart from the button's, from `'xs'` to `'2xl'`.
The example draws a medium button with a large icon.

<Example name="support/icon-button/icon-size" />

## Rendering the button as a link

`tag="a"` renders the button as a link to the URL in `href`.
`target="_blank"` opens the URL in a new tab.
The example draws a button that opens Symfony's documentation in a new tab.

<Example name="support/icon-button/link" />

## Submitting a form

`type` is `'button'` unless you set it, so a button inside a form does not submit it.
`type="submit"` makes the button submit the form it sits in.
The example renders a form built with Symfony's [Forms](https://symfony.com/doc/current/forms.html) and a save button that submits it.

<Example name="support/icon-button/form" no-preview />

| Prop | What it does |
| --- | --- |
| `formId` | Makes a `type="submit"` button outside a form submit the form whose `id` it names |

## Disabling the button

`disabled` dims the button and stops the user from pressing it.
The example draws a disabled delete button.

<Example name="support/icon-button/disabled" />

A link rendered by `tag="a"` takes `aria-disabled="true"` and ignores the pointer, but the keyboard still follows its `href`.
Leave out its `href` to keep the user from following it.
