---
title: Sub-navigation
description: "Add a band of sibling pages to a page or to a resource's record pages, and place it."
---

Sub-navigation is a band of links to sibling pages that a page draws beside or above its content, and the panels package (`sylament/panels`) provides it.
It lets the user move between pages that belong together, such as the settings of one workspace.

Below the `md` breakpoint of Tailwind, 48 rem, every band is a dropdown button named after the active page.
From `md`, the band is a column or a row of tabs, as [Positioning the sub-navigation](#positioning-the-sub-navigation) explains.

A page returns the entries of its band from `getSubNavigation()`.
The example gives three settings pages one band, which `generateNavigationItems()` builds from their page classes, and General is its active entry.

<Example name="panels/sub-navigation/workspace" />

The preview frame is as wide as the docs column, so it draws the dropdown until a wide window gives the frame 48 rem.
Its panel registers the three pages, so its sidebar lists them too, behind the toggle.
A choice in the dropdown opens that page in the frame.

## Adding sub-navigation to a page

`getSubNavigation()` returns the entries of a page's band, a list of `NavigationItem` and `NavigationGroup` objects.
[Navigation](navigation.md#adding-links-to-the-navigation) explains `NavigationItem`, and [Navigation](navigation.md#ordering-and-labeling-the-groups) explains `NavigationGroup`.
A page draws no band until it overrides `getSubNavigation()`.
A `SimplePage`, which [Pages](pages.md#showing-a-page-without-the-sidebar) explains, draws none whatever it returns.

Every page of the band must return the entries, or the band disappears when the user opens a sibling that does not.
A parent class that overrides `getSubNavigation()` gives them to all its pages.

The band draws the items without a group first, then the groups.
An item takes the group its `group()` names, as [Navigation](navigation.md#grouping-the-entries) explains, or sits in a `NavigationGroup` of the list.

From `md`, a group is a labeled list in the column, and a tab that opens a dropdown in the row of tabs.

Below `md`, the dropdown button lists the items of every group without the group's label.

The band orders its items by their sort, as [Navigation](navigation.md#sorting-the-entries) explains, and items with equal sorts keep the order of the list.

`generateNavigationItems()` builds the items of a list of page classes, as [Adding sub-navigation to a resource's record pages](#adding-sub-navigation-to-a-resources-record-pages) explains.
A hand-built item joins them in the same list.
The example adds a Help center item to the two generated ones, which shows last in the band and opens in a new tab.

<Example name="panels/sub-navigation/help-link" />

The preview registers the two pages in a panel of its own, and its Help center link opens a placeholder site.

## Adding sub-navigation to a resource's record pages

`getRecordSubNavigation()` is the method of a resource that returns the band of its record pages.
It receives the record page that renders, and returns the entries of its band, which is empty by default.
The edit page ([Edit record](edit-record.md)) and a related-records page ([Relation managers](relation-managers.md#listing-related-records-on-a-page-of-their-own)) draw it.
So does a record page of your own that uses `InteractsWithRecord`, as [Resources](resources.md#adding-a-page-of-your-own-to-the-resource) explains.
The list and create pages do not draw the record band.
A record page that overrides `getSubNavigation()` replaces the band of its resource.

`generateNavigationItems()` is a method of the page that renders the band, and it takes the class names of the pages to list.
It returns one item for each page, with the label, group, icon, sort and badge that the page's navigation statics give.
[Navigation](navigation.md#labeling-an-entry-and-giving-it-an-icon) explains the statics.
On a record page, each item links to its page for the same record.
The item of the page that renders the band is the active one.

A page whose `shouldRegisterNavigation()` is false has no item, as [Navigation](navigation.md#hiding-an-entry) explains.
A page kept out of the sidebar this way is kept out of the band too.
A page that the user may not open has no item either: the band asks the page's `canAccess()` with the record of the band, as [Authorization](authorization.md#gating-the-pages-of-a-record) explains.
A resource page that the resource does not register in `getPages()` has no item either, as [Resources](resources.md#registering-the-resources-pages) explains.
The example lists the edit page of a post, which `$navigationLabel` labels Details, and the page of its tags, labeled Tags.

<Example name="panels/sub-navigation/banded-post-resource" page="edit" />

The preview frames the edit page of the first post, and a saved title shows until the frame reloads.
Below `md`, the band is the dropdown, and its Tags choice opens the tags page of that post.

## Positioning the sub-navigation

`$subNavigationPosition` sets where a page draws its band, as a case of `SubNavigationPosition`.
Declare it in the class that sets it, on a parent page to place the band of every page that extends it.
From `md`, the cases place the band as follows:

- `Start`, the default, draws a column before the content.
- `End` draws a column after the content.
- `Top` draws tabs above the content.

The position comes from the first of these that is set: the page's `$subNavigationPosition`, then the panel's `subNavigationPosition()`, and `Start` when neither is set.
`getSubNavigationPosition()` returns the position of a page or a resource, and a subclass can override it to compute one.
The example places the band of the two project pages above their content, as tabs named General and Members.

<Example name="panels/sub-navigation/top" />

The preview draws the dropdown until a wide window gives the frame 48 rem, where it draws the tabs.

`subNavigationPosition()` is a method of `Panel`, which you call in a panel provider, as [Panel](panel.md) explains.
It sets the position of every page of a panel whose page and resource set none.
The example places the band of the workspace panel's pages after their content.

<Example name="panels/sub-navigation/end-panel-provider" no-preview />

| Property | What it does |
| --- | --- |
| `$subNavigationPosition` on a resource | Places the band of every page of the resource, before the panel's setting and unless the page sets its own |
