---
title: Button
description: Draw a button in any Twig template, as a link or as the submit button of a form.
---

`<twig:SylamentSupport:Button>` is a [Twig component](https://symfony.com/bundles/ux-twig-component/current/index.html) of the support package (`sylament/support`) that draws a button.
Write it in any Twig template of your application, a panel page's included.
An action draws the same button for you, as [Action features](../actions/actions.md#drawing-the-action-as-a-button-or-a-link) explains.

The tag's body is the button's label.
The example draws a Save button in the primary color.

<Example name="support/button/button" />

## Running an action on a click

`live_action()` spread into the tag runs an action of the [Live Component](https://symfony.com/bundles/ux-live-component/current/index.html) whose template draws the button, when the user clicks it.
The example draws an Archive button that calls the component's `archive` action.

<Example name="support/button/live-action" no-preview />

`stimulus_action()` of [StimulusBundle](https://symfony.com/bundles/StimulusBundle/current/index.html) runs a Stimulus controller's method the same way, and every other attribute you give the tag lands on the button's element.

## Coloring the button

`color` sets the button's color by a name, `'primary'` unless you set it, as [Colors](../styling/colors.md#what-a-color-can-be) explains.
`'gray'` draws a neutral button, the look of a secondary choice.
The example draws a red Delete button beside a neutral Cancel button.

<Example name="support/button/color" />

## Outlining the button

`outlined` draws the button with a ring and a label in its color, and no fill.
The example draws an outlined Preview button in the primary color.

<Example name="support/button/outlined" />

## Adding an icon

`icon` draws an icon before the label, by the icon's name, as [Icons](../styling/icons.md#naming-an-icon) explains.
The example draws an Edit button with a pencil icon.

<Example name="support/button/icon" />

`iconPosition="after"` draws the icon after the label.
The example draws a View the invoice button with an external-link icon after its label.

<Example name="support/button/icon-position" />

`iconSize` sets the icon's size, from `'xs'` to `'2xl'`.
The example draws an Edit button with a large pencil icon.

<Example name="support/button/icon-size" />

| Prop | What it does |
| --- | --- |
| `iconAlias` | Draws the icon that replaces this alias in place of the one in `icon`, which must still be set, as [Icons](../styling/icons.md#replacing-sylaments-icons) explains |

## Sizing the button

`size` makes the button smaller or larger, from `'xs'` through `'sm'`, the default `'md'` and `'lg'` to `'xl'`.
The example draws a small and a large Save button.

<Example name="support/button/size" />

## Rendering the button as a link

`tag="a"` renders the button as a link to the URL in `href`.
`target="_blank"` opens the URL in a new tab.
The example draws a button that opens Symfony's documentation in a new tab.

<Example name="support/button/link" />

## Submitting a form

`type="submit"` makes the button submit the form it sits in.
The example renders a form built with Symfony's [Forms](https://symfony.com/doc/current/forms.html) and a Save button that submits it.

<Example name="support/button/form" no-preview />

| Prop | What it does |
| --- | --- |
| `formId` | Makes a `type="submit"` button outside a form submit the form whose `id` it names |

## Disabling the button

`disabled` dims the button and stops the user from pressing it.
The example draws a disabled Publish button.

<Example name="support/button/disabled" />

A link rendered by `tag="a"` takes `aria-disabled="true"` and ignores the pointer, but the keyboard still follows its `href`.
Leave out the `href` of a disabled link to keep the user from following it.

## Joining buttons into a group

`sy-btn-group` joins the `<twig:SylamentSupport:Button>` tags directly inside an element of yours into one row, with a shared ring and only its outer corners rounded.
Write it on the element around the tags, beside the `sy` class.
`sy` gives an element of yours Sylament's reset, as [CSS classes and tokens](../customization/css.md#how-the-classes-are-named) explains.
The example draws three gray buttons that pick a calendar's view: Day, Week and Month.

<Example name="support/button/group" />
