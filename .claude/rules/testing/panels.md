---
paths:
  - "/tests/Packages/Panels/**"
  - "/tests/Fixtures/src/Panels/**"
description: How a panels test makes its panel current when it mounts a page, a live component or the shell, or serves a panel on domains.
---
# Panel test rules

- **Mount a page of a non-default panel with its `panelId` in `createLiveComponent()`'s data** (`['panelId' => 'nested']`), and any page whose case depends on its panel booting (a plugin's `boot()`, a `bootUsing()` callback, or a plugin's `get()` from a render or an action) on the default panel too: the tester mounts outside any request, so the page names no panel of its own, answers `getPanel()` for the default one, and on its live requests boots no panel and makes none current, which `get()` reads; a page whose `content()` reads the current panel needs a request carrying `_sylament_panel` pushed onto `request_stack` before `createLiveComponent()` too, since every page builds `content` when the tester mounts it.
- **Mount an application's own live component whose case depends on its panel (a panel's render hook in its table, a filter form built per panel) inside a request its panel serves, `_sylament_panel` pushed onto `request_stack` before `createLiveComponent()` and kept there through its first `render()`, popped after it when the case pins its live requests:** it has no `panelId` prop, so `RestoreLiveComponentPanelListener` stamps the panel current at its mount into its signed props and its live requests restore and boot that panel, while a mount outside such a request stamps none and a request left on the stack stays the main request under `disableReboot()`, hiding the restore.
- **Give the client of a test of a panel on domains one of them** (`$client->setServerParameter('HTTP_HOST', …)`, the client passed as `client:` to `visit()` and `createLiveComponent()`), because the client's default host is `localhost` and the panel's routes and live requests answer only on its domains; the testing API's in-process calls build its URLs on its first domain.
- **Render the live sidebar or topbar (`SylamentPanels:LiveSidebar`, `LiveTopbar`) inside a request its panel serves, pushed onto `request_stack` before `createLiveComponent()`** (the page route's attributes from `router->matchRequest()` when the case reads the active page, else `_sylament_panel` alone): the shell draws the panel and page of the request it renders in, ignoring any `panelId` or `pageUri` in its mount data, and throws outside such a request.

Background: `docs/internals/testing.md`.
