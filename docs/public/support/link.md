---
title: Link
description: Draw a link in any Twig template, or a button that looks like one.
---

`<twig:SylamentSupport:Link>` is a [Twig component](https://symfony.com/bundles/ux-twig-component/current/index.html) of the support package (`sylament/support`) that draws a link.
Write it in any Twig template of your application, a panel page's included.

The tag's body is the link's label, and `href` is the URL it opens.
The example draws a link to Symfony's documentation in the primary color, underlined while the user hovers over it.

<Example name="support/link/link" />

`target="_blank"` opens the URL in a new tab.
The example draws a link that opens the Symfony releases in a new tab.

<Example name="support/link/target" />

To draw a link that looks like a button, render a [Button](button.md#rendering-the-button-as-a-link) as a link.

## Coloring the link

`color` sets the link's color by a name, `'primary'` unless you set it, as [Colors](../styling/colors.md#what-a-color-can-be) explains.
`'gray'` draws a neutral link.
The example draws a red Delete the account link beside a neutral Back to the account link.

<Example name="support/link/color" />

## Adding an icon

`icon` draws an icon before the label, by the icon's name, as [Icons](../styling/icons.md#naming-an-icon) explains.
The example draws an Edit the post link with a pencil icon.

<Example name="support/link/icon" />

`iconPosition="after"` draws the icon after the label.
The example draws a Continue to checkout link with an arrow after its label.

<Example name="support/link/icon-position" />

`iconSize` sets the icon's size, from `'xs'` to `'2xl'`.
Unless you set it, the icon is `'sm'` on a link of size `'xs'` or `'sm'` and `'md'` on any other.
The example draws an Edit the post link with a large pencil icon.

<Example name="support/link/icon-size" />

| Prop | What it does |
| --- | --- |
| `iconAlias` | Draws the icon that replaces this alias in place of the one in `icon`, which must still be set, as [Icons](../styling/icons.md#replacing-sylaments-icons) explains |

## Sizing the link

`size` makes the link smaller, from the default `'md'` down to `'sm'` and `'xs'`, and `'lg'` and `'xl'` draw it as `'md'` does.
`'xs'` draws smaller text, and `'xs'` and `'sm'` draw a smaller icon, closer to the label.
The example draws a Privacy policy link in size `'xs'` and the same link in size `'md'`.

<Example name="support/link/size" />

## Setting the font weight

`weight` sets the font weight of the link, which is medium unless you set it.
It takes `'thin'`, `'extralight'`, `'light'`, `'normal'`, `'medium'`, `'semibold'`, `'bold'`, `'extrabold'` or `'black'`.
The example draws a Forgot your password? link in a light weight and the same link in a bold one.

<Example name="support/link/weight" />

## Hiding the label

`labelSrOnly` leaves the label out of the page and gives the link an `aria-label` holding the label's text, so a screen reader still announces it.
Set an `icon` as well, because the link otherwise draws nothing.
The example draws a link that shows only a pencil icon and is announced as Edit the post.

<Example name="support/link/label-sr-only" />

## Rendering the link as a button

`tag="button"` renders the link as a `<button>` element in the look of a link, for an action of your page rather than a URL.
The example draws a Show more comments button that looks like a link.

<Example name="support/link/button" />

The link, in either tag, runs an action on a click as [Button](button.md#running-an-action-on-a-click) explains.

`type="submit"` makes the button submit the form it sits in.
The example renders a form built with Symfony's [Forms](https://symfony.com/doc/current/forms.html) and a Subscribe link that submits it.

<Example name="support/link/form" no-preview />

`disabled` dims the link and makes it ignore the pointer, and on a `<button>` it also stops the keyboard.
The example draws a disabled Resend the email link.

<Example name="support/link/disabled" />

A link rendered by `tag="a"`, the default, takes `aria-disabled="true"` and ignores the pointer, but the keyboard still follows its `href`.
Leave out its `href` to keep the user from following it.

| Prop | What it does |
| --- | --- |
| `formId` | Makes a `type="submit"` link outside a form submit the form whose `id` it names |
