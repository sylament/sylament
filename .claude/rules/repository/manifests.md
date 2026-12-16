---
paths:
  - "/composer.json"
  - "packages/*/composer.json"
  - "packages/*/assets/package.json"
  - "packages/*/.gitignore"
  - "/apps/website/{package.json,docker/Dockerfile}"
description: What manifests and ignore files declare, and when a dependency is a require or a suggest.
---
# Manifest rules

- **A dependency inherited through a sibling counts as undeclared.** The one root `vendor/` autoloads the class whether or not the manifest names it, so only `composer test:dependencies` fails here, and only for what a PHP symbol shows.
- **"Uses" means** a PHP symbol `src/` imports, a Twig tag a shipped template cannot parse without (`{% props %}` needs `symfony/ux-twig-component`), a service tag another bundle collects (`twig.extension` needs `symfony/twig-bundle`, `controller.service_arguments` needs `symfony/framework-bundle`), a PHP extension a call needs (`ext-intl` for `NumberFormatter`), or a Composer package whose JavaScript a shipped dist file imports (`@symfony/ux-live-component` needs `symfony/ux-live-component`, which serves it to the importmap), declared in the package that makes the call, since inheriting it is the same split hazard.
- **Unconditional use is a `require`.** An import that some code path always reaches fatals without the package.
- **A guarded optional is a `suggest`.** It is code that is dead without the package (a `class_exists`/`interface_exists`/`instanceof` branch, or a service nothing instantiates without it), so the symbol is never resolved.
- **A guarded optional throws where the user opts in** (`shipped/php.md`, "An optional package fails loudly", holds the rule and its one exception), because degraded output reads as a working feature.
- **Suggest the test tooling `src/Testing` imports** (`phpunit/phpunit`; `symfony/framework-bundle` and the `symfony/browser-kit` its `KernelBrowser` runs on; `symfony/dom-crawler` and the `symfony/css-selector` its `filter()` needs), **never require it,** because only an application's test suite loads that code, and a `require` would push it into every production install.
- **Require `symfony/console` in `support`,** because `sylament:check` and `sylament:install` run without MakerBundle, though the makers beside them run only with the suggested `symfony/maker-bundle`; `panels` requires it too, because its `PanelInstaller`, which `sylament:install --panels` runs, writes through the console's style.
- **Pin every guard with a test.** A renamed or moved contract dead-ends the branch silently, and no composer-level check sees a `suggest`.
- **A return type forces a `require`.** No guard can stand in front of a method that builds and returns the class, which is why `actions` requires `forms` (`AttachAction::getRecordSelect(): Select`).
- **A cycle is allowed when each side's `src/` imports the other** (`actions`⇄`schemas`, `actions`⇄`forms`); pin a line no other test would miss with a manifest test, as `tests/Architecture/ManifestTest.php` does.
- **`panels` requires every Sylament package, `infolists` and `widgets` included, though its `src/` imports neither,** as `filament/filament` requires Filament's: support's `index.css`, the source entry a custom theme compiles, imports every package's aggregator and resolves only from an install that has them all.
- **A package that ships a catalogue requires `symfony/translation`, `symfony/translation-contracts`, `symfony/yaml` and `ext-intl`:** the translator loads a YAML catalogue only through `symfony/yaml`, a `+intl-icu` catalogue formats through `ext-intl`, and FrameworkBundle registers `TranslationBundle`, and with it the translator, only when `symfony/translation` is installed.
- **Never push a dependency into `support` that support's own code does not use**; every other package would inherit it.
- **Put a dev tool in the root `composer.json`,** never a package's, because the root `vendor/` never installs a package's `require-dev`, and in its `require` the tool would ship to every user of the split package.
- **Map no package's namespace in the root `autoload`:** its classes load through `vendor/sylament/<pkg>`, as in an application, which is how `composer test:dependencies` tells one package's classes from another's.
- **Keep the website's `Sylament\Website\` in the root `autoload`, never `autoload-dev`:** the image installs with `--no-dev --classmap-authoritative`, so a class only `autoload-dev` maps is missing from the served kernel.
- **Put what the served docs kernel runs on in the root `require`, never `require-dev`** (`docs/internals/dependencies.md` lists it), because the image installs with `--no-dev`, so a package only `require-dev` holds is missing from the served kernel while every gate on a development checkout passes.
- **Pin every image in `apps/website/docker/Dockerfile` as `name:tag@sha256:<index digest>` on a `FROM` line,** because a tag can be re-pushed, and the digest keeps the image the one CI built.
- **Record a non-`symfony/*` grant in the third-party grants table of `docs/internals/dependencies.md`**, naming where it is declared (a package manifest's `require` or `suggest`, the root `require` or `require-dev`, `apps/website/package.json`, or an image pin in `apps/website/docker/Dockerfile`); that table is where the next change checks whether a vendor is already signed off.
- **Keep every ignore a package's own files need in its `.gitignore`** (`/assets/node_modules`), never only in the root one: the split publishes each package with its own `.gitignore`, and a standalone checkout of it never sees the root's.
- **Put a third-party library a dist file imports in `devDependencies` (its types, the CSS build), never in `dependencies`;** the application's importmap (`frontend/assets.md`) supplies the copy the browser runs, never `node_modules`.
- **Put a JS peer in both `peerDependencies` and `devDependencies`.** The workspace sets `autoInstallPeers: false` and `strictPeerDependencies: true`, so a peer nobody installs fails the build.

Background: `docs/internals/dependencies.md`, `docs/internals/monorepo.md`.
