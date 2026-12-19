---
title: Resources
description: "Manage the records of one entity with a resource: its form, table, pages, labels, title, query, URLs and route key."
---

A resource extends `Sylament\Panels\Resources\Resource` of the panels package (`sylament/panels`) and manages the records of one Doctrine entity in a panel.
[Panel](panel.md) explains the panel a resource belongs to.
A resource builds the form and the table of its records, and it registers the pages that list, create and edit them.
`$recordClass` names the entity, and `getRecordClass()` returns it.
A resource that leaves `$recordClass` unset throws a `LogicException` that names the property when anything reads it.
A resource is also a service, so its constructor takes the services it needs, and Symfony's default service configuration registers each class under `src/`.

Create a resource with `make:sylament-resource`, a command the panels package adds to [MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html), which takes the name of the entity:

```console
php bin/console make:sylament-resource Post --generate --record-title-attribute=title
```

A short name such as `Post` is looked up in `App\Entity`, and a class written with its namespace is used as given.
The command asks for what you leave out: the entity, its title attribute and whether to generate.
It also asks for the panel or the namespace when the application has several.
The command runs only where MakerBundle is enabled, which a Symfony application does in its development environment, as [Installation](../getting-started/installation.md#installing-makerbundle) explains.

The command writes four files, or none when one of them exists: the resource and its three pages.
It puts them in the directory the panel discovers resources in, `src/Sylament/Resources/` for the installed panel.
The resource goes in the `App\Sylament\Resources\Posts` namespace for `Post`, and its pages in the `Pages` namespace beneath it.
When the panel discovers no resources, the command also reminds you to list the resource with `resources()` or `discoverResources()`.

The three pages are `ListPosts`, `CreatePost` and `EditPost`, which `getPages()` registers and [List records](list-records.md), [Create record](create-record.md) and [Edit record](edit-record.md) explain.
`$navigationIcon` sets the icon of the resource's entry in the sidebar, as [Navigation](navigation.md#labeling-an-entry-and-giving-it-an-icon) explains.
`getRelations()` lists the resource's relation managers, as [Relation managers](relation-managers.md#registering-relation-managers-on-a-resource) explains.
A resource nests under another resource with `$parentResource`, as [Nested resources](nested-resources.md) explains.

`--generate` builds the form and the table from the entity's Doctrine mapping.
It writes a component and a column for most fields and for each to-one association the entity owns.
A field or association whose column is not nullable is required.
The type of a field chooses its component, such as a `Toggle` and an `IconColumn` for a boolean.
The command leaves out a generated identifier and a version field without a note.
It prints a note for each to-many association, inverse one-to-one association, embedded field and field whose type it cannot show.
The note for a to-many association gives the `make:sylament-relation-manager` command to run, which [Relation managers](relation-managers.md) explains.
The example is the resource the command writes for the blog's `Post` with `--generate`, whose form and table come from its mapping.

<Example name="panels/resources/post-resource" no-preview />

| Option | What it does |
| --- | --- |
| `--model-namespace` | Sets the namespace a short entity name is looked up in, `App\Entity` by default |
| `--record-title-attribute` | Names the mapped field that titles a record and writes it as `$recordTitleAttribute`, which the command asks for when the option is absent |
| `--generate`, `-G` | Builds the form and the table from the entity's Doctrine mapping, which the command asks for when the option is absent |
| `--resource-namespace` | Names the namespace to create the resource in, among those the panel discovers |
| `--panel` | Sets the ID of the panel the resource is for, which the command otherwise asks for when several panels exist |
| `--force`, `-F` | Overwrites the files that exist, where the command otherwise stops before it writes any |

## Building the form

`form()` receives the schema of the resource's form and returns it with the components the form holds.
Those are the fields of [Forms](../forms/index.md) and layout components, whose columns [Layout](../schemas/layout.md#setting-the-columns-of-a-whole-form) explains.
One form serves the create page and the edit page.
It also serves the modals of the create and edit actions where no page takes their place, as [Registering the resource's pages](#registering-the-resources-pages) explains.
`form()` is an instance method, so a closure in it reaches the services the resource's constructor takes through `$this`.
The example gives the form of a post two fields, `title` and `status`.

<Example name="panels/resources/form" />

The preview shows the form alone, bound to the post class.

## Building the table

`table()` receives the table of the resource's list page and returns it configured, as [Table](../tables/table.md) explains.
The list page has already given the table the resource's record query, its record labels and its record title.
After `table()` returns, the list page links each row to the resource's view page, or to its edit page when it has no view page.
A table that sets its own `recordUrl()` keeps it, as [Table](../tables/table.md#linking-rows-to-a-record-url) explains.
The example lists the title and the status of each post.

<Example name="panels/resources/table" page="index" />

The preview frames the list page in a panel of its own.

## Registering the resource's pages

`getPages()` returns the pages of the resource as a map from each page's key to its registration.
`route()` makes the registration: it takes the path of the page under the resource's URL, and a page class answers it.
A resource that registers no pages has no URLs and no entry in the sidebar.
The panel serves each page at its path, the resource's slug and the page's path.
It names the route after the page's key, as [Panel](panel.md#linking-to-the-panels-routes) explains.

Sylament reads four keys by their names:

- `index` gives the resource its entry in the sidebar, and `getIndexUrl()` returns its URL.
- `create` is the page that `CreateAction` links to in place of its modal.
- `edit` is the page that `EditAction` links to in place of its modal.
- `view` is the page that `ViewAction` links to in place of its modal.

[Create action](../actions/create-action.md), [Edit action](../actions/edit-action.md) and [View action](../actions/view-action.md) explain the actions.
The page that shows them sets their URLs with the hooks that [Rendering actions in a Live Component](../live-components/actions.md#setting-the-urls-of-the-components-actions) explains.
A page under any other key is reached through `getUrl()` with that key.
The `view` key takes a page of your own, as [Adding a page of your own to the resource](#adding-a-page-of-your-own-to-the-resource) explains.

A path holds `{record}` where the record's route key goes, as [Setting the record's route key](#setting-the-records-route-key) explains.
The page of such a path takes the key in `mount()`, as `EditRecord` does and a page of your own does.
A public property of that name takes it too.
A placeholder the page cannot mount fails when the routes load, and the error names the page, the path and the placeholder.

`$resource` names the resource of a page class, and a page that leaves it unset fails on its first read.
The example registers the three pages of a resource, and its create page asks for a title and a publication date.
Its list holds a New post button that links to the create page, and each row links to the edit page.

<Example name="panels/resources/pages" page="index" />

The preview frames the list page in a panel of its own.
Create saves the post, but the redirect to its edit page then answers 404.
The frame keeps a write only in the response that made it.

| Method | What it does |
| --- | --- |
| `getResource()` | Returns the class of the resource that a page class names in `$resource` |

## Adding the resource to a panel

`discoverResources()` adds to the panel every resource of a namespace.
The provider that `sylament:install` writes, as [Installation](../getting-started/installation.md#installing-sylament-with-a-panel) explains, calls it with `App\Sylament\Resources`.
A resource class in `src/Sylament/Resources/` then joins the panel with no edit.
A panel beside the default one discovers its resources in a folder of its own, as [Panel](panel.md#adding-another-panel) explains.

`for` names the namespace, and the resources of its sub-namespaces count too, so `Posts\PostResource` is found.
A resource's pages are never discovered as pages of the panel, because a resource page sets `$isDiscovered` to `false`.
`in` names the directory the makers write resources to, and discovery never reads it.

Discovery lists the resource services of the container, so a resource must be one: Symfony's default service configuration registers every class under `src/`.
A resource registered without autoconfiguration takes the `SylamentPanelsBundle::RESOURCE_TAG` tag.

`resources()` adds resource classes by name, to those already listed.
Use it for a resource that discovery never lists.
That is a resource outside the discovered namespaces and a resource that sets `$isDiscovered` to `false`, which `isDiscovered()` returns.
A plugin lists its resources in `register()`, as [Plugins](plugins.md#registering-what-the-plugin-adds) explains.
The example discovers the resources of the catalog panel's namespace and lists the posts resource, which sits elsewhere, by name.

<Example name="panels/resources/discovery-provider" no-preview />

## Labeling the records

`$recordLabel` names one record of the resource, and `$pluralRecordLabel` names several.
Without `$recordLabel`, the label is the record class's name in lower-case words, so `BlogPost` gives "blog post".
Without `$pluralRecordLabel`, the label is the English plural of the record label, so "blog posts".
Set `$pluralRecordLabel` for a label in another language.
The labels title the list page, name the resource's entry in the sidebar and its crumb, label the create button and title the create page.
They also fill the texts of the list's table, as [Table](../tables/table.md#labeling-the-records) explains, and head the resource's category in [Global search](global-search.md).
The example calls a post an article, so the list page is titled "Articles" and its create button reads "New article".

<Example name="panels/resources/labels" page="index" />

The preview frames the list page in a panel of its own.
Create on the create page saves the article and returns to the list, which then lacks it.
The frame keeps a write only in the response that made it.

| Method | What it does |
| --- | --- |
| `getRecordLabel()` | Returns the record label computed in code, in place of `$recordLabel` |
| `getPluralRecordLabel()` | Returns the plural label computed in code, in place of `$pluralRecordLabel` |

## Titling a record

`$recordTitleAttribute` names the property that holds the title of a record, and a dotted path such as `author.name` works.
The edit page shows the title in its heading and its crumb.
The modal of an action shows it in its heading, such as "Delete Getting started with Symfony".
Without `$recordTitleAttribute`, the edit page titles a record by the resource's label in title case, "Edit Post".
An action's modal then uses the label, "Delete post".
A resource that names a title attribute is also found by it in global search.
`getRecordTitleAttribute()` returns it.
The example titles each post by its `title`, so the edit page of the first post reads "Edit Getting started with Symfony".

<Example name="panels/resources/record-title" page="edit" />

The preview frames the edit page of the first post, and a saved title shows until the frame reloads.

`getRecordTitle()` computes the title in code.
It receives the record, which can be `null`, and returns a string.
Set `$recordTitleAttribute` as well, because the edit page and its crumbs ask for a title only from a resource that names an attribute.
The example adds the status to each title, so the edit page of the first post reads "Edit Getting started with Symfony (published)".

<Example name="panels/resources/record-title-computed" page="edit" />

The preview frames the edit page of the first post, and a saved title shows until the frame reloads.

## Scoping the record query

`getRecordQuery()` returns the Doctrine query builder that every read of the resource's records starts from, with `record` as its root alias.
By default it selects every record of `$recordClass`.
The list page lists the records the query returns, and the edit page reads its record through it.
A record the query leaves out therefore answers 404 on its edit URL.
A table narrows the list further with `modifyQueryUsing()`, as [Records](../tables/records.md#modifying-the-query) explains.
An override that builds its own query can name any root alias, and a query that names none throws a `LogicException`.
Never name a parameter `sylament_record_key`, which the resource binds to the key of the record it reads.
The example limits the resource to published posts, so its list shows six of the twelve posts.

<Example name="panels/resources/record-query" page="index" />

The preview frames the list page in a panel of its own.

| Method | What it does |
| --- | --- |
| `getEntityManager()` | Returns the manager that maps `$recordClass`; override it, keeping it public, for a class several managers map |

## Authorizing the records of a resource

A resource asks the voters of your application before it lists, shows or changes a record, as [Action features](../actions/actions.md#authorizing-an-action) explains for an action.
It asks Symfony's [voters](https://symfony.com/doc/current/security/voters.html) an ability on the record.
Where no record exists yet, as for the list and the create page, it asks on the resource's record class as a string.
The abilities are `viewAny`, `view`, `create`, `update`, `delete`, `deleteAny`, `forceDelete`, `forceDeleteAny`, `reorder`, `replicate`, `restore` and `restoreAny`.
An enum is asked by its value when it is backed, and by its case name otherwise.
The list page, the sidebar and global search ask `viewAny`, and the edit page asks `update`.
Each action of a page asks the ability of its kind.
The example is a voter that lets an editor list and create posts, and lets an author view, update and delete their own.

<Example name="panels/resources/authorization-voter" no-preview />

When every voter abstains on an ability, the resource allows it.
A resource with no voter therefore keeps working, and a voter only has to answer what it restricts.
A refusal throws an `AccessDeniedHttpException` whose previous exception is Symfony's `AccessDeniedException`.
The firewall sends a guest to its entry point and shows a signed-in user its access denied handling, and an application without SecurityBundle answers 403.
The reasons a voter gives never reach the response with debug off.
An application without SecurityBundle has no voters, so every ability is allowed.

| Method | What it does |
| --- | --- |
| `canAccess()` | Answers whether the user may use the resource at all, which is `viewAny`; the sidebar, the resource's pages and global search ask it |
| `can()` | Answers one ability, given as a string or an enum, on a record or on the record class |
| `canViewAny()`, `canCreate()`, `canEdit()`, `canView()`, `canDelete()`, `canDeleteAny()`, `canForceDelete()`, `canForceDeleteAny()`, `canReorder()`, `canReplicate()`, `canRestore()`, `canRestoreAny()` | Answer the ability of their name; those about one record take it |
| `authorize()`, `authorizeViewAny()`, `authorizeCreate()`, `authorizeEdit()`, `authorizeView()` | Throw the refusal when the answer is a denial |
| `getAuthorizationResponse()` and `get<Ability>AuthorizationResponse()` | Return the `AccessDecision` that an answer holds, such as `getEditAuthorizationResponse()` |

## Narrowing an ability in code

`canCreate()`, `canEdit()` and `canView()` of a resource can be overridden to refuse a record the voters allow.
An override that calls its parent keeps the voters' answer and can only deny more.
One that skips the parent answers alone wherever the resource asks `canEdit()` or `canView()`.
That includes search results, breadcrumbs, row links and redirects, so it can also allow what the voters deny.
`canEdit()` and `canView()` receive the record, and a resource that needs a service takes it in its constructor.
The example refuses an edit of a published post besides the voters' answer.

<Example name="panels/resources/authorization-override" no-preview />

## Requiring a voter for every ability

`checkPolicyExistence(false)` makes a resource take Symfony's answer when no voter has an opinion, which is a denial unless your `access_decision_manager` sets `allow_if_all_abstain`.
Set it with `$shouldCheckPolicyExistence` on the resource class, as the example does.
`skipAuthorization()` makes a resource allow every ability, and `$shouldSkipAuthorization` sets it from the class.
The example denies every ability of the posts resource that no voter answers.

<Example name="panels/resources/authorization-switches" no-preview />

> [!WARNING]
> `skipAuthorization()` allows every ability of the resource to every user of its panel, the voters included.

`strictAuthorization()` on the panel makes a resource that asks an ability no voter answers throw a `LogicException` that names the ability and the record class.
Strict mode asks every question separately, so a voter that supports only the post, never the class string, makes `viewAny` and `create` throw.
The sidebar asks `viewAny` of every resource of the panel, so each of them needs a voter that answers it.
The example turns it on for the newsroom panel.

<Example name="panels/resources/authorization-strict-panel-provider" no-preview />

Without SecurityBundle no voter can answer, so `strictAuthorization()` and `checkPolicyExistence(false)` throw a `LogicException` that names `symfony/security-bundle`.

## Gating the pages of a record

A page of a resource answers `canAccess(array $parameters = [])`, which says whether the user may open it with those parameters.
The base answers `true` without a `record` parameter, and `false` when `record` is no record object.
Given a record, it asks the record ladder, which a resource asks of every record that other pages hang under.
The ladder passes when a voter grants `view` or `update`.
It fails when neither is granted and a voter, or an override of `canView()` or `canEdit()`, denies one.
When both abstain, the resource's own default answers.
The default passes, is denied under `checkPolicyExistence(false)`, and throws under `strictAuthorization()`.
Under `skipAuthorization()` no voter is asked, and `view` and `update` both count as granted.
The ladder then fails only where overrides of `canView()` and `canEdit()` both refuse the record.
`EditRecord` asks `update` instead.
The sub-navigation offers an entry for a page only when its `canAccess()` allows it.
An extra refusal of your own therefore belongs in an override of that method.
A page registered under `view` also refuses a record whose `view` a voter or an override of `canView()` denies.

| `view` | `update` | The ladder |
| --- | --- | --- |
| granted | any | Passes |
| any | granted | Passes |
| abstained | denied | Fails |
| denied | abstained | Fails |
| denied | denied | Fails |
| abstained | abstained | The resource's default |

Sub-navigation and the page itself ask `canAccess()` with the record object, on an instance the container builds.
An override therefore reads its record from `$parameters` and never from `getRecord()`.
The page checks it again on each live request, after the resource's `canAccess()` and, on a nested page, the parents' checks that [Nested resources](nested-resources.md#checking-the-parents) explains.
An override that widens the answer loosens the ladder, because it replaces it, so call `parent::canAccess()` to keep it.
The example adds an audit page that opens only while the site settings hold `audit_open`, besides the resource's ladder.

<Example name="panels/resources/authorization-record-page" no-preview />

## Getting the URL of a resource's page

`getUrl()` returns the URL of one page of the resource, given its key in `getPages()`.
Without a key it returns the URL of the index page, as `getIndexUrl()` does.
Both throw a `LogicException` for a resource that registers no `index` page.
On a nested resource, `getIndexUrl()` returns the parent's page that lists it instead, as [Nested resources](nested-resources.md#listing-the-nested-records-on-the-parent) explains.
A page whose path holds `{record}` takes it in the `record` parameter, as the record or its route key.
The URL is absolute, and `isAbsolute: false` returns the path alone.
Panel's route table lists the route behind it.

`getPanel()` returns the panel that serves the request, and the default panel outside one, as [Panel](panel.md#choosing-the-default-panel) explains.
`getUrl()` builds the URL for that panel.
Pass `panel:` to name another one.
Pass it also in a console command or a Live Component of your own rendered outside a panel page, which have no panel.
The example is a service of your application.
It links to the edit page of a post and to the list, through the resource its constructor takes.

<Example name="panels/resources/url" no-preview />

## Labeling the breadcrumbs

`$breadcrumb` sets the label of the resource's own crumb, the one that links its list page, and `getBreadcrumb()` returns it.
Without `$breadcrumb`, the crumb is the plural label of the resource in title case, "Posts".
The trail of a resource page is the one [Breadcrumbs](../support/breadcrumbs.md) draws.
It holds the resource's crumb, then on a record page the record's title, then the page's own crumb.
The record's title shows only for a resource that names `$recordTitleAttribute`.
A page class declares its own `$breadcrumb` for the page's crumb.
It reads "List" on the list page, "Create" on the create page and "Edit" on the edit page.
A page of your own shows its title there.
The header hides the trail on a viewport narrower than 40 rem.
The example labels the resource's crumb "Blog posts" and the edit page's crumb "Revise".
The trail of the first post then reads "Blog posts", "Getting started with Symfony" and "Revise".

<Example name="panels/resources/breadcrumbs" page="edit" />

The preview is as wide as the docs column, so a narrow window shows no trail.

| Method | What it does |
| --- | --- |
| `getBreadcrumb()` | Returns the label computed in code, in place of `$breadcrumb`, on a resource and on each page class |
| `hasResourceBreadcrumbs()` | Drops the resource's crumbs from a resource page when it returns `false`, and keeps the page's own crumb and, on a record page, the record's |

## Adding a page of your own to the resource

A page of your own on a resource extends `Sylament\Panels\Resources\Pages\Page`, the page class of [Pages](pages.md) that also knows its resource.
`make:sylament-page` with its `--resource` option writes one: the class in the resource's `Pages` namespace, and its template.
Mark the class with `#[AsLiveComponent]`, set `$resource` to the resource's class, and register the page in `getPages()` under a key of its own.
A page fills its body with `content()`, as [Pages](pages.md#filling-the-page) explains, or with a template, as [Pages](pages.md#rendering-the-page-from-a-template) explains.

`InteractsWithRecord` gives the page a record.
It resolves the `{record}` of the page's path through the resource's query, and `getRecord()` returns it, as [Edit record](edit-record.md#running-code-before-and-after-saving) explains.
`getRecordTitle()` returns its title, as [Edit record](edit-record.md#titling-the-page) explains, and the trail gets the record's crumb for a resource that names `$recordTitleAttribute`.
The page also draws the resource's record band, which [Sub-navigation](sub-navigation.md#adding-sub-navigation-to-a-resources-record-pages) explains.
Import the trait from `Sylament\Panels\Resources\Pages\Concerns`, not the actions package's trait of the same name.

The page declares `mount()`, which takes the record and the keys of its parents and calls `mountRecord()` with them.
The base class declares none, so the page declares it.
`getResourceInstance()` returns the resource service.
`getResourceUrl()` returns the URL of one of the resource's pages and fills in the page's own record.
So `getResourceUrl('edit')` links the edit page of the same record.
The example's `getTitle()`, which [Pages](pages.md#titling-the-page) explains, names the record through `getRecordTitle()`.
The example adds a statistics page to the posts resource.
Its `getHeaderActions()`, which [Pages](pages.md#adding-actions-to-the-header) explains, draws a button linking to the edit page of the same post, and its content shows the post's views.

<Example name="panels/resources/own-page" page="statistics" />

The preview frames the statistics page of the first post.

## Setting the URL slug

`$slug` sets the resource's name in its URLs, and `getSlug()` returns it.
Without it, the slug is the short name of the class without `Resource`, in the plural and kebab case, so `BlogPostResource` gives `blog-posts`.
A slash in the slug nests the path, and the route name holds a dot in its place.
Two resources of one panel with the same slug fail when the routes load, and the error names the route.
The example serves the posts at `articles`, so the list page answers at the panel's path followed by `/articles`.

<Example name="panels/resources/slug" no-preview />

## Setting the record's route key

`$recordRouteKeyName` names the mapped field whose value is the record's segment in a URL, in place of its identifier, and `getRecordRouteKeyName()` returns it.
The field must be unique, because the resource finds the record by that value.
A name that is no mapped field, an association, or one field of a composite identifier throws a `LogicException`.
It throws the first time the resource builds or resolves a URL.
The example identifies a tag by its unique `name`, so the URL of the edit page of the `php` tag ends in `/php/edit`.

<Example name="panels/resources/route-key" no-preview />

| Method | What it does |
| --- | --- |
| `getRecordRouteKey()` | Returns the URL segment of a record; override it with `resolveRecordRouteBinding()` for a key a field cannot name |
| `resolveRecordRouteBinding()` | Returns the record a segment names, or `null` for a 404; an optional closure receives the record query and returns the query to use |

## Building the view modal's infolist

An infolist is the read-only schema of the View action's modal, and `infolist()` receives it and returns it.
The schema already holds the components of `form()`, so by default the modal shows the form's fields, which the View action disables.
Return other components to show other values.
The list page, the edit page, a relation manager and a related-records page give their View action this schema.
Each row's View link opens a modal that shows the title and the views of a post, though the form also holds a status.

<Example name="panels/resources/infolist" page="index" />

The preview frames the list page in a panel of its own.
