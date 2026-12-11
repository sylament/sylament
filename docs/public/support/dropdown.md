---
title: Dropdown
description: Draw a dropdown of items under a trigger in any Twig template, with colors, icons, badges, groups and submenus.
---

`<twig:SylamentSupport:Dropdown>` is a [Twig component](https://symfony.com/bundles/ux-twig-component/current/index.html) of the support package (`sylament/support`) that draws a trigger and a panel.
The panel opens under the trigger when the user clicks it.
Write it in any Twig template of your application; an action group draws this dropdown for you, as [Action group](../actions/action-group.md) explains.

Fill the tag's `trigger` and `content` slots with `<twig:block>`: `trigger` holds what the user clicks, and `content` holds the panel.
A `<twig:SylamentSupport:DropdownItem>` is one row of the panel, and its body is its label.
The example draws an Actions button that opens a panel with an Edit item and a Duplicate item.

<Example name="support/dropdown/dropdown" />

The panel closes when the user clicks outside the dropdown or moves focus out of it.
It also closes when the user presses Escape, which moves focus back to the trigger.

## Adding items

`<twig:SylamentSupport:DropdownItem>` draws one row of the panel as a `button`.
`tag="a"` renders the item as a link to the URL in `href`, and `target="_blank"` opens the URL in a new tab.
The example draws a Read the documentation item that opens Symfony's documentation in a new tab.
A Report a problem item below it is a button.

<Example name="support/dropdown/link" />

An item takes the attributes that run an action on a click, as [Button](button.md#running-an-action-on-a-click) explains.
Every other attribute you give it lands on the row's element.

`disabled` dims the item and stops the user from pressing it.
The example draws an Edit item above a disabled Delete item.

<Example name="support/dropdown/disabled" />

A disabled link rendered by `tag="a"` takes `aria-disabled="true"` and stops only the pointer.
Leave out its `href` to keep the user from following it with the keyboard.

| Prop | What it does |
| --- | --- |
| `type` | Sets the `type` of a button item, `'button'` unless you set it; `type="submit"` makes the item submit the form it sits in |
| `formId` | Makes a `type="submit"` item outside a form submit the form whose `id` it names |

## Coloring an item

`color` sets the item's color by a name, `'gray'` unless you set it, as [Colors](../styling/colors.md#what-a-color-can-be) explains.
The label takes the color, and hovering the item or reaching it with the keyboard fills its row with a light shade of it.
`'gray'` draws a neutral item.
The example draws a neutral Edit item above a red Delete item.

<Example name="support/dropdown/color" />

## Adding an icon to an item

`icon` draws an icon before the item's label, by the icon's name, as [Icons](../styling/icons.md#naming-an-icon) explains.
The example draws an Edit item with a pencil icon and a Delete item with a trash icon.

<Example name="support/dropdown/icon" />

`iconSize` sets the icon's size, from `'xs'` to `'2xl'`, `'md'` unless you set it.
The example draws an Edit item with a large pencil icon.

<Example name="support/dropdown/icon-size" />

| Prop | What it does |
| --- | --- |
| `iconAlias` | Draws the icon that replaces this alias in place of the one in `icon`, which must still be set, as [Icons](../styling/icons.md#replacing-sylaments-icons) explains |

## Grouping items

`sy-dropdown-list` is the class of an element that groups items: write it on a `div` around them.
A group insets its items from the panel's edge, and the panel draws a divider between two adjacent groups, never above the first.
The example draws a group of Edit and Duplicate items above a group holding a red Delete item.

<Example name="support/dropdown/list" />

## Adding a header

`<twig:SylamentSupport:DropdownHeader>` draws a heading row in the panel, usually above its first group, and its body is the label.
`icon` draws an icon before the label, named as for an item.
The example draws an Ada Lovelace header with a user icon above a group of two items.

<Example name="support/dropdown/header" />

`iconSize` sets the icon's size the way an item's does, `'md'` unless you set it.
The example draws the header's icon large.

<Example name="support/dropdown/header-icon-size" />

| Prop | What it does |
| --- | --- |
| `tag` | Sets the element the header renders as, `'div'` unless you set it |

## Adding a badge to an item

`badge` draws a [Badge](badge.md) after an item's label, holding the text you give it.
A badge of `0` is drawn, and an empty one is not.
The example draws an In review item with a badge that counts three posts.

<Example name="support/dropdown/badge" />

`badgeColor` sets the badge's color by a name, `'primary'` unless you set it.
The example draws the badge in the warning color.

<Example name="support/dropdown/badge-color" />

`badgeTooltip` sets the badge's `title`, which the browser shows as a tooltip when the user hovers the badge.
The example gives the badge a tooltip that says what it counts.

<Example name="support/dropdown/badge-tooltip" />

## Marking an item as selected

`sy-selected` is a class you give an item to mark it as the current one.
Its row keeps the fill that hovering gives it, in the item's color.
A disabled item ignores the class.
The example marks the Published item as the current one.

<Example name="support/dropdown/selected" />

## Placing the dropdown

`placement` sets the side of the trigger the panel opens on and how it aligns with the trigger, `'bottom-start'` unless you set it.
It takes one of the placements of Floating UI's [computePosition](https://floating-ui.com/docs/computePosition#placement), the function that positions the panel.
The example opens the panel below the trigger, with the right edges of both aligned.

<Example name="support/dropdown/placement" />

`offset` sets the distance between the trigger and the panel in pixels, `8` unless you set it.
The example opens the panel 24 pixels below the trigger.

<Example name="support/dropdown/offset" />

| Prop | What it does |
| --- | --- |
| `flip` | Moves the panel to another placement when it overflows the viewport or a clipping ancestor, `true` unless you set it; `:flip="false"` keeps `placement` |

## Sizing the dropdown

`width` sets the panel's width as a CSS length, as wide as its widest item unless you set it.
The example opens a panel 20 rem wide.

<Example name="support/dropdown/width" />

`maxHeight` sets the panel's maximum height as a CSS length, and the panel scrolls once its items are taller; without `maxHeight` it never scrolls.
The example caps the panel at 7 rem, so the five items scroll.

<Example name="support/dropdown/max-height" />

## Nesting a dropdown

A `Dropdown` written as a row of another dropdown's panel opens a submenu.
Its `trigger` is an item, and `placement="right-start"` opens it beside the parent panel.
Each dropdown closes on its own, so Escape closes one level at a time.
The example draws an Actions dropdown whose Export item opens a submenu with an As CSV item and an As PDF item.

<Example name="support/dropdown/nested" />

A parent panel with `maxHeight` scrolls, which clips a submenu inside it; give the submenu `teleport`.

## Escaping a clipping container

`teleport` positions the panel against the viewport instead of against its dropdown, so an ancestor with `overflow: hidden` no longer clips it.
The example draws two dropdowns in boxes that clip their content.
The box cuts off the panel of the Clipped one, and the panel of the Teleported one opens over the box.

<Example name="support/dropdown/teleport" />

A `transform`, `filter` or `perspective` on an ancestor of the dropdown brings the clipping back.
