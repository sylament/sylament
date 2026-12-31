---
description: The shared Stimulus controller behind an expandable limited list, the port of the inline Alpine scope Filament writes in the text column.
ports:
  - vendor/filament/tables/src/Columns/TextColumn.php
owns:
  - packages/support/assets/src/controllers/limited_list_controller.ts
---
# Limited list (support)

[`limited_list_controller.ts`](../../../packages/support/assets/src/controllers/limited_list_controller.ts) reveals and hides the values past a list's limit, under the identifier `sylament--support--limited-list`.
It lives in `support`, the base workspace, so that every package that renders a limited list reaches it, and each package keeps the two toggle texts in its own catalogue.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [The expand and collapse toggles → a Stimulus controller](../../../packages/support/assets/src/controllers/limited_list_controller.ts) | [`TextColumn.php`](../../../vendor/filament/tables/src/Columns/TextColumn.php), the `x-data` scope of `toEmbeddedHtml()` | done | — | [diverges](../tables/text-column.md#the-expand-toggles-render-only-where-there-is-something-to-expand) |
