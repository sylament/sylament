---
title: Render hooks
description: "Add your own HTML at a named position of a panel, a table or an action modal, without overriding a template."
---

A render hook is a closure that returns HTML, which Sylament prints at a named position of a page it draws.
The start of a panel page's body is such a position.
`sylament/support` provides the mechanism, and each package names the positions its templates draw: the panel, a table and an action modal.
A hook adds to a template without replacing it, so it keeps working when the template changes.

Register a hook in a class that extends `Sylament\Support\Twig\RenderHookProvider`.
Its `renderHooks()` method receives the `ViewManager`, whose `registerRenderHook()` takes the position and the closure.
The example adds a notice at the start of the body of every panel page.

<Example name="customization/render-hooks/announcement-provider" no-preview />

## Registering a hook on every page

`RenderHookProvider` is the class an application extends to register its hooks, and `registerRenderHook()` registers one.
Symfony's autoconfiguration tags every subclass, and a provider registered without it takes the `SylamentSupportBundle::RENDER_HOOK_PROVIDER_TAG` tag.

Sylament calls each provider's `renderHooks()` the first time any position draws.
It keeps the hooks as long as the kernel lives, across every request a worker serves.
A call to `registerRenderHook()` anywhere else throws a `LogicException`, since a registration on the request path would add the hook again on every request.
A hook's closure runs each time its position draws, so read the request, the user or a setting inside the closure, never in `renderHooks()`.
A closure that uses a service reaches it through `$this`, from the provider's constructor.

A hook draws wherever its position is drawn.
A panel's positions draw in every panel, and a table's and an action modal's in a panel and on a page of your own.
The example adds a help link before the user menu, with a URL from the router, which the provider takes in its constructor.

<Example name="customization/render-hooks/help-link-provider" no-preview />

## Returning HTML, a Markup or a template

A hook's closure returns one of four values: a string of HTML, a `Twig\Markup`, a template that `template()` names, or `null`.
`template()` names a template and its context, which Sylament renders when the position draws, as [Text](../support/text.md#rendering-a-template-as-a-text) explains.
The template sees only that context and Twig's globals, and Twig escapes each value it prints.
A string and a `Markup` print as they are.
`null` prints nothing, and any other value throws a `LogicException` that names the hook.

> [!WARNING]
> A string a hook returns prints as HTML, unescaped.
> Return a template with the value in its context, so Twig escapes it, whenever the HTML holds a value a user typed.

The example shows the announcement the site's settings hold at the top of every page's content, and nothing while they hold none.

<Example name="customization/render-hooks/settings-announcement-provider" no-preview />

## Scoping a hook to a page or a resource

The `scopes` argument of `registerRenderHook()` takes a class name, or a list of them.
The hook then draws only where the position passes one of them.
A hook registered without scopes draws wherever its position is drawn.

A page's and a [relation manager](../panels/relation-managers.md)'s positions pass what their `getRenderHookScopes()` returns, which a page can override to add a scope of its own.
The positions pass these scopes:

| Where the position is drawn | Scopes it passes |
| --- | --- |
| a panel page, its document and its layout | the page's class |
| a page of a resource | the page's class and the resource's class |
| a relation manager | the relation manager's class and the class of the page that shows it |
| a table, an action modal | the class of the Live Component that hosts it, such as a list page |
| the topbar, the sidebar, the user menu, global search | none, so only a hook registered without scopes draws there |

A hook scoped to a resource draws in every position of its pages but their tables and action modals, which pass only the page's class.
Sylament draws the hooks registered without scopes first, then those of each scope in the order the position passes them.
A hook registered under several scopes draws once.

The example adds help before the header actions of the post's edit page, and a legend at the start of the posts table's toolbar.

<Example name="customization/render-hooks/scoped-provider" no-preview />

## Reading the position's data and scopes

A hook's closure can take `$data`, the values its position passes, and `$scopes`, the list of scopes it passes.
Three kinds of position pass data:

| Position | `$data` holds |
| --- | --- |
| `TablesRenderHook::CONTENT_BEFORE`, `CONTENT_AFTER` | `records`, the records of the current page, or `null` while a lazy-loaded table loads; `table`, the `Table`; `hasPagination`, whether the table paginates and holds a record |
| `TablesRenderHook::HEADER_CELL` | `column`, the column whose header cell it draws; `isReordering`, whether the user is reordering the records |
| every `ActionsRenderHook` position | `action`, the `Action` whose modal it draws |

The example adds a note to the top of the modal of every action named `edit`.

<Example name="customization/render-hooks/modal-note-provider" no-preview />

## Registering a hook for one panel

`renderHook()`, called in the `panel()` method of a panel provider that [Panel](../panels/panel.md) explains, registers a hook that draws only while that panel serves the page.
It takes the position, the closure and the scopes, as `registerRenderHook()` does.
A plugin registers its hooks the same way, in its `register()` ([Plugins](../panels/plugins.md#registering-what-the-plugin-adds)).
Within each scope, the panel's hooks draw after the hooks of the providers.

The example marks the topbar of a staging panel.

<Example name="customization/render-hooks/staging-panel-provider" no-preview />

## Adding a hook position to a schema

`RenderHook::make()` puts a position of your own among a schema's components, named by the string it takes.
The hooks registered under that name draw there.
Its second argument takes scopes of its own, which it adds to those of the Live Component that hosts the schema.
`startRenderHooks()` and `endRenderHooks()` of a [Tabs](../schemas/tabs.md) take a list of position names, which draw at the start and the end of its tab strip.

The example adds a position after the post's title and one at the end of the tab strip, with names of the application's own.

<Example name="customization/render-hooks/schema" no-preview />

### Naming the scopes of your own Live Component

`Sylament\Schemas\Contracts\HasRenderHookScopes` is the interface a Live Component implements to pass scopes to the positions of its schemas, which its `getRenderHookScopes()` returns.
A panel page and a relation manager implement it already.
A table or an action modal of the component passes the component's class whatever the interface returns.
The example passes the editor's class to the position after the title, so a hook scoped to it draws only there.

<Example name="customization/render-hooks/scoped-component" no-preview />

## Rendering a hook position in your own template

`sy_render_hook()` draws a position in a template of your own: it takes the position's name, then the `scopes` and the `data` its hooks receive.
`sy_has_render_hook()` takes the name and the scopes, and answers whether a hook is registered there, without scopes or for one of them.
The example draws a section of cards only when a hook is registered for it.

<Example name="customization/render-hooks/own-position" no-preview />

| Method | What it does |
| --- | --- |
| `ViewManager::renderHook()` | Returns the hooks' HTML as a `Markup`, as `sy_render_hook()` prints it, for code that builds HTML in PHP; autowire `ViewManager` to reach it |
| `ViewManager::hasRenderHook()` | Answers as `sy_has_render_hook()` does |

## Panel positions

`Sylament\Panels\Twig\PanelsRenderHook` names every position a panel draws.
Each value starts with `panels::`, and a `.before` and `.after` pair sits around a region, while `.start` and `.end` sit inside it at its edges.

### Positions of the HTML document

The document's positions pass the page's scopes, and draw when the page loads, never when the page refreshes itself.

| Constant | Where it renders |
| --- | --- |
| `HEAD_START` | First in `<head>` |
| `STYLES_BEFORE` | Before Sylament's stylesheet, the fonts and the panel's colors |
| `STYLES_AFTER` | After Sylament's stylesheet and the panel's, so a `<link>` there loads after them |
| `SCRIPTS_BEFORE` | In `<head>`, before the panel's importmap |
| `SCRIPTS_AFTER` | In `<head>`, after the panel's importmap |
| `HEAD_END` | Last in `<head>` |
| `BODY_START` | First in `<body>`, before the layout |
| `BODY_END` | Last in `<body>`, after the notifications |

### Positions of the layout

The layout's positions pass the page's scopes, and draw when the page loads, never when the page refreshes itself.

| Constant | Where it renders |
| --- | --- |
| `TOPBAR_BEFORE` | Before the topbar, on a panel with a topbar |
| `TOPBAR_AFTER` | After the topbar, on a panel with a topbar |
| `LAYOUT_START` | After the topbar, first in the row that holds the sidebar and the main column |
| `CONTENT_BEFORE` | Before the main content area |
| `CONTENT_START` | First in the main content area, before the page |
| `CONTENT_END` | Last in the main content area, after the page |
| `CONTENT_AFTER` | After the main content area |
| `FOOTER` | Below the content of a page and of a simple page |
| `LAYOUT_END` | Last in the row that holds the sidebar and the main column |
| `SIMPLE_LAYOUT_START` | First in a simple page's layout, before its header strip |
| `SIMPLE_LAYOUT_END` | Last in a simple page's layout, after `FOOTER` |

### Positions of the topbar, the sidebar and the user menu

The positions of the topbar, the sidebar, the user menu and global search pass no scopes, so only a hook registered without scopes draws there.

| Constant | Where it renders |
| --- | --- |
| `TOPBAR_START` | First in the topbar |
| `TOPBAR_LOGO_BEFORE` | Before the logo in the topbar |
| `TOPBAR_LOGO_AFTER` | After the logo in the topbar |
| `GLOBAL_SEARCH_BEFORE` | In the topbar, before the global search field |
| `GLOBAL_SEARCH_START` | First in the global search field's container |
| `GLOBAL_SEARCH_END` | Last in the global search field's container |
| `GLOBAL_SEARCH_AFTER` | In the topbar, after the global search field |
| `TOPBAR_END` | Last in the topbar, after the user menu |
| `SIDEBAR_START` | First in the sidebar |
| `SIDEBAR_LOGO_BEFORE` | Before the logo in the sidebar's header |
| `SIDEBAR_LOGO_AFTER` | After the logo in the sidebar's header |
| `SIDEBAR_NAV_START` | First in the sidebar's navigation |
| `SIDEBAR_NAV_END` | Last in the sidebar's navigation |
| `SIDEBAR_FOOTER` | Last in the sidebar, after the user menu when the sidebar holds it |
| `USER_MENU_BEFORE` | Before the user menu, wherever it is drawn |
| `USER_MENU_AFTER` | After the user menu, wherever it is drawn |
| `USER_MENU_PROFILE_BEFORE` | Before the signed-in user's name at the top of the user menu, or before the profile item when it has a URL |
| `USER_MENU_PROFILE_AFTER` | After the signed-in user's name at the top of the user menu, or after the profile item when it has a URL |

### Positions of a page

A page's positions pass the page's scopes.
The sub-navigation's positions draw only on a page that has sub-navigation ([Sub-navigation](../panels/sub-navigation.md)), and the value of the two mobile-menu positions reads `module-menu`.

| Constant | Where it renders |
| --- | --- |
| `PAGE_START` | First in the page, before its header |
| `PAGE_HEADER_HEADING_BEFORE` | Before the page's heading, after the breadcrumbs |
| `PAGE_HEADER_HEADING_AFTER` | After the page's heading, before the subheading |
| `PAGE_HEADER_ACTIONS_BEFORE` | Before the header actions |
| `PAGE_HEADER_ACTIONS_AFTER` | After the header actions |
| `PAGE_END` | Last in the page |
| `SIMPLE_PAGE_START` | First in a [simple page](../panels/pages.md#showing-a-page-without-the-sidebar) |
| `SIMPLE_PAGE_END` | Last in a simple page |
| `AUTH_LOGIN_FORM_BEFORE` | Before the form of a panel's login page |
| `AUTH_LOGIN_FORM_AFTER` | After the form of a panel's login page |
| `AUTH_PASSWORD_RESET_REQUEST_FORM_BEFORE` | Before the form of a panel's page that asks for a password reset link |
| `AUTH_PASSWORD_RESET_REQUEST_FORM_AFTER` | After the form of a panel's page that asks for a password reset link |
| `AUTH_PASSWORD_RESET_RESET_FORM_BEFORE` | Before the form of the page a password reset link opens |
| `AUTH_PASSWORD_RESET_RESET_FORM_AFTER` | After the form of the page a password reset link opens |
| `AUTH_REGISTER_FORM_BEFORE` | Before the form of a panel's registration page |
| `AUTH_REGISTER_FORM_AFTER` | After the form of a panel's registration page |
| `PAGE_SUB_NAVIGATION_START_BEFORE` | Before the sub-navigation at the start of the page |
| `PAGE_SUB_NAVIGATION_START_AFTER` | After the sub-navigation at the start of the page |
| `PAGE_SUB_NAVIGATION_TOP_BEFORE` | Before the sub-navigation's tabs at the top of the page |
| `PAGE_SUB_NAVIGATION_TOP_AFTER` | After the sub-navigation's tabs at the top of the page |
| `PAGE_SUB_NAVIGATION_END_BEFORE` | Before the sub-navigation at the end of the page |
| `PAGE_SUB_NAVIGATION_END_AFTER` | After the sub-navigation at the end of the page |
| `PAGE_SUB_NAVIGATION_SIDEBAR_BEFORE` | First in the sub-navigation's sidebar, at the start or the end |
| `PAGE_SUB_NAVIGATION_SIDEBAR_AFTER` | Last in the sub-navigation's sidebar, at the start or the end |
| `PAGE_SUB_NAVIGATION_MOBILE_MENU_BEFORE` | Before the sub-navigation's menu on a narrow screen |
| `PAGE_SUB_NAVIGATION_MOBILE_MENU_AFTER` | After the sub-navigation's menu on a narrow screen |

### Positions of the resource pages

The resource pages' positions pass the page's scopes, and a relation manager's pass its own.

| Constant | Where it renders |
| --- | --- |
| `RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE` | On a list page, after the tabs, before the table |
| `RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER` | On a list page, after the table |
| `RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_BEFORE` | On a [page of related records](../panels/relation-managers.md#listing-related-records-on-a-page-of-their-own), after the tabs, before the table |
| `RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_AFTER` | On a page of related records, after the table |
| `RESOURCE_RELATION_MANAGER_BEFORE` | In a relation manager, after its tabs, before its table |
| `RESOURCE_RELATION_MANAGER_AFTER` | In a relation manager, after its table |

## Table positions

`Sylament\Tables\Twig\TablesRenderHook` names every position a table draws, each passing the class of the [Live Component](../live-components/tables.md) that hosts the table.
The positions inside the toolbar, `TOOLBAR_START` to `TOOLBAR_END`, draw only while the toolbar does.
A search field, a filter, a toolbar action, reordering, grouping or a column manager opens the toolbar.

| Constant | Where it renders |
| --- | --- |
| `HEADER_BEFORE` | Before the table's heading, description and header actions |
| `HEADER_AFTER` | After the table's heading, description and header actions |
| `TOOLBAR_BEFORE` | Before the toolbar |
| `TOOLBAR_START` | First in the toolbar |
| `TOOLBAR_REORDER_TRIGGER_BEFORE` | Before the button that starts reordering |
| `TOOLBAR_REORDER_TRIGGER_AFTER` | After the button that starts reordering, before the toolbar's actions |
| `TOOLBAR_GROUPING_SELECTOR_BEFORE` | Before the grouping selector, after the toolbar's actions |
| `TOOLBAR_GROUPING_SELECTOR_AFTER` | After the grouping selector |
| `TOOLBAR_SEARCH_BEFORE` | Before the search field, whether or not the table is searchable |
| `TOOLBAR_SEARCH_AFTER` | After the search field, before the filters' button |
| `TOOLBAR_COLUMN_MANAGER_TRIGGER_BEFORE` | Before the column manager's button |
| `TOOLBAR_COLUMN_MANAGER_TRIGGER_AFTER` | After the column manager's button |
| `TOOLBAR_END` | Last in the toolbar |
| `TOOLBAR_AFTER` | After the toolbar |
| `SELECTION_INDICATOR_ACTIONS_BEFORE` | In the selection banner, before its links to select and deselect all |
| `SELECTION_INDICATOR_ACTIONS_AFTER` | In the selection banner, after its links to select and deselect all |
| `CONTENT_BEFORE` | Before the records, or the empty state |
| `CONTENT_AFTER` | After the records, or the empty state, before the pagination |
| `HEADER_CELL` | Once per column, in place of its header cell when the hook returns HTML, so the HTML brings its own `<th>` |

## Action modal positions

`Sylament\Actions\Twig\ActionsRenderHook` names every position an action's modal draws, each passing the class of the Live Component that hosts the action.

| Constant | Where it renders |
| --- | --- |
| `MODAL_CUSTOM_CONTENT_BEFORE` | First in the modal's body, before the content `modalContent()` sets |
| `MODAL_CUSTOM_CONTENT_AFTER` | After the content `modalContent()` sets, before the form |
| `MODAL_SCHEMA_BEFORE` | Before the modal's form, in a modal that has one |
| `MODAL_SCHEMA_AFTER` | After the modal's form, in a modal that has one |
| `MODAL_CUSTOM_CONTENT_FOOTER_BEFORE` | Before the content `modalContentFooter()` sets, after the form |
| `MODAL_CUSTOM_CONTENT_FOOTER_AFTER` | Last in the modal's body, before the footer's buttons |
