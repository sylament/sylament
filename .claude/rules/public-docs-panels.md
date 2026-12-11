---
paths:
  - "/docs/public/panels/**"
description: Which panels page each panel, resource, page and navigation name lives on, and how a panel provider example is named.
---
# Panels docs rules

These lines bind the homes of `public-docs-homes.md` and the page types of `public-docs-page-types.md` to the panels pages.

- **Give a `Panel` setting that serves a task a section on that task's page (Layout, Navigation, Global search, SPA mode, Plugins, Pages, Resources; a styling method on its Styling page), and every other `Panel` name a section on Panel (`panels/panel.md`), a component page in Table's shape,** because a developer looks for a setting beside the task it serves, and one page would otherwise hold some 60 methods from 25 traits.
- **Home the navigation names a `Page` and a `Resource` each declare (`$navigationIcon`, `getNavigationBadge()`, `navigationGroup()` …) once, on Navigation (`panels/navigation.md`), with a sentence for each way the two differ, and have Pages and Resources name them linked,** because the two copies share one meaning, and a second explanation drifts.
- **Home a panel method that registers a kind of class (`pages()` and `discoverPages()`, `resources()` and `discoverResources()`, `plugin()`), a resource's `getRelations()` and the kind's DI tag constant (`SylamentPanelsBundle::PAGE_TAG`) in the registering section of that kind's page,** because a developer adds a class to a panel where the class is documented.
- **Home the route names of a panel, its pages and its resources in one table on Panel's `## Linking to the panel's routes`, which Pages and Resources link,** because the names share one pattern and one rule for a panel with several domains.
- **Give each resource page class (`ListRecords`, `CreateRecord`, `EditRecord`) its own page (`panels/<class-in-kebab-case>.md`), and the base class's names (`Resources\Pages\Page`, `$resource`, a page of your own, the page's breadcrumb) a section on Resources; document on each page the hooks it runs in its own order, and home the form-actions family both pages share on Create record, which Edit record links,** because each class is extended alone, and the two pages run their hooks in different orders.
- **Home `ManageRelatedRecords` and `RelationGroup` on Relation managers (`panels/relation-managers.md`), and `Dashboard` and `SimplePage` on Pages,** because each shares its names with that page's class, and a page of its own would stay under one screen.
- **Show a panel provider as a `no-preview` example declaring `App\Panels\<Name>PanelProvider`, named on Panel after the panel it configures (`StorefrontPanelProvider`) and on every other page with that page's word first (`LayoutWidePanelProvider`), never `AdminPanelProvider`,** because no example kind renders a provider, Installation's pinned provider declares `AdminPanelProvider`, and a class declared twice under `docs/public/` fails the compile.
- **Type the parameter of a closure a `Panel` setter or a navigation item takes (`Panel $panel`, `RoutingConfigurator $routes`), and show no `<UtilityInjection>` tag for it,** because neither passes a value by name, so an untyped `$panel` receives `null`.

Background: `docs/internals/website.md`, "Why a kind's shared names have one page".
