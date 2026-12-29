---
title: Authorization
description: "Decide with Symfony's voters who may list, open, create, change and delete a panel's records, and which part of a panel asks what."
---

Authorization in a panel decides which pages the signed-in user may open, and which records they may list and change.
`sylament/panels` asks the [voters](https://symfony.com/doc/current/security/voters.html) of your application about the records of its resources.
The firewall of your application signs the user in, as [Authentication](authentication.md) explains.
The example is a voter that lets an editor list and create posts, and lets an author view, update and delete their own.
The voter grants `deleteAny`, `reorder` and the other abilities on many posts to an administrator alone.

<Example name="panels/authorization/voter" no-preview />

Every page of the resource asks `viewAny` first, so authors and administrators need `ROLE_EDITOR` too.
The voter reads the token's roles, which leave out those that `role_hierarchy` adds.

The voter knows an author by the email address alone, so an account with that address owns the author's posts.
Where users register or choose their address, link each author to a user entity and compare that with `$token->getUser()`.

## Authorizing the records of a resource

The pages and prebuilt actions of a resource ask the voters of your application.
They ask an ability on the record.
Where no record exists yet, as for the list and the create page, they ask it on the resource's record class as a string.
The abilities are `viewAny`, `view`, `create`, `update`, `delete`, `deleteAny`, `forceDelete`, `forceDeleteAny`, `reorder`, `replicate`, `restore` and `restoreAny`.
No prebuilt action asks `forceDelete`, `forceDeleteAny`, `restore` or `restoreAny`, so an action of your own that does such a thing must ask it.
An enum is asked by its value when it is backed, and by its case name otherwise.

The list page, the sidebar and global search ask `viewAny`, and the edit page asks `update`.
Each prebuilt action of a page that creates, views, edits, replicates or deletes asks the ability of its kind.

The list page does not ask `view` about its rows, so a user who passes `viewAny` sees every record of the resource's query.
[Scoping the record query](resources.md#scoping-the-record-query) narrows the records that query returns.

When every voter abstains on an ability, the resource allows it.
A resource with no voter therefore keeps working, and a voter only has to answer what it restricts.

Each ability is asked alone.
A voter that denies `view` and has no opinion on `update` leaves the edit page open, which shows and saves the record.
Answer both abilities to close it.

A refusal throws an `AccessDeniedHttpException` whose previous exception is Symfony's `AccessDeniedException`.
The firewall sends a guest to its entry point and shows a signed-in user its access denied handling, and an application without SecurityBundle answers 403.
The reasons a voter gives never reach the response with debug off.
An application without SecurityBundle has no voters, so every ability is allowed.

The `can*()` methods of a resource answer an ability from your own code.
The example adds an Unpublish action to the posts table, which the user sees and can run only on a post they may edit.

<Example name="panels/authorization/resource-ability" no-preview />

<UtilityInjection set="action" />

| Method | What it does |
| --- | --- |
| `canAccess()` | Answers whether the user may use the resource at all, which is `viewAny`; the sidebar, the resource's pages, global search and the relation managers that use the resource ask it |
| `can()` | Answers one ability, given as a string or an enum, on a record or on the record class |
| `canViewAny()`, `canCreate()`, `canEdit()`, `canView()`, `canDelete()`, `canDeleteAny()`, `canForceDelete()`, `canForceDeleteAny()`, `canReorder()`, `canReplicate()`, `canRestore()`, `canRestoreAny()` | Answer the ability of their name; those about one record take it |
| `authorize()`, `authorizeViewAny()`, `authorizeCreate()`, `authorizeEdit()`, `authorizeView()` | Throw the refusal when the answer is a denial |
| `getAuthorizationResponse()` and `get<Ability>AuthorizationResponse()` | Return the `AccessDecision` that an answer holds, such as `getEditAuthorizationResponse()` |

## Narrowing an ability in code

`canCreate()`, `canEdit()`, `canDelete()` and each other `can*()` method named after an ability can be overridden to refuse what the voters allow.
`can()` itself is not asked, so an override of it stops nothing.
The resource's pages and prebuilt actions follow the refusal, so a `canDelete()` that refuses a record hides its delete action.
The relation managers that use the resource follow it too.
A bulk delete asks `canDeleteAny()`, and `canDelete()` about each record only with `authorizeIndividualRecords()`.

The methods about one record receive it, and a resource that needs a service takes it in its constructor.
An action of the resource's pages that acts on a record of another class passes that record too, so check its class first.

Call the parent in the override, which keeps the voters' answer, so the override can only deny more.
An override that skips the parent answers alone wherever a panel calls the method itself, and there it can also allow what the voters deny.
A panel calls `canEdit()` and `canView()` for search results, breadcrumbs, row links and redirects.
It calls `canViewAny()` to open the resource.

The example refuses an edit of a published post besides the voters' answer.

<Example name="panels/authorization/override" no-preview />

## Requiring a voter for every ability

`checkPolicyExistence(false)` makes a resource take Symfony's answer when no voter has an opinion, which is a denial unless your `access_decision_manager` sets `allow_if_all_abstain`.
Set it with `$shouldCheckPolicyExistence` on the resource class, as the example does.
A relation manager or related-records page without `$relatedResource` has a `$shouldCheckPolicyExistence` of its own, so set it there too.

`skipAuthorization()` makes a resource allow every ability that no `can*()` override refuses, and `$shouldSkipAuthorization` sets it from the class.

The example denies every ability of the posts resource that no voter answers.

<Example name="panels/authorization/switches" no-preview />

> [!WARNING]
> `skipAuthorization()` asks no voter, so every user who reaches the panel has every ability of the resource that its own `can*()` overrides leave open.

`strictAuthorization()` on the panel makes a resource that asks an ability no voter answers throw a `LogicException` that names the ability and the record class.
Strict mode asks every question separately, so a voter that supports only the post, never the class string, makes `viewAny` and `create` throw.
The sidebar asks `viewAny` of every resource of the panel, so each of them needs a voter that answers it.
The example turns it on for the newsroom panel.

<Example name="panels/authorization/strict-panel-provider" no-preview />

Without SecurityBundle no voter can answer, so `strictAuthorization()` and `checkPolicyExistence(false)` throw a `LogicException` that names `symfony/security-bundle`.

## Gating the pages of a record

A page of a resource answers `canAccess(array $parameters = [])`, which says whether the user may open it with those parameters.
The base answers `true` without a `record` parameter, and `false` when `record` is no record object.
A page of your own receives that parameter only when it uses `InteractsWithRecord`, as the example's page does.
A page that reads the `{record}` of its path itself is asked nothing about the record.
Every user who may open the resource then opens that page for every record.

Given a record, the base asks the record ladder, which a resource also asks of every record that other pages hang under.
The ladder passes when a voter grants `view` or `update`.
It fails when neither is granted and a voter, or an override of `canView()` or `canEdit()`, denies one.
When both abstain, the resource's own default answers.
The default passes, is Symfony's answer to `view` under `checkPolicyExistence(false)`, and throws under `strictAuthorization()`.
Under `skipAuthorization()` no voter is asked, and `view` and `update` both count as granted.
The ladder then fails only where overrides of `canView()` and `canEdit()` both refuse the record.

| `view` | `update` | The ladder |
| --- | --- | --- |
| granted | any | Passes |
| any | granted | Passes |
| abstained | denied | Fails |
| denied | abstained | Fails |
| denied | denied | Fails |
| abstained | abstained | The resource's default |

The ladder therefore lets a user who may only view a record open a page of your own about it.
A page that changes the record must also ask `canEdit()`, in an override of `canAccess()`.
`EditRecord` asks `update` instead of the ladder.
A page registered under `view` also refuses a record whose `view` a voter or an override of `canView()` denies.
A related-records page also asks `canAccess()` of its `$relatedResource`, or `viewAny` on the related class when it names none.

The sub-navigation offers an entry for a page only when its `canAccess()` allows it.
An extra refusal of your own therefore belongs in an override of that method.
Sub-navigation and the page itself ask `canAccess()` with the record object, on an instance the container builds.
An override therefore reads its record from `$parameters` and never from `getRecord()`.
The page checks it again on each live request, after the resource's `canAccess()` and, on a nested page, the parents' checks that [Nested resources](nested-resources.md#checking-the-parents) explains.
An override that widens the answer loosens the ladder, because it replaces it, so call `parent::canAccess()` to keep it.

The example adds an audit page that opens only while the site settings hold `audit_open`, besides the resource's ladder.

<Example name="panels/authorization/record-page" no-preview />

## What each part of a panel asks

Each part of a panel asks its own question, so a refusal in one part can leave another part open.
A page and a relation manager ask theirs when they load and again on every live request.
A 403 in the table is the refusal of [Authorizing the records of a resource](#authorizing-the-records-of-a-resource), so the firewall sends a guest to its entry point.

| Part | What it asks | On a refusal |
| --- | --- | --- |
| [Page](pages.md#restricting-who-opens-the-page) | The page's `canAccess()`, which answers `true` until you override it | 403, and no sidebar entry |
| [Resource page](#gating-the-pages-of-a-record) | The resource's `canAccess()`, on a nested page each parent's `canAccess()` and record ladder, then the page's `canAccess()`, in which a related-records page asks for the related records as a relation manager does | 403, and no sub-navigation entry |
| [Relation manager](relation-managers.md#showing-a-relation-manager-for-some-records-only) | The manager's `canViewForRecord()`, then the owner page's `canAccess()`, the owner resource's `canAccess()` and record ladder, and the same two for each parent | The page leaves out its tab, and a live request of the manager answers 403 |
| [Create](create-record.md#authorizing-the-create) | `create`, through `canCreate()` of the resource | The create action is hidden, and the create page answers 403 |
| [Edit](edit-record.md#authorizing-the-edit) | `update` on the record, through `canEdit()` of the resource | The edit action is hidden, and the edit page answers 403 |
| [Action](../actions/actions.md#authorizing-an-action) | An action of your own asks nothing until you call `authorize()`. `CreateAction`, `ViewAction`, `EditAction`, `DeleteAction` and `ReplicateAction` on a resource page or a relation manager ask their ability, and their own `authorize()` replaces it. On a page of your own that belongs to no resource, they ask nothing | Hidden, unless the action shows an authorization message, and a call does not run it |
| [Option forms of a select](../forms/select.md#creating-options-from-the-field) | Nothing until `createOptionAction()` or `editOptionAction()` calls `authorize()` on the action, so neither `create` nor `update` of the related class. An ability alone is asked about the form's own record, so name the related class, as in `authorize('create', Author::class)`. For an edit, pass a closure that asks about the select's `getSelectedRecord()` | Hidden, and a call does not run it |
| [Attach, associate, detach and dissociate](relation-managers.md#authorizing-the-managers-table) | Nothing until the manager or the related-records page overrides the matching `can*()` or response method | Hidden, and a call does not run it |
| [Bulk action](../actions/bulk-actions.md#authorizing-each-record) | An action of your own asks nothing until you call `authorize()`. `DeleteBulkAction` on a resource page or a relation manager asks `deleteAny` once, and `delete` about each record only with `authorizeIndividualRecords()`. Its own `authorize()` replaces `deleteAny` | Hidden; a record refused one by one stays and is reported as failed |
| [Editable column](../tables/columns.md#authorizing-an-editable-column) | Nothing until the column calls `authorize()` or `disabled()`, so neither `update` nor `canEdit()` of the resource | The cell is disabled, and a write is ignored |
| [Reorder](../tables/table.md#reordering-the-records) | `reorder` on a list page, a relation manager and a related-records page. `authorizeReorder()` replaces that ability in the `table()` of a list page's resource, and in the own `table()` of a relation manager or a related-records page. A table on a page of your own asks nothing until `authorizeReorder()` | No reorder button, and no order is written |
| [Global search](global-search.md#linking-a-result-to-a-page) | `canAccess()` of the resource and of its parents, then `view` or `update` on each record, in the default `getGlobalSearchResultUrl()`. A table's own search asks nothing beyond its page | The resource or the record is left out of the results |
| [Navigation](navigation.md#hiding-an-entry) | `canAccess()` of the page or the resource. An entry from `navigationItems()` asks nothing | No entry |
| [A Live Component's action](authentication.md#opening-your-own-live-components-to-the-panels-rules) | A `#[LiveAction]` you add to a page or a relation manager runs after the checks of that page or manager, and asks no ability of its own. A Live Component of your own asks nothing | 403 where the page or manager refuses |

> [!WARNING]
> An action of your own, a select's option form, an editable column and a `#[LiveAction]` ask no voter until you tell them to.
> Call `authorize()` on the action or the column.
> For an option form, name the related class for a create, and ask about the chosen record for an edit.
> In a `#[LiveAction]`, call an `authorize*()` method of `$this->getResourceInstance()` on a resource page.
> In a relation manager, ask `can()`, and anywhere else put `#[IsGranted]` on the method.
