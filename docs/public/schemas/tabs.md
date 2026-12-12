---
title: Tabs
description: Split a schema's components into tabs, with icons, badges and a remembered active tab.
---

`Tabs` is a schema component that splits the components of a schema into tabs, and the schemas package (`sylament/schemas`) provides it.

Create one with `Tabs::make()`, whose optional argument labels the row of tabs for assistive technology.
`tabs()` takes the tabs, each made with `Tab::make()` and the label of its button, and the components in a tab's panel go in its `components()`.
The example splits a form into a Profile tab and a Security tab, with the first one active.

<Example name="schemas/tabs/simple" />

The row of tabs is the Twig component [Tabs](../support/tabs.md), and switching tabs happens in the browser with no request.
An inactive tab's panel stays in the page, so its fields are submitted and validated like the fields of the active tab.
After a failed validation, the page opens the tab that holds the first error and scrolls to its field.

`translateLabel()` takes a string label of the Tabs or a tab as a key of the `messages` domain, as [Text](../support/text.md#translating-a-text) explains.

Like every schema component, `Tabs` and `Tab` take the names [Component features](components.md) explains, such as `hidden()`, `disabled()`, `record()` and `extraAttributes()`.
`statePath()` on a tab nests the state of its fields under a key, as [Field lifecycle](../forms/field-lifecycle.md#nesting-the-state-under-a-key) explains.

`startRenderHooks()` and `endRenderHooks()` draw hook positions of your own at the start and the end of the tab strip, as [Render hooks](../customization/render-hooks.md#adding-a-hook-position-to-a-schema) explains.

## Adding an icon to a tab

`icon()` draws an icon before a tab's label, named as [Icons](../styling/icons.md#naming-an-icon) describes.
`iconPosition()` moves it after the label with `IconPosition::After`, as [Icons](../styling/icons.md#positioning-an-icon) describes.
The example draws a user icon before the Profile label and an envelope icon after the Notifications label.

<Example name="schemas/tabs/icon" />

## Adding a badge to a tab

`badge()` draws a badge after a tab's label.
A number is cast to text, so `badge(0)` draws 0.
`badgeColor()` colors the badge, as [Colors](../styling/colors.md#what-a-color-can-be) describes, and the default is `primary`.
The example gives the Tasks tab a badge of 5, which the closure colors amber, the `warning` color.
The closure returns gray for a badge of 3 or fewer.

<Example name="schemas/tabs/badge" />

<UtilityInjection set="layout" extras="Tab::badgeColor" />

`badgeIcon()` draws an icon inside the badge, and `badgeIconPosition()` moves it after the text with `IconPosition::After`.
The example draws an envelope after the 2 in the Inbox badge.

<Example name="schemas/tabs/badge-icon" />

`badgeTooltip()` sets the text the browser shows when the user hovers the badge.
The example shows "2 unread messages" when the user hovers the Inbox badge.

<Example name="schemas/tabs/badge-tooltip" />

## Choosing the active tab

`activeTab()` sets which tab is active when the page loads, by its position counted from 1.
It counts the tabs the user can see, so a tab that `hidden()` hides takes no position, as [Component features](components.md#hiding-a-component) explains.
Without it, the first tab is active.
A tab the user remembered with `persistTab()` or `persistTabInQueryString()` wins over it.
The example opens the Security tab, the second one.

<Example name="schemas/tabs/active-tab" />

## Remembering the active tab

`persistTab()` stores the tab the user opens in the browser's local storage, and reopens it the next time the page loads.
In the example, open the Security tab and reload the page, and the Security tab opens again.

<Example name="schemas/tabs/persist-tab" />

The Tabs must have a label, or an `id()` or a `key()` as [Component features](components.md#adding-attributes-to-a-component) explains, because the stored tab belongs to the Tabs' id.

A tab is stored by its key, which comes from its label.
A translated label therefore gives each language its own stored tab, unless the tab has a `key()`.

| Method | What it does |
| --- | --- |
| `persistTabInQueryString()` | Writes the active tab's key to the `tab` query parameter, or to the one you pass, and opens the tab the URL names. Give a second Tabs on the page its own parameter. |

## Stacking the tabs vertically

`vertical()` stacks the tab buttons in a column at the start of the Tabs, with the active panel beside it.
The example stacks the Profile and Security tabs in a column, with the Profile panel beside them.

<Example name="schemas/tabs/vertical" />

## Showing the tabs without a container

`Tabs` is contained by default: one card holds the row of tabs and the active panel.
`contained(false)` draws the row as a card of its own, with the active panel beneath it and outside any card.
The example draws the Profile and Security tabs as a card of their own, with the Profile panel beneath it.

<Example name="schemas/tabs/contained" />

## Collapsing tabs that do not fit instead of scrolling

A row of tabs wider than its container scrolls sideways.
`scrollable(false)` moves the tabs that do not fit into a dropdown behind a button with an ellipsis instead.
The page measures the row when it loads and when the window is resized.
The example has six tabs with long labels, so the last ones sit in the dropdown, and narrowing the window moves more of them there.

<Example name="schemas/tabs/scrollable" />

## Loading a badge after the page renders

`lazyLoadedBadge()` defers a tab's badge, and the tab shows a loading indicator in its place.
Once the page has loaded, one request to your server evaluates the badge of every lazy tab, with its color, icon and tooltip.
The badge closure therefore runs on that request, so a costly count does not slow the page.
The example gives the Comments tab a badge from a closure that stands in for a database count.
The badge replaces the loading indicator a moment after the page loads.

<Example name="schemas/tabs/lazy-badge" />

The Tabs must have a label or a `key()`, because the request finds the Tabs by its key.

## Binding the active tab to a Live Component property

`liveComponentProperty()` hands the choice of the active tab to a Live Component of your own.
It takes the name of a writable `LiveProp`.
Each tab button writes the tab's key in the array you pass to `tabs()` into that property.
The Tabs renders the tab whose key the property holds.
Only the active tab's panel is in the page, and every switch is a request to your server.

In this mode the Tabs ignores `activeTab()`, `persistTab()`, `persistTabInQueryString()` and `scrollable(false)`, and a lazy badge is drawn with the page.
The fields of the other tabs are still validated, but a failed validation opens no tab.
[Rendering a schema in a Live Component](../live-components/schemas.md) explains the component that holds the schema.
The example keys the tabs `profile` and `security`.
Each tab button writes its key into the `activeTab` property, which starts on `profile`.

<Example name="schemas/tabs/live-component-property" no-preview />
