---
title: List records
description: "Change a resource's list page: its header actions, tabs, default tab, table, URL state and title."
---

A list page lists the records of a resource in a table, and its class extends `Sylament\Panels\Resources\Pages\ListRecords` of the panels package (`sylament/panels`).
A resource registers the page under its `index` key, as [Resources](resources.md#registering-the-resources-pages) explains.
The page draws the table that the resource's `table()` builds.
A list page is a Live Component, so mark its class with `#[AsLiveComponent]` and no arguments, as [Pages](pages.md) explains.

Create one with `make:sylament-resource`, which writes the list page beside its resource, in the resource's `Pages` namespace.
The page is named after the plural of the record's class, so `Post` gets `ListPosts`:

```console
php bin/console make:sylament-resource Post --generate --record-title-attribute=title
```

The example is the class the command writes for `Post`.
Its `$resource` property names the resource, and its `getHeaderActions()` lists a button that creates a record.

<Example name="panels/list-records/list-posts" no-preview />

The smallest list page sets only `$resource`.
Each row links to the page that the resource registers for the record, its `view` page or else its `edit` page.
The example registers no such page, so its rows link nowhere.
It lists the posts by title, ten to a page.

<Example name="panels/list-records/index-only" page="index" />

The preview frames the list page in a panel that holds this resource alone.
The frame is only as wide as the docs column, so the panel shows its mobile layout.
Its sidebar starts hidden and opens through its toggle.

## Adding actions to the header

`getHeaderActions()` of a list page returns the actions that its header shows, as [Pages](pages.md#adding-actions-to-the-header) explains.
The maker lists `CreateAction::make()`, the prebuilt action that [Create action](../actions/create-action.md) explains.
The action reads "New post", and on a resource that registers a `create` page it links to that page.
On a resource without one, it opens a modal that holds the resource's form.
The header leaves the action out for a user the resource's `create` ability refuses.
The example registers a `create` page beside the `index` page, so the header of the list shows a New post button that links to it.

<Example name="panels/list-records/new-button" page="index" />

In the preview, fill the title and the publication date, and Create returns to the list, which still shows the twelve posts.
The example registers no `edit` page, so the create page redirects to the list.
A frame keeps a write only in the response that made it.

## Adding tabs to the list

`getTabs()` returns the tabs of the list, each a `Tab` that [Tabs](../schemas/tabs.md) explains.
Each tab sits under a key of its own, a word such as `published`, because a number as the key fails with a `TypeError`.

A page that returns no tabs draws no strip of tabs.

The strip sits above the table, and `$activeTab` holds the key of the active tab.

Picking another tab shows the first page of its records.

A tab without a label reads its key as words, so `in_review` reads "In review".

A tab takes an icon and a badge as every tab does.
[Tabs](../schemas/tabs.md#adding-an-icon-to-a-tab) explains the icon, and [Tabs](../schemas/tabs.md#adding-a-badge-to-a-tab) the badge.

`modifyQueryUsing()` gives a tab its scope.
Its closure receives `$query`, the list's Doctrine query, and adds conditions to it.
A condition names the root alias `record`, as [Records](../tables/records.md#modifying-the-query) explains for a table.
The closure changes `$query` in place, and what it returns is ignored.
`query()` is the shorter name of the same method, and a tab with neither lists every record.
The example lists the posts under three tabs: All shows ten of the twelve posts, while Published holds six and In review three.

<Example name="panels/list-records/tabs" page="index" />

<UtilityInjection set="list-tab" />

> [!WARNING]
> A tab's query also applies when a row action, a cell action or an edited cell reads one record by its key.
> None of them then reaches a record the active tab hides.
> `excludeQueryWhenResolvingRecord()` skips the query there.
> Never call it on a tab whose query restricts who sees a record.
> One example is a query that keeps a user to the records they own.

| Method | What it does |
| --- | --- |
| `excludeQueryWhenResolvingRecord()` | Skips the tab's query while a row action, a cell action or an edited cell reads one record by its key |

## Choosing the default tab

`getDefaultActiveTab()` returns the key of the tab that the list opens on, the first key of `getTabs()` unless you override it.
A `tab` query parameter that names a tab of the list wins over it.
A blank or unknown one falls back to it.
[Keeping the list's state in the URL](#keeping-the-lists-state-in-the-url) lists the parameter.
The example opens the list on Published, which holds six posts.

<Example name="panels/list-records/default-tab" page="index" />

## Changing the table

`table()` of a list page sets the resource's record query, record labels and record title on the table, and hands it to the resource's `table()`.
[Resources](resources.md#scoping-the-record-query) explains the query, and [Resources](resources.md#building-the-table) the table.
A change for this page alone goes in an override of `table()`.
It must call `parent::table($table)` and return the table it gives, changed.
[Table](../tables/table.md#striping-the-rows) explains `striped()`, which tints every second row.
The example stripes the table of this page alone, so the list tints rows 2, 4, 6, 8 and 10.

<Example name="panels/list-records/striped" page="index" />

## Keeping the list's state in the URL

A list page binds the state of its table and its tabs to the query string.
A link or a reload then opens the list on the same tab, page, sort, search, filters and grouping.
A value in the URL wins over the one the session remembers, which [Filters](../tables/filters.md#persisting-the-filters-in-the-session) and [Records](../tables/records.md#persisting-the-search-and-sort-in-the-session) explain.
[Rendering a table in a Live Component](../live-components/tables.md#keeping-the-tables-state-in-the-url) explains how Live Components writes the URL.

`getTableQueryStringIdentifier()` returns a prefix for the page parameter, `null` by default.
It runs while Live Components hydrates the page, so return a fixed string.
The example gives the list the identifier `posts`, so its page parameter reads `postsPage`.

<Example name="panels/list-records/identifier" no-preview />

| Parameter | What it does |
| --- | --- |
| `tab` | Holds the key of the active tab |
| `page` | Holds the page of records, named `<identifier>Page` when `getTableQueryStringIdentifier()` returns an identifier |
| `sort` | Holds the sorted column and its direction as `column:direction`, such as `views:desc`; a bare column sorts ascending |
| `search` | Holds the text of the table's search field |
| `filters` | Holds the applied filters in PHP's bracket syntax, such as `filters[status][value]=published` for a `SelectFilter` named `status` |
| `grouping` | Holds the id of the group, followed by `:desc` for a descending order, such as `status:desc` |

## Titling the page

`$title` sets the title of the list page, which the heading and the browser's tab show, as [Pages](pages.md#titling-the-page) explains.
Without it, the title is the resource's plural label in title case, such as Posts.
`getTitle()` returns the title, and a page that computes it overrides the method.
The browser's tab reads `getTitle()` before the page mounts.
Compute the title from the resource and your own services, never from `$activeTab` or another property of the page.
The example titles the list "Articles", which its heading shows in place of "Posts".

<Example name="panels/list-records/title" page="index" />
