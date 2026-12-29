---
paths:
  - "packages/panels/src/**/*.php"
description: "How a shipped panel page, relation manager or other live component is declared and where its live requests go, how another class asks the gate of a page or relation manager, and how a route leaves the email verification gate."
---
# Panels rules

- **Live panel pages.** Give every concrete panel page and relation manager, and every `#[AsDecorator]` of one, a bare `#[AsLiveComponent]`; UX finds a live parent by reflecting the runtime class for it, and the page passes refuse a class without it.
- **Name `route: SylamentPanelsBundle::LIVE_ROUTE` in the `#[AsLiveComponent]` of every other live component panels ships (`Sidebar`, `GlobalSearch`),** because the passes write it only for pages and relation managers, and a component left on UX's route answers outside the `access_control` rules of its page's path, the path guard and the email verification gate.
- **Post a live component that answers more than the page drawing it shows (every resource's records, the panel's own actions) under its panel's home path, by naming its class beside `GlobalSearch` and `SimpleUserMenu` in `LivePagePathListener`, `RestoreLiveComponentPanelListener`, `RequireVerifiedEmailListener` and `LivePagePathPreparer`,** because it otherwise posts under the path of the page that draws it, so a public page opens it to a user the panel's own rule refuses, and nothing fails.
- **Ask a page's `canAccess()` or a relation manager's `canViewForRecord()` from another class on an instance from `PageResolver` or `RelationManagerResolver`, never one built with `new`, a static call or UX's `@internal` `ComponentFactory`,** because only a container-built instance has its services set, and the locator hands a decorator for the class it decorates.
- **Exempt a new route from the email verification gate in `RequireVerifiedEmailListener`, never by leaving `_sylament_page` off it,** because the gate reads the page off that default, so a page mounted without it opens to every unverified user, its live requests included, and nothing says it was meant to.

Background: `docs/progress/panels/page.md`, `docs/progress/panels/relation-manager.md`, `docs/progress/panels/email-verification.md`, `docs/progress/panels/live-route.md`.
