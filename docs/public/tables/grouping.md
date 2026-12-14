---
title: Grouping
description: List a table's rows under a heading per value, with groups the user chooses, folds and summarizes, and keys you compute.
---

Grouping lists a table's rows under a heading for each value of a property, and the tables package (`sylament/tables`) provides it.
`groups()` takes the groups the user can choose from.
A name in the list is the property path of the record that the group reads.
A path through a to-one relation, such as `author.name`, works too.
The user chooses a group in the Group by select of the table's toolbar, and a second select then sets the direction of the groups.

The group orders the rows first, so a sort the user chose and the default sort, which [Records](records.md#sorting-by-default) explains, order the rows inside each group.

Each heading holds the group's label, a colon and the value, such as `Status: draft`.

A group that continues onto the next page opens that page with its heading again.

The example lets the user choose Status in the Group by select, which lists the posts under `Status: draft`, `Status: in_review` and `Status: published`.

<Example name="tables/grouping/groups" record="Post" />

The preview binds the table to the blog's posts.

## Grouping the records by default

`defaultGroup()` takes the name of a group that `groups()` offers, and the table opens grouped by it.
The Group by select shows that group, and the user can choose `-` to ungroup the table.
A name that `groups()` does not offer groups the table whenever the user chooses no other group, and the Group by select then shows `-`.
To default to a group that `groups()` offers, pass its name; a `Group` passed here must be the one `groups()` holds.
The example opens the posts grouped by status, and the user can choose the author or no grouping.

<Example name="tables/grouping/default-group" record="Post" />

The preview binds the table to the blog's posts.

## Labeling a group

`Group::make()` creates a group from the name of the property path it reads, and the name must not hold a colon.
`label()` sets the text that the Group by select and every heading show.
Without a label, a group shows its name in words, or for a path the relation before the property.
For example, `publishedAt` reads Published at, and `author.name` reads Author.
When the user chooses Written by in the Group by select, the posts list under headings such as `Written by: Ada Lovelace`.

<Example name="tables/grouping/label" record="Post" />

The preview binds the table to the blog's posts.

| Method | What it does |
| --- | --- |
| `column()` | Reads the group's value from a property other than its name, so two groups can read one property |

## Setting a group's title

`getTitleFromRecordUsing()` sets the title that a group's heading shows after the label, in place of the grouped value.
A closure returns the title of the row's group, and a case of an enum that implements `HasLabel` shows its label, as [Enums](../support/enums.md#labeling-the-cases) explains.
A backed enum without `HasLabel` shows its backing value.
The example titles each status by a `PostStatus` case, so choosing Status shows the headings `Status: Draft`, `Status: In review` and `Status: Published`.

<Example name="tables/grouping/title-from-record" record="Post" />

The preview binds the table to the blog's posts.

<UtilityInjection set="group" extras="Group::getTitleFromRecordUsing" />

`titlePrefixedWithLabel(false)` drops the label and the colon from every heading.
When the user chooses Status in the Group by select, the headings read `draft`, `in_review` and `published`.

<Example name="tables/grouping/title-without-label" record="Post" />

The preview binds the table to the blog's posts.

## Making groups collapsible

`collapsible()` on a group adds a button to each heading, and the user folds and unfolds a group by clicking the heading or the button.
The folded state lives in the browser, and it resets when the user chooses another group.
When the user chooses Status in the Group by select, each status heading shows the button.

<Example name="tables/grouping/collapsible" record="Post" />

The preview binds the table to the blog's posts.

`collapsedGroupsByDefault()` on the table opens every collapsible group folded, which shows only its heading.
When the user chooses Status in the Group by select, the status headings show with their rows folded until the user opens one.

<Example name="tables/grouping/collapsed-by-default" record="Post" />

The preview binds the table to the blog's posts.

## Adding a description to a group

`getDescriptionFromRecordUsing()` shows a line under a group's heading.
A heading shows the description of its group's first row on the page.
When the user chooses Author in the Group by select, each author's email shows under their heading.

<Example name="tables/grouping/description" record="Post" />

The preview binds the table to the blog's posts.

<UtilityInjection set="group" extras="Group::getDescriptionFromRecordUsing" />

## Grouping by date

`date()` groups a date or datetime property by day, and a heading shows the day in the table's default date format, which [Table](table.md#setting-the-default-formats) explains.
A title or key closure of such a group returns a date, a date string or, for the title, a `Markup`.
The example groups the posts by the day they were published.
Each of the twelve posts falls on a day of its own.
When the user chooses Published at, the first heading reads `Published at: Jan 5, 2026`.

<Example name="tables/grouping/date" record="Post" />

The preview binds the table to the blog's posts.

## Hiding the grouping settings

`groupingSettingsHidden()` removes the selects from the toolbar.
The group that `defaultGroup()` names still applies, and the user cannot change it.
The example lists the posts under their status with no select in the toolbar.

<Example name="tables/grouping/settings-hidden" record="Post" />

The preview binds the table to the blog's posts.

`groupingDirectionSettingHidden()` removes the direction select only, so the groups list in ascending order.
When the user chooses Status, the toolbar still shows the Group by select alone.

<Example name="tables/grouping/direction-hidden" record="Post" />

The preview binds the table to the blog's posts.

## Showing the grouping settings in a dropdown

`groupingSettingsInDropdownOnDesktop()` keeps the selects in a dropdown that an icon button opens, at every screen width.
Without it, the dropdown replaces the inline selects only below the `sm` width of 640 pixels.
The example shows the icon button, whose dropdown holds the labeled Group by select, and the Group direction select once the user chooses a group.

<Example name="tables/grouping/settings-in-dropdown" record="Post" />

The preview binds the table to the blog's posts.

`groupRecordsTriggerAction()` configures the button that opens the dropdown.
The closure receives the button as `$action` and returns it, and the action's own methods, which [Action features](../actions/actions.md) explains, restyle it.
The example shows a button labeled Group in place of the icon button.

<Example name="tables/grouping/trigger-action" record="Post" />

The preview binds the table to the blog's posts.

<UtilityInjection set="table" extras="Table::groupRecordsTriggerAction" />

## Showing only the groups' summaries

`groupsOnly()` lists no record, heading or checkbox while a group is in force.
Each group shows only its summary row, headed by the group's title.
The summary row of a group leaves out the column that the group reads.
`groupsOnly()` turns pagination off, so every group shows on one page with no pagination footer.
Pair `groupsOnly()` with `defaultGroup()`, since the table lists every record while no group is in force.
[Summaries](summaries.md#summarizing-a-column) explains `summarize()`.
The example sums the views of the posts of each status, which are 130 for `draft`, 1,370 for `in_review` and 9,610 for `published`.

<Example name="tables/grouping/groups-only" record="Post" />

The preview binds the table to the blog's posts.

## Keying groups by a computed value

`getKeyFromRecordUsing()` sets the key that identifies a group, and a closure returns it for a row.

`scopeQueryByKeyUsing()` narrows the query to the group of a key, for the group's summary row and its selection checkbox.
The closure receives the table's query as `$query`, whose root alias is `record` in a resource's query.
`$key` is `null` for the group of the rows with no value.
`scopeQueryByKeyUsing()` is required when the key differs from the property's value, and the group's summary or selection then throws without it.
The throw comes from one record of the group.
A key that merges several values passes when that record's value is the key, and the group then misses the rest.

A key sets no heading, so a computed key goes with `getTitleFromRecordUsing()`.

The example groups the posts by month of publication and sums the views of each month.
When the user chooses Month in the Group by select, page 1 lists January and February with four posts and a sum each.
The group of March continues onto page 2.

<Example name="tables/grouping/key-from-record" record="Post" />

The preview binds the table to the blog's posts, rooted at the alias `record`.

<UtilityInjection set="group" extras="Group::getKeyFromRecordUsing" />

<UtilityInjection set="group" extras="Group::scopeQueryByKeyUsing" />

| Method | What it does |
| --- | --- |
| `scopeQueryUsing()` | Narrows the query of a group's summary row from one record of the group, in place of `scopeQueryByKeyUsing()` |

## Ordering the groups

`orderQueryUsing()` sets how the query orders the rows by the group, in place of ordering by the group's property.
The order must keep the rows of each group together, or a heading repeats.

The closure hands `$direction` to Doctrine's `addOrderBy()` through `SortDirections::from()`.

The example lists the posts in review first, then the drafts and the published posts, an order neither direction of the statuses gives.
The user chooses Status in the Group by select, and page 1 holds the three posts in review, the three drafts and four published posts.

<Example name="tables/grouping/order-query" record="Post" />

The preview binds the table to the blog's posts, rooted at the alias `record`.

<UtilityInjection set="group" extras="Group::orderQueryUsing" />
