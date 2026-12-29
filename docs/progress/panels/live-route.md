---
description: 'The live route a panel page''s components post to: the listener that fills its path prefix, the guard that holds a live request to the page its props name, and the preparer that gives a test that path.'
ports:
  - vendor/filament/filament/src/Panel/Concerns/HasMiddleware.php
owns:
  - packages/panels/src/EventListener/LivePagePathGuard.php
  - packages/panels/src/EventListener/LivePagePathListener.php
  - packages/panels/src/Testing/
---
# Live route (panels)

A panel page's components post their live requests to the live route under the page's own path, and the global search and the user menu under their panel's home path, so the application's path rules reach them as they reach a page there.
[`LivePagePathListener`](../../../packages/panels/src/EventListener/LivePagePathListener.php) fills that path into the route, [`LivePagePathGuard`](../../../packages/panels/src/EventListener/LivePagePathGuard.php) refuses props replayed under another, and [`LivePagePathPreparer`](../../../packages/panels/src/Testing/LivePagePathPreparer.php) gives a test what a page request would.
The route itself is one of those [`PanelRouteLoader`](../../../packages/panels/src/Routing/PanelRouteLoader.php) mounts ([routing.md](routing.md#surface)).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| Access control on a panel's live requests: the live route, [`LivePagePathListener`](../../../packages/panels/src/EventListener/LivePagePathListener.php) and [`LivePagePathGuard`](../../../packages/panels/src/EventListener/LivePagePathGuard.php) | [`Panel/Concerns/HasMiddleware.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasMiddleware.php)'s `authMiddleware()` and persistent middleware | done | — | [semantics](#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules) · [semantics](#a-live-request-runs-only-where-its-own-panel-answers-its-pages-path) · [page.md](page.md#a-live-request-is-refused-on-a-host-that-is-none-of-its-panels-domains) |
| A test driving a component on the live route: [`LivePagePathPreparer`](../../../packages/panels/src/Testing/LivePagePathPreparer.php) stamps its mount with its page and gives the tester that page's prefix | no Filament counterpart: Livewire's tester posts to Livewire's one update route | done | — | [semantics](#a-test-drives-a-panel-components-live-requests-under-the-page-it-belongs-to) |

## Semantics

### A page's live requests go to its own path, under the application's path rules

Every page names the live route, `SylamentPanelsBundle::LIVE_ROUTE` (`sylament_live`), in its tag ([`PageComponentPass`](page.md#pages-register-as-live-components-through-a-compiler-pass-over-a-per-class-attribute)), and UX serves a component only on the route its tag names, so a page's props answer 404 on `/_components`.
So does every other live component Sylament draws on a page: a relation manager in the tag [`RelationManagerComponentPass`](relation-manager.md#a-manager-must-carry-aslivecomponent-and-the-pass-enforces-it) writes, the [global search](global-search.md#the-field-posts-under-its-panels-home-path), the [user menu](user-menu.md#a-menu-action-runs-on-the-menus-own-live-root-under-its-panels-home-path-and-only-for-a-signed-in-user) and the [live sidebar and topbar](layout-templates.md#the-topbar-and-the-sidebar-are-live-on-a-page-of-the-panel-serving-them) in their `#[AsLiveComponent]`.
An application's own live component used in panel pages opts in by naming the route in its own `#[AsLiveComponent(route:)]`, and is then stamped and posts under its page's path like Sylament's.
One that keeps UX's `ux_live_component` route boots its page's panel through its signed `data-sy-panel` ([semantics](panel.md#an-applications-own-live-component-in-a-panel-page-carries-the-panel-through-its-live-requests)), while its live requests go to UX's prefix (`/_components` in the recipe), where only a rule on that prefix covers them, and `sylament:check` notes such a rule ([panel-checks.md](panel-checks.md#a-rule-on-_components-is-a-note-since-it-covers-only-the-applications-own-components)).
[`PanelRouteLoader`](../../../packages/panels/src/Routing/PanelRouteLoader.php) mounts that route after every panel's routes at `/{_sylament_live_prefix}/{_live_component}/{_live_action}`, so a live request of the page at `/admin/settings` posts to `/admin/settings/_live/<component>/<action>`: the page's path, the segment `_live`, then UX's own two parts.
The segment is Sylament's own rather than UX's `_components`, so a page at the site root, which every panel without `path()` has, posts to `/_live/…` beside UX's route rather than onto it.
The prefix's requirement admits only a path under a registered panel's path, so the route never claims an application URL that merely holds the segment; once a panel sits at the root, every path is under it, on every host, since one route serves every panel.

[`LivePagePathListener`](../../../packages/panels/src/EventListener/LivePagePathListener.php) fills the prefix as `LocaleListener` fills `_locale`: right after the router, it puts it on the router context, so every URL generated for the page (its root's `data-live-url-value`, `component_url()`, the root element of a response that skips the render) is the page's path followed by the segment.
On a page load it takes the prefix the router matches for a live `POST` under the request's path, which leaves out any prefix the application imports `sylament_panels.yaml` with (`/en`, a localized prefix, `/{_locale}`), so the URL is `/en/admin/settings/_live/…` and never names the import prefix twice; on a live request it takes the route's own variable.
It removes the parameter at every main request and puts back its parent request's on `kernel.finish_request`, so a worker carries no page's prefix into the next request and a sub-request leaves its parent's in place; outside a page, generating the route throws `MissingMandatoryParametersException`.

The listener also records the page's path on the request: decoded, without a trailing slash, `/` for the site root, and on a live request the path up to the segment.
A template reads it through [`sy_current_page_path()`](../../../packages/panels/src/Twig/Extension/PanelExtension.php), the current request's, else the main request's, as the stamp below reads it, so a sub-request that names no page of its own keeps its page's, and `null` outside a page.
[`RestoreLiveComponentPanelListener`](../../../packages/panels/src/EventListener/RestoreLiveComponentPanelListener.php) stamps it into every component on the route as it mounts, under `data-sy-page`, which UX signs into the props and the listener hides from the root element, as it does an application component's panel; a child mounted during a live request takes that request's page path, which is its page's.
[`LivePagePathGuard`](../../../packages/panels/src/EventListener/LivePagePathGuard.php) runs after the firewall (priority 8) and before UX's own `kernel.request` listener (0, which hydrates a `_batch`), so a guest meets the firewall's answer first, and answers 404 to a request on the route whose raw props (the `props` query parameter, else the `data` body field, as UX reads them) carry no stamp, or one that is not exactly the request's page path.
It only compares what the props say, because they are unverified there: UX verifies their checksum, which covers the stamp, before it sets any prop, so a forged stamp dies before anything hydrates.
It checks the main request alone, since a sub-request on the route is UX's batch running one action of a request it already checked.
A page whose URL holds `%252F`, for a parameter whose value is a literal `%2F`, answers 404 to its own live requests: Symfony's URL generator writes the sequence back as `%2F`, which reads as a slash, so the live URL names another path than the stamp.
A value with a percent sign elsewhere, a space, `?`, `#` or a letter outside ASCII keeps its path.

So props a page handed out run only under that page's path: an anonymous replay meets the firewall's rule on that path, a replay under another page's or panel's path meets the guard, a rule on one page (`^/admin/settings`) holds for its live requests, and a guest page's live requests fall under its own `PUBLIC_ACCESS` rule.
Those of the shell a page draws are its own too, so a public page in a gated panel serves a guest the refresh of the live sidebar and topbar, whose navigation and badges its page load already draws, under its public rule.
The global search and the user menu are the components that post under no page's path: each is stamped with its panel's home path, the path of the panel's `home` route written as a page's stamp is, and posts to `<home path>/_live/…` wherever it is drawn, so its live requests fall under the panel-wide rule and the guard compares its stamp with that path ([global-search.md](global-search.md#the-field-posts-under-its-panels-home-path)).
`LivePagePathListener` puts the home's prefix on the router context while UX writes the root element of either, and the page's back once the write is done; when the write throws, the listener after it never runs, so on `kernel.exception`, ahead of the listeners that render the failure, it puts back the failed request's own prefix, else its main request's, and an error page drawn for the failure posts its live components under the page their stamps name.
A failure the application catches before it reaches the kernel leaves the rest of that request's live URLs under the home path, where their page stamps fail the guard, so it fails closed.
A search answers what no page load draws, the records of every resource the panel registers, so a guest on a public page of a gated panel meets the panel-wide rule there, and a panel no rule gates keeps its search for a guest, unless the panel [asks for a verified email address](email-verification.md#an-unverified-user-is-held-on-a-page-load-and-on-every-live-request-under-its-path).
The user menu's items run the panel's own actions, which a public page's rule must not open to a user the panel refuses, so such a user meets the panel-wide rule when an item of the menu that page draws is clicked ([user-menu.md](user-menu.md#a-menu-action-runs-on-the-menus-own-live-root-under-its-panels-home-path-and-only-for-a-signed-in-user)).
Only a prefix-shaped rule holds: one anchored with `$`, or keyed on `route`, `attributes` or `methods`, draws another answer for the live URL than for the page URL, which `sylament:check` reports as an error for each such page ([panel-checks.md](panel-checks.md#a-rule-must-hold-for-a-pages-live-requests-as-for-the-page)).
Filament applies a panel's `authMiddleware()` to every Livewire update as persistent middleware ([`HasMiddleware.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasMiddleware.php)); here the application's `access_control` reaches the same requests by their path.
UX's props checksum still binds no user, session or time, so the path's rules, not the props, decide who a live request runs for, and a table action's record key, which travels in the action's arguments outside the checksum, has authorization check the record itself on every call.

### A live request runs only where its own panel answers its page's path

[A panel on a domain mounts before one on none](routing.md#a-panel-on-a-domain-mounts-before-a-panel-on-none-and-two-panels-on-one-host-and-path-throw), so on that domain it answers a path both have, under whatever rules the application gives that host.
The path does not say whose page handed the props out, so [`LivePagePathGuard`](../../../packages/panels/src/EventListener/LivePagePathGuard.php) also matches it as a page load on the request's host, and answers 404 when the route is another panel's than the one the raw props name: the id stamped into an application's component, else the `panelId` prop.
Without that, the props of a gated panel's search, which a public page of that panel hands a guest, would run under the rules of the panel that answers its home path there, and so would those of a page or a user menu.
The id is as unverified as the stamp, and a forged or removed one fails UX's checksum before anything runs.

Two requests have nothing to compare and go on.
Props that name no panel are none a page hands out: a component takes its page's stamp only in a request a panel serves, which names that panel in the same props.
Where no panel's route answers the path, either the host is none of the domains of the props' panel, or it serves that panel and a route of the application's own stands on the path there.
In the first case the panel is [refused on the host](page.md#a-live-request-is-refused-on-a-host-that-is-none-of-its-panels-domains) with a 404 before any `onUpdated` or `#[PostHydrate]` hook: a component with the `panelId` prop while that prop hydrates, and an application's own by the guard, because its panel is [restored](panel.md#an-applications-own-live-component-in-a-panel-page-carries-the-panel-through-its-live-requests) only once those hooks have run.
In the second case the application's rule for that path on that host decides, as it does for the panel's other pages, which that host serves too: a rule that opens the path and what is under it to a guest opens the panel's live requests there with its pages.

The cost falls on a panel whose home path a route of another panel answers: the host still serves the pages it alone has there, while their search and user menu, which post under that path, answer 404.
A panel on no domain meets it on the host of a panel on a domain that has the same path.
Two panels on the same hosts meet it on all of them when a page of the one mounted first stands at the other's root and the other has only the home redirect there, which the loader lets pass; with a page of its own at that root, the loader [refuses the two pages](routing.md#two-mounts-deriving-one-route-name-or-one-literal-path-throw-and-placeholder-equivalent-paths-stay-unguarded) by name.
Panels whose routes never meet on one host lose nothing.

### A test drives a panel component's live requests under the page it belongs to

UX's tester mounts a component in the test process and generates its live URL there, where no page request has put a prefix on the router context or a page path on the request, so a component on the live route would carry no stamp and have no URL.
[`LivePagePathPreparer`](../../../packages/panels/src/Testing/LivePagePathPreparer.php), the test-only [mount preparer](../actions/testable.md#createlivecomponent-runs-the-mount-preparers-and-the-tester-keeps-the-router-parameters-they-set) panels registers, does what that request would: it stamps `data-sy-page` into the mount data and puts the page's live prefix on the router context, both as [`LivePagePathListener`](../../../packages/panels/src/EventListener/LivePagePathListener.php) derives them from the page's URL, so the tester posts under the page's path, an import prefix included, and the guard admits its props.
The page is the one a browser renders the component on: for a page, its own route in the panel its mount data's `panelId` names, else the current panel, else the default one, its placeholders filled from the mount data of the same name (`record`, a nested page's `parentRecords`); for a relation manager, its owner page, the route of its `pageClass` for its `ownerRecord`, a nested page's parent keys read off the record that key names through its resource, as the page's own URL fills them, unless the mount data names them ([semantics](#the-tester-mounts-a-manager-on-a-nested-owner-page-with-the-parent-keys-read-off-its-owner-record)); for the global search and the user menu, their panel's home, wherever they mount; for any other component, the live sidebar and topbar among them, the request on the stack when a panel's route serves it.
A page that panel does not route, or a manager's owner page, is placed in the one panel that routes it, since a browser reaches the page only there, and mounted with that panel's `panelId`, so its live requests restore and boot the panel a browser's would; when several do, the preparer throws a `LogicException` naming them, and the test names its panel by `panelId`.
Mount data that cannot fill the page's route (a key that fails its requirement, a missing placeholder, the owner key of a nested owner page naming no record) is left as it is, so the component's own mount refuses it, and one that mounts anyway fails to generate its live URL.
An owner record that the nested owner page's parent keys cannot be read off, its parent unset or reached through a many-to-many association, makes the preparer throw a `LogicException` naming that page instead, since the manager mounts on such a record and its live requests would have no path.
What no page holds posts under its panel's home, where the panel-wide rule holds and no page's does: a page no panel routes, a manager whose `pageClass` is no resource page, and any other component mounted with no page request on the stack, or with one pushed with `_sylament_panel` alone.
So a page the tester drives with `actingAs()` runs under the `access_control` rules of its own path wherever its mount data leaves its panel, and an anonymous call rethrows the firewall's `AccessDeniedException` where the firewall has no entry point (no test pins an anonymous call under a `form_login` firewall, where the entry point answers with a redirect to the login page).
A component on UX's own route is left as it is.

### The tester mounts a manager on a nested owner page with the parent keys read off its owner record

A manager on a nested page resolves its owner within the page's parent chain, which the page's embed passes as the manager's `parentRecords` ([nested-resources.md](nested-resources.md#a-relation-manager-on-a-nested-page-carries-the-pages-parent-chain-and-resolves-its-owner-within-it)), so a manager mounted without that chain answers 404.
`LivePagePathPreparer` fills it with the keys it places the owner page by, read off the owner record through the page's resource (`guessParentRecords()`, the reading a guessed URL makes), as the page's embed would pass them.
Mount data that names `parentRecords` keeps them, and the owner page's path is built from them, so a case can mount a manager under a chain the owner record does not lead to, which its mount refuses.
