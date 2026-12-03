---
paths:
  - "/composer.json"
  - "packages/*/composer.json"
  - "packages/*/assets/package.json"
  - "packages/*/.gitignore"
  - "/apps/website/{package.json,docker/Dockerfile}"
description: What manifests and ignore files declare, require versus suggest, and deliberate omissions.
---
# Manifest rules

- **A dependency inherited through a sibling counts as undeclared.** The one root `vendor/` autoloads the class whether or not the manifest names it, so only `composer test:dependencies` fails here, and only for what a PHP symbol shows.
- **"Uses" means** a PHP symbol `src/` imports, a Twig tag a shipped template cannot parse without (`{% props %}` needs `symfony/ux-twig-component`), a PHP extension a call needs (`ext-intl` for `NumberFormatter`), or a Composer package whose JavaScript a shipped dist file imports (`@symfony/ux-live-component` needs `symfony/ux-live-component`, which serves it to the importmap), declared in the package that makes the call, since inheriting it is the same split hazard.
- **Unconditional use is a `require`.** An import that some code path always reaches fatals without the package.
- **A guarded optional is a `suggest`.** It is code that is dead without the package (a `class_exists`/`interface_exists`/`instanceof` branch, or a service nothing instantiates without it), so the symbol is never resolved.
- **A guarded optional throws where the user opts in** (`php.md`, "An optional package fails loudly", holds the rule and its one exception), because degraded output reads as a working feature.
- **Pin every guard with a test.** A renamed or moved contract dead-ends the branch silently, and no composer-level check sees a `suggest`.
- **A return type forces a `require`.** No guard can stand in front of a method that builds and returns the class, which is why `actions` requires `forms` (`AttachAction::getRecordSelect(): Select`).
- **A cycle is allowed when each side's `src/` imports the other** (`actions`⇄`schemas`, `actions`⇄`forms`); pin a line no other test would miss with a manifest test, as `tests/Architecture/ManifestTest.php` does.
- **`panels` requires every Sylament package, `infolists` and `widgets` included, though its `src/` imports neither,** as `filament/filament` requires Filament's: support's `index.css`, the source entry a custom theme compiles, imports every package's aggregator and resolves only from an install that has them all.
- **A package that ships a catalogue requires `symfony/translation`, `symfony/translation-contracts`, `symfony/yaml` and `ext-intl`:** the translator loads a YAML catalogue only through `symfony/yaml`, a `+intl-icu` catalogue formats through `ext-intl`, and only a non-dev require makes FrameworkBundle enable the translator by default.
- **Never push a dependency into `support` that support's own code does not use**; every other package would inherit it.
- **Put a dev tool in the root `composer.json`,** never a package's, because the root `vendor/` never installs a package's `require-dev`, and in its `require` the tool would ship to every user of the split package.
- **Keep the website's `Sylament\Website\` in the root `autoload`, never `autoload-dev`:** the image installs with `--no-dev --classmap-authoritative`, so a class only `autoload-dev` maps is missing from the served kernel.
- **Pin every image in `apps/website/docker/Dockerfile` as `name:tag@sha256:<index digest>` on a `FROM` line,** because a tag can be re-pushed, and the digest keeps the image the one CI built.
- **Record a non-`symfony/*` grant in the third-party grants table of `docs/internals/dependencies.md`**, naming where it is declared (a package manifest's `require` or `suggest`, the root `require-dev`, `apps/website/package.json`, or an image pin in `apps/website/docker/Dockerfile`); that table is where the next change checks whether a vendor is already signed off.
- **Keep every ignore a package's own files need in its `.gitignore`** (`/assets/node_modules`), never only in the root one: the split publishes each package with its own `.gitignore`, and a standalone checkout of it never sees the root's.
- **Put a third-party library a dist file imports in `devDependencies` (its types, the CSS build), never in `dependencies`;** the application's importmap (`frontend.md`) supplies the copy the browser runs, never `node_modules`.
- **Put a JS peer in both `peerDependencies` and `devDependencies`.** The workspace sets `autoInstallPeers: false` and `strictPeerDependencies: true`, so a peer nobody installs fails the build.
- **Change `composer-dependency-analyser.php`'s tables with the omissions below and the guarded optionals,** because the dependency check reads them, and fails on an entry nothing matches.

## Deliberate omissions

Each but the test tooling and the maker imports is left undeclared because a package the importer already requires hard-requires it; declare it the moment that host could leave the importer's graph.

- **`twig/twig`** in six packages: `sylament/support` requires it.
- **`symfony/ux-icons`** in `panels` (`PanelIconFinder`): `sylament/support` requires it.
- **`symfony/type-info`** in `schemas` (`State\RecordTypeReader`): `symfony/property-info` requires it.
- **`doctrine/dbal`** in `actions`, `tables`: `sylament/schemas`, which both require, requires `^4.6`.
- **`doctrine/persistence`** in `actions`, `panels`, `schemas`, `tables`: `doctrine/orm` requires it.
- **`doctrine/collections`** in `actions`, `tables`: `doctrine/orm` requires it; declare it first if the ORM ever leaves `actions`, whose `RecordReplicator` instantiates `ArrayCollection` where `tables` only tests `instanceof`.
- **`symfony/polyfill-php86`** (the global `SortDirection` enum) in `schemas`, `tables`: `doctrine/orm` requires it.
- **`psr/container`** in `support`, `panels`: `symfony/service-contracts`, which `support` requires, requires it.
- **`symfony/config`** in `support`, `forms`, `panels`: `symfony/stimulus-bundle`, which `support` and `forms` require, requires it.
- **`symfony/twig-bridge`** (the `trans` filter) in six packages: `symfony/ux-icons`, which `support` requires, requires `symfony/twig-bundle`, which requires it.
- **`symfony/dependency-injection`, `symfony/http-kernel`, `symfony/framework-bundle`** everywhere: every package requires `support`, whose `symfony/stimulus-bundle` requires the first two and whose `symfony/ux-icons` requires framework-bundle.
- **`league/flysystem`** in `tables` (`ImageColumn`): `sylament/forms` requires it, and only the disk-path arm reaches it.
- **`psr/log`** in `tables` (`HasColumns`' logger): `symfony/http-kernel`, which support's `symfony/stimulus-bundle` requires, requires it.
- **`symfony/console`, `composer-runtime-api` and Composer's `ClassLoader`** in `support` (`Commands/`): the code is dead without the suggested `symfony/maker-bundle`, which itself requires `symfony/console` and `composer-runtime-api ^2.1`, the platform package for the Composer 2 `ClassLoader::getRegisteredLoaders()` the writer calls; each package's makers register behind the same `MakerBundle` guard. `panels` declares `symfony/console` because its `InstallCommand` runs without MakerBundle.
- **PHPUnit and Symfony's test tooling** in `src/Testing` (`PHPUnit\Framework\Assert`, `KernelBrowser` and the `browser-kit`, `dom-crawler` and `css-selector` it runs on): never declared, not even as a `suggest`, as Symfony's own `Test\` namespaces leave them undeclared, because only an application's test suite loads that code, and that suite installs them.

Background: `docs/internals/dependencies.md`, `docs/internals/monorepo.md`.
