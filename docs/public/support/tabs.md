---
title: Tabs
description: Draw a row of tabs in any Twig template, as buttons or as links, with icons and badges.
---

`<twig:SylamentSupport:Tabs>` is a [Twig component](https://symfony.com/bundles/ux-twig-component/current/index.html) of the support package (`sylament/support`) that draws a row of tabs, and `<twig:SylamentSupport:TabsItem>` draws one tab of it.
Write them in any Twig template of your application, a panel page's included; a schema's [Tabs](../schemas/tabs.md) component draws the same tabs for you.

`Tabs` only draws the row.
The body of `Tabs` fills its `content` slot, which holds the `TabsItem` tags of the row.
Your template or your code decides which tab is active and what a click shows.
A tab's body is its label.
`active` marks the current tab.
It gives the tab a gray background, colors its label and icon in the primary color and sets `aria-current` on it.
A row wider than its container scrolls sideways.
The example draws three tabs with the first one active.

<Example name="support/tabs/tabs" />

## Linking a tab to a URL

A tab is a `button` unless you set `tag`.
`tag="a"` renders it as a link to the URL in `href`, and `target="_blank"` opens the URL in a new tab.
The example draws two tabs that open Symfony's documentation of forms and validation in a new tab.

<Example name="support/tabs/link" />

A tab takes the attributes that run an action on a click, as [Button](button.md#running-an-action-on-a-click) explains.
Every other attribute you give it lands on the tab's element.

| Prop | What it does |
| --- | --- |
| `type` | Sets the `type` of a button tab, `'button'` unless you set it; `type="submit"` makes the tab submit the form it sits in |

## Adding an icon to a tab

`icon` draws an icon before the tab's label, by the icon's name, as [Icons](../styling/icons.md#naming-an-icon) explains.
The example draws a document icon on the Content tab, a speech-bubble icon on the Comments tab and a user icon on the Author tab.

<Example name="support/tabs/icon" />

`iconPosition="after"` draws the icon after the label.
The example draws a Symfony documentation tab with an external-link icon after its label.

<Example name="support/tabs/icon-position" />

| Prop | What it does |
| --- | --- |
| `iconAlias` | Draws the icon that replaces this alias in place of the one in `icon`, which must still be set, as [Icons](../styling/icons.md#replacing-sylaments-icons) explains |

## Adding a badge to a tab

`badge` draws a [Badge](badge.md) after the tab's label, small and holding the text you give it.
A badge of `0` is drawn, and an empty one is not.
The example draws a Comments tab with a badge that counts twelve comments.

<Example name="support/tabs/badge" />

`badgeColor` sets the badge's color by a name, `'primary'` unless you set it, as [Colors](../styling/colors.md#what-a-color-can-be) explains.
The example draws the badge in the warning color.

<Example name="support/tabs/badge-color" />

`badgeIcon` draws an icon in the badge, named as for a tab's `icon`, before the badge's text.
The example draws a warning icon in the badge.

<Example name="support/tabs/badge-icon" />

`badgeIconPosition="after"` draws the badge's icon after its text.
The example draws the warning icon after the twelve.

<Example name="support/tabs/badge-icon-position" />

`badgeTooltip` sets the badge's `title`, which the browser shows as a tooltip when the user hovers the badge.
The example gives the badge a tooltip that says what it counts.

<Example name="support/tabs/badge-tooltip" />

A `badge` slot, filled with `<twig:block name="badge">`, draws your own markup in place of the badge.
It takes precedence over `badge` and the props that style it.
The example draws a green New badge, which is a `Badge` of its own, after the Comments label.

<Example name="support/tabs/badge-slot" />

## Containing the tabs

The tabs are a card of their own, with a ring and a shadow.
`contained` draws them flat instead, with a border beneath the row, for tabs that sit inside a container of your own.
The example draws the three tabs flat.

<Example name="support/tabs/contained" />

## Stacking the tabs vertically

`vertical` stacks the tabs in a column, with each tab's label aligned to its start.
The example draws three tabs in a column.

<Example name="support/tabs/vertical" />

`contained` on vertical tabs draws the border on the end side of the column.
The example draws the same column flat.

<Example name="support/tabs/vertical-contained" />

## Labeling the tabs

`label` is the accessible name of the tabs; it is `'Tabs'` unless you set it.
The example names the tabs Post sections, which a screen reader announces.

<Example name="support/tabs/label" />

The preview looks as it does without a label.
