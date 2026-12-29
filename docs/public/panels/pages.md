---
title: Pages
description: "Add a page of your own to a panel: its content, title, header actions, form, template, URL, breadcrumbs, width, the dashboard and simple pages."
---

A page is a screen of a panel, and its class extends `Sylament\Panels\Pages\Page`, which the panels package (`sylament/panels`) provides.
[Panel](panel.md) explains the panel the page belongs to.
A page is a Live Component of Symfony UX, which [Live Components](https://symfony.com/bundles/ux-live-component/current/index.html) documents, so mark every page class with `#[AsLiveComponent]` and no arguments.
A page class without it fails the container's compile, with an error that names the class.
A page is also a service, so its constructor takes the services it needs, and Symfony's default service configuration registers each class under `src/`.

Create a page with `make:sylament-page`, a command the panels package adds to [MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html), which takes the class name:

```console
php bin/console make:sylament-page Reports
```

The name must be a bare class name, so `Admin/Reports` is refused.

The command runs only where MakerBundle is enabled, which a Symfony application does in its development environment, as [Installation](../getting-started/installation.md#installing-makerbundle) explains.

When the panel discovers no pages, the command also reminds you to list the page with `pages()` or `discoverPages()`.

The command writes the class to the directory the panel discovers pages in, `src/Sylament/Pages/` for the installed panel.
Its namespace is `App\Sylament\Pages`, and the template goes under Twig's default path, in `templates/sylament/pages/`.
The example is the class the command writes for `Reports`, whose `$template` property names the template it renders.

<Example name="panels/pages/reports" no-preview />

The template extends the page partial of the panels package and fills its `page_content` block, as [Rendering the page from a template](#rendering-the-page-from-a-template) explains.
The example is the template the command writes for `Reports`, with an empty `page_content` block.

<Example name="panels/pages/reports-template" no-preview />

| Option | What it does |
| --- | --- |
| `--resource`, `-R` | Creates the page in a resource, given by its class or short name, in the resource's `Pages` namespace |
| `--type`, `-T` | Sets the kind of resource page: `custom` by default, `create`, `edit` or `managerelated`; a kind other than `custom` needs `--resource` |
| `--resource-namespace` | Narrows the search for the resource to a namespace, and needs `--resource` |
| `--panel` | Sets the ID of the panel the page is for, which the command otherwise asks for when several panels exist |
| `--force`, `-F` | Overwrites the files that exist, where the command otherwise stops before it writes any |

The smallest page that shows something sets a title and fills `content()`.
The example shows a page titled "Team notes" with a section of two notes.

<Example name="panels/pages/notes" />

The preview is only as wide as the docs column, so the panel shows its mobile layout.
Its sidebar starts hidden and opens through its toggle.

## Adding the page to a panel

`discoverPages()` adds to the panel every page of a namespace.
The provider that `sylament:install` writes, as [Installation](../getting-started/installation.md#installing-sylament-with-a-panel) explains, calls it with `App\Sylament\Pages`.
A page class in `src/Sylament/Pages/` then joins the panel with no edit.

`for` names the namespace, and the pages of its sub-namespaces count too.
`in` names the directory the makers write pages to, and discovery never reads it.

Discovery lists the page services of the container, so a page must be one: Symfony's default service configuration registers every class under `src/`.
A page registered without autoconfiguration takes the `SylamentPanelsBundle::PAGE_TAG` tag.

`pages()` adds page classes by name, to those already listed.
Use it for a page that discovery never lists.
That is a [simple page](#showing-a-page-without-the-sidebar), a page that sets `$isDiscovered` to `false` and a page outside the discovered namespaces.
The provider `sylament:install` writes also lists `Dashboard::class` with it.
A listed page gets its sidebar entry from its navigation properties, which [Navigation](navigation.md) explains.
The example discovers the pages of the operations panel, and lists the dashboard and a simple page beside them.

<Example name="panels/pages/discovery" no-preview />

| Property | What it does |
| --- | --- |
| `$isDiscovered` | Keeps a page out of `discoverPages()` when it is `false`, so only `pages()` lists it; `isDiscovered()` returns it |

## Filling the page

`content()` receives the page's schema and returns it with the components the page shows.
The schema holds layout components such as [Tabs](../schemas/tabs.md), form fields and actions.
The closures of each take the names that [Utility injection](../support/utility-injection.md#what-each-context-passes) lists for its kind.
The example fills the page with two tabs of text.

<Example name="panels/pages/handbook" />

| Method | What it does |
| --- | --- |
| `refresh()` | Renders the page again when a Live Component inside it emits `refresh-page`, with `emitUp()` or `emit()` |

## Titling the page

`$title` sets the page's title.
The browser's tab shows it, and the heading shows it unless `$heading` sets another.
The sidebar entry shows it too, unless `$navigationLabel` sets another label, as [Navigation](navigation.md#labeling-an-entry-and-giving-it-an-icon) explains.
Without `$title`, the title is the class name in words, so `SiteSettings` gives "Site Settings".
`$heading` sets the heading alone, and `$subheading` adds a line under it.
The example titles the page "Staff", and gives it a heading of its own and a line under it.

<Example name="panels/pages/staff" />

`getTitle()`, `getHeading()` and `getSubheading()` return the same texts from code, and a page that computes one overrides its method.
The browser's tab reads `getTitle()` before the page mounts.
Compute the title from the page's own services, never from a property that `mount()` fills.
The page is a service, so the method reads what its constructor took.
A static property cannot hold a message, so a translated title overrides `getTitle()` and returns `$this->translateText(t('…'))`, as [Custom fields](../forms/custom-fields.md#adding-a-configuration-method) explains `translateText()`.
The sidebar entry reads `$title`, never `getTitle()`.
A page that overrides `getTitle()` must also set `$navigationLabel`, or override `getNavigationLabel()` to return `t('…')` for a translated label.
The example computes the line under the heading from the staff directory, so the preview reads "4 people work here."

<Example name="panels/pages/roster" />

## Adding actions to the header

`getHeaderActions()` returns the actions the page's header shows, each an `Action` as [Action features](../actions/actions.md) explains.
The header draws the actions beside the heading from 40 rem, and under it on a narrower viewport.
An entry can also be an action your page declares as a method, as [Rendering actions in a Live Component](../live-components/actions.md#declaring-the-components-actions) explains.
Declare `getHeaderActions()` `public`, because the page's template reads the list.
The header draws only the actions whose `isVisible()` holds.
That leaves out a hidden action, and a refused one unless it shows its authorization message.

`getDefaultActionRecord()` gives the header actions the record they work on, as [Rendering actions in a Live Component](../live-components/actions.md#binding-a-record-to-the-components-actions) explains.
`getDefaultActionSuccessRedirectUrl()` sends the user elsewhere after an action, as [Rendering actions in a Live Component](../live-components/actions.md#setting-the-urls-of-the-components-actions) explains.

The example adds an Export button to the header, and a click on it shows the notification "Export started".

<Example name="panels/pages/exports" />

| Property | What it does |
| --- | --- |
| `$headerActionsAlignment` | Aligns the row of header actions with a case of `Alignment`, `null` by default; `getHeaderActionsAlignment()` returns it |

## Adding a form to the page

Form fields in `content()` make the page a form, and the page keeps their values the way any Live Component of your own does.
`statePath('data')` keeps them in the page's `$data` property, which must be writable, as [Rendering a schema in a Live Component](../live-components/schemas.md#keeping-the-state-in-a-property) explains.
`mount()` fills the schema once with `getSchema('content')->fill()`, as [Rendering a schema in a Live Component](../live-components/schemas.md#filling-the-schema) explains.
Call it on the schema, because the page's own `fill()` fills a schema named `schema`, which a page lacks.
A header action reads the values with `getState()` on the schema, as [Rendering a schema in a Live Component](../live-components/schemas.md#getting-the-state) explains.

A page that `make:sylament-page` creates renders its own template, whose `page_content` block replaces the `content` schema, so the fields of `content()` do not show.
Print `{{ parent() }}` in that block, or delete the `$template` property and the template file, to show them.

`successNotificationTitle()` titles the notification the action sends once its closure returns, as [Action features](../actions/actions.md#sending-a-success-notification) explains.
The example shows a "Settings" page with two fields and a "Save" button that stores their values and shows "Settings saved".
Click Save with an empty site name to see its violation beneath the field.

<Example name="panels/pages/settings" />

In the preview, `SiteSettings` stores nothing beyond the request that saves the values.

## Rendering the page from a template

`$template` names the Twig template that draws the page, and `getTemplate()` returns it.
By default it is `@SylamentPanels/partials/Page/index.html.twig`, which draws the header, the breadcrumbs, the sub-navigation, the page's content and the modals of its actions.

`make:sylament-page` points `$template` at a template of your own that extends the partial, so the page keeps all of that.
The template fills the `page_content` block, which by default prints the `content` schema with `sy_render_schema('content')`.
It can fill the `page_header` and `page_footer` blocks too, as [Templates](../customization/templates.md#overriding-a-pages-header-and-footer) explains.

Inside the template, `this` is the page, so its public methods work there.
So do the Twig functions of [Rendering a schema in a Live Component](../live-components/schemas.md#rendering-the-schema-in-the-template) and [Rendering actions in a Live Component](../live-components/actions.md#rendering-an-action-in-the-template).
The template needs no `<twig:SylamentActions:Modals />` tag, because the partial holds it.
The example is a page whose `getReleases()` method returns the releases its template lists.

<Example name="panels/pages/changelog" no-preview />

The template, `templates/sylament/pages/changelog.html.twig`, prints the version and the name of each release.

<Example name="panels/pages/changelog-template" no-preview />

## Adding a table to the page

A page shows a table as a Live Component of your own does: it implements `InteractsWithTable`, uses the `HasTable` trait and declares `table()`, as [Rendering a table in a Live Component](../live-components/tables.md) explains.
Its template prints the table with `sy_render_table()` in the `page_content` block.
The example is a page that lists the posts' titles.

<Example name="panels/pages/post-list" no-preview />

The template, `templates/sylament/pages/post-list.html.twig`, prints the table.

<Example name="panels/pages/post-list-template" no-preview />

## Restricting who opens the page

`canAccess()` decides whether the signed-in user may open the page, and it answers `true` by default.
A user it refuses meets a 403 on the page and on every request of its Live Component.
The user finds no sidebar entry for it either, as [Navigation](navigation.md#hiding-an-entry) explains.
A guest meets the firewall's entry point instead, which [Authorization](authorization.md#authorizing-the-records-of-a-resource) explains for a resource.
The page's own `mount()` runs before `canAccess()` is asked, so it must do no work that a refused user must not reach.
The sidebar and the sub-navigation ask `canAccess()` on an instance the container builds and never mounts.
The method therefore reads the services the constructor took, and never a property that `mount()` fills.
The page's constructor takes the service the answer needs, such as `AuthorizationCheckerInterface` to ask the voters or a service of your own.
The example opens the Billing page only while the site settings hold `billing_open`.

<Example name="panels/pages/restricted" no-preview />

> [!CAUTION]
> A user's change to a writable property of the page reaches its setter and its `hydrateWith:` callback before the access check runs.
> Such a setter or callback stores the value and does nothing else.
> It writes no record, sends nothing and reads nothing the page did not already hold.
> An `onUpdated` hook runs after the check, so it can act.

## Linking to the page

`$slug` sets the page's name in its URL, and `getSlug()` returns it.
Without it, the slug is the class's short name in kebab case, so `SiteSettings` gives `site-settings`.
The page is served at the panel's path followed by its slug.
A slash in the slug nests the path, and the route name holds a dot in its place.

`getRouteName()` returns the page's route name for the panel you pass, which [Panel](panel.md#linking-to-the-panels-routes) explains with the other route names.
`getPanel()` returns the panel that serves the page, and the default panel outside a request.
Hand the name to the URL generator of Symfony's [Routing](https://symfony.com/doc/current/routing.html).
The Preferences page of the example sets `$slug` to `account/preferences`, and a button on the Workspace page links to it.

<Example name="panels/pages/link" />

## Adding breadcrumbs

`getBreadcrumbs()` returns the trail the page's header draws above its heading.
A string key is a crumb's URL and gives a link, and an integer key gives plain text.
A value can be a message made with `t()`, which the header translates.
The trail is the one [Breadcrumbs](../support/breadcrumbs.md) draws, and `breadcrumbs(false)` removes it from every page, as [Layout](layout.md#hiding-the-breadcrumbs) explains.
The example puts a link to the Integrations page above the heading of the Webhooks page.

<Example name="panels/pages/breadcrumbs" />

The header hides the trail on a viewport narrower than 40 rem.
The preview is as wide as the docs column, so a narrow window shows no trail.

## Setting the page's width

`$maxContentWidth` limits how wide the page's content grows, and takes a case of the `Width` enum.
It wins over the width of the panel, and `getMaxContentWidth()` returns it.
[Layout](layout.md#setting-the-content-width) explains the cases and the panel's own width.
The example limits the Guidelines page to `Width::Medium`.

<Example name="panels/pages/width" />

## Warning about unsaved changes

`HasUnsavedDataChangesAlert` lets a page of your own ask the browser to warn the user before they leave it with a change not saved yet.
The panel decides for every page with `unsavedChangesAlerts()`, as [Panel](panel.md#warning-about-unsaved-changes) explains, and a page takes part once it uses the trait.

The trait needs the writable `$data` property of [Adding a form to the page](#adding-a-form-to-the-page), whose values the alert watches.

`rememberData()` marks the values as saved.
Call it in `mount()` after the fill, and after each save that leaves the user on the page.
Without the second call, the guard still compares against the state before the save and warns after it.

`hasUnsavedDataChangesAlert()` returns whether the alert is on for the page, and follows the panel's setting.
A page that uses the trait and must have the alert whatever the panel says overrides it and returns `true`.
The example is a page with two fields and a Save button.
It asks before the user leaves with an unsaved change on a panel that calls `unsavedChangesAlerts()`.

<Example name="panels/pages/unsaved-changes" no-preview />

| Property | What it does |
| --- | --- |
| `$hasUnsavedDataChangesAlert` | Turns the alert on or off in a subclass of a page that uses the trait, such as [Edit record](edit-record.md); `null` follows the panel |

## Changing the dashboard

`Dashboard` is the page at the panel's own path, titled "Dashboard", with a home icon and the first place in the sidebar.
The provider that `sylament:install` writes lists it with `pages()`.
Its `content()` is empty until you fill it.

To change it, extend `Dashboard` and mark the subclass with `#[AsLiveComponent]`.
Replace `Dashboard::class` in `pages()` with the subclass, or remove it there when `discoverPages()` finds the subclass.

A subclass keeps the path, the icon and the place of the dashboard, and takes its own `$title`.
The title is both the heading and the label of the sidebar entry, and `getTitle()` and `getNavigationLabel()` return them.
`$routePath` sets the path the page answers at under the panel's path, `/` by default, and `getRoutePath()` returns it.
The example is a dashboard titled "Home" that greets the user.

<Example name="panels/pages/dashboard" />

A subclass marked `#[AsDecorator(decorates: Dashboard::class)]` instead replaces it in every panel that keeps `Dashboard::class` in `pages()`, as [Overriding a component](../customization/components.md#replacing-a-component-everywhere) explains.
The decorator declares `protected static ?string $slug = 'dashboard';` and sets `$isDiscovered` to `false`, or the container or the panel's routes throw.
The panel still reads the sidebar entry, the path and the icon from `Dashboard`, so the decorator's `$title` changes only the heading.

## Showing a page without the sidebar

A `SimplePage` is a page drawn as a centered card on an empty ground, with no sidebar, no breadcrumbs and no header actions.
The card holds the panel's logo, or its name, the heading, the subheading and `content()`.
A simple page is out of the sidebar, as [Navigation](navigation.md#hiding-an-entry) explains, and discovery never lists it, so list it with `pages()`.
Its own `$maxContentWidth` limits it, and the panel's `simplePageMaxContentWidth()` otherwise.
`$hasTopbar` is `true` by default and draws the user menu in the top corner of the page, at its end; `hasTopbar()` returns it.
The example sets `$hasTopbar` to `false` on a page that tells the user the application is down for a few minutes.

<Example name="panels/pages/simple-page" />

The docs panel has no brand, so the preview shows no logo whatever `hasLogo()` returns.

| Method | What it does |
| --- | --- |
| `hasLogo()` | Returns `true`, and the card draws the panel's logo or name above the heading; return `false` to remove it |
