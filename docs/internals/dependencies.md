# Package dependencies

The reasoning behind `.claude/rules/manifests.md`: what each package's `composer.json` must declare, when a dependency is a `require`, a `suggest` or a root `require-dev`, and why some imports are deliberately left undeclared. How the manifests are wired into one Composer project is in `docs/internals/monorepo.md`.

## Why a package declares what a sibling already pulls in

The monorepo resolves every package out of one root `vendor/`, so a class autoloads whether or not the importing package's manifest names its vendor, and only [the dependency check](#the-dependency-check) fails when a line is missing. Otherwise the failure appears only after the `split-monorepo` job in `.github/workflows/ci.yml` publishes the package alone and someone installs it. For example, every package requires `sylament/support`, but each still declares its own `symfony/ux-twig-component` or `symfony/ux-live-component`.

Four things count as using a package:
- a PHP symbol imported by `src/`, such as `actions`' `Twig\Components\Modals` type-hinting `AsTwigComponent` and `ComponentStack`;
- a Twig tag or extension that a shipped template cannot parse without, such as `{% props %}` from `symfony/ux-twig-component`, which templates in `actions`, `forms`, `panels`, `support` and `tables` use;
- a PHP extension a call needs. `tables` declares `ext-intl` for `NumberFormatter` too, because `TextColumn::money()`/`numeric()` and the summarizers format through it. Filament declares `ext-intl` on `filament/support` instead of `filament/tables`, which is the inherit-through-a-sibling shape the split would publish broken, so here it sits where the call is;
- a shipped catalogue, which no PHP file imports for: the translator loads `translations/*.yaml` only through `symfony/yaml` and formats a `+intl-icu` message only through `ext-intl`, and FrameworkBundle enables the translator by default only when `symfony/translation` is a non-dev require, so every package that ships a catalogue requires `symfony/translation`, `symfony/translation-contracts`, `symfony/yaml` and `ext-intl`.

## Require, suggest or root require-dev

An import that some code path always reaches is a `require`. `tables` requires `symfony/html-sanitizer` and `symfony/validator` because `#[Required]` setters import them unconditionally (`Columns\Concerns\CanFormatState::setHtmlSanitizer()`, `Columns\Concerns\CanBeValidated::setValidator()`).

A guarded optional is code that is dead without the package, so the missing symbol is never resolved: a branch gated on `class_exists`, `interface_exists` or `instanceof` (PHP does not autoload for `instanceof` or for a property's declared type), or a service definition that nothing instantiates unless the package is present. It takes a `suggest` instead of a `require`.

A dev tool, or the wiring a consuming application installs for itself, is a root `require-dev`.

`league/flysystem` shows all three:
- `forms` requires `league/flysystem: ^3`, because its upload code writes through `FilesystemOperator` on every save.
- `support` only suggests `league/flysystem` and `league/flysystem-bundle`. Its `Filesystem\FilesystemRegistry` imports the operator, but support never constructs that service; without flysystem the definition is never instantiated.
- `league/flysystem-bundle: ^3.7` is a root `require-dev`. The bundle turns configuration into tagged storages, and that wiring belongs to the consuming application. The root suite's kernel registers the bundle over two local storages so the tag the registry collects is tested.

## The guarded optionals and their pins

A `suggest` is invisible to Composer's own checks, and a renamed contract turns a guard into a branch that is silently never taken. Each guard therefore needs a test that fails when the link breaks.

| Package | Optional | Guard | Failure when used without it | Pin |
|---|---|---|---|---|
| `actions` | `sylament/tables` | `instanceof InteractsWithTable` in `Concerns\HasActions` | `LogicException` when a table context reaches a host that is not a table | `tests/Packages/Actions/Concerns/HasActionsTest.php`: on a table host a row or bulk action mounts through the table and binds the row's record, and a table context on a host that is not a table falls through to the host's own resolver |
| `actions` | `sylament/tables` | `instanceof InteractsWithTable` in `Testing\TestsActions` | `LogicException` naming the host and the contract when a test names a table record on a host that is not a table | `tests/Packages/Actions/Testing/TestsActionsTest.php` |
| `actions` | `sylament/notifications` | `class_exists(Notification::class)` in `Concerns\CanNotify` | none: the notification is skipped silently | `tests/Packages/Actions/Concerns/CanNotifyTest.php`, one case per arm, on the root suite's kernel, which registers both bundles |
| `actions` | `sylament/notifications` | `class_exists(TestsNotifications::class)` in `Testing\Testable`, beside a `class_exists(NotificationRecorder::class)` that skips collecting after each request | `LogicException` naming the package when `assertNotified()` or `assertNotNotified()` runs without it, thrown before either names `TestsNotifications` | the condition, by use: no kernel here lacks the package, and a renamed recorder or matcher dead-ends every `assertNotified()`, which fails `tests/Packages/Actions/DeleteActionTest.php`; the throw itself needs an install without the package, so no test reaches it |
| `support` | `league/flysystem`, `league/flysystem-bundle` | structural: `FilesystemRegistry` is never built without them | — | `tests/Packages/Support/Filesystem/FilesystemRegistryTest.php` ("collects the flysystem storages by name") |
| `tables` | `league/commonmark` | `class_exists(GithubFlavoredMarkdownConverter::class)` in the column and the summarizer `CanFormatState` | `LogicException` naming the package | the condition, by use: a renamed converter class dead-ends every `markdown()` cell and figure, which fails `tests/Packages/Tables/Columns/Concerns/CanFormatStateTest.php` ("converts a markdown() state before sanitizing it, with the options and extensions it is given") and the summarizer's `tests/Packages/Tables/Columns/Summarizers/Concerns/CanFormatStateTest.php`; the throw needs an install without `league/commonmark`, so no test reaches it, and `tests/Architecture/ManifestTest.php` keeps the package a `suggest` |
| `forms` | `symfony/security-core`, `symfony/security-bundle` | `class_exists(UserPassword::class)` in `TextInput::currentPassword()` | `LogicException` naming both packages | the condition, by use: `tests/Packages/Forms/Components/TextInputTest.php` ("checks the signed-in user's password only when asked") finds the `UserPassword` constraint behind the flag, so a renamed constraint class fails it; the throw needs an install without `symfony/security-core`, so no test reaches it |
| `support`, `panels`, `forms`, `tables`, `schemas` | `symfony/maker-bundle` | `SylamentBundle::hasKernelBundle($container, MakerBundle::class)` in each bundle's `loadExtension()`, behind which it registers that package's makers (`@internal` classes extending `AbstractMaker`, under dotted ids with the `maker.command` tag); support's own `Commands/` hold only the shared writer and the view-component base, which no service names without a maker | none: no `make:sylament-*` command exists, and Symfony prints its hint that the MakerBundle provides `make:` commands | each bundle's test with and without `MakerBundle` in `kernel.bundles` (support's `SylamentBundleTest` for `hasKernelBundle()` itself, panels' `SylamentPanelsBundleTest`, and forms', tables' and schemas' bundle tests), and `tests/Architecture/ManifestTest.php`, which keeps the package a `suggest` of all five; the root `require-dev` installs it so the suite's kernel runs it |
| `panels` | `symfony/ux-turbo` | `Panel::hasSpaMode()` throws when its condition is true and `TurboBundle` does not exist | `LogicException` naming `symfony/ux-turbo` | `tests/Architecture/ManifestTest.php`, which keeps the package a `suggest`, and the guard case of `hasSpaMode()` in `tests/Packages/Panels/Panel/Concerns/HasSpaModeTest.php`, which overrides the protected `@internal` `getTurboBundleClass()` seam to name a class that does not exist; the root `require-dev` installs it so the suite's kernel builds the guarded path |

The rule is to throw where the user opts in. `CanNotify` is the one guard that degrades silently. Filament has no counterpart guard, because `filament/actions` requires `filament/notifications`. `actions` cannot require `sylament/notifications` back, because `notifications` requires `actions`, so the toast arm is a `suggest` behind the guard and its pin needs a kernel that registers both bundles.

## Why a return type forces a require

A guard can only stand in front of a branch. `AttachAction::getRecordSelect()` and `AssociateAction::getRecordSelect()` build and return a forms `Select` unconditionally, so `actions` requires `sylament/forms`. Since `forms` requires `actions` back, that is a second cycle beside `actions`⇄`schemas`; in both, each side's `src/` imports the other (for example `schemas`' `Schema` imports `Action`, and `actions`' `CreateAction` imports `Schema`).

Filament's manifests have `actions`⇄`forms` directly and `schemas` → `actions`, but `filament/actions` reaches `filament/schemas` only through `filament/forms`. Here `actions` requires `schemas` directly, because its `src/` imports it.

`tests/Architecture/ManifestTest.php` reads actions' `composer.json`, because removing the `sylament/forms` line would fail nothing else in the monorepo.

## Why support stays lean

Every package requires `support`, so anything support declares, every package inherits. Support therefore declares only what its own code uses. Its PHP does not reference `Symfony\UX\LiveComponent`, but its JavaScript does: the shared `@sylament/support` module's `resolveLiveHost()` imports `@symfony/ux-live-component`, so support's manifests declare it (`symfony/ux-live-component` in `composer.json`, the JavaScript half as a peer and dev dependency), and the rule holds. It does require `symfony/string`, for `get_record_label()` (`u()->kebab()`) and `plural()` (`EnglishInflector`) in `helpers.php`.

## The transitive guarantees behind the omissions

An omission is safe only while a package the importer requires hard-requires the omitted one, over a range on which every imported name exists. These are the guarantees, read from the installed manifests; `.claude/rules/manifests.md`'s list of deliberate omissions restates each one on purpose, because the rule has to be actionable at the manifest without this table, so a guarantee that changes is edited in both:

| Omitted | Imported by | Guaranteed by |
|---|---|---|
| `twig/twig` | `actions`, `forms`, `notifications`, `panels`, `schemas`, `tables` | `sylament/support` requires `twig/twig: ^3.27` |
| `symfony/ux-icons` | `panels` (`Icons\PanelIconFinder`, `IconFinderInterface`) | `sylament/support` requires `^3.5` |
| `symfony/type-info` | `schemas` (`State\RecordTypeReader`, five symbols) | `symfony/property-info` requires `^7.4.7\|^8.0.7` |
| `doctrine/dbal` | `actions`, `tables`, the root suite's `tests/Infrastructure/` | `sylament/schemas`, which each requires, requires `^4.6` |
| `doctrine/persistence` | `actions` (`ManagerRegistry`, `ObjectManager`), `panels` (`ManagerRegistry`), `schemas` (`ManagerRegistry`, `ObjectManager`), `tables` (`ManagerRegistry`) | `doctrine/orm` requires `^3.3.1 \|\| ^4` |
| `doctrine/collections` | `actions` (`new ArrayCollection()`), `tables` (`instanceof Collection`) | `doctrine/orm` requires `^2.2 \|\| ^3.1` |
| `symfony/polyfill-php86` | `schemas`, `tables` (the global `SortDirection` enum) | `doctrine/orm` requires `^1.37` |
| `psr/container` | `support`, `panels` | `symfony/service-contracts`, which support requires, requires `^1.1\|^2.0` |
| `symfony/config` | `support`, `forms` (`DefinitionConfigurator`), `panels` (`FileResource`) | `symfony/stimulus-bundle`, which `support` and `forms` require, requires `^7.4\|^8.0` |
| `symfony/twig-bridge` | the templates of `forms`, `notifications`, `panels`, `schemas`, `support` and `tables` (the `trans` filter) | through `support`: its `symfony/ux-icons` requires `symfony/twig-bundle`, which requires `^7.4\|^8.0` |
| `symfony/dependency-injection`, `symfony/http-kernel`, `symfony/framework-bundle` | every bundle | through `support`: its `symfony/stimulus-bundle` requires the first two and its `symfony/ux-icons` requires framework-bundle, all `^7.4\|^8.0` |
| `league/flysystem` | `tables` (`Columns\ImageColumn`) | `sylament/forms` requires `^3` |
| `psr/log` | `tables` (`LoggerInterface`, `NullLogger`) | `symfony/http-kernel`, which support's `symfony/stimulus-bundle` requires, requires `^1\|^2\|^3` |

Notes on particular rows:
- **`doctrine/dbal`.** `schemas` declares it, at `^4.6`, because its `Identity\` classes, `State\AssociationReader` and `Query\SearchConstraint` resolve a field's type through the connection's type provider, which only DBAL 4.6 has ([why](php.md#dbal-types)); `doctrine/orm`'s own `^3.8.2 || ^4` would still admit DBAL 3 and DBAL 4 before 4.6. `actions` and `tables` require `schemas`, so DBAL 4.6 or later sits beside every package that imports a DBAL name, and `ParameterType` and `ArrayParameterType` are the native enums of DBAL 4 wherever they are used. A package that imports DBAL without requiring `schemas` declares it itself.
- **`doctrine/collections`.** `actions`' `Replication\RecordReplicator` instantiates `ArrayCollection`, so an ORM-less `sylament/actions` would fatal there; `tables` only tests `instanceof`, which PHP does not autoload for. This is the omission to declare first if `doctrine/orm` ever stops being an `actions` requirement.
- **The framework-bundle trio.** No shipped `src/` outside `Testing/` imports a framework-bundle name: `panels`' `Routing\PanelRouteLoader` reaches the router through the `routing.route_loader` tag its bundle adds by hand, with no marker interface. A package that comes to import one still finds it, because `support` requires `symfony/ux-icons`, which requires framework-bundle; declare framework-bundle in that package the day `support` stops requiring `ux-icons`.
- **`league/flysystem` in `tables`.** Only `ImageColumn`'s disk-path arm reaches the flysystem symbols, through the registry. A column whose state is already a URL works with no flysystem installed.

## Maker imports ride on the suggested MakerBundle

`support`'s `Commands/` imports `Symfony\Component\Console\*` and Composer's `ClassLoader` (`Commands\Concerns\CanManipulateFiles`, `Commands\MakeViewComponentCommand`), and no manifest of `support` declares `symfony/console` or `composer-runtime-api`.
Every class there extends or serves `AbstractMaker`, and a bundle registers a maker only when `SylamentBundle::hasKernelBundle()` finds `MakerBundle`, so none of it is instantiated or autoloaded without that suggested package, whose own manifest requires `symfony/console` and `composer-runtime-api ^2.1`; the guard table's `symfony/maker-bundle` row covers the rest.
`ClassLoader` is the autoloader Composer generates into every install, which no package provides; `CanManipulateFiles` calls its `getRegisteredLoaders()`, a Composer 2 method that MakerBundle's own `composer-runtime-api ^2.1` require covers, and `panels` requires that platform package at `^2.2`.
`support` leaves it undeclared for the same reason as `symfony/console`: the code is dead without the suggested MakerBundle, and an application that installs MakerBundle runs Composer 2.
`panels` declares `symfony/console` all the same, because its `InstallCommand` runs without MakerBundle.
Were a `support` class outside `Commands/` to import console, `support` would declare it, as every package inherits what support requires.

## Test tooling is imported, never declared

`src/Testing` imports PHPUnit (`PHPUnit\Framework\Assert`, in `actions`, `forms`, `notifications`, `schemas` and `tables`) and Symfony's test tooling: framework-bundle's `KernelBrowser` (in `actions` and `tables`), which runs on `symfony/browser-kit`, `symfony/dom-crawler` (whose `Crawler` `tables` reads a render with) and `symfony/css-selector`, and `symfony/http-foundation`'s `ResponseHeaderLocationSame` (in `actions`), a PHPUnit constraint from a package `actions` requires for its own code.
No manifest declares any of them, not even as a `suggest`, which is how Symfony's own `Test\` namespaces ship: framework-bundle's `KernelTestCase` and UX LiveComponent's `TestLiveComponent` import PHPUnit and browser-kit, and their manifests list them only as `require-dev`.
Only an application's test suite loads a tester, and that suite has installed PHPUnit and the test tooling to run at all; a `require` would push them into every production install, and a `suggest` would advertise as optional what the tester cannot run without.
It stays safe because no bundle registers a class that imports them: every bundle's component glob names component levels only, and the two test-mode services, actions' `ExceptionRecorder` and notifications' `NotificationRecorder`, import neither and exist only under `framework.test`.

## The dependency check

`composer test:dependencies`, part of `composer test`, runs `shipmonk/composer-dependency-analyser` once per package (`tests/Architecture/Manifests/check-dependencies.php`), against the root `vendor/`, which it links beside the package's `composer.json` for the run, since the analyser reads the `vendor/` beside the manifest it is given.
It reports every class, function, constant or extension the package's `src/` uses that its own manifest does not declare, in any position (a parent, a parameter type, an attribute, a static call), and every requirement nothing uses.
`composer-dependency-analyser.php` makes it read the rule as this file states it:
- each sibling resolves through `vendor/sylament/<pkg>`, because the root autoload maps every package to `packages/*/src`, outside `vendor/`, where the analyser would read a sibling as the package's own code and never report it undeclared;
- its tables restate the deliberate omissions of `.claude/rules/manifests.md`, the test tooling of `src/Testing` and the console imports of support's `src/Commands`, the guarded optionals above, exempt only while the manifest still names them, and the requirements no PHP symbol shows (a catalogue's loader and formatter, a Twig tag, the JavaScript a dist file imports); an entry nothing matches fails the run, so a list that drifts from the code shows.

It does not see a Twig tag a template needs or a library a dist file imports (`ManifestTest` reads the dist imports), a guarded optional used outside its guard, since the exemption covers the whole package, or a sibling's free function called alone.
`actions`' notifications guard degrades silently, by design (see the table).

## Third-party grants

`symfony/*` packages are pre-approved, and every other vendor needs explicit sign-off. Each grant is a row below: the package, what it is for, and the manifests that declare it. A package missing from the table has no sign-off.

| Package | For | Manifests |
| --- | --- | --- |
| `twig/twig` | The template engine every bundle renders through; declared on `support`, which every package requires (see [the transitive guarantees](#the-transitive-guarantees-behind-the-omissions)). | `support` `require` (`^3.27`) |
| `doctrine/orm` | Doctrine entities as records: the tables `query()` lane and record resolution, record mapping and relation fields in `schemas` and `forms`, the record actions, and panels' resources. | `actions`, `forms`, `panels`, `schemas`, `tables` `require` (`^3.7`); not in the root `composer.json` |
| `doctrine/dbal` | The database layer under the ORM: the DBAL types `schemas`' `Identity\` binds and converts record keys through, resolved through each connection's type provider, and the parameter types the query sites bind under. | `schemas` `require` (`^4.6`); undeclared in `actions` and `tables`, guaranteed transitively (see [the transitive guarantees](#the-transitive-guarantees-behind-the-omissions)) |
| `league/flysystem` | The storage contract (`FilesystemOperator`) file uploads write through and `FilesystemRegistry` hands out. | `forms` `require` (`^3`); `support` `suggest` |
| `doctrine/doctrine-bundle` | Configures the root suite's kernel: two connections to one database, the entity managers over the fixture areas' entities, the `doctrine` registry Sylament's bundles autowire, and the DBAL middlewares the test database runs through; no shipped code imports it. | root `require-dev` (`^3.4`, because the rig's entity manager sets `use_schema_editor_api`, which exists from that version and needs ORM 3.8 and DBAL 4.5) |
| `doctrine/orm-plugin-second-level-cache` | The second-level cache ORM 3.8 moved out of its core, which the root suite's default entity manager enables to pin the bulk actions' region evictions; no shipped code imports it, since `getCache()` stays in the ORM and answers `null` with the cache off. | root `require-dev` (`^1.0`) |
| `league/flysystem-bundle` | Turns configuration into named storages tagged `flysystem.storage`, which support's `FilesystemRegistry` collects; the consuming application's own wiring. | root `require-dev` (`^3.7`); `support` `suggest` |
| `psr/log` | The logger contract the editable-cell host writes a refused write's developer message through (`Concerns\HasColumns::setTableColumnStateLogger()`), and the one `actions` may take for the exceptions its bulk bodies swallow ([delete-action.md](../progress/actions/delete-action.md#the-swallowed-exception-has-nowhere-to-go-yet)). | undeclared in `tables`, guaranteed transitively (see [the transitive guarantees](#the-transitive-guarantees-behind-the-omissions)) |
| `league/commonmark` | Converts `TextColumn::markdown()` and the summarizers' `markdown()` cells, a guarded optional that throws by name when absent; and parses the public docs pages in the docs compiler (`apps/website/`), which no package ships. | `tables` `suggest`; root `require-dev` (`^2.10`) |
| `filament/filament` | Filament's source under `vendor/filament/`, read before designing anything and diffed against; no shipped code imports it. | root `require-dev` (`^5.0`) |
| `nikic/php-parser` | The PHP parser Symfony's `PhpAstExtractor` reads with, for the Architecture gate that diffs each package's message keys against its catalogue, and the one `FilamentDeprecationsTest` reads `vendor/filament` and `packages/*/src` with, to find a shipped member Filament marks `@deprecated`; and the docs compiler (`apps/website/`) uses it to slice each example's shown code and to find the classes example files declare; no shipped code imports it. | root `require-dev` (`^5.0`) |
| `ekino/phpstan-banned-code` | The PHPStan rule `phpstan.tests.neon` runs over every `*Test.php`, configured to ban a function declaration; no shipped code imports it. | root `require-dev` (`^3.2`) |
| `shipmonk/composer-dependency-analyser` | `composer test:dependencies`: a package's `src/` against its own manifest ([the dependency check](#the-dependency-check)); no shipped code imports it. | root `require-dev` (`^1.8`) |
| `spaze/phpstan-disallowed-calls` | PHPStan rules configured in `phpstan.neon.dist`: no `new AssociationReader()` outside `CanAccessAssociations`' fallback, no registry asked for its default manager or connection, and no `Sylament\Tests\` name outside `tests/`; no shipped code imports it. | root `require-dev` (`^4.15`) |
| `astro` | The static-site framework the website shell in `apps/website/` builds with; site build only, never shipped by a package. | `apps/website/package.json` `dependencies`, pinned to an exact version |
| `@astrojs/starlight` | The docs theme the website shell presents the compiled pages with, replaceable because the pages reach it as plain Markdown; site build only, never shipped by a package. | `apps/website/package.json` `dependencies`, pinned to an exact version |
| `wrangler` | Cloudflare's CLI: `wrangler dev` runs the Worker, the assets and the image locally on Docker for the browser pass, and `wrangler deploy` builds the image and publishes the Worker, from CI's `website-deploy` job and from the owner's machine for the first deploy; site tooling only, never shipped by a package. | `apps/website/package.json` `devDependencies`, pinned to an exact version |
| `dunglas/frankenphp` | The base image of the served docs kernel: one binary serving the built files and PHP in classic mode; it never reaches a package or an install. | `apps/website/docker/Dockerfile` `FROM`, pinned to an exact tag and its index digest |
| `composer` (the official image) | Installs the image's production `vendor/` in a build stage, copied from the official image, so the final image holds no Composer; it never reaches a package or an install. | `apps/website/docker/Dockerfile`, a `FROM` stage pinned to an exact tag and its index digest |
| `@hotwired/stimulus` | The controller runtime every Stimulus controller extends; imported bare, so it resolves through the consuming application's importmap. | every `packages/*/assets/package.json` `peerDependencies` and `symfony.importmap` (`^3.0.0`) |
| `@symfony/ux-live-component` | The JavaScript half of `symfony/ux-live-component`, which the live-aware controllers and support's `resolveLiveHost()` import; Symfony's own, so pre-approved, and left to UX's own importmap entry like Stimulus. | `actions`, `forms`, `panels`, `schemas`, `support`, `tables` asset `peerDependencies` (`^3.2.0`) |
| `@floating-ui/dom` | Dropdown positioning: support's `dropdown` controller and forms' select engine (Filament's `computePosition()` with `offset`, `shift` and `flip`, ported verbatim). Imported bare by both and declared under both packages' `symfony.importmap`, so the application's importmap holds one entry, whose `@floating-ui/core` and `@floating-ui/utils` dependencies `importmap:require` adds. | `packages/support/assets/package.json` and `packages/forms/assets/package.json` `symfony.importmap` and `devDependencies` (`^1.8.0`) |
| `sortablejs` | The drag engine: support's `sortable` controller (repeater items, table rows, key-value rows, tag chips) and forms' select engine (chip reorder). Imported bare by both and declared under both packages' `symfony.importmap`, so one importmap entry is one copy, which is what lets an application mount a SortableJS plugin once. | `packages/support/assets/package.json` and `packages/forms/assets/package.json` `symfony.importmap` and `devDependencies` (`^1.15.7`; `@types/sortablejs` in each `devDependencies`) |
| `@fontsource-variable/inter` | The seven Inter Variable subsets `src/styles/fonts.css` declares, one woff2 each, and the licence, copied into `dist/styles/fonts/` by `copy-fonts.mjs` for the `--sy-font` stack. | `packages/support/assets/package.json` `dependencies` (`^5.3.0`) |
| `@fontsource-variable/rubik` | The Rubik Variable subsets the website sets its headings in, one woff2 each, self-hosted by the site build; site build only, never shipped by a package. | `apps/website/package.json` `dependencies`, pinned to an exact version |
| `@fontsource-variable/jetbrains-mono` | The JetBrains Mono Variable subsets the website sets code in, one woff2 each, self-hosted by the site build; site build only, never shipped by a package. | `apps/website/package.json` `dependencies`, pinned to an exact version |
| `filepond` | The file-upload drop zone, imported bare by forms' `file-upload` controller and declared under forms' `symfony.importmap`, with its stylesheet regenerated scoped under `.sy-fo-file-upload`. `symfony/ux-dropzone` was the declined alternative. | `packages/forms/assets/package.json` `symfony.importmap` and `devDependencies` |
| `filepond-plugin-file-validate-size` | Client-side size refusal in the drop zone. | `packages/forms/assets/package.json` `symfony.importmap` and `devDependencies` |
| `filepond-plugin-file-validate-type` | Client-side type refusal in the drop zone, resolved through `mimeTypeMap()`; FilePond's mime database is not loaded. | `packages/forms/assets/package.json` `symfony.importmap` and `devDependencies` |
| `filepond-plugin-image-preview` | Image thumbnails in the drop zone. | `packages/forms/assets/package.json` `symfony.importmap` and `devDependencies` |
| `filepond-plugin-image-crop` | Aspect-ratio cropping of an uploaded image. | `packages/forms/assets/package.json` `symfony.importmap` and `devDependencies` |
| `filepond-plugin-image-edit` | The hook that opens the image editor on a FilePond item. | `packages/forms/assets/package.json` `symfony.importmap` and `devDependencies` |
| `filepond-plugin-image-exif-orientation` | `orientImagesFromExif()`. | `packages/forms/assets/package.json` `symfony.importmap` and `devDependencies` |
| `filepond-plugin-image-resize` | The automatic resize family. | `packages/forms/assets/package.json` `symfony.importmap` and `devDependencies` |
| `filepond-plugin-image-transform` | Applies the crop and resize to the uploaded file before it is sent. | `packages/forms/assets/package.json` `symfony.importmap` and `devDependencies` |
| `cropperjs` | The image editor's engine (`FileUpload::imageEditor()`). Pintura and Doka were rejected as commercial; `symfony/ux-cropperjs` was declined because it is a Symfony Form type wrapping Cropper over a standalone image, not an editor over a FilePond item. | `packages/forms/assets/package.json` `symfony.importmap` and `devDependencies` (`^1.5.13`) |

Every FilePond plugin and `cropperjs` is imported bare by forms' `file-upload` controller beside FilePond and declared under forms' `symfony.importmap`, so each is one entry in the application's importmap, and every one is a `devDependencies` entry as well, for its types and the CSS build.

A library arrives in the application's importmap through the package that imports it ([how a library reaches the application](assets.md#how-does-a-library-reach-the-application)); Chart.js arrives with `symfony/ux-chartjs`'s own importmap entry, and Sylament declares it nowhere.

Development tooling needs no row of its own: the root `require-dev` carries Pest, PHPStan, Rector, PHP-CS-Fixer and Twig-CS-Fixer, and the asset workspaces' `devDependencies` and the root `package.json` carry the build and lint tools (esbuild, TypeScript, Tailwind CSS and its CLI, PostCSS, concurrently, Biome). None of them ships. A dev tool from outside the Symfony circle added after these gets a row like any other grant.

Beyond these grants, the project builds on what the Symfony team maintains, the stack it sits on (Twig, Doctrine) and established tooling, and writes its own runtime code rather than adopt a package from outside that circle; for a dev tool, a well-known one replaces a check of our own ([principles.md](principles.md#dev-tools-the-same-rungs-a-wider-circle)). `dama/doctrine-test-bundle` was declined for the root suite's per-test database, because its rollback would not keep the database contract ([test-infrastructure.md](test-infrastructure.md#why-not-roll-each-test-back-instead)).
