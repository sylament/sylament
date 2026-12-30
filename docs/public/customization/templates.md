---
title: Templates
description: "Override a block of a Sylament template, a Twig component's block or a whole template, and the panel's layout and page templates."
---

A template override is a Twig file of your application that replaces a template one of Sylament's packages ships, or changes one block of it.
Every Sylament package, from `sylament/support` to `sylament/panels`, draws its markup with Twig templates.
Symfony's TwigBundle looks in your application's `templates/bundles/` folder before a package's own templates.
A block is a named region of a template, such as the input of a text field.
An override that extends the shipped template redefines the blocks it names and keeps the rest of the markup.
A render hook adds markup at a named position without an override, as [Render hooks](render-hooks.md#registering-a-hook-on-every-page) explains.
A text a template prints changes in its catalogue, as [Translations](translations.md#changing-a-text) explains.
The example adds a note beneath the input of every text input field, in `templates/bundles/SylamentFormsBundle/partials/TextInput/index.html.twig`.

<Example name="customization/templates/text-input-note" no-preview />

## Overriding one block of a template

A block override is a file that extends the shipped template and redefines one `{% block %}` of it.
It lives in `templates/bundles/Sylament<Pkg>Bundle/` at the path of the shipped template under the package's `templates/` folder.
`<Pkg>` is `Support`, `Schemas`, `Forms`, `Actions`, `Tables`, `Notifications` or `Panels`, and the file extends the shipped template through the `@!Sylament<Pkg>` namespace.
The `!` makes Twig extend the shipped file in place of the override itself, as [How to Override any Part of a Bundle](https://symfony.com/doc/current/bundles/override.html#templates) explains.

A package keeps a template that PHP renders under `partials/<Name>/`, such as `partials/TextInput/index.html.twig`, and the template of a `<twig:>` tag under `components/<Name>/index.html.twig`.
[Overriding a block of a Twig component](#overriding-a-block-of-a-twig-component) explains the tags, which take a second place for the file.
[Blocks of the support components](#blocks-of-the-support-components) and the sections after it list every template and block.
When Symfony does not pick up a file in a new place, run `php bin/console cache:clear`.
How to Override any Part of a Bundle says so.

Every block is named `<template>_<region>`, where `<template>` is the template's folder in snake case, so `FieldWrapper` gives `field_wrapper_label`.
`{{ parent() }}` prints the shipped content of the block, and an override that omits it replaces the region.
A block that holds other blocks takes them with it.
Without `{{ parent() }}`, an override of `table_toolbar` removes the toolbar's search field, filters trigger and every other block inside it.

A block sees the variables that [What a template receives](#what-a-template-receives) lists.
The example puts a note above the header band of every table that has one, which holds its heading, description and header actions, in `templates/bundles/SylamentTablesBundle/partials/Table/index.html.twig`.

<Example name="customization/templates/table-header-note" no-preview />

## Overriding a block of a Twig component

A `<twig:SylamentSupport:Badge>` or `<twig:SylamentActions:ActionModal>` is an anonymous [Twig component](https://symfony.com/bundles/ux-twig-component/current/index.html), a template with its own props.
Its blocks are overridden by a file that extends the shipped template, as a partial's are, with the file in one of two places.
`templates/components/Sylament<Pkg>/<Name>.html.twig` is the first, and it wins when both exist.
`templates/bundles/Sylament<Pkg>Bundle/components/<Name>/index.html.twig` is the second.
Either file extends `@!Sylament<Pkg>/components/<Name>/index.html.twig`.

An override applies wherever a template draws the tag, Sylament's own templates included.
An override of the `Badge` tag reaches the chips of a tags input and the badges of a table's filter indicators.

The override declares no `{% props %}` and reads the tag's props as variables.

> [!WARNING]
> An override that declares `{% props %}` loses every prop it does not redeclare, with no error.
> The props fall back to their defaults and never reach the override.

> [!WARNING]
> A `<twig:block name="badge_icon">` written in the body of a tag in your own template beats the override of the block `badge_icon`.
> To change one call, fill the block at that call.

`<twig:SylamentForms:PlainFieldWrapper>` is the wrapper of the fields inside a [Fused group](../forms/fused-group.md).
It draws only its content, with the field's label hidden from sight, and its `plain_field_wrapper_label` block holds the label.
`fieldWrapperView()` replaces a field's wrapper, as [Custom fields](../forms/custom-fields.md#replacing-the-field-wrapper) explains.

The example adds a note, in `templates/components/SylamentActions/ActionModal.html.twig`, to the modal of a `delete` action, after the content that `modalContentFooter()` sets.
[Modals](../actions/modals.md#adding-content-to-the-modal) explains that content, and the note reads the `action` prop.

<Example name="customization/templates/action-modal-footer" no-preview />

`PlainFieldWrapper` takes these props.

| Prop | What it does |
| --- | --- |
| `field` | Takes the field the wrapper draws; the tag has no default for it, so every call passes one |
| `labelAsHeading` | Draws the label as a `<div>` that names the group, for a field that holds several inputs |
| `inlineLabelVerticalAlignment` | Takes what the field's template passes and draws nothing from it, since the wrapper has no label column |
| `content` | Holds the markup between the label and the end of the wrapper, as a block or a prop |

## Replacing a whole template

A file at the shipped template's path that has no `{% extends %}` replaces the template whole, in the places a block override lives.
A field's partial draws its own wrapper, with the label and the error messages, so a replacement of one draws the wrapper itself.
It opens the field's wrapper through `component.getFieldWrapperView`, which keeps `fieldWrapperView()` working, and prints `id`, `name` and `data-model` on its input as the shipped template does.
A replacement loses everything the shipped template drew, the markup its controllers need included, so copy what you keep.
`template()` draws one field, column or action from a template of your own and leaves the others alone, as [Overriding a component](components.md#drawing-a-component-with-a-template-of-your-own) explains.
The example replaces the textarea of every `Textarea` field with a six-row `<textarea>` inside the field's wrapper, in `templates/bundles/SylamentFormsBundle/partials/Textarea/index.html.twig`.

<Example name="customization/templates/textarea-replacement" no-preview />

A replacement of a Twig component declares its own `{% props %}`.
A prop it leaves out is no variable, and the value a call passes lands in `attributes`.
The example replaces the `DropdownHeader` tag, at `templates/components/SylamentSupport/DropdownHeader.html.twig`, keeps its four props and draws the header's label in bold.

<Example name="customization/templates/dropdown-header-replacement" no-preview />

## What a template receives

A partial receives `component`, the object it draws: the field, the column, the action or the table.
A schema component, which [Schemas](../schemas/index.md) explains, and a form field add `get`, `operation` and `record` to it, which [Custom fields](../forms/custom-fields.md#reading-the-form-in-the-template) explains.
A table column adds `record`, the row's record, as [Custom columns](../tables/custom-columns.md#reading-the-record-in-the-template) explains.
`templateData()` adds the variables you give it to any template that draws a component, as [Custom fields](../forms/custom-fields.md#rendering-a-template-as-a-field) explains.

A block sees `component` and the names the tables here list.
A name that a shipped template sets for its own use, such as `controller`, `loop` or `recordKey`, belongs to that template, so never read it.
A block that a template captures in a `{% set %}` sees only the variables set before that capture.

Each partial in the table receives the variables of its row besides `component`.
The repeater's `Simple.html.twig` and `Table.html.twig` variants receive those of its row, and the summarizer's `range.html.twig` and `values.html.twig` variants receive `state`.

| Template | Variables |
| --- | --- |
| `@SylamentSchemas/partials/Schema/index.html.twig` | `visibleChildren` |
| `@SylamentForms/partials/DateTimePicker/index.html.twig` | `minAttribute`, `maxAttribute` |
| `@SylamentForms/partials/FileUpload/index.html.twig` | `uploadedFiles`, `stateMap`, `mimeTypeMap`, `transformImages`, `maxFileSize`, `minSize`, `maxFilesMessage` |
| `@SylamentForms/partials/KeyValue/index.html.twig` | `rows`, `addAction`, `reorderAction`, `isReorderable`, `announcesReordering`, `animationDuration` |
| `@SylamentForms/partials/Repeater/index.html.twig` | `itemRows`, `addAction`, `hasController`, `announcesReordering`, `isCollapsible`, `persistCollapsed`, `isDragReorderable`, `animationDuration`, `gridColumns`, `collapseAllAction`, `expandAllAction`, `collapseAction`, `expandAction`, `labelBetweenItems`, `tableColumns`, `hasReorderColumn`, `hasActionsColumn`, `isCompact` |
| `@SylamentForms/partials/Select/index.html.twig` | `options`, `optionsForJs`, `selectedOptions`, `isNative` |
| `@SylamentSchemas/partials/Flex/index.html.twig` | `children`, `fromBreakpoint`, `verticalAlignmentClass`, `alignmentClass`, `isDense` |
| `@SylamentSchemas/partials/Section/index.html.twig` | `id`, `collapsible`, `labelId`, `labelledById`, `headingId`, `descriptionId`, `contentId`, `contentSchema`, `afterHeaderSchema`, `footerSchema`, `beforeLabelSchema`, `afterLabelSchema`, `aboveContentSchema`, `belowContentSchema` |
| `@SylamentSchemas/partials/Tab/index.html.twig` | `tabKey`, `tabId`, `isActive`, `isLiveComponentProperty`, `contentSchema`, `hasContent` |
| `@SylamentSchemas/partials/Tabs/index.html.twig` | `tabs`, `activeTab`, `activeTabKey`, `tabsKey`, `id`, `label`, `isContained`, `isScrollable`, `isVertical`, `isTabPersisted`, `tabQueryStringKey`, `hasLazyLoadedBadges`, `liveComponentProperty`, `activeLiveComponentTab`, `canGenerateTabLabel`, `schemaKey` |
| `@SylamentSchemas/partials/Wizard/index.html.twig` | `steps`, `startStep`, `wizardKey`, `schemaKey`, `id`, `label`, `isContained`, `isHeaderHidden`, `isSkippable`, `stepQueryStringKey`, `previousAction`, `nextAction`, `cancelActionComponent`, `cancelActionHtml`, `submitActionComponent`, `submitActionHtml` |
| `@SylamentSchemas/partials/Step/index.html.twig` | `stepKey`, `stepId`, `isActive`, `hasHeaderReference`, `labelText`, `contentSchema` |
| `@SylamentTables/partials/CheckboxColumn/index.html.twig` | `relatedRecord` |
| `@SylamentTables/partials/ImageColumn/index.html.twig` | `height`, `width` |
| `@SylamentTables/partials/SelectColumn/index.html.twig` | `relatedRecord` |
| `@SylamentTables/partials/TextInputColumn/index.html.twig` | `relatedRecord` |
| `@SylamentTables/partials/ToggleColumn/index.html.twig` | `relatedRecord` |
| `@SylamentTables/partials/Summarizer/index.html.twig` | `state` |

Two more kinds of name are in scope in a block.
The four trigger templates of an [action group](../actions/action-group.md), `ButtonTrigger`, `GroupedTrigger`, `IconButtonTrigger` and `LinkTrigger`, receive `group`, the action group, and no `component`.
The props of a Twig component are variables in its blocks, as the section of each component lists them.

The blocks of a panel's page template read `this`, the page, and `attributes`, the attributes its root receives.
They also read the variables the partial sets before its first block.

| Variable | What it holds |
| --- | --- |
| `breadcrumbs` | The page's crumbs with their texts translated, or an empty list when the panel hides breadcrumbs |
| `heading` | The page's heading |
| `subheading` | The page's subheading |
| `headerActions` | The page's declared header actions, hidden and refused ones included, which the shipped header filters by `isVisible()` and an override of `page_header` must too |
| `headerActionsAlignment` | The alignment of the header actions |
| `subNavigation` | The page's sub-navigation, empty on a page without one |
| `subNavigationPosition` | Where the sub-navigation sits, or `null` on a page without one |
| `hasUnsavedDataChangesAlert` | Whether the page warns before the user leaves with an unsaved change, as [Pages](../panels/pages.md#warning-about-unsaved-changes) explains |
| `guardsActionChanges` | Whether the panel guards its actions against unsaved changes |
| `savedDataHash` | The hash of the values `rememberData()` marked as saved, or `null` without the alert |

A `{% set %}` of your own at the top of a child template cannot replace one of these names.
The partial's value prints.
Give a variable of your own a name that the table does not use.

The partials of the record pages extend the page partial, so their blocks read the same variables.
The blocks of a [relation manager](../panels/relation-managers.md)'s partial and of a simple page's read `this` and `attributes`.
Read any other value off `this`.

## Finding a template and its blocks

A package's templates sit under `vendor/sylament/<package>/templates/`.
`components/<Name>/index.html.twig` holds the template of a `<twig:>` tag, and `partials/<Name>/` holds every other template, one folder per component and one file per variant.
Read the file of the template you override.
Its `{% block %}` lines are its blocks, and the `{% props %}` of a tag's file are its props.

Every block is named `<template>_<region>`, with the template's folder in snake case, so the blocks of `partials/Wizard/index.html.twig` start with `wizard_`.
The reference sections list the blocks and the template path of each package.
The `sy-` classes in a template are the ones that [CSS classes and tokens](css.md#finding-a-components-class) explains.

`debug:twig` takes a template name and prints the file that matches it, the files that override it and the paths Twig searches.
It lists no blocks.

```console
php bin/console debug:twig @SylamentForms/partials/TextInput/index.html.twig
```

This command lists the blocks of a template file:

```console
grep -nE '\{%-? *block ' vendor/sylament/forms/templates/partials/TextInput/index.html.twig
```

## Overriding a page's header and footer

A page's header and footer are the `page_header` and `page_footer` blocks of `@SylamentPanels/partials/Page/index.html.twig`, the default template of a panel page.
`page_header` holds the header band and its condition, so an override draws on a page that has no heading too.
`page_footer` is empty and draws below the page's content.
A template of your own that extends the partial fills either block, as [Pages](../panels/pages.md#rendering-the-page-from-a-template) explains for `$template`, `getTemplate()` and `page_content`.
A file at `templates/bundles/SylamentPanelsBundle/partials/Page/index.html.twig` that extends `@!SylamentPanels/partials/Page/index.html.twig` changes the same blocks for every page.
The example adds `page_footer` to the template that `make:sylament-page` wrote for a Reports page, `templates/sylament/pages/reports.html.twig`, and puts a line below the page's content.

<Example name="customization/templates/page-footer" no-preview />

The header band is `<twig:SylamentPanels:Header>`, an anonymous Twig component, and its blocks name its parts.
An override of it lives at `templates/bundles/SylamentPanelsBundle/components/Header/index.html.twig`, or in the `components/SylamentPanels/` folder, as Overriding a block of a Twig component explains.

The blocks of the page partial read `headerActions` and `headerActionsAlignment`, and the blocks of the tag read its props, `actions` and `actionsAlignment`.
The example adds a line after the heading of every page that has one.

<Example name="customization/templates/header-heading" no-preview />

| Block | What it wraps |
| --- | --- |
| `page_header` | The header band, drawn when the page has actions, breadcrumbs, a heading or a subheading |
| `page_footer` | An empty region below the page's content |
| `header_breadcrumbs` | The breadcrumbs, when the page has some |
| `header_heading` | The heading in an `<h1>`, when the page has one |
| `header_subheading` | The subheading in a `<p>`, when the page has one |
| `header_actions` | The header actions with their alignment, when the page has some |

| Prop | What it does |
| --- | --- |
| `breadcrumbs` | Holds the crumbs, where a string key is a link's URL and an integer key gives plain text |
| `heading` | Holds the text of the `<h1>` |
| `subheading` | Holds the text of the subheading |
| `actions` | Holds the header actions' markup, as a block or a prop |
| `actionsAlignment` | Sets the alignment of the actions with an `Alignment` case |
| `renderHookScopes` | Holds the scopes the header's render hook positions pass |

## Rendering a resource page from a template of your own

`$template` names the template of a resource page, as it does on any page.
The four resource pages, which [Resources](../panels/resources.md#registering-the-resources-pages) explains, start from three partials.
Each partial extends the page partial and fills its `page_content` block.
A template of your own that extends one keeps the page's header, sub-navigation and modals.
`EditRecord/index.html.twig` extends `Page/form.html.twig`, and the partials sit at `@SylamentPanels/partials/`.

| Property | What it holds |
| --- | --- |
| `CreateRecord::$template` | `@SylamentPanels/partials/Page/form.html.twig`, the form with its button row |
| `EditRecord::$template` | `@SylamentPanels/partials/EditRecord/index.html.twig`, the same form with the page's content below it |
| `ListRecords::$template` | `@SylamentPanels/partials/Page/table.html.twig`, the tabs and the table |
| `ManageRelatedRecords::$template` | `@SylamentPanels/partials/Page/table.html.twig`, drawn for a page of related records |

The form partial draws the form inside a `<form>` element, and its blocks wrap what the form holds.

`page_after_form` is empty in the form partial.
The edit page's partial fills it with the page's `content` schema, as [Edit record](../panels/edit-record.md#adding-content-below-the-form) explains.
That schema holds the relation managers.

An override of `page_content` on any of these partials that omits `{{ parent() }}` removes the form or the table.
An override of `page_after_form` on an edit page that omits `{{ parent() }}` removes the relation managers.
The example puts a note above the relation managers of a post's edit page, in a template that the edit page names in `$template`.

<Example name="customization/templates/edit-post-note" no-preview />

| Block | What it wraps |
| --- | --- |
| `page_form_errors` | The list of messages that name no field, drawn when the form has some |
| `page_form_schema` | The form's schema |
| `page_form_actions` | The form's button row, drawn when the page has buttons |
| `page_after_form` | The region below the `<form>` element, outside it |
| `page_tabs` | The page's tabs, drawn when the page has some |
| `page_table` | The page's table |

## Rendering a simple page from a template of your own

A simple page is a page without the sidebar, which [Pages](../panels/pages.md#showing-a-page-without-the-sidebar) explains.
`SimplePage::$template` is `@SylamentPanels/partials/SimplePage/index.html.twig`, and a template of your own that extends it fills the blocks that the table lists.
The partial draws its header with `<twig:SylamentPanels:SimpleHeader>`, which takes the props `heading`, `subheading`, `logo`, `brandName`, `brandLogo`, `darkModeBrandLogo` and `brandLogoHeight`.
The layout of a simple page, `<twig:SylamentPanels:SimpleLayout>`, holds the blocks `simple_layout_header` and `simple_layout_content`.
It takes the props that [Giving a page a layout of its own](#giving-a-page-a-layout-of-its-own) lists.
The example adds a note below the content of a simple page.

<Example name="customization/templates/outage-content" no-preview />

The rows from `register_form` to `edit_profile_form_actions` are blocks of the account pages' partials, which extend the simple page's partial.
A template of yours that overrides one of them extends that page's partial, such as `@SylamentPanels/partials/Register/index.html.twig`.
A profile page in the panel's layout, `profile(isSimple: false)`, is drawn from `@SylamentPanels/partials/Page/form.html.twig` and takes its `page_*` blocks.

| Block | What it wraps |
| --- | --- |
| `simple_page_header` | The simple header, drawn when the page has a heading, a subheading or the logo |
| `simple_page_content` | The page's `content` schema |
| `simple_header_logo` | The brand logo, drawn while the `logo` prop is on |
| `simple_header_heading` | The heading in an `<h1>`, when the page has one |
| `simple_header_subheading` | The subheading in a `<p>`, when the page has one |
| `simple_layout_header` | The strip that holds the user menu, drawn while `hasTopbar` is on |
| `simple_layout_content` | The `<main>` element that holds the page |
| `register_form` | The `<form>` of a panel's registration page |
| `register_form_errors` | The list of messages that name no field, drawn when the registration form has some |
| `register_form_schema` | The registration form's schema |
| `register_form_actions` | The registration form's button row, drawn when the page has buttons |
| `request_password_reset_form` | The `<form>` of a panel's page that asks for a password reset link |
| `request_password_reset_form_schema` | The schema of that form |
| `request_password_reset_form_actions` | The button row of that form, drawn when the page has buttons |
| `reset_password_form` | The `<form>` of the page a password reset link opens |
| `reset_password_form_schema` | The schema of the form that sets the new password |
| `reset_password_form_actions` | The button row of the form that sets the new password, drawn when the page has buttons |
| `edit_profile_form_errors` | On a panel's profile page, the list of messages that name no field, drawn when the form has some |
| `edit_profile_form_schema` | On a panel's profile page, the form's schema |
| `edit_profile_form_actions` | On a panel's profile page, the form's button row, drawn when the page has buttons |

## Rendering a relation manager from a template of your own

`RelationManager::$template` is `@SylamentPanels/partials/RelationManager/index.html.twig`, and `getTemplate()` returns it.
Set `$template` on a relation manager to draw it from a template of your own, or override `getTemplate()` to choose the template in code.
The partial is no extension of the page partial, so a template of your own extends it directly.
The example puts a note above the tags manager's table.

<Example name="customization/templates/tags-manager-table" no-preview />

| Block | What it wraps |
| --- | --- |
| `relation_manager_tabs` | The manager's tabs, drawn when it has some |
| `relation_manager_table` | The manager's table |

## Overriding an account email

The emails that a panel sends, which [Account pages](../panels/account-pages.md#changing-the-account-emails) explains, share the layout `@SylamentPanels/partials/Email/index.html.twig`, and each has a template of its own beside it that extends the layout.

| Block | What it wraps |
| --- | --- |
| `email_brand` | The panel's brand name, drawn when the panel has one |
| `email_body` | The greeting and the lines above the button |
| `email_action` | The button, and its link as text |
| `email_footer` | The lines below the button and the sign-off |

## Overriding the sidebar, the topbar and the user menu

The panel's layout draws the topbar, the sidebar and the page's `<main>` element.
The topbar and the sidebar draw the user menu, the logo and the navigation.
Each is a block of its tag's template.
An override of the topbar or the sidebar lives where Overriding a block of a Twig component says.

The tags that the blocks hold take props, which an override copies when it writes the call again.
`<twig:SylamentPanels:Logo>` draws the brand, `<twig:SylamentPanels:UserMenu>` the user menu and `<twig:SylamentPanels:TopbarItem>` one entry of the topbar's navigation.
`<twig:SylamentPanels:SidebarGroup>` takes `group`, `groupIndex`, `sidebarCollapsible` and `hasTopNavigation`, and `<twig:SylamentPanels:SidebarItem>` takes `item`, `grouped`, `subGrouped`, `hasIcon` and `sidebarCollapsible`.
The sidebar's templates pass these, so an override of `sidebar_nav` or `sidebar_group_items` writes them again as the shipped call does.
`group` and `item` have no default, so every call passes them.
`Logo`, `SidebarItem` and `TopbarItem` declare no block, so a block that draws one, such as `sidebar_group_items`, is where you change it.

The user menu's dropdown shows the `user_menu_theme_switcher` block.
Its trigger is the signed-in user's avatar, which also prints the user's name in the sidebar, or an icon button for a guest.
Wherever you write `<twig:SylamentPanels:UserMenu>` on a page of a panel, it renders a signed-in user's menu as a Live Component of its own, `SylamentPanels:SimpleUserMenu`.
That component runs the actions of the menu's items and draws their modals.
It renders the tag again inside it, so your override applies there too.

The class behind `<twig:SylamentPanels:UserMenu>` declares its template, `@SylamentPanels/components/UserMenu/index.html.twig`.
Its override therefore lives at `templates/bundles/SylamentPanelsBundle/components/UserMenu/index.html.twig`, and a file in `templates/components/SylamentPanels/` is never read.
The example prints an Account label before the trigger.

<Example name="customization/templates/user-menu-trigger" no-preview />

| Block | What it wraps |
| --- | --- |
| `layout_topbar` | The topbar, on a panel with a topbar; on a page of the panel serving the request it holds `<twig:SylamentPanels:LiveTopbar />` |
| `layout_sidebar` | The sidebar, on a panel with navigation; on a page of the panel serving the request it holds `<twig:SylamentPanels:LiveSidebar />` |
| `layout_content` | The `<main id="sy-pa-main">` element that holds the page |
| `topbar_logo` | The brand logo, inside a link to `homeUrl` when the tag receives one |
| `topbar_navigation` | The navigation groups, on a panel whose navigation sits in the topbar |
| `topbar_global_search` | The global search field, on a panel with global search |
| `topbar_user_menu` | The user menu, last in the topbar, on a panel whose user menu sits there |
| `sidebar_logo` | The brand logo in the sidebar's header |
| `sidebar_header_controls` | The global search field, on a panel with global search and no topbar |
| `sidebar_nav` | The navigation, a `<twig:SylamentPanels:SidebarGroup>` for each group |
| `sidebar_footer` | The user menu at the bottom of the sidebar, on a panel whose user menu sits there, which is a panel without a topbar unless it sets a position, as [User menu](../panels/user-menu.md#placing-the-user-menu) explains |
| `sidebar_group_label` | A group's label with its icon and chevron, on a group that has a label |
| `sidebar_group_items` | A group's list of items, a `<twig:SylamentPanels:SidebarItem>` for each |
| `user_menu_trigger` | The button that opens the menu |
| `user_menu_theme_switcher` | The theme switcher in the menu, on a panel that has it |
| `user_menu_dropdown` | The dropdown that prints the trigger and the menu |

`Logo` takes these props.

| Prop | What it does |
| --- | --- |
| `brandName` | Holds the text drawn when the panel has no logo |
| `brandLogo` | Holds the logo, a URL or a `Markup` such as an inline SVG |
| `darkModeBrandLogo` | Holds the logo drawn in dark mode, in place of `brandLogo` |
| `brandLogoHeight` | Holds the CSS height of the logo, `1.5rem` unless you set it |

`UserMenu` takes these props.

| Prop | What it does |
| --- | --- |
| `hasThemeSwitcher` | Draws the theme switcher in the menu |
| `defaultThemeMode` | Names the mode whose button the switcher presses on a page without the theme script, as [Dark mode](../styling/dark-mode.md#adding-the-theme-script-to-your-own-page) explains |
| `position` | Names where the menu is drawn, `topbar` unless you set it; `sidebar` prints the user's name beside the avatar |
| `placement` | Sets where the dropdown opens, `bottom-end` unless you set it |
| `teleport` | Positions the dropdown's panel against the viewport, as [Dropdown](../support/dropdown.md#escaping-a-clipping-container) explains |

`TopbarItem` takes these props.

| Prop | What it does |
| --- | --- |
| `tag` | Sets the root element, `li` unless you set it |
| `url` | Makes the entry a link to that URL; without it the entry is a button |
| `shouldOpenUrlInNewTab` | Opens a link in a new tab |
| `active` | Marks the entry as the current one |
| `icon` | Holds the entry's icon |
| `activeIcon` | Holds the icon drawn in place of `icon` while the entry is active |
| `label` | Holds the entry's text |
| `badge` | Holds the badge's text |
| `badgeColor` | Holds the badge's color, `primary` unless you set it |
| `badgeTooltip` | Holds the badge's tooltip |

## Replacing the topbar or the sidebar

`<twig:SylamentPanels:Topbar>` and `<twig:SylamentPanels:Sidebar>` are the anonymous tags that the layout draws, and a file at `templates/components/SylamentPanels/Topbar.html.twig` replaces one whole.
On a page of the panel serving the request, a [Live Component](https://symfony.com/bundles/ux-live-component/current/index.html) named `SylamentPanels:LiveTopbar` or `SylamentPanels:LiveSidebar` renders the tag.
It draws the tag again on a refresh, as [Navigation](../panels/navigation.md#refreshing-the-sidebar-and-the-topbar) explains.
A replacement must render one root element that prints `{{ attributes }}`, with nothing around it but whitespace and comments.
Otherwise the page fails with a `Twig\Error\RuntimeError` that names the component, the problem and the file of your replacement.
The replacement declares every prop that the `Topbar` and `Sidebar` tables list.
A prop it leaves out stays in `attributes`, which its root prints as HTML attributes.
The example replaces the topbar with a header that holds the logo, the `end` slot and the user menu.
It draws no sidebar toggle, search or navigation.
The user menu draws the modals of its items itself, so the header needs no `<twig:SylamentActions:Modals />`.

<Example name="customization/templates/topbar" no-preview />

`Topbar` takes these props.

| Prop | What it does |
| --- | --- |
| `brandName` | Holds the text drawn when the panel has no logo |
| `brandLogo` | Holds the logo, a URL or a `Markup` |
| `darkModeBrandLogo` | Holds the logo drawn in dark mode |
| `brandLogoHeight` | Holds the CSS height of the logo |
| `homeUrl` | Holds the URL the logo links to |
| `hasGlobalSearch` | Draws the global search field |
| `hasThemeSwitcher` | Draws the theme switcher in the user menu |
| `defaultThemeMode` | Names the mode whose button the theme switcher presses |
| `navigation` | Holds the navigation groups drawn in the topbar, empty unless the navigation sits there |
| `hasNavigation` | Draws the button that opens the sidebar |
| `hasTopNavigation` | Draws the navigation groups in the topbar |
| `isSidebarCollapsibleOnDesktop` | Draws the buttons that collapse the sidebar on a wide screen |
| `isSidebarFullyCollapsibleOnDesktop` | Draws the button that expands a sidebar collapsed out of view |
| `end` | Holds the markup drawn after global search and before the user menu, as a block or a prop |

`Sidebar` takes these props.

| Prop | What it does |
| --- | --- |
| `navigation` | Holds the navigation groups |
| `brandName` | Holds the text drawn when the panel has no logo |
| `brandLogo` | Holds the logo, a URL or a `Markup` |
| `darkModeBrandLogo` | Holds the logo drawn in dark mode |
| `brandLogoHeight` | Holds the CSS height of the logo |
| `homeUrl` | Holds the URL the logo links to |
| `hasTopbar` | Tells the sidebar whether the panel has a topbar, which decides where the collapse buttons draw and, on a request no panel serves, whether the sidebar holds the user menu |
| `hasTopNavigation` | Tells each sidebar group that the navigation sits in the topbar |
| `isSidebarCollapsibleOnDesktop` | Draws the buttons that collapse the sidebar on a wide screen, in a sidebar without a topbar |
| `isSidebarFullyCollapsibleOnDesktop` | Draws the button that collapses the sidebar out of view, in a sidebar without a topbar |
| `hasGlobalSearch` | Draws the global search field |
| `hasThemeSwitcher` | Draws the theme switcher in the user menu |
| `defaultThemeMode` | Names the mode whose button the theme switcher presses |

## Giving a page a layout of its own

A layout is the Twig component that the page's HTML document draws in its `<body>`.
It wraps the page in the shell, with the topbar, the sidebar and the `<main>` element.
`$layout` names it, `getLayout()` returns the name, and the default is `Page::LAYOUT`, `SylamentPanels:Layout`.
A simple page's is `SimplePage::LAYOUT`, `SylamentPanels:SimpleLayout`.
The name is that of any Twig component, so a template at `templates/components/ReceiptLayout.html.twig` is the layout `ReceiptLayout`.

`<twig:SylamentPanels:LiveTopbar />` and `<twig:SylamentPanels:LiveSidebar />` draw the panel's shell and refresh it.
A layout that draws the shell writes them in place of `Topbar` and `Sidebar`.

A layout takes these props, which `<twig:SylamentPanels:Layout>` and `<twig:SylamentPanels:SimpleLayout>` both declare, and prints the page in its `content` block.
A layout of your own declares them all, because a prop it leaves out is no variable.

| Prop | What it does |
| --- | --- |
| `panel` | Holds the `Panel` that serves the page |
| `content` | Holds the page's markup, as a block or a prop |
| `maxContentWidthClass` | Holds the class of the content's maximum width, from the page's width or the panel's |
| `hasTopbar` | Holds the `hasTopbar` key of `getLayoutData()`, `true` unless set; only `SimpleLayout` acts on it |
| `renderHookScopes` | Holds the scopes the page's render hook positions pass |
| `layoutData` | Holds the whole array that `getLayoutData()` returns |

`getLayoutData()` returns the array of values the page hands its layout, and an empty array unless you override it.
The controller also reads two of its keys for every page.
`maxContentWidth` sets the page's width in place of `$maxContentWidth`, which [Pages](../panels/pages.md#setting-the-pages-width) explains, and the panel's, and `hasTopbar` becomes the layout's prop.
A simple page returns both keys, with `hasTopbar` set by `hasTopbar()`.
The example is a layout, in `templates/components/ReceiptLayout.html.twig`, that draws only the page and reads a paper size from `layoutData`.

<Example name="customization/templates/receipt-layout" no-preview />

The `Receipt` page names that layout in `$layout` and hands it the paper size.

<Example name="customization/templates/receipt" no-preview />

## Overriding the page's HTML document

The panel's pages answer with a whole HTML document, which the controller renders from `@SylamentPanels/partials/Document/index.html.twig`.
An override of its blocks lives at `templates/bundles/SylamentPanelsBundle/partials/Document/index.html.twig` and extends `@!SylamentPanels/partials/Document/index.html.twig`.
The document draws the layout and the notifications host inside `document_body`, between the `panels::body.start` and `panels::body.end` positions.
An override of `document_body` that omits `{{ parent() }}` draws the layout and the notifications host itself.
The document's attributes on `<html>` and `<body>` sit outside the blocks, and [Adding attributes to the page's `<html>` and `<body>`](#adding-attributes-to-the-pages-html-and-body) sets them.
The example puts a site name after the page's title and adds a robots tag to the head.

<Example name="customization/templates/document-head" no-preview />

The document's blocks read these variables, which the controller passes.

| Variable | What it holds |
| --- | --- |
| `panel` | The `Panel` that serves the page |
| `pageTitle` | The page's title |
| `htmlAttributes` | The attributes of `<html>`: `lang`, `dir`, those of `getExtraHtmlAttributes()` and the `dark` class of a forced dark mode |
| `bodyAttributes` | The attributes of `getExtraBodyAttributes()` |
| `renderHookScopes` | The scopes the page's render hook positions pass |
| `layout` | The name of the page's layout |
| `layoutProps` | The props the layout receives |
| `componentName` | The name of the page's Live Component |
| `componentProps` | The props of the page's Live Component |

| Block | What it wraps |
| --- | --- |
| `document_head` | Everything inside `<head>`, from the `panels::head.start` position to `panels::head.end` |
| `document_title` | The text of `<title>`, the page's title and the brand name when the panel has one |
| `document_stylesheets` | The stylesheets, the font tags and the style that sets the sidebar's width and the fonts |
| `document_javascripts` | The scripts, which hold `document_importmap` |
| `document_importmap` | The importmap of the panel's entrypoints |
| `document_body` | The content of `<body>`: the layout, the notifications host and the render hook positions around them |

## Adding attributes to the page's `<html>` and `<body>`

`getExtraHtmlAttributes()` returns the attributes the page's `<html>` element carries, and `getExtraBodyAttributes()` those of its `<body>`.
Both return a map of names to scalar values, empty unless you override them.
A `lang` or `dir` key in `getExtraHtmlAttributes()` replaces the value the controller sets.
A `class` there follows the `dark` class a forced dark mode adds.
`<body>` carries `sy sy-pa-document sy-panel-<id>` first, and a `class` in `getExtraBodyAttributes()` adds to it.
The example turns Turbo Drive off for the links of one page, as [SPA mode](../panels/spa-mode.md#excluding-urls-from-spa-mode) explains, and marks the page's `<html>` with a class.

<Example name="customization/templates/statement" no-preview />

## Overriding the sub-navigation

A page with sub-navigation draws the `<twig:SylamentPanels:SubNavigation>` tag twice, once before its content and once after it with `end` on, as [Sub-navigation](../panels/sub-navigation.md#positioning-the-sub-navigation) explains.
Its blocks name the bands, and the one drawn depends on the position the page sets.
`<twig:SylamentPanels:SubNavigationSidebar>`, `<twig:SylamentPanels:SubNavigationMobileMenu>` and `<twig:SylamentPanels:SubNavigationTabs>` are the tags that the blocks hold, and only the sidebar tag has a block of its own.
`SubNavigation` takes the props `navigation`, `position`, `end` and `renderHookScopes`, `SubNavigationSidebar` takes `navigation` and `renderHookScopes`, and the other two take `navigation`.
An override of a block replaces its tag whole unless it calls `{{ parent() }}`.
The example wraps the tabs of a page with its sub-navigation at the top, in `templates/components/SylamentPanels/SubNavigation.html.twig`.

<Example name="customization/templates/sub-navigation-top" no-preview />

| Block | What it wraps |
| --- | --- |
| `sub_navigation_mobile` | The dropdown menu that holds every item, drawn before the page's content |
| `sub_navigation_start` | The band at the start of the page, drawn when the position is `start` |
| `sub_navigation_top` | The tabs at the top of the page, drawn when the position is `top` |
| `sub_navigation_end` | The band at the end of the page, drawn when the position is `end` |
| `sub_navigation_sidebar_groups` | The list of groups in a sub-navigation sidebar |

## Overriding global search

`<twig:SylamentPanels:GlobalSearch>` is the search field and its results, which [Global search](../panels/global-search.md) explains, and its class declares its template, `@SylamentPanels/components/GlobalSearch/index.html.twig`.
Its override therefore lives at `templates/bundles/SylamentPanelsBundle/components/GlobalSearch/index.html.twig`, and a file in `templates/components/SylamentPanels/` is never read.
Its blocks read `this`, the component.
Its two Live Component props are `search`, the term the user typed, and `panelId`, the panel the component searches for.
The example adds a line below the results, which draw only while the field holds a term.

<Example name="customization/templates/global-search-results" no-preview />

| Block | What it wraps |
| --- | --- |
| `global_search_field` | The search field with its label |
| `global_search_results` | The results panel, drawn while the field holds a term |

## Blocks of the support components

The `<twig:SylamentSupport:*>` tags draw their markup in `@SylamentSupport/components/<Name>/index.html.twig`, and each row is a block of that template.
An override reaches every template that draws the tag, as Overriding a block of a Twig component explains.
The tag's props are variables in its blocks.
`@SylamentSupport/partials/Styles/index.html.twig` is the partial that prints the `<link>` tags and the palette `<style>` of `sylament_styles()`, which [Themes](../styling/themes.md#linking-sylaments-styles-outside-a-panel) explains, and it holds no block.
Override it at `templates/bundles/SylamentSupportBundle/partials/Styles/index.html.twig`, and read `stylesheet`, `fontsStylesheet`, `stylesheets`, `palette`, `nonce` and `attributes` there.

| Block | What it wraps |
| --- | --- |
| `badge_icon` | The icon, when the badge has one |
| `badge_label` | The label, unless the badge hides it from sight |
| `badge_delete_button` | The delete button, on a deletable badge |
| `button_icon` | The icon, when the button has one |
| `button_label` | The label |
| `dropdown_trigger` | The element the user clicks, which holds the `trigger` slot |
| `dropdown_content` | The panel that opens, which holds the `content` slot |
| `dropdown_header_icon` | The icon, when the header has one |
| `dropdown_header_label` | The label in a `<span>` |
| `dropdown_item_icon` | The icon, when the item has one |
| `dropdown_item_label` | The label in a `<span>` |
| `dropdown_item_badge` | The badge after the label, when the item has one |
| `fieldset_label` | The `<legend>` with the required mark, when the fieldset has a label |
| `fieldset_content` | The content |
| `icon_button_icon` | The icon, the only child of the button |
| `input_wrapper_prefix` | The prefix, drawn when the wrapper has a prefix text, icon or action |
| `input_wrapper_content` | The element that holds the input |
| `input_wrapper_suffix` | The suffix, drawn when the wrapper has a suffix text, icon or action |
| `link_icon` | The icon, when the link has one |
| `link_label` | The label in a `<span>`, unless the link hides it from sight |
| `modal_header` | The header with the close button, icon, heading and description, drawn when the modal has an icon, heading or description |
| `modal_content` | The content in a `<div>`, drawn when the modal has content |
| `modal_footer` | The footer, drawn when the modal has a `footer` slot or footer actions |
| `pagination_overview` | The text that names the first and last record of the page and the total |
| `pagination_per_page` | The select for the records per page, drawn when it has more than one option |
| `pagination_items` | The links to the pages, drawn when the paginator has pages |
| `section_header` | The header with the icon, heading, description, after-header content and collapse button, drawn when the section has one of them |
| `section_content` | The content, drawn when the section has content or a footer |
| `section_footer` | The footer, when the section has one |
| `tabs_item_icon` | The icon, when the item has one |
| `tabs_item_label` | The label in a `<span>` |
| `tabs_item_badge` | The badge, as the `badge` slot or the props, when the item has one |

## Blocks of the forms templates

The templates of `sylament/forms` draw each field at `@SylamentForms/partials/<Name>/index.html.twig`, and its wrappers at `@SylamentForms/components/<Name>/index.html.twig`.
A block of a field's template wraps the control and leaves the label and the error messages to the field wrapper.
Each field opens its wrapper through `component.getFieldWrapperView`.
A field's partial receives the variables that What a template receives lists.

### Templates of the fields

Override a template at `templates/bundles/SylamentFormsBundle/` followed by the path after `@SylamentForms/`.
`Hidden` is the only template without a block, so you replace it whole.

| Template | What it draws |
| --- | --- |
| `@SylamentForms/partials/Checkbox/index.html.twig` | The `Checkbox` field |
| `@SylamentForms/partials/CheckboxList/index.html.twig` | The `CheckboxList` field |
| `@SylamentForms/partials/DateTimePicker/index.html.twig` | The `DateTimePicker` field, and the `DatePicker` and `TimePicker` that extend it |
| `@SylamentForms/partials/FileUpload/index.html.twig` | The `FileUpload` field |
| `@SylamentForms/partials/FusedGroup/index.html.twig` | The `FusedGroup` component |
| `@SylamentForms/partials/Hidden/index.html.twig` | The `Hidden` field |
| `@SylamentForms/partials/KeyValue/index.html.twig` | The `KeyValue` field |
| `@SylamentForms/partials/Radio/index.html.twig` | The `Radio` field |
| `@SylamentForms/partials/Repeater/index.html.twig` | The `Repeater` field, as the item list its default view draws |
| `@SylamentForms/partials/Repeater/Simple.html.twig` | A `Repeater` made with `simple()` |
| `@SylamentForms/partials/Repeater/Table.html.twig` | A `Repeater` made with `table()` |
| `@SylamentForms/partials/Select/index.html.twig` | The `Select` field |
| `@SylamentForms/partials/TagsInput/index.html.twig` | The `TagsInput` field |
| `@SylamentForms/partials/TextInput/index.html.twig` | The `TextInput` field |
| `@SylamentForms/partials/Textarea/index.html.twig` | The `Textarea` field |
| `@SylamentForms/partials/Toggle/index.html.twig` | The `Toggle` field |
| `@SylamentForms/partials/ToggleButtons/index.html.twig` | The `ToggleButtons` field |
| `@SylamentForms/partials/ToggleButtons/Grouped.html.twig` | A `ToggleButtons` made with `grouped()` |

### Blocks of the field templates

A variant of the repeater or the toggle buttons declares the blocks it shares with the default view under the same names.
One row covers them.
A block that holds other blocks takes them along when an override omits `{{ parent() }}`.

| Block | What it wraps |
| --- | --- |
| `checkbox_control` | The checkbox `<input>` |
| `checkbox_list_control` | The options group, which holds the search, actions, options and no-results blocks |
| `checkbox_list_search` | The search field, when the list is searchable |
| `checkbox_list_actions` | The select-all and deselect-all actions, when the list has the bulk toggle |
| `checkbox_list_options` | The options |
| `checkbox_list_no_search_results_message` | The message for a search with no match, when the list is searchable |
| `date_time_picker_control` | The input with its affixes and datalist |
| `file_upload_control` | The upload group with FilePond's input and its error message, which holds `file_upload_editor` |
| `file_upload_editor` | The image editor dialog, when the field has an editor and is enabled |
| `fused_group_control` | The group with its child schema |
| `key_value_control` | The control with everything inside it |
| `key_value_table` | The table of rows |
| `key_value_add_action` | The add action, when the field has one |
| `radio_control` | The group of options |
| `repeater_control` | The repeater's group, in every variant, which holds the other repeater blocks |
| `repeater_actions` | The collapse-all and expand-all actions, in the default view, when the field has them |
| `repeater_items` | The items: the list in the default and simple views, the `<table>` in the table view |
| `repeater_item_header` | An item's header, in the default view, when the item has one |
| `repeater_item_content` | An item's schema, in every variant |
| `repeater_item_actions` | An item's actions, in the simple and table views |
| `repeater_item_reorder_actions` | An item's reorder and move actions, in the table view |
| `repeater_between_items` | What sits between two items, in the default view |
| `repeater_table_header` | The `<thead>` of the column headers, in the table view |
| `repeater_add_action` | The add action, in every variant, when the field has one |
| `select_control` | The input with its affixes, native or enhanced |
| `tags_input_control` | The control with its affixes, tags and suggestions |
| `text_input_control` | The input with its affixes, datalist and copy message |
| `textarea_control` | The `<textarea>` with its autosize sizer |
| `toggle_control` | The switch, drawn in the label prefix of an inline toggle and in the content otherwise |
| `toggle_buttons_control` | The buttons, in the default and grouped views |

### Blocks of the field wrappers

`<twig:SylamentForms:FieldWrapper>` is the wrapper of every field, and `<twig:SylamentForms:PlainFieldWrapper>` that of the fields in a fused group.
Both are anonymous Twig components, so Overriding a block of a Twig component explains where an override lives.

| Block | What it wraps |
| --- | --- |
| `field_wrapper_label` | The visible label column with the label's prefix and suffix and the label schemas, drawn when the field has one of them, and empty when an [inline label](../forms/fields.md#placing-the-label-beside-the-field) has none to draw |
| `field_wrapper_error_messages` | The list of validation messages, when the field has some |
| `plain_field_wrapper_label` | The label that screen readers read, when the field has a label |

## Blocks of the schemas templates

The templates of `sylament/schemas` draw each schema component at `@SylamentSchemas/partials/<Name>/index.html.twig`.
Override a template at `templates/bundles/SylamentSchemasBundle/` followed by the path after `@SylamentSchemas/`.
A partial receives the variables that What a template receives lists.

| Template | What it draws |
| --- | --- |
| `@SylamentSchemas/partials/Actions/index.html.twig` | The `Actions` component |
| `@SylamentSchemas/partials/EmbeddedSchema/index.html.twig` | The `EmbeddedSchema` component |
| `@SylamentSchemas/partials/Fieldset/index.html.twig` | The `Fieldset` component |
| `@SylamentSchemas/partials/Flex/index.html.twig` | The `Flex` component |
| `@SylamentSchemas/partials/Grid/index.html.twig` | The `Grid` component |
| `@SylamentSchemas/partials/Group/index.html.twig` | The `Group` component |
| `@SylamentSchemas/partials/Html/index.html.twig` | The `Html` component |
| `@SylamentSchemas/partials/Icon/index.html.twig` | The `Icon` component |
| `@SylamentSchemas/partials/LiveComponent/index.html.twig` | The `LiveComponent` component |
| `@SylamentSchemas/partials/RenderHook/index.html.twig` | The `RenderHook` component |
| `@SylamentSchemas/partials/Schema/index.html.twig` | A `Schema`, which draws its visible components |
| `@SylamentSchemas/partials/Section/index.html.twig` | The `Section` component |
| `@SylamentSchemas/partials/Step/index.html.twig` | A step of the `Wizard` |
| `@SylamentSchemas/partials/Tab/index.html.twig` | A tab of the `Tabs` component |
| `@SylamentSchemas/partials/Tabs/index.html.twig` | The `Tabs` component |
| `@SylamentSchemas/partials/Text/index.html.twig` | The `Text` component |
| `@SylamentSchemas/partials/Wizard/index.html.twig` | The `Wizard` component |

| Block | What it wraps |
| --- | --- |
| `actions_label` | The label row of an `Actions` component, when it has a label |
| `actions_content` | The row of actions with its alignment, drawn when an action is visible |
| `section_label` | The label row of a `Section` with its before and after label schemas, when it has a label |
| `tabs_nav` | The tab navigation, which holds `tabs_dropdown` |
| `tabs_dropdown` | The overflow dropdown, drawn when the tabs are neither scrollable nor driven by a Live Component property |
| `wizard_header` | The list of step headers, unless [`hiddenHeader()`](../schemas/wizard.md#hiding-the-step-header) hides it |
| `wizard_footer` | The footer with the previous, cancel, next and submit slots |

## Blocks of the infolists templates

`<twig:SylamentInfolists:EntryWrapper>` is the wrapper of an entry, which an entry's own template opens through `component.getEntryWrapperView`.
It is an anonymous Twig component, so Overriding a block of a Twig component explains where an override lives.
Its blocks read `entry`, the entry it draws.

| Block | What it wraps |
| --- | --- |
| `entry_wrapper_label` | The label column with the visible label, the hint and the label schemas, drawn when the entry has one of them, and empty when an inline label has none to draw |
| `entry_wrapper_content` | What the entry shows, as a link, a button or a plain element, with what stands before and after it, the content schemas and the helper text |

`@SylamentInfolists/partials/TextEntry/index.html.twig` draws what a text entry shows, inside its wrapper.
Override it at `templates/bundles/SylamentInfolistsBundle/partials/TextEntry/index.html.twig`, and extend `@!SylamentInfolists/partials/TextEntry/index.html.twig`.
Its blocks read `component`, the `TextEntry`.

| Block | What it wraps |
| --- | --- |
| `text_entry_placeholder` | The placeholder, while the value is blank and the entry has one |
| `text_entry_item` | One value with its badge, icon, link and copy control |
| `text_entry_list_limited_message` | The message that counts, shows or hides the values past the list limit |

`@SylamentInfolists/partials/IconEntry/index.html.twig` draws what an icon entry shows, inside its wrapper.
Override it at `templates/bundles/SylamentInfolistsBundle/partials/IconEntry/index.html.twig`, and extend `@!SylamentInfolists/partials/IconEntry/index.html.twig`.
Its blocks read `component`, the `IconEntry`.

| Block | What it wraps |
| --- | --- |
| `icon_entry_placeholder` | The placeholder, while the value is blank and the entry has one |
| `icon_entry_item` | The icon of one value with its screen-reader text and link |

`@SylamentInfolists/partials/ColorEntry/index.html.twig` draws what a color entry shows, inside its wrapper.
Override it at `templates/bundles/SylamentInfolistsBundle/partials/ColorEntry/index.html.twig`, and extend `@!SylamentInfolists/partials/ColorEntry/index.html.twig`.
Its blocks read `component`, the `ColorEntry`.

| Block | What it wraps |
| --- | --- |
| `color_entry_placeholder` | The placeholder, while the value is blank and the entry has one |
| `color_entry_item` | The swatch of one value with its copy control and link |

`@SylamentInfolists/partials/KeyValueEntry/index.html.twig` draws the table of a key-value entry, inside its wrapper.
Override it at `templates/bundles/SylamentInfolistsBundle/partials/KeyValueEntry/index.html.twig`, and extend `@!SylamentInfolists/partials/KeyValueEntry/index.html.twig`.
Its blocks read `component`, the `KeyValueEntry`.

| Block | What it wraps |
| --- | --- |
| `key_value_entry_header` | The header of the two columns |
| `key_value_entry_row` | The row of one pair, which reads `pair.key` and `pair.value` |
| `key_value_entry_placeholder` | The row with the placeholder, while there is no pair |

`@SylamentInfolists/partials/RepeatableEntry/index.html.twig` draws the items of a repeatable entry, inside its wrapper.
Override it at `templates/bundles/SylamentInfolistsBundle/partials/RepeatableEntry/index.html.twig`, and extend `@!SylamentInfolists/partials/RepeatableEntry/index.html.twig`.
Its blocks read `component`, the `RepeatableEntry`.

| Block | What it wraps |
| --- | --- |
| `repeatable_entry_placeholder` | The placeholder, while the list is empty and the entry has one |
| `repeatable_entry_item` | One item of the list |
| `repeatable_entry_table_header` | The column headers under `table()` |
| `repeatable_entry_table_row` | One item under `table()`, with its cells |

`@SylamentInfolists/partials/ImageEntry/index.html.twig` draws the images of an image entry, inside its wrapper.
Override it at `templates/bundles/SylamentInfolistsBundle/partials/ImageEntry/index.html.twig`, and extend `@!SylamentInfolists/partials/ImageEntry/index.html.twig`.
Its blocks read `component`, the `ImageEntry`.

| Block | What it wraps |
| --- | --- |
| `image_entry_placeholder` | The placeholder, while there is no image and the entry has one |
| `image_entry_item` | One image with its link |
| `image_entry_limited_remaining_text` | The count of the images past the limit, while the limit hides some |

## Blocks of a table

`@SylamentTables/partials/Table/index.html.twig` draws every table, and its blocks follow the order the table draws them in.
Override it at `templates/bundles/SylamentTablesBundle/partials/Table/index.html.twig`, and extend `@!SylamentTables/partials/Table/index.html.twig`.
A block reads `component`, the `Table`, and the names What a template receives lists.
A block that holds other blocks takes them along when an override omits `{{ parent() }}`, and the rows name the blocks they hold.

### The header and the toolbar

The header band and the toolbar sit above the records.
`table_toolbar` holds `table_toolbar_actions`, `table_search`, `table_filters_trigger` and `table_column_manager_trigger`, and `table_toolbar_actions` holds `table_reorder_trigger` and `table_grouping_settings`.

| Block | What it wraps |
| --- | --- |
| `table_header` | The header band with the heading, description and header actions, or the [`header()`](../tables/table.md#giving-the-table-a-heading) template; drawn when the table has one of them |
| `table_toolbar` | The toolbar, drawn when the table has a search field, filters, toolbar actions, reordering, a column manager or grouping |
| `table_toolbar_actions` | The reorder trigger, the visible toolbar actions and the grouping settings, drawn when one draws or a render hook sits at their positions |
| `table_reorder_trigger` | The button that starts reordering, on a reorderable table |
| `table_grouping_settings` | The grouping selector, on a table with groups, unless the user reorders or the settings are hidden |
| `table_search` | The search field, on a searchable table |
| `table_filters_trigger` | The filters trigger, as a dropdown holding the filters or as a button that opens the filters modal |
| `table_column_manager_trigger` | The column manager trigger, as a dropdown holding the manager or as a button that opens its modal |

### The filters and the column manager

The filters' modal and panels, the filters' indicators and the column manager's modal draw around the records.

| Block | What it wraps |
| --- | --- |
| `table_filters_modal` | The filters modal with its form and buttons, drawn when the filters open in a modal |
| `table_column_manager_modal` | The column manager modal with its items and buttons, drawn when the manager opens in a modal |
| `table_filter_indicators` | The chips of the active filters with the link that removes them all, drawn while a filter has an indicator |
| `table_filters_above_content` | The filters panel above the records, drawn when the filters sit there |
| `table_filters_below_content` | The filters panel below the records, drawn when the filters sit there |

### The banners

The two banners replace each other: the reorder banner draws while the user reorders, and the selection banner otherwise.

| Block | What it wraps |
| --- | --- |
| `table_reorder_indicator` | The banner shown while the user reorders the records |
| `table_selection_indicator` | The banner with the selected count, drawn while the table selects records, they are loaded and no reorder runs; it holds `table_selection_indicator_actions` |
| `table_selection_indicator_actions` | The links that select or deselect all records |

### The records

`table_content` holds the loading state, the records table and the empty state, and `table_records_table` holds the rows' blocks.
`table_record` holds `table_record_cell`, and `table_record_actions` and `table_record_checkbox` draw inside the row, in the place the table sets for them.

| Block | What it wraps |
| --- | --- |
| `table_content` | The loading state, then the result count, the records table or the [`content()`](../tables/table.md#replacing-the-content-with-a-template) template, and the empty state |
| `table_loading` | The loading state, drawn until the records load |
| `table_records_table` | The `<table>`, drawn while the table has no `content()` template and holds a record or a column search |
| `table_header_cell` | One column's header cell with its sort control; a `HEADER_CELL` render hook that returns HTML replaces it |
| `table_column_searches` | The row of the columns' own search fields, on a table with a column that is searchable on its own |
| `table_group_header` | A group's header row with its title, description, collapse button and checkbox |
| `table_record` | One record's row with its handle, cells, actions and checkbox, unless the table shows groups only |
| `table_record_cell` | One column's cell in a record's row, with the link or the action the column and the record set |
| `table_record_actions` | One record's cell of actions, drawn when the table has record actions |
| `table_record_checkbox` | One record's selection cell, drawn when the table selects records |
| `table_group_summary` | A group's summary row, drawn when the table summarizes |
| `table_summary` | The page and all-records summary rows, drawn when the table summarizes |
| `table_empty_state` | The empty state, the template that [`emptyState()`](../tables/table.md#describing-an-empty-table) sets or the default, drawn when no record exists |

### The footer

The pagination draws below the records.

| Block | What it wraps |
| --- | --- |
| `table_pagination` | The pagination, drawn when the table paginates and has records to page through |

## Blocks of a table column

Each column kind draws its cell with a partial of `sylament/tables`, and the table draws the cell's own `<td>` around it.
Override a partial at `templates/bundles/SylamentTablesBundle/` followed by the path after `@SylamentTables/`.
A column's partial receives `component`, the column, and `record`, the row's record, and an `ImageColumn` adds `height` and `width`.
A `CheckboxColumn`, a `SelectColumn`, a `TextInputColumn` and a `ToggleColumn` add `relatedRecord`, the object the value was read off, or `null`.

| Template | What it draws |
| --- | --- |
| `@SylamentTables/partials/CheckboxColumn/index.html.twig` | The `CheckboxColumn` cell |
| `@SylamentTables/partials/ColorColumn/index.html.twig` | The `ColorColumn` cell |
| `@SylamentTables/partials/IconColumn/index.html.twig` | The `IconColumn` cell |
| `@SylamentTables/partials/ImageColumn/index.html.twig` | The `ImageColumn` cell |
| `@SylamentTables/partials/SelectColumn/index.html.twig` | The `SelectColumn` cell |
| `@SylamentTables/partials/TextColumn/index.html.twig` | The `TextColumn` cell |
| `@SylamentTables/partials/TextInputColumn/index.html.twig` | The `TextInputColumn` cell |
| `@SylamentTables/partials/ToggleColumn/index.html.twig` | The `ToggleColumn` cell |

| Block | What it wraps |
| --- | --- |
| `checkbox_column_control` | The checkbox |
| `checkbox_column_error_message` | The error of a failed update, while one is set |
| `color_column_placeholder` | The placeholder, while the state is empty and the column has one |
| `color_column_item` | One swatch with its copy control and link |
| `icon_column_placeholder` | The placeholder, while the state is empty and the column has one |
| `icon_column_item` | One state item's icon with its text alternative and link |
| `image_column_placeholder` | The placeholder, while the state is empty and the column has one |
| `image_column_item` | One image with its link |
| `image_column_limited_remaining_text` | The count of the images past the limit, while the limit hides some |
| `select_column_control` | The select with its placeholder option and its options |
| `select_column_error_message` | The error of a failed update, while one is set |
| `text_column_placeholder` | The placeholder, while the state is empty and the column has one |
| `text_column_description_above` | The description above the state, while the column has one |
| `text_column_item` | One state item with its badge, icon, link and copy control |
| `text_column_list_limited_message` | The message that expands and collapses a list over its limit |
| `text_column_description_below` | The description below the state, while the column has one |
| `text_input_column_control` | The input with its prefix and suffix |
| `text_input_column_error_message` | The error of a failed update, while one is set |
| `toggle_column_control` | The switch with its on and off icons |
| `toggle_column_error_message` | The error of a failed update, while one is set |

## Blocks of a summary

A table's summary rows come from `<twig:SylamentTables:Summary>`, which draws the page and all-records rows, and `<twig:SylamentTables:SummaryRow>`, which draws one row.
Both are anonymous Twig components that only the table's templates write, so Overriding a block of a Twig component explains where an override lives.
`Summary` has the props `id`, `columns`, `pluralRecordLabel`, `pageQuery`, `allQuery`, `pageSelectedState`, `allSelectedState`, `hasPageSummary`, `hasAllSummary`, `extraHeadingColumn`, `placeholderColumns`, `groupsOnly`, `actionsBeforeCells`, `actionsBeforeColumns`, `actionsAfterColumns`, `actionsAfterCells`, `checkboxLeading` and `checkboxTrailing`.
`SummaryRow` has `id`, `columns`, `heading`, `query`, `selectedState`, `extraHeadingColumn`, `placeholderColumns`, `groupsOnly`, `striped`, `actionsBeforeCells`, `actionsBeforeColumns`, `actionsAfterColumns`, `actionsAfterCells`, `checkboxLeading` and `checkboxTrailing`.
Each summarizer draws its value with a partial, and a block of it receives `component`, the summarizer, and `state`.

| Template | What it draws |
| --- | --- |
| `@SylamentTables/partials/Summarizer/index.html.twig` | The value of a summarizer such as `Sum` and `Count` |
| `@SylamentTables/partials/Summarizer/range.html.twig` | The bounds of a `Range` |
| `@SylamentTables/partials/Summarizer/values.html.twig` | The list of a `Values` summarizer |

| Block | What it wraps |
| --- | --- |
| `summary_page` | The page summary's heading row and its row, drawn while the table has a page summary |
| `summary_all` | The all-records row, drawn while the table has an all-records summary |
| `summary_row_heading` | The row's own heading cell, drawn when the row has an extra heading column or draws groups only |
| `summary_row_cell` | One column's cell: the heading on the first column that has no heading cell, the column's summarizers elsewhere |
| `summarizer_label` | The summarizer's label, visible or for screen readers only, while it has one; in all three partials |
| `summarizer_state` | The summarized value; the bounds in the range partial and the list in the values partial |

## Blocks of the filters, the column manager and the search field

The filters panel, the column manager and the search field are anonymous Twig components that the table partial writes.
An override of their blocks lives where Overriding a block of a Twig component says.
Each prop of a tag is a variable in its blocks.
`<twig:SylamentTables:Filters>` has the props `headingLevel`, `resetActionPosition`, `schema`, `applyVisible` and `applyAction`.
`<twig:SylamentTables:ColumnManager>` has `hostId`, `headingLevel`, `resetActionPosition`, `items`, `gridColumns`, `toggleable`, `reorderable`, `reorderAnimationDuration`, `live`, `applyVisible` and `applyAction`.
`<twig:SylamentTables:ColumnManagerContent>` has `hostId`, `items`, `gridColumns`, `toggleable`, `reorderable`, `reorderAnimationDuration` and `live`.
`<twig:SylamentTables:SearchField>` has `id`, `label`, `placeholder`, `model`, `value`, `onBlur` and `debounceMs`.

| Block | What it wraps |
| --- | --- |
| `filters_header` | The heading of the filters with the reset link, which draws unless the reset button sits in the footer |
| `filters_content` | The filters form, the schema that the `schema` prop holds |
| `filters_footer` | The apply and reset buttons, drawn while either renders |
| `column_manager_header` | The heading of the column manager with the reset link, which draws unless the reset button sits in the footer |
| `column_manager_content` | The items, a `<twig:SylamentTables:ColumnManagerContent>` |
| `column_manager_footer` | The apply and reset buttons, drawn while either renders |
| `column_manager_content_item` | One column's item with its toggle checkbox, label and reorder handle |
| `search_field_input` | The search `<input>` with its placeholder, its accessible label and its Live Component model |

## Blocks of an action

An action draws as a button, a link, a badge, an icon button or a dropdown item, and each look is a partial of `sylament/actions`.
`button()`, `link()`, `badge()` and `iconButton()` choose the look, as [Action features](../actions/actions.md#drawing-the-action-as-a-button-or-a-link) explains, and the button look is the default.
A group that opens a dropdown draws its actions with the grouped look, which `grouped()` sets, as [Action group](../actions/action-group.md#changing-an-actions-icon-in-the-dropdown) explains.
An override of a partial lives at `templates/bundles/SylamentActionsBundle/` followed by the path after `@SylamentActions/`, and a partial receives `component`, the action.

| Template | What it draws |
| --- | --- |
| `@SylamentActions/partials/Action/Badge.html.twig` | An action as a `<twig:SylamentSupport:Badge>` |
| `@SylamentActions/partials/Action/Button.html.twig` | An action as a `<twig:SylamentSupport:Button>`, the default |
| `@SylamentActions/partials/Action/Grouped.html.twig` | An action as a `<twig:SylamentSupport:DropdownItem>`, the look inside a group's dropdown |
| `@SylamentActions/partials/Action/IconButton.html.twig` | An action as a `<twig:SylamentSupport:IconButton>`, which has no block |
| `@SylamentActions/partials/Action/Link.html.twig` | An action as a `<twig:SylamentSupport:Link>` |

| Block | What it wraps |
| --- | --- |
| `action_label` | The label of the action, which falls back to its name; the badge, button, grouped and link partials each declare it |

## Blocks of an action group

An action group draws as a trigger and a dropdown, or as a row of actions when it has no dropdown, with `@SylamentActions/partials/ActionGroup/index.html.twig`.
The trigger is a template that `triggerTemplate()` names.
`iconButton()`, `button()` and `link()` choose it, an icon button by default, as [Action group](../actions/action-group.md#drawing-the-trigger-as-a-button-or-a-link) explains.
`index.html.twig` receives `component`, the group, and a trigger template receives `group`, the group, and nothing else.
An override of a partial lives at `templates/bundles/SylamentActionsBundle/` followed by the path after `@SylamentActions/`.

| Template | What it draws |
| --- | --- |
| `@SylamentActions/partials/ActionGroup/index.html.twig` | The group: the trigger and the dropdown, or the row of actions |
| `@SylamentActions/partials/ActionGroup/ButtonTrigger.html.twig` | The trigger as a `<twig:SylamentSupport:Button>` |
| `@SylamentActions/partials/ActionGroup/GroupedTrigger.html.twig` | The trigger as a `<twig:SylamentSupport:DropdownItem>`, for a group inside another group's dropdown |
| `@SylamentActions/partials/ActionGroup/IconButtonTrigger.html.twig` | The trigger as a `<twig:SylamentSupport:IconButton>`, which has no block |
| `@SylamentActions/partials/ActionGroup/LinkTrigger.html.twig` | The trigger as a `<twig:SylamentSupport:Link>` |

| Block | What it wraps |
| --- | --- |
| `action_group_trigger` | The trigger that opens the dropdown, drawn when the group has a dropdown |
| `action_group_dropdown_actions` | The lists of actions in the dropdown, drawn when the group has a dropdown |
| `action_group_actions` | The visible actions in a row, drawn when the group has no dropdown |
| `action_group_label` | The trigger's label; the button, grouped and link triggers each declare it |

## Blocks of the action modal

`<twig:SylamentActions:ActionModal>` draws the modal of an action that opens one, inside a `<twig:SylamentSupport:Modal>`.
In the template of the Live Component that hosts the actions, `<twig:SylamentActions:Modals />` draws it for each mounted action.
[Rendering actions in a Live Component](../live-components/actions.md#rendering-an-action-in-the-template) explains the tag.
`ActionModal` is an anonymous Twig component, so Overriding a block of a Twig component explains where an override lives.
Its props are variables in its blocks: `action`, the action the modal belongs to, `id`, `schema`, `open`, `overlaid` and `renderHookScopes`.
`action` and `id` have no default, so every call passes them.
`recordErrors` holds the messages of the modal's form that name no field, in scope in `action_modal_schema` and `action_modal_error_messages`.

| Block | What it wraps |
| --- | --- |
| `action_modal_content` | The content that [`modalContent()`](../actions/modals.md#adding-content-to-the-modal) sets |
| `action_modal_schema` | The modal's form, with the record errors above it, drawn when the action has a form; it holds `action_modal_error_messages` |
| `action_modal_error_messages` | The list of errors that name no field, drawn when the form has some |
| `action_modal_content_footer` | The content that `modalContentFooter()` sets |

## Blocks of a notification

`@SylamentNotifications/partials/Notification/index.html.twig` draws every notification, and a block of it receives `component`, the `Notification`.
Override it at `templates/bundles/SylamentNotificationsBundle/partials/Notification/index.html.twig`, and extend `@!SylamentNotifications/partials/Notification/index.html.twig`.

| Block | What it wraps |
| --- | --- |
| `notification_icon` | The icon, drawn when the notification has one or a status icon applies |
| `notification_title` | The title in an `<h3>`, when the notification has one |
| `notification_body` | The body in a `<div>`, when the notification has one |
| `notification_actions` | The row of actions, when the notification has some |
