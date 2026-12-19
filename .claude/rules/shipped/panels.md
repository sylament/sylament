---
paths:
  - "packages/panels/src/**/*.php"
description: "How a shipped panel page or relation manager declares itself a live component, and how another class asks its gate."
---
# Panels rules

- **Live panel pages.** Give every concrete panel page and relation manager, and every `#[AsDecorator]` of one, a bare `#[AsLiveComponent]`; UX finds a live parent by reflecting the runtime class for it, and the page passes refuse a class without it.
- **Ask a page's `canAccess()` or a relation manager's `canViewForRecord()` from another class on an instance from `PageResolver` or `RelationManagerResolver`, never one built with `new`, a static call or UX's `@internal` `ComponentFactory`,** because only a container-built instance has its services set, and the locator hands a decorator for the class it decorates.

Background: `docs/progress/panels/page.md`, `docs/progress/panels/relation-manager.md`.
