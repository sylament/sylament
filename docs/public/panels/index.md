---
title: Panels
description: "Build admin areas with resources over your entities, pages of your own and navigation, with Sylament's panels package."
---

The panels package (`sylament/panels`) lets you build admin areas, which it calls panels.
A panel has a sidebar, a top bar and pages, served under a path of its own.
A resource gives a panel a list, a create page and an edit page for the records of a Doctrine entity.
A page of your own shows anything else.
A panel draws its forms, tables and actions with Sylament's other packages, which the panels package requires.
[Forms](../forms/index.md), [Tables](../tables/index.md) and [Actions](../actions/index.md) explain the fields, columns and actions a resource uses.

A panel provider in `src/Panels/` configures each panel.
`sylament:install` writes the first provider, as [Installation](../getting-started/installation.md#installing-sylament-with-a-panel) explains.
Its panel discovers the resources in `src/Sylament/Resources/` and the pages in `src/Sylament/Pages/`, where `make:sylament-resource` and `make:sylament-page` write them.

The example declares a post resource as an application builds it: a list of posts and a form that creates and edits one.
A manager of the post's tags sits below the form.
The preview opens the edit page of the first post, where Attach adds a tag and Save stores the post.

<Example name="panels/index/editorial-post-resource" page="edit" />

The preview serves the resource in a panel of its own, and a write it makes shows only in the response that made it.

## Pages of the panels package

- [Panel](panel.md): a panel provider and the settings of its panel, such as its ID, path, brand, routes and the current panel.
- [Resources](resources.md): a resource's form, table, pages, labels, query and URLs, and `make:sylament-resource`.
- [List records](list-records.md): the list page of a resource, its header actions, tabs and table.
- [Create record](create-record.md): the create page of a resource, its hooks, redirect, notification and buttons.
- [Edit record](edit-record.md): the edit page of a resource, its hooks, redirect, notification and buttons.
- [Relation managers](relation-managers.md): the related records of a record on its edit page, in tabs or on a page of their own.
- [Nested resources](nested-resources.md): a resource under a parent resource.
- [Pages](pages.md): a page of your own, its content, title, header actions and template, and `make:sylament-page`.
- [Authentication](authentication.md): the firewall that signs users in, the login page, the access rules and single sign-on.
- [Authorization](authorization.md): the voters that decide on a resource's records and pages, and what each part of a panel asks.
- [Account pages](account-pages.md): registration, password reset, email verification, a change of email address and the profile.
- [Navigation](navigation.md): the entries and groups of the sidebar, and links of your own.
- [Sub-navigation](sub-navigation.md): a band of sibling pages beside a page's content.
- [User menu](user-menu.md): the menu's items, its place, and the user's name and avatar.
- [Layout](layout.md): a panel's content width, sidebar, top navigation, top bar and breadcrumbs.
- [Global search](global-search.md): the search field that finds records across a panel's resources.
- [SPA mode](spa-mode.md): moving between a panel's pages without full page loads.
- [Plugins](plugins.md): resources, pages and settings packaged to register into a panel.
- [Testing](testing.md): PHPUnit tests of a resource's pages, relation managers, pages of your own, gated and guest pages and plugins, on any panel or domain.
