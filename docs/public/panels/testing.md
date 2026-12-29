---
title: Testing
description: Test a panel's list, create and edit pages, relation managers, pages of your own, gated and guest pages and plugins in PHPUnit, on any panel or domain.
---

The panels package (`sylament/panels`) adds no methods to the tester a PHPUnit test drives a Live Component through.
A panel's page and relation manager are Live Components.
A test creates each with `createLiveComponent()` and drives it with the helpers of the other packages.
The test case uses `Sylament\Tables\Testing\InteractsWithLiveComponents`, because a list page and a relation manager hold a table, as the tables package's [Testing](../tables/testing.md) page explains.
The actions package's [Testing](../actions/testing.md#creating-a-live-component-in-a-test) page explains how a test creates the tester with `createLiveComponent()`.

UX's own `InteractsWithLiveComponents` trait cannot create a page or a relation manager of a panel.
Its live URL holds the page's path, which only the trait of Sylament puts on the router context.
Every request the tester sends goes to the live route under the path of the page it drives, `/admin/posts/_live/…` for the page at `/admin/posts`.
The search and the user menu of a panel post under its home path instead.
The `access_control` rules that [Authentication](authentication.md#ordering-the-access-rules) explains therefore apply to a test as they do to a browser.
A test of a gated panel signs in with `actingAs()`, as the actions package's [Testing](../actions/testing.md#passing-a-client-with-a-signed-in-user) page explains, and an anonymous call on a panel behind `form_login` is redirected to the login page.
A call fails with Symfony's `AccessDeniedException` for a signed-in user the rule refuses, and for a firewall with no entry point.

The examples mount the pages of the `PostResource` of [Resources](resources.md), which the default panel serves.
The first example tests the `ListPosts` page of [List records](list-records.md).
It creates the page and asserts that its table lists posts 1, 2 and 3 and counts twelve posts in all.

<Example name="panels/testing/list-posts" no-preview />

The examples expect your test database to hold the twelve posts of the blog, as its fixtures seed it.

## Testing a list page

A list page needs no mount data, and its rows are asserted as the tables package's [Testing](../tables/testing.md#asserting-the-records-of-a-table) page explains.
`activeTab` names the tab the page opens on, as [List records](list-records.md#adding-tabs-to-the-list) explains.
Give it as a value to create the component with, or write it afterwards with `set()`.
The actions package's [Testing](../actions/testing.md#calling-a-live-action-and-setting-a-property) page explains `call()` and `set()`.

A row's Edit action is a link to the edit page, so calling it redirects nowhere.
`callAction()` calls an action, as the actions package's [Testing](../actions/testing.md#calling-an-action) page explains.
`assertNoRedirect()` passes after `callAction(TestAction::make('edit')->table(1))`, and `assertRedirect()` fails with `Component did not perform a redirect.`
`table()` names an action of a table, as the tables package's [Testing](../tables/testing.md#calling-a-tables-actions) page explains.

The example tests the `ListTabbedPosts` page that List records declares for its tabs.
It creates the page on its `in_review` tab.
It asserts that the table lists posts 4, 8 and 11 and not post 1, which is published, or post 6, a draft.
It asserts that the table counts three posts.

<Example name="panels/testing/list-tabs" no-preview />

## Testing a create page

A create page needs no mount data on the default panel.
`fillForm()` fills the resource's form, as the forms package's [Testing](../forms/testing.md#filling-a-form) page explains.
A create page and an edit page test their `form` schema by default, as the schemas package's [Testing](../schemas/testing.md#choosing-the-schema-a-helper-tests) page explains.

`call('create')` sends the page's `create` live action, as its button does.
The page then redirects to the edit page of the new record, and `assertRedirect()` takes that path, as the actions package's [Testing](../actions/testing.md#asserting-a-redirect) page explains.
The page's notification has the title `Created`, which `assertNotified()` takes, as the actions package's [Testing](../actions/testing.md#asserting-a-notification) page explains.
[Create record](create-record.md#redirecting-after-creating) explains where a page sends the user.

`PostResource` requires a title, a status, a publication date, the views and a position, and its featured toggle holds `false` until set.
`assertHasNoFormErrors()` asserts that no field shows an error, as the forms package's [Testing](../forms/testing.md#asserting-validation-errors) page explains.
With the title alone, it fails with a message that begins `Component has errors: "data.status" => ["This value should not be blank."]`.
A failed validation answers the `create` call as a browser sees it, with the status 422, and leaves the errors for `assertHasFormErrors()`, as the actions package's [Testing](../actions/testing.md#reading-the-component-and-its-response) page explains.

The example tests the `CreatePost` page of [Create record](create-record.md).
It fills the form's six fields and calls `create`.
It asserts the notification and the redirect to the edit page of post 13, and reads the new post back.

<Example name="panels/testing/create-post" no-preview />

The example expects your test database to hold the twelve posts of the blog, so the new post gets the ID 13.

## Testing an edit page

An edit page takes the `record` to open, which is the route key of the record, as its URL holds it.
That key is the record's ID for a record keyed by one field, an int or a string.
A resource that sets `$recordRouteKeyName` uses that field's value instead, as [Resources](resources.md#setting-the-records-route-key) explains.
A key that names no record fails the first call on the tester with `No record matching [999] exists for the resource [App\Sylament\Resources\Posts\PostResource].`

The page fills its form from the record, so `assertFormSet()` asserts the field values before the test changes them.
The forms package's [Testing](../forms/testing.md#asserting-the-forms-state) page explains `assertFormSet()`.
`call('save')` sends the page's `save` live action.
A save keeps the user on the page unless the page redirects, as [Edit record](edit-record.md#redirecting-after-saving) explains, so `assertNoRedirect()` passes after it.
The page's notification has the title `Saved`.

The page's header holds a Delete action, which `callAction('delete')` calls.
The page then redirects to the resource's list page, and the notification has the title `Deleted`.

The example tests the `EditPost` page of [Edit record](edit-record.md).
It opens draft post 6, publishes it and asserts the notification.
It then reads the post back and asserts its new status.

<Example name="panels/testing/edit-post" no-preview />

The example expects post 6 to be a draft in your test database, as the blog's fixtures seed it.

The example calls the Delete action of the same page for post 6.
It asserts the notification and the redirect to the list, and that the post is gone.

<Example name="panels/testing/delete-post" no-preview />

## Testing a relation manager

A relation manager takes `ownerRecord` and `pageClass` to create it with, as [Relation managers](relation-managers.md#passing-properties-to-a-relation-manager) explains.
`ownerRecord` takes the owner's route key as an int or a string.
The manager's live requests post under the path of its owner page, which `pageClass` and `ownerRecord` give the tester.
An owner page that several panels route also needs the manager's `panelId`, as [Testing a page of another panel](#testing-a-page-of-another-panel) explains.
A manager on the page of a nested resource also takes `parentRecords`.
The tester fills it from the owner record, so leave it out of the data.
Without `ownerRecord`, the first call on the tester fails with a `NotFoundHttpException`: `The relation manager [App\Sylament\Resources\Posts\RelationManagers\TagsRelationManager] carries no owner record key to resolve.`
Without `pageClass`, the first call on the tester fails with a `LogicException`: `The relation manager [App\Sylament\Resources\Posts\RelationManagers\TagsRelationManager] carries no page class — mount it with the class of the page that embeds it.`

The manager lists and writes the owner's related records alone, and its `getDefaultTestingSchemaName()` returns `tableFiltersForm`, the form of its table's filters.
`PostResource` registers no relation manager, and the test mounts `TagsRelationManager` all the same.

The example tests the `TagsRelationManager` of [Relation managers](relation-managers.md).
It mounts the manager for post 1 and asserts that the table lists its tags, php and symfony, and not twig.
It then calls the manager's `create` action with a new tag and asserts that the post holds the tag.

<Example name="panels/testing/tags-relation-manager" no-preview />

The example expects post 1 to hold the tags php and symfony in your test database, as the blog's fixtures seed it.

## Testing a page of a nested resource

A page of a nested resource takes `parentRecords` besides the `record` it opens.
The value maps each ancestor's route parameter to that ancestor's route key, as [Nested resources](nested-resources.md#reading-the-parent-record) explains.
Without it, the first call on the tester fails with a `RuntimeError` whose message holds `Parent record [?] not found for [App\Sylament\Resources\Posts\PostResource].`

A create page of a nested resource redirects to the nested edit page of the new record.

The example tests the `CreatePostSection` page of [Nested resources](nested-resources.md).
It creates the page under post 1 and fills the section's two fields.
It asserts the redirect to the edit page of section 4 and that the section belongs to post 1.

<Example name="panels/testing/post-section" no-preview />

The example expects post 1 to hold three sections in your test database, as the blog's fixtures seed them.
The new section then gets the ID 4.

## Testing a page of your own

A page of your own needs no mount data on the default panel.
It tests its `form` schema when it declares one, and its `content` otherwise, so `getDefaultTestingSchemaName()` returns `content` for a page whose fields sit in `content()`.
`fillForm()` then fills them with no schema argument.
`callAction()` calls an action of the page's header, as [Pages](pages.md#adding-actions-to-the-header) explains.

The example tests the `Settings` page of [Pages](pages.md#adding-a-form-to-the-page).
It fills the site name and calls the page's `save` action.
It asserts the notification the action sets, and that the settings service holds the name.

<Example name="panels/testing/settings" no-preview />

## Testing a page that voters gate

A page or a relation manager whose gate asks the voters needs the signed-in user at its mount, as [Authorization](authorization.md#authorizing-the-records-of-a-resource) explains for a resource.
Call `actingAs()` with a user that your test database holds, before the first call that drives the component.
A user that the gate refuses fails that call with an `AccessDeniedHttpException`.

Drive the component with `set()`, `call()` and `refresh()`.
`fillForm()`, `callAction()` and `assertActionMounted()` read the component in the test process, which holds no signed-in user after the first request, and the gate refuses them.

The example is a page whose `canAccess()` asks for the role `ROLE_EDITOR`.

<Example name="panels/testing/moderation-page" no-preview />

The example tests that page.
It signs in a stored user that holds the role and asserts that the page shows its text, also after a live request.
It then signs in a user without the role and asserts that the page refuses them.
Both users hold `ROLE_ADMIN`, because the panel's access rule also applies to the live request.

<Example name="panels/testing/moderation-access" no-preview />

## Testing a guest page

A registration page works on the user class that the firewall of its request loads, as [Account pages](account-pages.md#preparing-the-user-class) explains.
The tester mounts a page outside any request, so the mount fails with a `LogicException` that begins `No firewall covers this request`.
Push a `Request` for the page's path onto the `request_stack` service, create the page and call `render()`, which mounts it.
Then take the request off the stack.

Drive the page with `set()` and `call()`.
`fillForm()` builds the form in the test process, outside any request, so it fails with the same exception.
A registration page whose `$userClass` names the class needs no request, and `fillForm()` works on it.
The page that asks for a password reset link needs neither.

The page counts the attempts of the test client as it counts a visitor's, so the third registration within a minute is refused.
Keep the counts out of the next test with a cache that ends with each request:

```yaml
# config/packages/cache.yaml
when@test:
    framework:
        cache:
            app: cache.adapter.array
```

The example tests the `RegisterEmployee` page of [Account pages](account-pages.md#building-the-registered-user), which the default panel takes in `registration()`.
It registers a user and asserts the redirect to the panel.
It then reads the user back and asserts the job title, and that the stored password is not the typed one.

<Example name="panels/testing/register-employee" no-preview />

## Testing a page of another panel

`panelId` is the ID of the panel a page or relation manager answers for.
The panel's `id()` sets it, as [Panel](panel.md#setting-the-id-and-the-path) explains.
Without it, the page answers for the default panel, as [Panel](panel.md#choosing-the-default-panel) explains, so a page of the default panel needs none.
A test of a page that reads the booted panel, as a plugin does, passes `panelId` for the default panel too.
A page of another panel passes it, or the page builds the default panel's URLs.
A page the default panel does not route needs no `panelId` when one other panel routes it: the tester mounts the page with that panel's ID.
When several panels route it, `createLiveComponent()` throws a `LogicException` that names them.
Pass the `panelId` of the panel whose page the test drives.
Without `panelId`, the redirect of the example fails with `Failed asserting that the Response has header "Location" matching "/catalog/posts".`

A helper that reads the mounted action rebuilds the page's URLs for the default panel.
It throws when the default panel lacks the page's resource.
Drive such an action through `call('mountAction', ['name' => 'delete'])` and `call('callMountedAction')`, as the example does.

The example mounts the `EditPost` page that the edit section tests on the `catalog` panel.
[Resources](resources.md#adding-the-resource-to-a-panel) registers that panel beside the default one.
The test deletes post 6 through the two raw calls.
It asserts the redirect to the list of the `catalog` panel and that the post is gone.

<Example name="panels/testing/catalog-delete" no-preview />

## Testing a plugin

A plugin reads the panel it runs in.
A test of a plugin mounts a page that reads it, with the `panelId` of a panel that holds the plugin, the default panel included.
`panelId` makes each live request of the test name that panel and boot it, as a request its routes serve does.
The panel's plugins then run `boot()`, as [Plugins](plugins.md#booting-the-plugin-on-each-request) explains.
A page whose `content()` reads the plugin builds it when the test mounts the page, before any request.
Push a `Request` onto the `request_stack` service first, with the panel's ID in its `_sylament_panel` attribute.
Without that request, mounting the page fails with a `LogicException`, whether or not the test passes `panelId`.
Its message holds `App\Plugins\CommentsPlugin::get() found no current panel: it runs outside a panel request here (a console command, a live component of the application's own, a test's mount): pass the panel, App\Plugins\CommentsPlugin::get($panel).`
With the ID of a panel that lacks the plugin, it fails with `Plugin [App\Plugins\CommentsPlugin] is not registered for panel [admin].`

The example tests the `CommentRules` page of [Plugins](plugins.md#configuring-the-plugin-per-panel).
It pushes a request for the `community` panel, which registers the comments plugin as moderated, and mounts the page on that panel.
It asserts that the render holds the text the plugin chose.

<Example name="panels/testing/comment-rules" no-preview />

## Testing a panel on a domain

A panel that sets `domain()` answers a request only when its host is one of the panel's domains.
The test client's host is `localhost`, so a request for the panel's page fails with a `NotFoundHttpException`: `Panel "clients" is not served on host "localhost".`
Set the client's host to one of the domains with `setServerParameter('HTTP_HOST', …)` and pass the client as `client:`.
`panelId` names the panel whose domains the request is checked against, and a page of your own mounts on any panel by its ID.

The example mounts the `Settings` page on the `clients` panel, which [Panel](panel.md#serving-the-panel-on-a-domain) serves at `clients.example.com`.
It fills the site name, calls the `save` action and asserts the notification and that the settings service holds the name.

<Example name="panels/testing/clients-domain" no-preview />
