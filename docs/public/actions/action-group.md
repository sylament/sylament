---
title: Action group
description: Collect actions behind one button that opens a dropdown.
---

`ActionGroup` is a component of the actions package (`sylament/actions`) that gathers actions behind one trigger, which opens a dropdown with a row for each action.
Create one with `ActionGroup::make()` and a list of actions and other groups; [Action features](actions.md) explains the actions.
Place it where actions go, such as the row of an `Actions` component, as [Actions](../schemas/actions.md) explains.
The trigger is a gray icon button with a vertical ellipsis, and the group draws the panel as a [Dropdown](../support/dropdown.md).
The trigger's label is "Actions", which names the button for screen readers and shows when the user rests the pointer on it.
A group whose actions are all hidden is hidden too.
A group caches no answer, so in a table it asks each action whether it is hidden again for every row, and an action with `authorize()` asks the voters each time.
Keep a group of authorized actions short, and keep each voter cheap.
Give each action of a group, nested groups included, its own name: a group that holds two actions of one name throws an exception naming it.
The example groups a Publish, an Archive and a Duplicate action.
Click the ellipsis button and then an action, and the action's notification appears.

<Example name="actions/action-group/simple" />

## Drawing the trigger as a button or a link

`button()` draws the trigger as a button that shows the group's label, and `link()` draws it as a link.
`iconButton()` draws the default icon button, for a group whose class draws another trigger, such as `BulkActionGroup`, which [Grouping bulk actions](#grouping-bulk-actions) explains.

`label()` sets the trigger's text, "Actions" unless you set it, as [Action features](actions.md#labeling-an-action) explains.
`icon()` gives the trigger an icon, as [Icons](../styling/icons.md#naming-an-icon) explains.
The button and the link draw no icon unless you set one, and the icon button draws the ellipsis unless you set another.
`color()` colors the trigger, gray unless you set one, as [Colors](../styling/colors.md#coloring-a-component) explains.
`size()` sizes it, medium unless you or its host set another, as [Action features](actions.md#sizing-an-action) explains.
The example draws a primary button labeled Post actions with a horizontal ellipsis icon.

<Example name="actions/action-group/button" />

The link draws the group's `tooltip()`, as [Action features](actions.md#adding-a-tooltip) explains.
It also draws the group's `iconSize()`, as [Icons](../styling/icons.md#sizing-an-icon) explains.
The example draws a link labeled More with a large chevron icon, and its tooltip reads "Publish or archive the post".

<Example name="actions/action-group/link" />

## Grouping bulk actions

`BulkActionGroup` is an `ActionGroup` for the toolbar of a table, and it takes every method of `ActionGroup`.
It holds bulk actions in one button that reads "Bulk actions", draws the ellipsis icon and is gray.
The table shows the button once the user ticks a row.
List the group in `toolbarActions()`, as [Table actions](../tables/actions.md#adding-bulk-actions) explains, which also explains `groupedBulkActions()`, the shorthand that wraps a list of actions in one.
[Bulk actions](bulk-actions.md) explains the actions it holds.
The example groups a Publish and an Archive bulk action.
Tick two posts, open Bulk actions and click Publish, and the notification reads "Posts published".

<Example name="actions/action-group/bulk" record="Post" />

The preview binds the table to the blog's posts.

The example gives the group `iconButton()`, so the ellipsis icon button shows once the user ticks a post.

<Example name="actions/action-group/bulk-icon-button" record="Post" />

The preview binds the table to the blog's posts.

## Nesting action groups

A group in a group's list draws as a row of the dropdown, labeled with its own label.
The row opens the nested group's own dropdown to its right.
The example nests an Export group with an As CSV and an As PDF action between Publish and Archive.
Click the ellipsis button, then Export, and the two export actions open beside the row.

<Example name="actions/action-group/nested" />

## Changing an action's icon in the dropdown

`groupedIcon()` sets the icon an action or a nested group draws as a row of a dropdown.
An action can then draw an icon in a group and none as a button.
A row draws `icon()` when the action sets one, so `groupedIcon()` draws only while `icon()` is unset.
The example gives Preview, Duplicate and Delete an icon each in the dropdown.

<Example name="actions/action-group/grouped-icon" />

| Method | What it does |
| --- | --- |
| `grouped()` | Draws an action as a row of a dropdown, which a group already does for each of its actions |

## Showing the actions without a dropdown

`dropdown(false)` draws the group's visible actions side by side as buttons, in place of the trigger and the dropdown.
The example draws Publish, Archive and Duplicate as three buttons in a row.

<Example name="actions/action-group/inline" />

A group with `dropdown(false)` inside a group that has a dropdown draws its actions as a section of the parent's panel.
Dividers set the section apart from the rows around it.
The example sets Archive and Duplicate apart from Publish and Delete.

<Example name="actions/action-group/inline-section" />

## Placing the dropdown

`dropdownPlacement()` sets the side of the trigger the panel opens on and how it aligns with the trigger.
The placement is `'bottom-start'` unless you or the group's host set another.
A nested group's panel opens at `'right-start'`.
[Dropdown](../support/dropdown.md#placing-the-dropdown) explains the placements it takes.
The example opens the panel above the trigger, with the start edges of both aligned.

<Example name="actions/action-group/placement" />

`dropdownOffset()` sets the distance between the trigger and the panel in pixels, `8` unless you set it.
The example opens the panel 24 pixels below the trigger.

<Example name="actions/action-group/offset" />

| Method | What it does |
| --- | --- |
| `dropdownFlip()` | Moves the panel to another placement when it overflows the viewport, `true` unless you set it; `dropdownFlip(false)` keeps the placement |

## Sizing the dropdown

`dropdownWidth()` sets the panel's width as a CSS length, as wide as its widest row unless you set it.
The example opens a panel 20 rem wide.

<Example name="actions/action-group/width" />

`dropdownMaxHeight()` sets the panel's maximum height as a CSS length, and the panel scrolls once its rows are taller.
The example caps the panel at 7 rem, so the five rows scroll.

<Example name="actions/action-group/max-height" />

## Teleporting the dropdown out of a clipping container

`dropdownTeleport()` positions the panel against the viewport, so an ancestor that clips its content no longer clips it, as [Dropdown](../support/dropdown.md#escaping-a-clipping-container) explains.
A parent group with `dropdownMaxHeight()` scrolls, which clips the panel of a group nested in it, so give the nested group `dropdownTeleport()`.
The example caps the parent's panel at 7 rem and teleports the Export group's panel, so the submenu is not clipped.

<Example name="actions/action-group/teleport" />

## Adding attributes to the dropdown

`extraDropdownAttributes()` adds HTML attributes to the element that wraps the trigger and the panel.
The group's `extraAttributes()` adds them to the trigger instead, as [Action features](actions.md#drawing-the-action-as-a-button-or-a-link) explains.
A `class` joins the element's own classes, and a later call replaces the attributes of an earlier one unless it passes `merge: true`.
The example draws a dashed border around the wrapping element.

<Example name="actions/action-group/extra-attributes" />
