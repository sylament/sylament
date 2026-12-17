---
title: Rendering a table in a Live Component
description: Render a table of records, with its filters, actions and URL state, in a Live Component of your own, outside a panel.
---

A Live Component of your own can render a table from the tables package (`sylament/tables`).
A list of records then sits in your pages without a panel.
A table, `Sylament\Tables\Table`, lists records as rows, with a column for each value.

Mark the class with `#[AsLiveComponent]`, give it Symfony UX's `DefaultActionTrait`, implement `InteractsWithTable` and use the `HasTable` trait, which supplies every method of the interface.
[Live Components](https://symfony.com/bundles/ux-live-component/current/index.html) explains the rest of the component, and [Rendering a schema in a Live Component](schemas.md) does the same for a form.
The example is a posts table whose `table()` method reads the posts from Doctrine and shows the title and status of each.

<Example name="live-components/tables/component" no-preview />

## Declaring the table

`table()` receives a new `Table` bound to the component and returns it configured, and the component builds it once per request.
The table needs records, which `query()`, `records()` or `relationship()` gives it as [Records](../tables/records.md) explains, and columns, which `columns()` lists.
A table with none of the three sources of records throws a `LogicException` when it first reads them.
`columns()` and the table's other settings, such as its heading and its empty state, are in [Table](../tables/table.md).

A service reaches `table()` through the component's constructor, and a closure in the table calls it on `$this`.
A closure parameter typed with a private service, which is Symfony's default, cannot be resolved.
The example lists releases from a `ReleaseFeed` service, which its `records()` closure, explained in [Records](../tables/records.md#listing-records-from-outside-doctrine), calls on `$this`.

<Example name="live-components/tables/declaring" no-preview />

> [!WARNING]
> Every interaction with the table, such as a sort, a search or a row action, is a request to the live route under `/_components`.
> An `access_control` rule on your page's path does not cover it.
> A rule on `/_components` covers every Live Component of your own that keeps that route.
> A component inside the pages of a panel opts into the panel's live route to fall under its page's rule, as [Installation](../getting-started/installation.md#opening-your-own-live-components-to-the-panels-rules) explains.
> Add `#[IsGranted]`, which Symfony's [Security](https://symfony.com/doc/current/security.html) explains, to the class of a component that only some users may use.
> The table finds a record a request names only among the records its query or `records()` closure returns.
> Restrict who sees which records there.

| Method | What it does |
| --- | --- |
| `flushCachedTableRecords()` | Drops the records the component has already read in this request, so the table queries again. Call it in a live action of your own that changes records the action has already read. |

## Rendering the table in the template

`sy_render_table()` renders the component's one table in its template.
The template of `App\Twig\Components\PostTable` is `templates/components/PostTable.html.twig`, by Symfony UX's convention.

The root element prints `attributes`, which Symfony UX requires on a Live Component's root element.
The example renders the posts table inside a `<div>`.

<Example name="live-components/tables/template" no-preview />

Render the component in any template of your application with `<twig:PostTable />`.

The page needs Sylament's stylesheet and JavaScript, as [Installation](../getting-started/installation.md#installing-sylament-without-a-panel) shows.
`sylament_styles()` links the stylesheet, as [Themes](../styling/themes.md#linking-sylaments-styles-outside-a-panel) explains.

Call `sy_render_table()` outside the body of a `<twig:>` tag.
Inside the body, `this` is the tag's component and not yours, so the function throws a `RuntimeException`.
Capture the table into a variable before the tag and print the variable in the body.
The example draws the posts table in a Posts section, as [Section](../support/section.md) explains.

<Example name="live-components/tables/template-in-tag" no-preview />

## Hosting filters and actions

A table with filters needs a component that hosts schemas, because the filters form is a schema.
Implement `InteractsWithSchemas` and use the `HasSchemas` trait, both from `sylament/schemas`.
Without them the component throws a `LogicException` when it mounts.
A component with no schema of its own must override `schemas()` to return `[]`.
The default list names a schema the component does not build, so its first render throws a `RuntimeException`.
[Rendering a schema in a Live Component](schemas.md#declaring-the-components-schemas) explains the list.

A table with a row, bulk or header action needs a component that hosts actions, as [Rendering actions in a Live Component](actions.md) explains.
Implement `InteractsWithActions` and use the `HasActions` trait, both from `sylament/actions`.
Write `<twig:SylamentActions:Modals />` once in the component's template, which draws the modal an action opens, as [Rendering actions in a Live Component](actions.md#rendering-an-action-in-the-template) explains.
The example is a posts table with a Published filter, as [Filters](../tables/filters.md) explains, and a delete action on each row.

<Example name="live-components/tables/hosting" no-preview />

The template of that component prints the table and, after it, the `Modals` tag.

<Example name="live-components/tables/hosting-template" no-preview />

## Keeping the table's state in the URL

`getTableUrlMapping()` binds the table's state to the query string, so a link or a reload opens the table on the same page, sort and search.
A table binds nothing by default, so a table in a card or a modal leaves the URL alone.

A value in the URL wins over one the session remembers and over the table's defaults.
A sort that names a column the table does not offer is dropped when the component mounts.

Live Components writes the URL by replacing the browser's current history entry, so the back button does not step through the table's states.

After the user's first interaction the URL also carries a bound parameter that holds its default value, such as `page=1` and an empty `q=`.

`getTableUrlMapping()` runs while Live Components hydrates the component, before all of its props are set.
Return a fixed mapping for each prop, and never call `getTable()`, a service or the database from it.

The method receives the name of a prop, `page`, `sort`, `search`, `columnSearches`, `filters` or `grouping`.
It returns Symfony UX's `UrlMapping`, whose `as` names the query parameter, or `null` to leave the prop out.
The example binds the page, the sort and the search, and names the search parameter `q`.

<Example name="live-components/tables/url" no-preview />
