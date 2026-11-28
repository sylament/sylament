---
description: The shared JavaScript module behind the `@sylament/support` importmap entry, its public and internal exports, and the declarations that type them and the browser events Sylament promises.
ports: []
owns:
  - packages/support/assets/src/types/
  - packages/support/assets/src/utils/
---
# JavaScript module (support)

[`utils/index.ts`](../../../packages/support/assets/src/utils/index.ts) has **no Filament source**: it is the one module every Sylament controller and every plugin imports a shared utility from, as the bare specifier `@sylament/support`, which support's `package.json` declares under `symfony.importmap` as `path:%PACKAGE%/dist/utils/index.js`.
Support's own controllers import its files relatively, so the browser holds one module record either way.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [The `@sylament/support` importmap entry over `dist/utils/index.js`](../../../packages/support/assets/src/utils/index.ts) | — (no Filament source) | done | — | — |
| [`resolveLiveHost()`](../../../packages/support/assets/src/utils/live_host.ts) | — (no Filament source) | done | — | — |
| [`callSchemaComponentMethod()` and `uploadSchemaComponentFile()`](../../../packages/support/assets/src/utils/schema_component_method.ts) | — (no Filament source) | done | — | [diverges](../schemas/schemas-bundle.md#the-schema-component-method-helper-and-two-utilities-live-in-schemas-assets) |
| [The internal exports: `uncloak()`](../../../packages/support/assets/src/utils/cloak.ts), [`ReorderAnnouncer`, `readMoveControl()` and `orderBeforeDrag()`](../../../packages/support/assets/src/utils/reorder_announcer.ts) | Alpine's `x-cloak` | done | — | [diverges](support-bundle.md#the-base-layer-is-scoped-to-sy-and-adds-the-cloak-and-colour-scheme-rules) · [diverges](../forms/forms-bundle.md#the-per-file-controllers-carry-copies-of-cloakts-live_hostts-and-reorder_announcerts) |
| [The declarations, `dist/utils/index.d.ts` and `dist/types/events.d.ts`, emitted by `build-js.mjs`](../../../packages/support/assets/scripts/build-js.mjs) | — (no Filament source) | done | — | — |
| [The event types on `WindowEventMap`, `DocumentEventMap` and `ElementEventMap`](../../../packages/support/assets/src/types/events.ts) | — (no Filament source) | in progress | — | — |
