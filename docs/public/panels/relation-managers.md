---
title: Relation managers
description: "List and change a record's related records on its edit page, in tabs or on a page of their own."
---

A relation manager is a class that extends `Sylament\Panels\Resources\RelationManagers\RelationManager`, which the panels package (`sylament/panels`) provides.
It lists one association of a record, such as the tags of a post, as a table on the record's edit page.
The user changes the association from the table.
The record is the manager's owner, and the association is a property of the owner's class that holds several records.
A resource registers its managers, as [Resources](resources.md) explains.
A manager is a Live Component of Symfony UX, which [Live Components](https://symfony.com/bundles/ux-live-component/current/index.html) documents, so mark every manager class with `#[AsLiveComponent]` and no arguments.
A manager class without it fails the container's compile, with an error that names the class.
A manager is also a service, so its constructor takes the services it needs, and Symfony's default service configuration registers each class under `src/`.

Create a manager with `make:sylament-relation-manager`, a command the panels package adds to [MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html).
It takes the resource, the association and the property that titles a related record:

```console
php bin/console make:sylament-relation-manager PostResource tags name --attach
```

The `resource` argument is the resource's class or short name, and `relationship` names a to-many association of the resource's record class.
The command refuses any other association and lists the to-many ones.
`recordTitleAttribute` names the property of the related class that titles a record, which the command asks for when you leave it out.
The command runs only where MakerBundle is enabled, which a Symfony application does in its development environment, as [Installation](../getting-started/installation.md#installing-makerbundle) explains.

It writes the class to a `RelationManagers` namespace beside the resource, and reminds you to list the class in the resource's `getRelations()`.
Without `--attach` or `--associate`, the association's Doctrine mapping picks the actions.
A many-to-many gets Attach and Detach, a one-to-many gets Associate and Dissociate, and the command says which it picked.
The example is the class the command writes for the tags of `PostResource`.
It lists the actions that create, edit, attach, detach and delete tags, and a form and a table of the tag's name.

<Example name="panels/relation-managers/tags-relation-manager" no-preview />

| Option | What it does |
| --- | --- |
| `--attach` | Writes the actions that attach and detach records in place of the mapping's pick, and fails together with `--associate` |
| `--associate` | Writes the actions that associate and dissociate records in place of the mapping's pick, and fails together with `--attach` |
| `--generate`, `-G` | Writes the form and the table from the mapping of the related class, in place of one field and one column of the title attribute |
| `--record-title-attribute` | Gives the title attribute as an option, which wins over the argument when both are given |
| `--resource-namespace` | Narrows the search for the resource to a namespace |
| `--panel` | Sets the ID of the panel the command is for, which it otherwise asks for when several panels exist |
| `--force`, `-F` | Overwrites the file when it exists, where the command otherwise stops before it writes anything |

## Registering relation managers on a resource

`getRelations()` is the method of a resource that registers its relation managers.
The resource's edit page draws them beneath its form, as [Edit record](edit-record.md#adding-content-below-the-form) explains.
Each entry is a manager class, a `RelationGroup` or a registration made by `make()`.
[Grouping relation managers in one tab](#grouping-relation-managers-in-one-tab) explains the group, and [Passing properties to a relation manager](#passing-properties-to-a-relation-manager) explains the registration.
The array key names the entry, so key it by name, as `tags`, and a list keys its entries `0`, `1` and so on.
One entry draws its manager with no tab bar, and two or more draw a tab bar with a tab for each.
Autoconfiguration tags every manager `SylamentPanelsBundle::RELATION_MANAGER_TAG`, and a manager registered without autoconfiguration takes the tag by hand.
The example registers a manager of the tags of a post, which lists them by name.

<Example name="panels/relation-managers/registered-post-resource" page="edit" />

The preview frames the edit page of the first post, whose tags are php and symfony.

| Query parameter | What it does |
| --- | --- |
| `relation` | Opens the tab of the entry whose key it names, and a click on another tab writes its key; an unknown key opens the first |
| `<identifier>Page` | Holds the page of a manager's table, so a link or a reload opens the table on that page; the identifier is what `getTableQueryStringIdentifier()` returns, the manager class's short name with a lowercase first letter, such as `tagsRelationManagerPage` |

## Listing the association's records

`$relationship` names the property of the owner's class that holds the associated records, such as `tags` on a post, and every manager must set it.
A manager without it throws a `LogicException` that names the class.
The `table()` of a manager receives a table that already lists the association's records, as [Records](../tables/records.md#listing-a-relationships-records) explains, so it only adds columns and actions.
A click on a cell runs the row's `view` action, or else its `edit` action, when that action opens a modal.
An action with a URL makes the cells links to it instead, and `recordUrl()` replaces both, as [Table](../tables/table.md#linking-rows-to-a-record-url) explains.
The example lists the tags of a post by name and description.

<Example name="panels/relation-managers/listing-table" relationship="Post.tags" />

The preview lists the tags of the first post, as a manager on its edit page does, and draws no heading.

| Method | What it does |
| --- | --- |
| `getOwnerRecord()` | Returns the owner record, which the manager reads through the resource of the page that shows it; call it in `table()` and `form()` |
| `getRelationshipName()` | Returns `$relationship`, and throws the `LogicException` when a manager sets none |

## Writing the association

The actions of a manager's table write its association, because the table arrives bound to it.
[Attach action](../actions/attach-action.md) and [Detach action](../actions/detach-action.md) write a many-to-many association, and [Detach bulk action](../actions/detach-bulk-action.md) detaches the selected rows.
[Associate action](../actions/associate-action.md), [Dissociate action](../actions/dissociate-action.md) and [Dissociate bulk action](../actions/dissociate-bulk-action.md) write a one-to-many association, such as the posts of an author.
The maker writes the pair its mapping calls for, with the Create, Edit and Delete actions beside it, and the bulk variant in the toolbar.
Attach and Detach write through the adder and the remover of the class that owns the association, such as `addTag()` and `removeTag()` on a post.
The maker warns when the owner's class has none.

[Create action](../actions/create-action.md#creating-the-record-in-a-relationship) joins the record it creates to the association.
[Edit action](../actions/edit-action.md) and [View action](../actions/view-action.md) open the manager's form, as [Declaring the form](#declaring-the-form) explains.
[Delete action](../actions/delete-action.md) deletes the record, and the user stays on the edit page.

The table's `recordTitleAttribute()` titles each record in the select of Attach and Associate and in the heading of the confirmations, as [Table](../tables/table.md#labeling-the-records) explains.
The example gives the tags of a post an Attach button and a Detach link on each row.
Type "doc" in the select of Attach, pick doctrine and click Attach, and the table lists doctrine under an "Attached" notification.

<Example name="panels/relation-managers/attach-detach" relationship="Post.tags" />

The preview lists the tags of the first post, and a change stays until the page reloads.

The next example gives the posts of an author an Associate button and a Dissociate link on each row.
Type "pest" in the select of Associate, pick "Pest for PHP developers" and click Associate, and the table lists it under an "Associated" notification.

<Example name="panels/relation-managers/associate-dissociate" relationship="Author.posts" />

The preview lists the posts of the first author, Ada Lovelace, and the associated post stays until the page reloads.

## Declaring the form

`form()` declares the fields of the modals that the manager's Create, Edit and View actions open.
An action with a `schema()` of its own keeps it, and the View action draws the fields disabled.
A manager with no `form()` opens those modals with no fields.
`$relatedResource` takes the form from a resource instead, as [Using the resource of the related records](#using-the-resource-of-the-related-records) explains.
A modal's form is one column, and `columns()` in `form()` makes it more, as [Layout](../schemas/layout.md#setting-the-columns-of-a-whole-form) explains.
The example gives the tags manager a form of a name and a description.
Click New tag, enter forms as the name and click Create, and the tag joins the table under a "Created" notification.

<Example name="panels/relation-managers/manager-form-post-resource" page="edit" />

The preview frames the edit page of the first post.
The new tag shows only in the response that created it, since a frame keeps no write.

| Method | What it does |
| --- | --- |
| `infolist()` | Shapes the View modal after `form()`, as [Resources](resources.md#building-the-view-modals-infolist) explains |

## Setting the title

`$title` sets the manager's title, which labels its tab and is the heading of its table, as [Table](../tables/table.md#giving-the-table-a-heading) explains.
Without `$title`, the title is `$relationshipTitle`, as [Naming a related-records page](#naming-a-related-records-page) explains.
Without either, the title is the association's name in words, so `tags` gives Tags and `blogPosts` gives Blog Posts.
The example titles the tags manager Topics, so the heading of its table reads Topics.

<Example name="panels/relation-managers/manager-titled-post-resource" page="edit" />

The preview frames the edit page of the first post, whose single manager draws no tab bar.

`getTitle()` returns the title from code, and a manager that computes it overrides the method.
It is static, and it receives `$ownerRecord`, the record the page shows, and `$pageClass`, the class of the page, as plain parameters.
It can return a message made with `t()`, which the tab and the heading translate.
The example returns the message `post.tags`, which the tab and the table heading translate.

<Example name="panels/relation-managers/translated-title" no-preview />

## Adding an icon and a badge to the tab

A manager's tab draws its title, its icon and its badge.
The edit page draws a tab bar only when it registers two or more entries.
`$icon` names an icon, as [Icons](../styling/icons.md#naming-an-icon) explains, and `$iconPosition` places it before the title, the default, or after it with `IconPosition::After`, as [Icons](../styling/icons.md#positioning-an-icon) explains.
`$badge` is the text of a badge after the title, as [Tabs](../schemas/tabs.md#adding-a-badge-to-a-tab) explains.
`$badgeColor` colors the badge with a color name, as [Colors](../styling/colors.md#what-a-color-can-be) explains, and `$badgeTooltip` sets the text the browser shows when the user hovers the badge.
The example draws a document icon after the Sections title, with a New badge in the warning color and the tooltip "Added this week".

<Example name="panels/relation-managers/tab-icon-post-resource" page="edit" />

The preview frames the edit page of the first post, whose two managers draw a tab bar.

`getBadge()` computes the badge in code, and a manager overrides it to show a value read from the owner.
It is static and takes `$ownerRecord` and `$pageClass` as `getTitle()` does, and it can return a message made with `t()`.
The edit page calls it on every request it serves, so a badge that counts records runs its query each time.
The example counts the tags of the post, so the badge beside Tags reads 2.

<Example name="panels/relation-managers/tab-badge-post-resource" page="edit" />

The preview frames the edit page of the first post.

| Method | What it does |
| --- | --- |
| `getBadgeColor()` | Computes the badge's color in place of `$badgeColor`, and takes `$ownerRecord` and `$pageClass` |
| `getBadgeTooltip()` | Computes the badge's tooltip in place of `$badgeTooltip`, and can return a message made with `t()` |
| `getIcon()` | Computes the icon in place of `$icon` |
| `getIconPosition()` | Computes the icon's position in place of `$iconPosition` |
| `getTabComponent()` | Builds the whole tab from the other getters, and an override reaches the names of `Tab` they leave out, such as `badgeIcon()` |

## Grouping relation managers in one tab

`RelationGroup::make()` puts several managers behind one tab, and the page draws them one under another.
It takes the label of the tab and the managers, which can include registrations made by `make()`.
A group stands in `getRelations()` where a manager class would.
It leaves out each manager whose `canViewForRecord()` returns false, as [Showing a relation manager for some records only](#showing-a-relation-manager-for-some-records-only) explains.
A group left with no manager gives no tab.
A group that is the only entry draws its managers with no tab bar.
The example groups the sections manager and the tags manager under the label Content.
The group is the only entry, so the edit page draws both one under the other with no tab bar.

<Example name="panels/relation-managers/stacked-post-resource" page="edit" />

The preview frames the edit page of the first post.

A group that stands beside another entry is a tab.
`icon()`, `iconPosition()`, `badge()`, `badgeColor()` and `badgeTooltip()` style it with the values that [Adding an icon and a badge to the tab](#adding-an-icon-and-a-badge-to-the-tab) explains.
`tab()` receives the tab the group builds from them and returns it configured.
It reaches the names of `Tab` the group lacks, such as `badgeIcon()`.
The example gives the Content group a document icon and a green badge reading 3, the sections of the post.
The badge has the tooltip "Sections of this post" and a check icon inside it.
The group stands beside the tags manager.

<Example name="panels/relation-managers/group-tab-post-resource" page="edit" />

The preview frames the edit page of the first post, whose two entries draw a tab bar.

<UtilityInjection set="relation-group" />

<UtilityInjection set="relation-group" extras="RelationGroup::tab" />

## Showing a relation manager for some records only

`canViewForRecord()` decides whether the edit page shows a manager for a record.
It is an instance method, it receives `$ownerRecord` and `$pageClass` as parameters, and it answers by default as the manager's table does.
It allows a manager that calls `skipAuthorization()`.
For a manager with `$relatedResource` it answers that resource's `canAccess()`.
Otherwise it asks the voters for `viewAny` on the class the owner's association holds.
In each case an override of the manager's `canViewAny()` can refuse.
The tabs ask both on an instance that nothing mounts, so an override of `canViewForRecord()` reads the owner from `$ownerRecord` and never from `getOwnerRecord()`.
An override of `canViewAny()` has no owner and no table there, so it asks only its parent and the services of the manager's constructor.
`getOwnerRecord()`, `can()` or another `can*()` method in it can make the owner's page answer 404.
An override replaces that default, so call `parent::canViewForRecord($ownerRecord, $pageClass)` to keep it.
A manager that returns false is left out of that record's page, and out of a group that holds it.

The access check asks more than the hook, and an override of the hook keeps every one of these questions.
The owner page's own gate, the owner resource's `canAccess()` and the record ladder on the owner must pass, as [Authorization](authorization.md#gating-the-pages-of-a-record) explains.
On the page of a nested resource, each ancestor's `canAccess()` and ladder must pass too, as [Nested resources](nested-resources.md#checking-the-parents) explains.
A request to a manager that the hook or one of these questions refuses is refused with a 403.
A guest meets the firewall's entry point.
The tabs ask the same questions once for the page.
When one about the owner refuses, the owner page still renders, with no manager and no tab bar.

The example shows the tags manager only on a draft post.
The first post is published, so its page shows the sections manager alone with no tab bar.

<Example name="panels/relation-managers/conditional-post-resource" page="edit" />

The preview frames the edit page of the first post.

## Authorizing the manager's table

A manager's table asks the voters the abilities of its records.
Its Edit, Delete and Replicate actions ask `update`, `delete` and `replicate`, and its Create action asks `create`.
A manager with `$relatedResource` asks that resource, as [Authorization](authorization.md#authorizing-the-records-of-a-resource) explains, and answers for its records.
Any other manager asks the voters for the class the association holds, under `skipAuthorization()` and `checkPolicyExistence()`, which the manager takes as a resource does.
`getAuthorizationResponse()` and `can()` of the manager answer an ability from code.
Reordering asks `reorder`.

Override `canCreate()`, `canView()`, `canEdit()`, `canDelete()`, `canDeleteAny()` or `canReplicate()` of the manager to refuse what the voters allow.
The action of that ability is then hidden, and an override that returns `true` allows nothing the voters deny.
An override of `canReorder()` refuses reordering, and one of `canViewAny()` hides the whole manager.

The Attach, Associate, Detach and Dissociate actions ask nothing until the manager overrides the method of their name.
An override of `canAttach()` can refuse the action, which then also asks the voters `attach`.
When no voter answers `attach`, the action is refused under `$shouldCheckPolicyExistence = false`, and throws under the panel's `strictAuthorization()`.
An override of `getAttachAuthorizationResponse()` answers in place of the voters.
The bulk forms ask the methods of their own, `canDetachAny()` and `canDissociateAny()`, and never `canDetach()` or `canDissociate()` about each record.
The example lets only a user who may update the post attach a tag.

<Example name="panels/relation-managers/authorize-attach" no-preview />

## Passing properties to a relation manager

The page mounts every manager with two properties that `getOwnerRecord()` reads.
`ownerRecord` is the route key of the owner record, and `pageClass` is the class of the page that shows the manager.
A page of a nested resource mounts a third, `parentRecords`, which holds the keys of the owner's ancestors.
The manager finds its owner within them and asks their checks.
`make()` on a manager class returns a registration that mounts the manager with more properties.
It takes an array of names and values of the class's public properties.
`getDefaultProperties()` returns the properties every registration of the manager mounts, and a registration's own win.
Mark each such property `#[LiveProp]`, because Live Components restores only those on the manager's own requests.
The example gives the posts manager of an author a `minViews` of 1500 by default.
Its registration sets 2000, so of Ada Lovelace's posts, with 1520, 2180 and 1960 views, the table lists Modern PHP features alone.

<Example name="panels/relation-managers/manager-props-author-resource" page="edit" />

The preview frames the edit page of the first author, Ada Lovelace.

> [!CAUTION]
> A user's change to a writable property of the manager reaches its setter and its `hydrateWith:` callback before the access check runs.
> Such a setter or callback stores the value and does nothing else.
> It writes no record, sends nothing and reads nothing the manager did not already hold.
> An `onUpdated` hook runs after the check, so it can act.

## Using the resource of the related records

`$relatedResource` names the resource of the related records, such as the resource of the tags, and `getRelatedResource()` returns it from code.
`$relationship` stays required.
The resource must be a service, which Symfony's default service configuration makes of every class under `src/`.
The manager and a related-records page then take `form()` and `infolist()` from the resource.
Its table starts from the resource's labels, record title and `table()`, so the resource's columns, filters and actions are the manager's.
The manager's own `table()` runs after them.
A Create, Edit or View action without a `url()` links to the resource's create, edit or view page when the resource registers it.
Without that page, the action opens its modal.
The example takes the table of the tags from their resource, whose Edit action links to the tag's edit page.

<Example name="panels/relation-managers/related-resource-post-resource" page="edit" />

The preview frames the edit page of the first post.
A click on Edit opens the edit page of the tag in the same panel.

## Listing related records on a page of their own

`ManageRelatedRecords` is the base class of a resource page that lists one association of a record.
The page replaces a tab with a page of its own.
Its class is `Sylament\Panels\Resources\Pages\ManageRelatedRecords`, which the panels package (`sylament/panels`) provides.
Mark the class with `#[AsLiveComponent]`.

It sets `$resource`, as [Resources](resources.md#adding-a-page-of-your-own-to-the-resource) explains, and `$relationship`.
It takes `form()`, `table()`, `$relatedResource` and `getOwnerRecord()` as a manager does, and the owner is the record the page is opened on.
Its Create and Edit actions open the modal of `form()`, and its View action opens `form()` passed through `infolist()`.

Register the page in the resource's `getPages()`, as [Resources](resources.md#registering-the-resources-pages) explains, under the kebab-cased name of the relationship, `tags`, with a route that takes `{record}`.
A resource nested under this one finds the page by that key, as [Nested resources](nested-resources.md#listing-the-nested-records-on-the-parent) explains.
A resource's `getRecordSubNavigation()` can list the page in the record's band, as [Sub-navigation](sub-navigation.md#adding-sub-navigation-to-a-resources-record-pages) explains.

`make:sylament-page` with `--resource` and `--type=managerelated` writes the page, as [Pages](pages.md) explains its options.
It asks for the relationship and the property that titles its records, and writes the form, the table and the actions of the manager's maker.
The example lists the tags of a post on a page of its own.

<Example name="panels/relation-managers/standalone-post-resource" page="tags" />

The preview frames the page for the first post.

## Naming a related-records page

A related-records page's title reads "Manage", the record's title and the relationship's title, such as "Manage Getting started with Symfony Tags".
`$title` replaces it whole, as [Pages](pages.md#titling-the-page) explains, and `getTitle()` returns it.
`$relationshipTitle` sets the relationship's title in the page's title and its breadcrumb.
A relation manager that sets no `$title` takes it as its title.
Without it, the relationship's title is the plural label of the related resource, or else the relationship's name in words.
`getRelationshipTitle()` returns it, and a page that computes it overrides the method.
`getBreadcrumb()` returns the page's `$breadcrumb`, or else the relationship's title, as [Resources](resources.md#labeling-the-breadcrumbs) explains.

When the resource lists the page in the record's band, its entry has a label and an icon of its own, as [Navigation](navigation.md#labeling-an-entry-and-giving-it-an-icon) explains.
`$navigationLabel` sets the label, and `getNavigationLabel()` returns it, `$relationshipTitle` or else the relationship's name in words without it.
`$navigationIcon` sets the icon, and `getNavigationIcon()` returns it, the `resources.pages.manage-related-records.navigation-item` alias without it, as [Icons](../styling/icons.md#aliases-of-the-panels-package) explains.
The example names the relationship Topics, so the heading reads "Manage Getting started with Symfony Topics".

<Example name="panels/relation-managers/renamed-post-resource" page="tags" />

The preview frames the page for the first post.

## Keeping a related-records page's table in the URL

A related-records page keeps its table's state in the query string, as [Rendering a table in a Live Component](../live-components/tables.md#keeping-the-tables-state-in-the-url) explains.
A link or a reload then opens the table on the same page, sort and search.
The page number's parameter starts with the identifier that `getTableQueryStringIdentifier()` returns.
By default the identifier is the page class's short name with a lowercase first letter, so `ManagePostTags` gives `managePostTags`.
The page number's parameter is the identifier followed by `Page`, here `managePostTagsPage`.
Two tables on one route therefore never share a page number.
Override the method to change the prefix.
The example sets the identifier `topics`, so the page number's parameter is `topicsPage`.

<Example name="panels/relation-managers/page-url-identifier" no-preview />

| Query parameter | What it does |
| --- | --- |
| `<identifier>Page` | Holds the page of the table's pagination |
| `sort` | Holds the column the table sorts by and its direction |
| `search` | Holds the text of the table's search |
| `filters` | Holds the values of the table's filters |
| `grouping` | Holds the grouping the user chose, as [Grouping](../tables/grouping.md) explains |
| `tab` | Holds the active tab of the page's `getTabs()`, as [List records](list-records.md#adding-tabs-to-the-list) explains |
