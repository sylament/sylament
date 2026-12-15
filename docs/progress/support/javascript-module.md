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
| [The `@sylament/support` importmap entry over `dist/utils/index.js`](../../../packages/support/assets/src/utils/index.ts) | — (no Filament source) | done | — | [semantics](#the-sylamentsupport-entry-is-a-path-declaration-flex-writes-and-never-rewrites) · [semantics](#every-package-imports-the-shared-module-bare-so-the-browser-holds-one-instance) |
| [`resolveLiveHost()`](../../../packages/support/assets/src/utils/live_host.ts) | — (no Filament source) | done | — | [semantics](#resolvelivehost-throws-at-once-without-a-live-root-and-waits-at-most-2000-ms-for-its-connect) |
| [`callSchemaComponentMethod()` and `uploadSchemaComponentFile()`](../../../packages/support/assets/src/utils/schema_component_method.ts) | — (no Filament source) | done | — | [diverges](#the-schema-component-method-helpers-live-in-supports-shared-module) |
| [The internal exports: `NoLiveHostError`](../../../packages/support/assets/src/utils/no_live_host_error.ts), [`uncloak()`](../../../packages/support/assets/src/utils/cloak.ts), [`ReorderAnnouncer`, `readMoveControl()` and `orderBeforeDrag()`](../../../packages/support/assets/src/utils/reorder_announcer.ts) | Alpine's `x-cloak` | done | — | [diverges](support-bundle.md#the-base-layer-is-scoped-to-sy-and-adds-the-cloak-and-colour-scheme-rules) · [semantics](#the-internal-exports-stay-importable-and-leave-the-declarations) |
| [The declarations, `dist/utils/index.d.ts` and `dist/types/events.d.ts`, emitted by `build-js.mjs`](../../../packages/support/assets/scripts/build-js.mjs) | — (no Filament source) | done | — | [semantics](#the-declarations-type-every-library-object-by-a-sylament-owned-type-and-import-only-ux-lives-component) |
| [The event types on `WindowEventMap`, `DocumentEventMap` and `ElementEventMap`](../../../packages/support/assets/src/types/events.ts) | — (no Filament source) | done | — | [semantics](#the-event-types-augment-the-three-dom-event-maps) |
| [The application's typing recipe](../../../packages/support/assets/src/types/events.ts) | — (no Filament source) | done | — | [semantics](#an-application-types-the-module-through-paths-entries-into-vendor) |
| [The lifecycle-event recipe: a document listener in the application's entry](../../../packages/support/assets/src/types/events.ts) | — (Symfony UX Chart.js's `chartjs:pre-connect` and `chartjs:connect`) | done | — | [semantics](#application-code-extends-a-wrapped-library-through-a-document-listener-in-its-entry) |

## Exports

The public exports are the names `dist/utils/index.d.ts` lists; everything else `index.ts` exports is `@internal` and absent from the declarations.
Their tier is row J13 of [stability.md](../../internals/stability.md#javascript-and-the-live-protocol).

| Export | Kind | Shape |
| --- | --- | --- |
| `resolveLiveHost` | function | `(element: Element) => Promise<Component>`; the live component that owns the element, `Component` being UX Live's |
| `callSchemaComponentMethod` | function | `(component: Component, componentKey: string, method: string, args?: Record<string, unknown>) => Promise<unknown>` |
| `uploadSchemaComponentFile` | function | `(component: Component, componentKey: string, fileKey: string, file: File) => Promise<unknown>` |
| the detail types | types | `ThemeMode`, `ThemeChangedDetail`, `ModalDetail`, `SortableInitDetail`, `SortablePreConnectDetail`, `SortableConnectDetail`, `SortableEndDetail`, `FileUploadInitDetail`, `FileUploadPreConnectDetail`, `FileUploadConnectDetail` |
| the library types | types | `SortableLibrary`, `SortableInstance`, `FilePondLibrary`, `FilePondInstance`: Sylament-owned structural types holding only the members an extender needs |

The entry reaches an application's importmap by these routes, and a page that imports `@sylament/support` without it fails to resolve the specifier:

| Route | When | What it writes |
| --- | --- | --- |
| Flex | `composer require` and `composer update` of `sylament/support` | the entry `'@sylament/support' => ['path' => './vendor/sylament/support/assets/dist/utils/index.js']` (a symlinked path-repository install writes the logical path `@sylament/support/utils/index.js`), once, never rewritten |
| `sylament:install` | an application without Flex, or on Flex 2.11 once its bundles are listed in `config/bundles.php` ([bundles.md](../../internals/bundles.md#why-does-an-application-register-the-bundles-by-hand)) | every declared entry the importmap lacks, as Flex would |
| by hand | neither of the above | the same `path` entry in `importmap.php` |

## Semantics

### The `@sylament/support` entry is a path declaration Flex writes and never rewrites

Support's `package.json` declares `"@sylament/support": "path:%PACKAGE%/dist/utils/index.js"` under `symfony.importmap`, so Flex writes the application's entry on `composer require`, as UX does for `@symfony/ux-live-component`.
Flex never rewrites an existing path entry, and once its file is gone every dev page answers 500 with no warning from Flex, so the entry name is a promise and the file behind it is `dist/utils/index.js` for good.
A package that depends on support imports the bare specifier; no dist file imports another package's dist by path.

### Every package imports the shared module bare, so the browser holds one instance

A copy of a utility, or a second URL for it, is a second module instance, and every registry the module keeps splits without an error.
Support's own controllers import `../utils/<file>.js`, the URL `index.js` re-exports from, and every other package and every plugin imports `@sylament/support`, which the importmap resolves to `index.js`: one record.
The reasoning and the monorepo's resolution of the bare name are in [assets.md](../../internals/assets.md#why-is-every-shared-utility-one-module-in-support).

### `resolveLiveHost()` throws at once without a live root and waits at most 2000 ms for its connect

[`resolveLiveHost()`](../../../packages/support/assets/src/utils/live_host.ts) is one policy for every caller, in actions, forms, panels, schemas and tables.
It throws a `NoLiveHostError` (internal, with the message `No live component host above <element>.`) at once when neither the element nor an ancestor is a `[data-controller~="live"]` root.
The class exists so a caller tells that case from a root that never connects, whose timeout stays a plain `Error`.
Otherwise it returns `getComponent(root)`, and when that rejects, because UX Live's registry polls for about 55 ms and the live controller may connect after the caller, it waits for that root's own `live:connect` at most 2000 ms, then rejects naming the root that never connected.
The bound is the reason it is one function: an unbounded wait leaves a listener and a pending promise behind for every call on a root whose live controller never connects, which `dispatch`'s page-wide click listener would repeat per click.
`live:connect` is matched by `event.target`, because a nested host's event bubbles through the same element.
A caller that needs a host lets the rejection surface (`dispatch`), one that tolerates its absence catches it (`tags-input`'s `connect()`), and one that stays inert without a host catches `NoLiveHostError` alone (`select` and `file-upload`: [select](../forms/select.md#without-a-live-host-the-controller-stays-inert), [file-upload](../forms/file-upload.md#without-a-live-host-the-controller-stays-inert); `repeater` and `key-value`, whose `connect()` and `reorder()` then do nothing, and the panels' `global-search`, which then subscribes to nothing).
Every one of them still lets another rejection, such as a root that never connects, surface; a rejection after the controller disconnected is dropped.

### The internal exports stay importable and leave the declarations

`uncloak()`, `NoLiveHostError`, `ReorderAnnouncer`, `readMoveControl()`, `orderBeforeDrag()` and their types are exported from `index.ts` so Sylament's controllers in other packages import them from `@sylament/support`, and they carry `/** @internal */` on both the declaration and the re-export.
One mark alone is not enough: `stripInternal` on the declaration alone leaves a dangling re-export in `index.d.ts`, and on the re-export alone leaves the name in the per-file declarations.
They stay importable at runtime, since the module is one file set, and a consumer that imports one fails its type check, which is the point.
Moving one into the public list is a minor; nothing in an application should reach for them.

### The declarations type every library object by a Sylament-owned type, and import only UX Live's `Component`

`build-js.mjs` emits `dist/utils/*.d.ts` and `dist/types/events.d.ts` for the one entry `package.json`'s `types` names ([how](../../internals/assets.md#how-is-a-workspaces-javascript-built)).
`events.ts` imports no library: an AssetMapper application has no `node_modules`, so a declaration importing `sortablejs` or `filepond` types fails under `skipLibCheck: false` and silently types `any` under `true`.
The library objects are the structural `SortableLibrary`, `SortableInstance`, `FilePondLibrary` and `FilePondInstance`, which hold the members an extender needs (`create()`, `mount()` or `registerPlugin()`, the instance's element and options) and accept the real objects; options are `Record<string, unknown>`.
`live_host.d.ts` and `schema_component_method.d.ts`, which `index.d.ts` re-exports, import `Component` from `@symfony/ux-live-component`, whose own declaration imports `@hotwired/stimulus`, so a consumer that imports the module installs Stimulus's types, while the import-free `events.d.ts` included alone needs nothing.

### The event types augment the three DOM event maps

`WindowEventMap`, `DocumentEventMap` and `ElementEventMap` are the maps that type `addEventListener()` on `window`, `document` and a plain `Element`: `GlobalEventHandlersEventMap` misses a plain `Element`, and `DocumentEventMap` alone misses `window` and elements.
The bubbling events (the lifecycle events and `sy:modal-dismissed`) go on all three, because a document listener, the documented route, hears them from any element; the window events an application dispatches (`sy:theme-changed`, `sy:open-modal`, `sy:close-modal`, the four section events, and panels' `sy:refresh-sidebar` and `sy:refresh-topbar`) go on `WindowEventMap` alone; `sy:sortable-end`, which does not bubble, goes on `ElementEventMap`.
`index.ts` re-exports the detail types, so `import type { SortableConnectDetail } from '@sylament/support'` works.

### An application types the module through `paths` entries into `vendor/`

An application's `tsconfig.json` points the specifier at the shipped declaration, Filament's route of an alias into `vendor/`:

```json
{
  "compilerOptions": {
    "paths": {
      "@sylament/support": ["./vendor/sylament/support/assets/dist/utils/index.d.ts"],
      "@symfony/ux-live-component": ["./vendor/symfony/ux-live-component/assets/dist/live_controller.d.ts"]
    }
  },
  "include": ["assets", "vendor/sylament/support/assets/dist/types/events.d.ts"]
}
```

`@hotwired/stimulus` is a dev dependency, because UX Live's declarations import its types.
An application that only listens to the events includes `events.d.ts` and needs neither alias.
Controller classes are Internal and ship no declarations.

### Application code extends a wrapped library through a document listener in its entry

The [`sortable`](sortable.md#contract) and [`file-upload`](../forms/file-upload.md#contract) controllers wrap a library an application may configure, and each dispatches three bubbling events from its own element, the shape of Chart.js's `chartjs:pre-connect` and `chartjs:connect`.
`sy:<key>-init` carries the library (`{ Sortable }`, `{ FilePond }`) once per page, before its first instance; `sy:<key>-pre-connect` carries `{ options }`, the object the controller passes to the library's `create()` right after, so a listener mutates it in place; `sy:<key>-connect` carries `{ instance }`, the object just built.
The documented route is a document listener registered in the application's entry, before or right after `import './stimulus_bootstrap.js'`: `assets/sylament.js` for panel pages and the entry an application page loads (`assets/app.js` by default) for its own pages, so a module both entries import covers both.
A listener selects one field through `event.target`, for example a FileUpload given `extraAttributes(['data-my-upload' => true])`, whose wrapper is an ancestor of the controller's element:

```js
import MyPlugin from './my_filepond_plugin.js';

document.addEventListener('sy:file-upload-init', (event) => {
    event.detail.FilePond.registerPlugin(MyPlugin);
});

document.addEventListener('sy:file-upload-pre-connect', (event) => {
    if (event.target.closest('[data-my-upload]') !== null) {
        event.detail.options.labelIdle = 'Drop the contract here';
    }
});
```

A listener adds or changes options and never replaces one the controller relies on, which each Contract lists, as Chart.js leaves its config to the extender in `pre-connect`.
An extending controller on the same element is not the route: it hears the events only when it connects before the core, and a lazy `file-upload` makes that order a race.
In a probe of 242 load orders the document listener caught every event, while an element-scoped listener missed in the eager-core and lazy-extension, core-first synchronous and lazy-on-both cases.
`sy:sortable-end` does not bubble and is no lifecycle event; `select` and `dropdown` dispatch none, and FilePond's own `FilePond:loaded` is not promised.

## Divergences

### The schema-component-method helpers live in support's shared module

[`utils/schema_component_method.ts`](../../../packages/support/assets/src/utils/schema_component_method.ts) is the browser half of the [schemas host seam](../schemas/has-schemas.md): `callSchemaComponentMethod()` calls an `#[Exposed]` method through the host's live action and resolves with the result the host hands back in the `sy:schema-component-method-result` browser event ([the server half](../schemas/interacts-with-schemas.md#callschemacomponentmethod-answers-through-a-browser-event-with-no-partial-render)), and `uploadSchemaComponentFile()` carries a file through the same queue.
Wizard's `nextStep`, Tabs' `getLazyLoadedTabBadges`, forms' `select` and `file-upload` controllers and an application's own controllers call it, so it ships from support, which every package can reach, rather than from schemas.
Filament calls `$wire.callSchemaComponentMethod()`, so there is no module to port.
The queue lives in the module, one per live component, and an import of the module from two URLs would hold two queues and leave a result unmatched; [one instance](#every-package-imports-the-shared-module-bare-so-the-browser-holds-one-instance) is what keeps it correct.
