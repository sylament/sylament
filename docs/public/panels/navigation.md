---
title: Navigation
description: "Label, group, sort, badge and hide the sidebar entries of a panel, and add links of your own."
---

A panel's navigation is the list of entries in its sidebar, and the panels package (`sylament/panels`) provides it.
Each page and each resource of the panel lists itself as an entry that links to it.
An entry can sit in a group under a heading.
`NavigationItem` is the class of an entry and `NavigationGroup` the class of a group.
A page and a resource set their entry with static properties such as `$navigationIcon`, as [Pages](pages.md) and [Resources](resources.md) explain.
`navigationItems()` adds entries of your own.
On a wide screen, `topNavigation()` moves the entries into the topbar, as [Layout](layout.md#moving-the-navigation-to-the-topbar) explains.
The example gives the Invoices page a document icon, which the sidebar draws beside its entry.

<Example name="panels/navigation/icon" />

The preview panel lists only the page its example declares, and its sidebar opens through the toggle in the topbar.

## Labeling an entry and giving it an icon

`$navigationLabel` sets the text of an entry, and `$navigationIcon` sets the icon beside it, an icon name as [Icons](../styling/icons.md#naming-an-icon) explains.
A page without `$navigationLabel` takes its `$title`, and then its class name in words, so `SalesReport` gives "Sales Report".
A resource without it takes its plural record label in title case, such as "Blog Posts", which [Resources](resources.md#labeling-the-records) explains.
The getters of a page are static, and the getters of a resource are instance methods.
The example labels the page "Sales" in the sidebar, while the heading of the page keeps its title.

<Example name="panels/navigation/label" />

The sidebar marks the entry of the current page, and `$activeNavigationIcon` sets the icon the entry draws then, in place of `$navigationIcon`.
A page is current on its own route, and a resource on every route of its pages.
A resource's entry therefore stays marked on its create and edit pages.
The example gives Schedule an outline calendar and a solid one while it is current.
Choose Contacts in the sidebar, and the Schedule entry returns to the outline.

<Example name="panels/navigation/active-icon" />

| Method | What it does |
| --- | --- |
| `getNavigationLabel()` | Returns the label computed in code, such as a message made with `t()`, in place of `$navigationLabel` |
| `getNavigationIcon()` | Returns the icon computed in code, in place of `$navigationIcon` |
| `getActiveNavigationIcon()` | Returns the icon of the current entry computed in code, which is the entry's icon unless one is set |

## Grouping the entries

`$navigationGroup` names the group an entry sits in, and the sidebar draws the group's name as a heading over its entries.
Entries with no group come first, in a group with no heading.
The named groups follow in the order [Ordering and labeling the groups](#ordering-and-labeling-the-groups) sets.
The example puts Drafts and Scheduled under a Publishing heading, with Analytics, which has no group, listed first.

<Example name="panels/navigation/group" />

A case of an enum names a group too.
The panel labels the group as [Enums](../support/enums.md#labeling-the-cases) explains, with the case's `HasLabel` label or its translation, and otherwise with the name of the case.
It draws the `HasIcon` icon of the case beside the label, as [Enums](../support/enums.md#giving-the-cases-icons) explains.
A string and a case of the same name are two groups.
The example groups Comments under the `Blog` case and Orders under the `Shop` case of the `NavigationSection` enum.
The enum implements no label contract, so the headings read "Blog" and "Shop".

<Example name="panels/navigation/group-enum" />

| Method | What it does |
| --- | --- |
| `getNavigationGroup()` | Returns the group computed in code, such as a message made with `t()`, in place of `$navigationGroup` |
| `NavigationItem::group()` | Sets the group of an item you make, a name or an enum case as `$navigationGroup` takes |

## Sorting the entries

`$navigationSort` sets where an entry sits among the others, and a lower number comes first.
An entry with no sort counts as -1, so it comes before an entry sorted 0.
The dashboard sorts at -2, so it comes before the entries with no sort.
Entries with equal sorts keep the order they were registered in: the panel's pages, then its resources, then the items of `navigationItems()`.
The example sorts Inbox, Sent and Archive 1, 2 and 3, so the sidebar lists them in that order.
Their class names alone would list Archive first.

<Example name="panels/navigation/sort" />

| Method | What it does |
| --- | --- |
| `getNavigationSort()` | Returns the sort computed in code, in place of `$navigationSort` |
| `NavigationItem::sort()` | Sets the sort of an item you make, which the entries of the panel's pages and resources compare with |

## Ordering and labeling the groups

`navigationGroups()` registers the groups of a panel, in the order they draw.
Entries with no group come first, then the registered groups in the order you give them.
The groups of enum cases you did not register follow, in the order of the cases.
Any other group comes last, ordered by the sort of its first entry.

`NavigationGroup::make()` creates a group and takes its label, which can be a message made with `t()`, and `label()` sets it too.
A group without a label draws no heading.
The array key of a registered group names it, and the group claims the entries whose group equals its key or its label.
A key therefore keeps the match stable while the label is translated.
A registered group takes its entries from the panel.
A group that holds `items()` therefore fails when you register it: give each entry a group, or build the navigation with `navigation()`.
The example registers the Catalog and Orders groups of the market panel, and an entry joins one with `$navigationGroup = 'catalog'`.

<Example name="panels/navigation/groups" no-preview />

`navigationGroups()` also takes the class of an enum, and registers one group for each case, keyed by the name of the case.
Each group takes its label and icon from the case, and its collapse state from `Collapsible`, as [Enums](../support/enums.md#collapsing-the-cases-navigation-groups) explains.
The example registers a group for each case of `NavigationSection`, so the Settings group starts collapsed.

<Example name="panels/navigation/enum-groups" no-preview />

A group that has an icon draws it beside its label, and draws its entries without their own icons.
An entry with an icon in such a group fails the render of the page, with an error that names the group.
The panel allows it under `topNavigation()`.
It allows it too for a labeled group on a panel whose sidebar collapses to a rail.
That rail opens the group as a dropdown, as [Layout](layout.md#collapsing-the-sidebar-on-desktop) explains.

| Method | What it does |
| --- | --- |
| `NavigationGroup::fromEnum()` | Makes the group of one enum case, which you register under the name of the case as its array key |
| `NavigationGroup::icon()` | Gives a group an icon, as [Icons](../styling/icons.md#naming-an-icon) explains for every component |

## Collapsing a group

A group with a label collapses to its heading when the user clicks the heading, which is a button with a chevron.
`collapsibleNavigationGroups()` sets that for every group of the panel, and it is on by default.
A group's own `collapsible()` wins over the panel's setting.
`collapsible(false)` keeps one group open, with a plain heading and no chevron, and `collapsible()` lets one collapse on a panel that turned collapsing off.
`collapsed()` makes a group that can collapse start collapsed on the user's first visit.
After that, the sidebar keeps each group as the user left it.
A group without a label never collapses, since it has no heading to click.
The example turns collapsing off for the support panel, except for its Settings group, which collapses and starts collapsed.

<Example name="panels/navigation/collapsible" no-preview />

## Adding a badge to an entry

A badge is a short text after the label of an entry, such as a count or a mark.
A page returns it from the static `getNavigationBadge()` and its color from `getNavigationBadgeColor()`, a color as [Colors](../styling/colors.md#what-a-color-can-be) explains, and the badge is `primary` without one.
`$navigationBadgeTooltip` sets the text the browser shows when the user hovers the badge.
The example gives the Insights page a green "New" badge with a tooltip.

<Example name="panels/navigation/badge" />

A resource overrides the same two methods, `getNavigationBadge()` and `getNavigationBadgeColor()`, as instance methods.
They can therefore read the services the resource takes and its record query.
`$navigationBadgeTooltip` works as it does on a page.
The example counts the posts in review and draws the count in the warning color, so the entry reads "Posts" with a 3.

<Example name="panels/navigation/badge-resource" page="index" />

The preview frames the list page of the resource, bound to the blog's posts.

| Method | What it does |
| --- | --- |
| `getNavigationBadgeTooltip()` | Returns the tooltip computed in code, in place of `$navigationBadgeTooltip` |
| `NavigationItem::badge()` | Sets the badge of an item you make, and takes its color as `color:` |
| `NavigationItem::badgeColor()` | Sets the badge color of an item you make, which `badge()` also takes as `color:` |
| `NavigationItem::badgeTooltip()` | Sets the tooltip of an item's badge, as [Tabs](../schemas/tabs.md#adding-a-badge-to-a-tab) explains for a tab's |

## Refreshing the sidebar and the topbar

The sidebar and the topbar are Live Components, so they draw the entries when a page loads and again when they receive an event.
A badge goes stale when an action of the page changes what it counts, until the sidebar draws again.
`refresh-sidebar` makes the sidebar draw the entries again and `refresh-topbar` does the same for the topbar, each as a request of its own.
A page emits them from an action with `emit()`, as [Live Components](https://symfony.com/bundles/ux-live-component/current/index.html#communication-between-components-emitting-events) explains.
An action that only refreshes uses `dispatch()`, which [Action features](../actions/actions.md#dispatching-a-live-component-event) explains, and the browser then emits the event.
The example approves every post in review and refreshes the sidebar, so a badge that counts them drops at once.
Its Recount action only refreshes.

<Example name="panels/navigation/refresh" no-preview />

JavaScript of your own refreshes the sidebar with a `window` event:

```js
window.dispatchEvent(new CustomEvent('sy:refresh-sidebar'));
```

| Event | What it does |
| --- | --- |
| `sy:refresh-sidebar` | Does the same as `refresh-sidebar`, as an event on `window` |
| `sy:refresh-topbar` | Does the same as `refresh-topbar`, as an event on `window` |

## Nesting an entry under another

An entry can sit under another one, its parent, which the sidebar lists beneath it.
`$navigationParentItem` names the parent by its key.
The key of a page's or a resource's entry is its class name, so `$navigationParentItem = Articles::class` holds in every locale.
The child and its parent must be in the same group, and the panel must have the parent among its entries.
Otherwise the page fails with an error naming both.
The parent must have an icon, or the render of the page fails with an error that names the parent.
The sidebar lists the children while the parent has no URL, is the current page, or has a current child.
The example nests Revisions under Articles, both in the Catalog group, and opening Revisions lists it beneath Articles.

<Example name="panels/navigation/nesting" />

| Method | What it does |
| --- | --- |
| `getNavigationParentItem()` | Returns the key of the parent computed in code, in place of `$navigationParentItem` |
| `NavigationItem::parentItem()` | Names the parent of an item you make, by its key or its label |
| `NavigationItem::key()` | Sets the key of an item you make, which a child names, and the label is the key without it |
| `NavigationItem::childItems()` | Gives an item you make its children directly, and the entries that name it as their parent join them |

## Adding links to the navigation

`navigationItems()` adds entries of your own to the panel, such as a link to a page outside it, and each entry is a `NavigationItem`.
`NavigationItem::make()` takes the label, which every item needs, and `url()` sets the address.
The entries sort and group with those of the pages and resources, and come after them when their sorts are equal.
An item with neither a URL nor children is left out of the sidebar.
`openUrlInNewTab()` opens the link in a new browser tab.
The example adds two entries to a Help group.
One links to the changelog route, and one links to a status page and opens in a new tab.

<Example name="panels/navigation/items" no-preview />

An item you make is the current entry only when `activeWhen()` says so, and its closure returns whether the request belongs to the item.
`activeIcon()` sets the icon drawn while the item is current.
The example gives the Changelog item an outline calendar, and a solid one while the request's route is `changelog`.

<Example name="panels/navigation/active-item" no-preview />

| Method | What it does |
| --- | --- |
| `NavigationItem::url()` | Sets the address of an item you make, a relative path or an `http`, `https`, `mailto` or `tel` URL. A URL with another scheme, such as `javascript:`, is dropped |
| `NavigationItem::label()` | Sets the label of an item, which `make()` takes too |
| `NavigationItem::icon()` | Gives an item an icon, as [Icons](../styling/icons.md#naming-an-icon) explains for every component |

## Hiding an entry

`$shouldRegisterNavigation = false` keeps a page out of the sidebar, and the page stays routed, so its URL still answers.
It also keeps the page out of a band that `generateNavigationItems()` builds, as [Sub-navigation](sub-navigation.md#adding-sub-navigation-to-a-resources-record-pages) explains.
A `SimplePage`, which [Pages](pages.md#showing-a-page-without-the-sidebar) explains, sets it to false itself.
A resource has an entry only when its `getPages()` holds an `index` page.
A resource nested under another has none whatever it sets, as [Nested resources](nested-resources.md) explains.
An entry is also left out for a user who may not open its page.
That is a page whose `canAccess()` answers `false`, as [Pages](pages.md#restricting-who-opens-the-page) explains, and a resource whose `canAccess()` does, as [Authorization](authorization.md#authorizing-the-records-of-a-resource) explains.
The sidebar treats it as an opted-out entry.
Each entry that names it as its parent is left out with it, and no error follows.
The example declares Statements, which has an entry, and Receipts, which has none, so the sidebar of the Receipts page lists Statements alone.

<Example name="panels/navigation/hidden" />

| Method | What it does |
| --- | --- |
| `shouldRegisterNavigation()` | Decides in code whether the page or resource has an entry, in place of `$shouldRegisterNavigation` |
| `NavigationItem::hidden()` | Hides an item you make, and wins over `visible()`; hiding a parent hides its children too |
| `NavigationItem::visible()` | Shows or hides an item you make, as `hidden()` does the other way round |

## Building the navigation yourself

`navigation()` replaces the entries the panel derives from its pages, resources and `navigationItems()` with a list you build.
Its closure receives a `NavigationBuilder` and the panel, which the panel passes by type, so type both parameters and return the builder.
The builder draws the entries in the order you add them, whatever their sort, and nests no parent.
Entries added with `NavigationBuilder::item()` or `items()` come first, in a group with no heading.
The builder leaves out hidden entries and groups with no visible entry.
It asks no page or resource whether its user may open it.
A list you build shows each entry that is visible, so an entry for a restricted page needs `visible()` to say so.
`NavigationBuilder::group()` takes the name of a group and its entries, and `collapsible:` as the group's own `collapsible()`.
A `NavigationGroup` you give it instead is added as it is, with the entries its `items()` holds.
`Dashboard::getNavigationItems()` returns the entry a page makes for itself, and a resource's instance returns its own, which the provider takes through its constructor.
`navigation(false)` draws no sidebar at any width and no menu button in the topbar.
The example lists the dashboard, then an Elsewhere group that holds a link to the changelog.

<Example name="panels/navigation/builder" no-preview />

| Method | What it does |
| --- | --- |
| `NavigationBuilder::groups()` | Adds a list of `NavigationGroup` objects |
| `getNavigationItems()` | Returns the entries of a page or a resource from the panel, static on a page and an instance method on a resource |

## Adding attributes to the navigation

`extraSidebarAttributes()` sets HTML attributes on the sidebar entry of a group, and `extraTopbarAttributes()` on the topbar entry that holds its dropdown under `topNavigation()`.
`extraAttributes()` sets them on the entry of an item.
A `class`, a `data-controller` and a `data-action` add to the values the entry has, and any other attribute replaces its own.
Each call replaces the attributes set before it, and `merge: true` adds to them.
They reach a group you register through `navigationGroups()` or the builder, and an item you make.
A group the panel makes from the name an entry gives carries none.
The example marks the Help group in the sidebar and in the topbar, and the Changelog item that sits in it.

<Example name="panels/navigation/attributes" no-preview />

## Changing the entry of a page or resource you do not own

A page and a resource each have five static setters, which change the entry of a class you cannot edit.
They are `navigationGroup()`, `navigationIcon()`, `navigationLabel()`, `navigationParentItem()` and `navigationSort()`.
Call them from a service that implements `ConfiguresDefaults`, as [Global settings](../support/global-settings.md) explains, never from a request.
A setter writes the static of the class you call it on, so call it on `Page` or `Resource` to set an entry for every page or resource, or on a class that declares the static it sets.
A setter called on a class that does not declare its static throws a `LogicException` that names the static to declare.
`Dashboard` declares `$navigationSort`, so `Dashboard::navigationSort()` moves the dashboard alone, while `Dashboard::navigationLabel()` throws, because `Dashboard` does not declare `$navigationLabel`.
The example moves the dashboard after the other entries with no group.

<Example name="panels/navigation/setters" no-preview />
