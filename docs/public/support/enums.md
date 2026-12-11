---
title: Enums
description: Give the cases of your enums the labels, colors, icons and descriptions that components show for them.
---

Four interfaces of the support package (`sylament/support`) let a backed enum give each case the label, color, icon and description that components show.

The interfaces live in the `Sylament\Support\Contracts` namespace.
Implement one on the enum, then hand the enum to a component.
Pass its class name to an option field's `options()`, as [Select](../forms/select.md#taking-the-options-from-an-enum) shows, or show a case as the state of a table column.

`HasLabel` gives each case the text the user reads.
The example shows a visibility field whose options are the cases of a `PostVisibility` enum, each labeled by its `getLabel()` method.
Submit it with "Anyone with the link" selected, and your code receives `'visibility' => PostVisibility::Unlisted`.

<Example name="support/enums/label" submit />

## Labeling the cases

`HasLabel` declares `getLabel()`, which returns the text a component shows for a case.

`Select`, `Radio`, `CheckboxList`, `ToggleButtons` and a table's `SelectColumn` label their options with it.
The field pages are [Select](../forms/select.md), [Radio](../forms/radio.md), [Checkbox list](../forms/checkbox-list.md) and [Toggle buttons](../forms/toggle-buttons.md).
A `TextColumn` labels a cell whose state is a case, and a table group labels its title, as [Grouping](../tables/grouping.md#setting-a-groups-title) explains.
An `IconColumn` reads it as the text a screen reader announces for a case's icon.
The column pages are [Select column](../tables/select-column.md), [Text column](../tables/text-column.md) and [Icon column](../tables/icon-column.md).
A panel's navigation group named by a case takes its label too, as [Navigation](../panels/navigation.md#grouping-the-entries) explains.

An enum can implement Symfony's `TranslatableInterface` instead, and each component labels its cases by their translation.

Without either interface, an option shows the case's name, such as `Unlisted`, and a `TextColumn` shows the case's backing value, such as `unlisted`.

`getLabel()` can return a message, such as one made by Symfony's `t()`, and the component translates it into the user's locale, as [Text](text.md#translating-a-text) explains.
The example labels the cases of a `CommentStatus` enum with messages, and the radio field shows each translated label.

<Example name="support/enums/translated-label" />

The preview has no translations, so each label shows its message as written.

## Coloring the cases

`HasColor` declares `getColor()`, which returns the color of a case: a color name such as `'success'`, or a palette constant or shade map, as [Colors](../styling/colors.md#what-a-color-can-be) describes.

`ToggleButtons` paints the selected option's button in its case's color.
A `TextColumn` paints a cell whose state is a case, and an `IconColumn` paints the case's icon, as [Column features](../tables/columns.md#coloring-the-value) explains.

A color map the field sets through `colors()`, as [Toggle buttons](../forms/toggle-buttons.md#coloring-the-options) shows, replaces the enum's colors for every option, the options it leaves out included.
A column's own `color()` wins over the case's color in each cell it colors.

The example colors the options of a `ReviewDecision` enum, and selecting one paints its button green to approve, amber to revise or red to reject.

<Example name="support/enums/color" />

## Giving the cases icons

`HasIcon` declares `getIcon()`, which returns the icon of a case, named as [Icons](../styling/icons.md#naming-an-icon) describes.

`ToggleButtons` shows it on each option's button.
A `TextColumn` shows it beside the text of a cell whose state is a case, as [Text column](../tables/text-column.md#adding-an-icon) explains.
An `IconColumn` shows it as the cell's icon.
A panel's navigation group named by a case shows it beside the group's label.

An icon map the field sets through `icons()`, as [Toggle buttons](../forms/toggle-buttons.md#giving-the-options-icons) shows, replaces the enum's icons for every option, the options it leaves out included.
A column's own `icon()` wins over the case's icon in each cell it sets one for.

The example gives each case of a `PostLayout` enum an icon on its button.

<Example name="support/enums/icon" />

## Describing the cases

`HasDescription` declares `getDescription()`, which returns a line of text a field shows under a case's label.

`Radio` and `CheckboxList` show it under each option.

A case whose `getDescription()` returns `null` shows no description.

Like a label, a description can be a message, which the field translates.

Descriptions the field sets through `descriptions()`, as [Radio](../forms/radio.md#describing-the-options) shows, replace the enum's descriptions for every option, the options they leave out included.

The example describes each case of a `CommentPolicy` enum under its radio option.

<Example name="support/enums/description" />

## Collapsing the cases' navigation groups

`Collapsible` declares `isCollapsible()` and `isCollapsed()`, which decide whether the user can collapse a panel's navigation group named by a case, and whether it starts collapsed.

A panel reads them for the groups it takes from an enum class passed to its `navigationGroups()`, as [Navigation](../panels/navigation.md#ordering-and-labeling-the-groups) explains.
Without the interface, such a group starts expanded, and it can collapse unless the panel's `collapsibleNavigationGroups(false)` turns collapsing off, as [Navigation](../panels/navigation.md#collapsing-a-group) explains.

The example lets every group of a `NavigationSection` enum collapse, and starts the `Settings` group collapsed.

<Example name="support/enums/collapsible" no-preview />
