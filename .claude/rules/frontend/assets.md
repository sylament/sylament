---
paths:
  - "packages/*/assets/**/*.{ts,mjs,json}"
  - "packages/*/assets/dist/**"
  - "/package.json"
  - "/pnpm-workspace.yaml"
  - "/tsconfig.base.json"
  - "/biome.json"
description: TypeScript, the asset workspaces, the JS build, and how controllers and libraries ship.
---
# Frontend rules

- **Declare every import in the importing workspace's own `package.json`;** `hoistPattern: []` blocks parent-walking, so "Module not found" means that manifest lacks it.
- **Ship JavaScript only as a Stimulus controller or as an export of support's `@sylament/support` module, never as an entry module;** a panel page imports the application's own `sylament` entry, so a module of ours has no page to load on.
- **Reach PHP only through AssetMapper,** which maps each bundle's `assets/dist` as `@sylament/<pkg>`; the two dependency graphs share nothing else.
- **Keep `tsconfig.base.json` the only compiler config** (strict, ES2022 plus `ES2023.Intl`'s types, ESM, bundler resolution); every workspace `tsconfig.json` just extends it.
- **Write relative imports with the compiled `.js` extension;** the per-file build ships specifiers verbatim, so an extensionless import type-checks and then 404s.
- **Never write `any` or a non-null `!`, and use `import type` and `const`;** Biome fails on all four.
- **Biome checks only `packages/*/assets/src/**/*.{ts,js}`,** so `scripts/*.mjs` keep their existing style by hand.
- **Ship every bare specifier verbatim** (`@hotwired/stimulus`, a `^3` peer whose range is in the workspace catalog, `@symfony/ux-live-component`, `@sylament/support` and every library); the build bundles nothing, and the consuming app's importmap resolves them.
- **Declare every third-party library a dist file imports under the package's `symfony.importmap` at a caret floor, the same floor in every package declaring it, never bundled and never as a `path:` entry;** one importmap entry is one module instance, and `importmap:audit` sees it (`ImportedLibrariesTest` pins each).
- **Import a shared utility from `@sylament/support`, and from `../utils/<file>.js` in support's own controllers;** a copy is a second module instance, and the workspace resolves the bare name to support's source through a `workspace:*` dev dependency and the `sylament-source` export condition.
- **Export a shared utility from support's `utils/index.ts`, marking an internal one `@internal` on its declaration and on its re-export;** one mark alone leaks the name into the declarations or leaves a dangling re-export there.
- **Type a library object in a public declaration by a Sylament-owned structural type, never by an `import type` from the library;** an AssetMapper application has no `node_modules` to resolve it.
- **Declare each promised browser event's detail type in support's `types/events.ts` and add the event to the event map of the target it is heard on (`BubblingEvents` for one that bubbles from an element),** because `addEventListener()` infers a listener's `CustomEvent` detail only from that map, and the file is re-exported as part of `@sylament/support`'s declarations.
- **Build every workspace's JavaScript with support's one `scripts/build-js.mjs`, run from the workspace's `assets/` directory (`node ../../support/assets/scripts/build-js.mjs`),** because it builds the workspace it runs in, and it emits declarations only for a workspace whose `package.json` declares `types`.
- **No English default in TS:** a controller reads every string from a Stimulus value the template fills from the catalogue, because no catalogue reaches the browser and a default would ship untranslated.
- **Replace a token with a function (`.replace(TOKEN, () => value)`), never a string,** because a `$&` in a tag, file name or label would otherwise expand into the match.
- **No ICU in the browser:** a controller takes a count text as a JSON map from `Intl.PluralRules` category to text holding a `__COUNT__` token, picks the category in the catalogue's locale and replaces the token with the number `Intl.NumberFormat(locale, {useGrouping: 'always'})` formats in the page's, reading both locales from values the server emits, never from `<html lang>`, because only the server formats ICU and it formats a fallback catalogue's text under that catalogue's locale (the protocol is in `docs/internals/i18n.md`).
- **Declare a new controller `fetch: eager`;** a lazy one registers only when its element appears, which an element-less one like `dispatch` never has.
- **Make a controller `lazy` only when the libraries it imports are heavy and its element rare,** as `file-upload` (FilePond) is; everything else loads up front.
- **Pass `history.state` to `history.replaceState()`, never `null`,** because Turbo Drive stamps its restoration state on the entry, and without it Back under Drive restores another page's body under the rewritten URL.
- **Reach Turbo only through `window.Turbo`, guarded for `undefined`, and its `turbo:*` events, never an `import` of `@hotwired/turbo`,** because `symfony/ux-turbo` is only a suggest of panels, so the import's importmap entry would not resolve in an application without it.
- **Repaint a controller's controls on `connect()` and every `render:finished`,** from `component.getData()` once it writes LiveProps through `component.set(…, false)`, or from the root's authoritative value for a server-canonical control; after a morph the store, not the server-rendered attribute, wins, and UX keeps every touched input as it was, so the repaint is the only correction.
- **Return from a `render:finished` handler when `this.element.isConnected` is false, before it reads a nested state path,** because UX fires the hook before Stimulus disconnects what the morph removed, and the value store throws on a path whose ancestors are gone, after which the host sends no request until a reload.
- **Re-apply what a controller outside a live root writes inside it through a `MutationObserver` on that element, writing an attribute only when its value differs,** because a refresh morphs the server's markup over those writes, UX's mutation tracker keeps only what changed after the root connected, and an unconditional write feeds the observer forever.
- **Rebuild `dist/` with `pnpm build` and commit it with the source;** CI's `assets` job rebuilds it and fails on any difference.
- **Never commit `dist/` written by `pnpm watch`;** watch emits inline sourcemaps and unminified CSS, which differ from the build.
- **Declare a dependency two workspaces share as `"catalog:"`, with its range once under `catalog:` in `pnpm-workspace.yaml`, never as `overrides`,** so a bump is one line, and an override would also rewrite the exact pins a package sets on its own dependencies.
- **Commit `pnpm-lock.yaml` with the manifest change;** CI installs with `--frozen-lockfile`.
- **Pin pnpm as one exact `packageManager` version in both `/package.json` and `apps/website/package.json`, bump both together and run `pnpm install` in each,** because pnpm switches to the pinned version on every machine, CI's `pnpm/action-setup` installs the root's, and each lockfile records the pinned pnpm, so a bump without the install fails CI's `--frozen-lockfile`.
- **Without a TTY, rebuild with `pnpm build` instead of watching;** Tailwind's `--watch` exits (code 0, after one build) when stdin closes, so the CSS half of `pnpm watch` stops watching at once, inside the workspace too.

Background: `docs/internals/assets.md`, `docs/progress/support/javascript-module.md`, `docs/progress/forms/forms-bundle.md`, `docs/progress/tables/has-columns.md`, `docs/progress/panels/spa-mode.md`.
