# Test infrastructure

The reasoning behind the test rules in `.claude/rules/test-infrastructure.md` and `.claude/rules/test-database.md`; the rules for writing a test, `.claude/rules/tests.md`, `.claude/rules/test-kinds.md` and `.claude/rules/test-scope.md`, are explained in [testing.md](testing.md). `test-database.md` holds the lines that govern only the Doctrine side of the fixture world, its entities, its Doctrine fixtures and the rig, so they load with those files rather than with every fixture. The rules say what to do; this file says why, and how the machinery underneath works. The commands for running the suite on a server are in the `server-gates` skill.

The root suite under `tests/` runs one kernel and one base class for every package; the sections below describe it and the Doctrine rig it builds on. The tests the public docs' testing pages show run beside it, on the docs app's kernel ([the testing pages' tests](testing.md#how-do-the-testing-pages-tests-run)).

## Why does the root suite have one kernel and one base class?

A fixture kernel per package lets the kernels disagree: different default disks, a session in some and not others, asset mapper in one, icon directories whose same-named icons differ, live routes prefixed in one kernel only. A test passing on its own package's kernel says nothing about the others. The root suite resolves each conflict once, in `Sylament\Tests\Fixtures\Kernel`, and every test runs against that one world:

- a `mock_file` session, because a toast is a session flash;
- asset mapper and symfony/asset, with an importmap declaring the application's `app` entry, the `sylament` entry panel pages load (`sylament.js` importing `stimulus_bootstrap.js`, with an empty `controllers.json`), and the `extra` and `compact` entries fixture panels name;
- one icon directory with a subfolder per area, since UX Icons maps the `<area>:` prefix of `<area>:<name>` to that subfolder;
- one Twig namespace, `@Fixtures`, with a folder per area;
- two local disks, `primary.storage` (public, with a `public_url`, so it can mint a URL) and `secondary.storage` (the no-URL and foreign-disk arms), and `primary.storage` as the default disk;
- every bundle, Sylament's nine included, in every environment, so no test depends on a bundle being absent.

`Sylament\Tests\TestCase` extends `KernelTestCase` and uses UX's `InteractsWithTwigComponents`, tables' `InteractsWithLiveComponents`, the shared `InteractsWithDatabase`, `InteractsWithMakers` ([below](#how-does-a-maker-case-keep-out-of-the-fixture-project)) and `InteractsWithRendering`, and each area's helpers (`ActionsHelpers`, `FormsHelpers`, `NotificationsHelpers`, `PanelsHelpers`, `SchemasHelpers`, `TablesHelpers`). Why one base class serves pure tests and kernel tests, and why `tests/Pest.php` boots the kernel before every package test, is in [testing.md](testing.md#why-is-there-one-kind-of-test-file).

## How is the kernel configured?

`MicroKernelTrait` already imports `packages/*.php`, `packages/<env>/*.php`, `services.php` and `routes/*.php` from the kernel's config directory. The kernel's `getProjectDir()` answers `tests/Fixtures`, where the default would walk up to the repository's `composer.json`, and it keeps the trait's `configureContainer()`, so the configuration is Symfony's own file layout under `tests/Fixtures/config/`, one file per extension. The whole fixture tree takes a Symfony app's layout for the same reason: the classes sit in `src/`, which a second autoload-dev entry maps to `Sylament\Tests\Fixtures\` inside the `tests/` one, so the namespace carries no `src` segment, and `templates/`, `assets/` and `importmap.php` sit where Symfony's defaults resolve against the project directory, so ux-icons finds `assets/icons/` and asset mapper `importmap.php` without a path in config. The class itself keeps what a file cannot: the bundle list, the writable paths, the route order, the component-list and manager-injection passes, and the compile-only read behind them (below).

A file a test uploads sits in `assets/uploads/` and reaches the field as a test-mode `UploadedFile`, which skips the `is_uploaded_file()` check a real request needs. The temporary store reads it through a stream, never through `move()`, the one call that would take it out of the tree, so the source file survives every run and no test copies it first.

An environment changes one configuration value every other test would otherwise observe, in its own `packages/<env>/` folder. `test_mode_off` turns `framework.test` off, so a test can read what the container holds outside test mode, such as the test-only services support's `RemoveTestOnlyServicesPass` removes; no test boots it, since `KernelTestCase::getContainer()` needs the `test.service_container` that mode lacks, so it is read compile-only. `registered_colors` registers palettes under the `sylament.colors` node, so a test can boot it and read what the node registers, while on the default kernel `sylament_styles()` stays empty and no page carries a palette no test asked for. `registered_icons` overrides `modal.close-button`, forms' `components.text-input.actions.show-password`, actions' `edit-action` and `delete-action` and panels' `pages.dashboard.navigation-item` under the `sylament.icons` node, so a test can boot it and read that a configured dashed alias reaches a render, a support template's, a container-built forms action's, a panel page's edit and delete actions' and the dashboard's navigation item alike, while on the default kernel every modal, revealable password field, edit or delete action and dashboard item keeps its shipped icon. `registered_stylesheets` registers two app-wide sheets under the `sylament.stylesheets` node, listed against alphabetical order, so a test can boot it and read where they print on a panel page and an application page, while on the default kernel every head keeps exactly the sheets other tests pin. `registered_entities` loads `Entity/` through a glob, as an application's `src/` glob does, so a test can boot it and read that a closure typed as an entity, which DoctrineBundle's autoconfiguration then excludes, gets no private-service refusal, while on the default kernel no entity is a definition at all. `csp` registers a fixture `csp_nonce()`, the function a CSP bundle such as NelmioSecurityBundle registers, from its own `services.php` (the class carries `#[Exclude]`, so the fixtures glob leaves it out of every other environment), and a palette, so a test can boot it and read that the panel Document nonces its head scripts, its importmap and the `<style>` `sylament_styles()` emits, while on the default kernel the Document's `{% guard function csp_nonce %}` compiles the plain markup and no page carries a nonce. `template_overrides` points `twig.default_path` at `tests/Fixtures/templates_overrides/`, so a test can boot it and read that an application's override renders: TwigBundle adds `<default_path>/bundles/<Bundle>` ahead of every bundle's templates in every environment, and ux-twig-component reads an anonymous component's application directory (`components/`) from the same path, so an override under the shared `templates/` would change every render of the default kernel. Each override fixture sits there under `bundles/Sylament<Pkg>Bundle/` or `components/Sylament<Pkg>/`, one subtree per area, mirroring the shipped template it replaces, and an anonymous component of the application's own sits under `components/<Pkg>/` (`Forms:FramedFieldWrapper`), outside Sylament's prefix, since it replaces nothing; the fixtures' own templates stay under the `@Fixtures` namespace, which both environments share. `aliased_loading_indicator` has no files of its own: a fixture spinner's `#[AsAlias(LoadingIndicator::class, when: 'aliased_loading_indicator')]` points support's contract at it in that environment alone, as an application's alias does, so a test can boot it and read that the application's alias replaces the bundle's, while on the default kernel the fixture is an unused service the compiler removes and every spinner is the default. `decorated_components` decorates `Action`, `Panel`, a fixture edit page and a fixture relation manager from its own `services.php`, each under an id of its own because the shared glob, loaded after it, would overwrite a definition keyed by the class, and a fixture `Modals` decorator that claims the shipped component's name again and a fixture plugin's decorator register there alone through `#[When]`, so a test can boot it and read that an application's decorator replaces the class everywhere it is built, from `Action::make()` and a plugin's `make()` to the panel registry, a live page's re-render and the actions' modal stack, while on the default kernel every one of them is the shipped or fixture class. `constructor_reading_provider` has no files of its own: a fixture panel provider's `#[When(env:)]` registers it there alone, its constructor reads the panels when the `BuildTimeRead` fixture is armed, so a test can boot it and read the registry's refusal of a read while a provider is still being built, which no `panel()` reaches, while on the default kernel no panel is added to any list another test counts. The six `live_shell_*` environments, `live_shell_kept_overrides`, `live_shell_unprinted_attributes`, `live_shell_inner_attributes`, `live_shell_trailing_script`, `live_shell_trailing_text` and `live_shell_no_root`, each point `twig.default_path` at a directory of their own under `tests/Fixtures/templates_overrides_live_shell/`, named after the override shape it holds, so a test can boot one and read that the live sidebar and topbar refresh an override that keeps one root printing their attributes and refuse each other shape, while on the default kernel and in `template_overrides`, where `PageControllerTest` renders the shell, every page keeps the shipped topbar and sidebar. `accept_language` turns on FrameworkBundle's `set_locale_from_accept_language` with the `enabled_locales` it negotiates among, so a test can boot it and read the `lang` and `dir` a panel page writes on the document's root for the locale an `Accept-Language` header negotiates, while on the default kernel no header changes a request's locale and every other render stays in the default one.

`services.php` registers `Sylament\Tests\Fixtures\` by glob with autowire and autoconfigure, so a class placed in an area's fixture folder is its own registration. The glob covers only `src/`, so the configuration, templates and assets beside it need no exclude; it excludes the kernel, an area's `Selectors.php`, which holds only constants and static helpers, an area's `Record/` folder of plain records a test builds with `new`, an area's `Doctrine/` folder of DBAL types, filters and entity listeners, which Doctrine instantiates by class name, with the values they convert, and entity folders, which are mapped by Doctrine rather than registered. It needs no exclude for a trait, an interface, an abstract class or an enum: Symfony's loader skips a trait and registers an interface or an abstract class as an abstract definition tagged `container.excluded`, and autoconfiguration tags an enum `container.excluded` too, so none can become a service and compilation removes each. A host a test builds with `new` (`RecordMappingHost`) stays in the glob: it takes no constructor arguments, its one dependency arriving through a `#[Required]` setter (the validator), so it registers as an ordinary definition, and with nothing referring to it the compiler removes it, while an exclude is for a class that could only register as a broken definition, such as a record with scalar constructor arguments.

The fixtures stay private, and `test.service_container` reaches a private service only if it survives compilation: `RemoveUnusedDefinitionsPass` removes a private definition no other service refers to, so the test container reaches `HookLog`, which the hosts that record into it inject, but a fetch of an unreferenced fixture fails as "removed or inlined", and a test builds such a fixture with `new` instead.

A fixture sits in the lowest area that needs it, so the fixture world grows upward with the packages and a lower area never waits on a higher one. It never sits below the package of a class it builds on, because a support fixture that builds a table would make support's area depend on tables, the reverse of the packages' own graph. Schemas, forms and actions require one another, so no order between them is real: a schemas host whose state lives in a forms `TextInput` (`CodeForm`) builds on a package schemas itself requires, and it stays in schemas' area, the lowest whose tests need it, rather than in forms', where a fixture the forms tests own would carry schemas' tests.

The routes are imported in a fixed order: the live routes under `/_components`, then the panel route loader, then every other `routes/*.php`. UX's live route is `/{_live_component}/{_live_action}`, which would match any two-segment fixture path or panel URL if it were mounted at the root; the recipe's prefix keeps it out of the way. A glob import sorts files by name, so the kernel imports `routes/live_component.php` itself and excludes it from the glob that follows.

In debug mode FrameworkBundle dumps a `reference.php` into the kernel's config directory on every container build. Here that directory is source, shared by every run and every environment, and the dumped content differs per environment, so two environments would keep rewriting it and invalidating each other's container. The kernel drops the `.kernel.config_dir` parameter, which only that dump reads, and the file is never written.

The `@Fixtures` folder exists even before an area adds a template, because Twig's `FilesystemLoader::addPath()` throws on a missing directory the moment the Twig environment is built.

Booting the kernel inside a test needs no error-handler bootstrap: FrameworkBundle registers Symfony's error handler without replacing one, and finding PHPUnit's in place, it restores both handlers, so PHPUnit sees nothing left behind.

## Why does every process write under its own directory?

`composer test:pest` runs the root suite in parallel: Pest hands it to ParaTest, whose coordinator collects the suite and gives its files out, one at a time, to workers it starts with `TEST_TOKEN` set to 1, 2 and so on. Every worker owns a directory and, on a server, a database of its own, so no fixture, path or database is shared between processes. A test that passes alone but fails after or beside another file in a parallel run depends on that file, and the dependency gets fixed, never retried away. `XDEBUG_MODE=off vendor/bin/pest` still runs the whole suite in one process, and a run of one path stays in one process unless it passes `--parallel`. A parallel run computes its exit code from every worker's merged result through `Pest\Result::exitCode()`, as a run in one process does, so both fail on the same issues; its output lists no deprecation, though, so look for one in a run in one process.

`WorkerDirectory::path()` answers `var/tests/<run>`, where `<run>` is the run `SYLAMENT_TEST_RUN` names, or `default` when it names none, and in a parallel worker `var/tests/<run>/workers/<TEST_TOKEN>`. Everything the process writes lives under it: the compiled container and the router's cache files (the build directory defaults to the cache directory), the session files, the SQLite files under `database/`, and the disks under `storage/`. The cache directory is `cache/<env>/<platform>` (see the database section below). The kernel exposes the process's directory as the `sylament_tests.worker_dir` parameter for configuration files. Two processes compiling one container into one directory corrupt each other's fixed-name files, which is why nothing writes to `sys_get_temp_dir()` or a fixed path. A worker's directory outlives the run, so the next run with as many workers starts on warm containers; on a cold cache every worker compiles its own.

The run that names none still takes a segment of its own, `default`, so every run's directory sits beside every other's and none sits inside another. Were the unnamed run to write into `var/tests/` itself, a run named `cache`, `database`, `storage` or `log` would land in the unnamed run's directory of that name, where the teardown that removes `storage/` after every test, or a cleared `cache/`, would reach the other run's files. A worker's directory sits in its run's `workers/`, a name no process writes into its own directory, so it never meets the run's own `cache/`, `database/`, `storage/`, `log/` or `.lock`, and a run named `workers` gets `var/tests/workers`, beside the others. The token must be a number, so it cannot reach out of `workers/`. `WorkerDirectoryTest` pins the layout.

The `logger` service is Symfony's `Logger` at `emergency`, set in `config/services.php`. FrameworkBundle's fallback prints every error a request logs to stderr, and a tester that lets the kernel catch exceptions logs each one it rethrows, so the default would put a critical line on stderr for every rethrown exception. Nothing reads a log file, so none is written.

A test that asserts what a host logged leaves the shared `logger`'s level alone: the fixture host takes a `WriteLog`, an in-memory logger, through its `setTableColumnStateLogger()` setter, and the `#[Autowire(service: WriteLog::class)]` reference keeps that private service from being removed, as `HookLog` is kept. The test reads `records` from `$this::getContainer()->get(WriteLog::class)` after the call, so the "nothing reads" reasoning covers only the shared `logger`.

Two runs in one checkout, which agents and workflows share by default, would compile into, copy over and wipe the same directories and databases, and each would fail the other's tests at random, with failures that look like product bugs. A second run therefore sets `SYLAMENT_TEST_RUN` (1 to 16 characters of `a-z`, `0-9` and `_`, so it is safe in a path and a database name), which names its directories and its server databases, `<base>_<run>` and each worker's `<base>_<run>-<TEST_TOKEN>`. A run that forgets it is stopped rather than trusted: in every process, `TestDatabaseExtension` takes an exclusive, non-blocking `flock` on its directory's `.lock` and holds it until the process ends, and a process that finds it held prints the message naming the variable and exits before its first test. It exits instead of throwing because PHPUnit turns an exception thrown while an extension bootstraps into a warning and runs every test anyway.

Pest's parallel coordinator has no `TEST_TOKEN`, so it locks the run's own directory, the lock a one-process run of the same name takes: the two never run side by side, and neither do two parallel runs of one name, while each worker locks its own directory. The coordinator compiles a container too, when `ComponentRegistry` and `ColorPolicies` build their datasets as it collects the suite, into the run's own `cache/`. It holds the lock by then, because ParaTest bootstraps the extensions before it loads any test file, and the workers start only once it has collected, each compiling into its own directory, so that compile never races another process. ParaTest's own status and result files lie outside every lock, in the system temporary directory, named by token and `uniqid()`: two parallel runs started in the same instant have lost one worker's results (`MissingResultsException`, no test failing), cause unconfirmed; start the second a moment later, or give it its own `--tmp-dir`.

The coordinator runs no test, and it seals PHPUnit's event facade before it bootstraps the extensions, so registering a subscriber there throws `EventFacadeIsSealedException`, which PHPUnit records as a warning and Pest turns into a failed run without printing it. `TestDatabaseExtension` therefore registers its subscriber in every process and lets that exception pass only in the coordinator, a process with `--parallel` (Pest's `Parallel::isEnabled()`) and without ParaTest's `PARATEST=1`. It never skips on the flag alone: with `--todo`, `--flaky`, `--notes`, `--issue` or `--pr`, Pest keeps `--parallel` on the command line but runs the suite in series in the coordinator's place, and skipping the subscriber there would leave every test the previous test's rows. A worker without `TEST_TOKEN` (ParaTest's `--no-test-tokens`) is refused, since every worker would claim one directory.

`composer test:pest` passes `--max-processes=8`: ParaTest starts one worker per CPU core it counts, at most 8. GitHub's `ubuntu-latest` runner has 4 vCPUs on a public repository and 2 on a private one, so CI runs 4 or 2 workers and the cap never binds there. On a workstation with 10 performance and 4 efficiency cores, the suite took as long at 8 workers as at 14 and longer at 4, since a worker past the fast cores adds contention, not speed. A server run holds two or three connections per worker (a 14-worker PostgreSQL run peaked at 36 client connections), and a fourth while a test uses the `secondary` manager, so the cap also keeps one run near 21 of PostgreSQL's 100, and at most 32, however many cores a machine has.

Debug stays on: a run recompiles its container when a fixture changes, and Symfony checks freshness once per process. Two edits escape that check. ux-icons keeps each icon it renders in a cache pool under the kernel's cache directory, keyed by the icon's name, so an edited fixture SVG renders its old markup until every `cache/` under `var/tests/` is removed; a new SVG has no entry yet and is read on first use. The other is an edit inside `Kernel::build()` or a compiler pass (below).

## Which deprecations fail the suite?

`phpunit.dist.xml` sets `failOnDeprecation="true"` and counts a silenced deprecation too (`ignoreSuppressionOfDeprecations`), because Symfony's `trigger_deprecation()` and Doctrine both raise theirs through `@trigger_error`, which PHPUnit otherwise drops: without it, a call to a deprecated Symfony or Doctrine API printed as deprecated and still passed.
It counts one only when code listed in `<source>` makes the call that raises it (`ignoreIndirectDeprecations`): every package's `src/`, the website's `src/` and the `docs/public/` examples, so the website and the examples are held to the same line as shipped code, and a vendor deprecating something another vendor calls fails nothing here.
Doctrine raises a deprecation only when `DOCTRINE_DEPRECATIONS` is `trigger`, which the configuration sets, and raises it from inside its own `Deprecation` class, so `<deprecationTrigger>` names that class's `trigger()` and `triggerIfCalledFromOutside()`, and PHPUnit then attributes the deprecation to the code that called the deprecated API rather than to Doctrine calling itself.
Sylament's own deprecations (`Since sylament/<pkg> …`) are exempt through `OwnDeprecationFilter`: each is pinned by a test that expects it with `expectUserDeprecationMessage()`, which still sees it and still fails when it never comes, while counting suppressed deprecations without the filter would fail even that expected one, since PHPUnit's collector records an expected deprecation but exempts it from nothing.

## Why does `tearDown()` reset every static instance?

A pure test still reaches the static instances: `make()` falls back to `new` when no kernel is booted, and `configureUsing()` resolves a `ComponentManager` of its own. So `TestCase::tearDown()` calls `unsetInstance()` on every loaded class implementing `StaticInstance` after every test, booted or not. The list comes from `get_declared_classes()`, recomputed only when the count of declared classes changes: a class never loaded holds no instance, so the loaded classes are the whole list, and no kernel has to boot to name them. A new static instance is therefore reset without anyone editing a list. `TestCaseTest` pins it: a `configureUsing()` closure registered in one case is gone in the next. Its second case is meaningful only when it runs after the first in the same process, so a filtered run of that case alone passes vacuously. The same teardown removes the process's `storage/`, so no upload survives into the next test.

## How does a test get every component that offers something?

A case that must run over every component offering a behaviour takes its dataset from `ComponentRegistry` (why a list is derived rather than typed is in [testing.md](testing.md#why-is-a-list-of-components-derived)). The components are the services tagged `sylament.component`, which support's bundle adds by autoconfiguration, and a compiled container keeps no tags. So `ComponentListPass`, which the kernel's `build()` adds, exports their classes as the `sylament_tests.components` parameter: sorted, without duplicates, and without `Sylament\Tests\` classes, since a fixture subclass of a component is no component a user gets.

Pest resolves a dataset while it collects the suite, before any test or `$this` exists, so the registry cannot ask a test for the container. It reads the parameter once per process and memoises it, from a kernel of its own that compiles (and on a cold cache warms) its container without booting it: `Kernel::getCompiledContainer()` runs the kernel's `initializeBundles()` and `initializeContainer()` and stops there. Booting would run every bundle's `boot()`, and support's binds the static instances, which the first test would then start with. Compiling alone binds none, and costs one container compile, cache warmers included, on a cold cache. What does outlive the read is harmless, and includes Symfony's per-process note that the cached container is fresh (`AbstractKernel::$freshCache`) and the registry's own memo. A process that collects no derived dataset never reads the parameter.

A bundle's test that it registers every component as a service is the one reader of a component list from disk: it walks its package's `src/Components/` and asks the container for each class it finds. The registry lists only what the bundle tagged, so a level the bundle's service glob leaves out would be missing from both the list and the container, and a test reading the registry would pass; `make()` would fall back to `new` without a word.

The datasets are keyed by short class name, so a test reads as "with dataset \"TextInput\"". Two components sharing a short name in one result throw rather than one silently replacing the other; `Sylament\Schemas\Components\Group` and `Sylament\Tables\Grouping\Group` already share one.

`tests/Infrastructure/ComponentRegistryTest.php` pins the residue: after the list is read, no static instance is bound. The case resets the registry's memo through reflection before it reads, because once any earlier read has memoised the list the case would read nothing, and an earlier test's `tearDown()` has already unset every static instance, so it would pass whatever the registry did. The same file pins `componentsUsing()` through a trait that `Select` composes by way of another trait and `TextInput` does not use.

`ManagerInjectionPass`, which `build()` adds beside `ComponentListPass`, exports as `sylament_tests.manager_injections` every shipped constructor, factory and method the container hands an `ObjectManager` or a DBAL `Connection`, and `ManagerInjectionTest` reads it through `getCompiledContainer()` and expects it empty (why, in [php.md](php.md#a-records-entity-manager-is-resolved-by-its-class)).
It runs at `TYPE_BEFORE_REMOVING`, because by then autowiring has filled every constructor and `#[Required]` setter and resolved every binding, while the removing passes have not yet dropped the definitions nothing references, which an application would still use, nor inlined a private service into its consumer, where `getDefinitions()` would no longer list it.

Symfony checks the kernel class and each compiler pass for changes by their signatures, not their method bodies, so an edit inside `Kernel::build()` or a pass's `process()` reaches a run's cached container only after that run's `cache/` under `var/tests/` is removed.

## Why are there no free helper functions?

A test file declares no helper function, for the reasons in [testing.md](testing.md#why-does-a-test-mirror-src). Pest `include_once`s every file under `tests/Expectations/`, `tests/Helpers/` and `tests/Datasets/` at boot, and Composer autoloads a class again, so a class placed there is declared twice.

## Why do the test scripts turn Xdebug off?

Every `composer test:*` script that runs Pest sets `XDEBUG_MODE=off` first. A PHP build that loads Xdebug in its default `develop` mode instruments every function call, and Composer hands its scripts the PHP configuration it was started with, so on such a machine each live request a test makes costs about 73 ms against 8.5 ms without it, and the root suite runs about five times slower. A coverage run needs no Xdebug either: pcov serves `--coverage-*`. CI loads no Xdebug at all (`coverage: none`), so the variable changes nothing there. A run through `vendor/bin/pest` directly, as an IDE or a step debugger starts it, keeps whatever mode the machine sets.

## Why does the suite set its own PHP settings?

`phpunit.dist.xml` sets `memory_limit` to 2G, because a worker builds the fixture kernel's container on its first test and a fresh `php.ini`'s 128M stops it there, so the suite would depend on how each machine's PHP happens to be configured; and it forces `APP_ENV=test` over a value the shell exports, which would otherwise boot the kernel in an environment the fixtures do not define.
It also fails a test that prints output or asserts nothing (`beStrictAboutOutputDuringTests`, `failOnRisky`), and fails on PHPUnit's own deprecations, notices and warnings, so a PHPUnit feature the suite relies on is replaced before the major that removes it.

## What does PHPStan analyse in the root suite?

Everything under `tests/` except every `*Test.php` file in it, `tests/Pest.php` and `tests/Expectations/`. PHPStan types a Pest closure's `$this` as `Pest\PendingCalls\TestCall`, so `$this::getContainer()` fails at any level, and custom expectations are reached through `__call`. The kernel, its configuration, the infrastructure and the fixtures are ordinary PHP and are held to level max like shipped code.

## How does the root suite give every test one database?

Every manager the kernel's `doctrine` registry holds, in the test itself or in any request it sends, works on one database, and that database starts each test empty, identity counters included, on SQLite, MySQL and PostgreSQL. The managers come from DoctrineBundle and a request runs on a container of its own, so the database cannot belong to a manager or a container: a request has to see what the test seeded.

### Configuration

`tests/Fixtures/config/packages/doctrine.php` configures DoctrineBundle:

- Two connections, `default` and `secondary`, configured alike on one URL, which the container reads at runtime from `SYLAMENT_TEST_CONNECTION_URL`. `TestDatabaseExtension` publishes it in every process before any test is collected: on SQLite the process's `database/test.sqlite`, on a server the URL `SYLAMENT_TEST_DATABASE_URL` names with its database renamed to the process's (below). A value read through `getenv()` while the container compiles is not a tracked resource, so a compiled container would keep a URL after the environment changed; the kernel's cache directory is keyed by platform as well, because `EnableForeignKeys` is registered only on SQLite.
- Two entity managers in `entity_managers:` form.
  `default` maps one folder, `tests/Fixtures/src/Entity/`, as one `attribute` mapping under `Sylament\Tests\Fixtures\Entity`.
  `secondary`, on the `secondary` connection, maps `tests/Fixtures/src/SecondaryEntity/` under `Sylament\Tests\Fixtures\SecondaryEntity` ([below](#the-secondary-manager)).
- One set of entities for every area. Each exists for a shape a test needs: a single identifier (`Product`), each composite flavour (`OrderLine`, `InvoiceLine`), a parent (`Invoice`), lifecycle hooks (`HookedArticle`), the rig's own probe (`Tally`). Filament's suite instead shares a few general models (`Post`, `User`, `Team`), which grow a column for every feature until a test that lists fields or counts statements breaks when another package's test adds one; a purpose-built entity is changed by nobody, and a test that needs a different shape adds an entity. An entity in an area's folder would look owned by that area while higher areas read it; one shared folder says that a change to it reaches every test that reads it.
  The one exception, `SecondaryEntity/`, is shared the same way and holds only what the `secondary` manager maps ([below](#the-secondary-manager)).
- One metadata cache per manager for the whole process, `TestDatabase::metadataCache()` for `default` and `TestDatabase::secondaryMetadataCache()` for `secondary`. DoctrineBundle's default pool lives in each container, so every boot would read the attributes again; `cache.system` lives on disk and would outlast an entity edit. Neither service is shared, because `Container::reset()`, which `KernelTestCase` runs at every kernel shutdown, resets every shared service it holds, and that would empty the cache. Each cache deep-clones what it stores and what it hands out (`ArrayAdapter`'s default), so no two managers share a `ClassMetadata` object. Query and result caches, filters, hints and listeners stay per container, because tests change them. Metadata is cached after the `loadClassMetadata` listeners ran, though, so a test that varies a class's metadata through such a listener needs a manager with a metadata cache of its own.
- The second-level cache, on for `default` with an in-memory region cache per container; it caches only entities marked `#[ORM\Cache]`.
- The schema editor API, on for both managers (`use_schema_editor_api`): `TestDatabase::buildSchema()` builds each manager's schema through `SchemaTool` over that manager's configuration, and ORM 3.8 deprecates `SchemaTool` without the API, which ORM 4 removes.
- DBAL's logging off and its profiling on, on both connections: DoctrineBundle then puts its debug middleware on each connection, which collects every statement into `doctrine.debug_data_holder`, and `statementsRun()` reads that (see [the middleware order](#the-middleware-order)). The holder lives in each container and is reset with its services, which Symfony does at every kernel shutdown and as each request after a kernel's first starts, so after a request it holds at most that request's statements, and `seed()` empties it so only the statements under test count.
- Custom DBAL types go under `dbal.types` and filters under the manager's `filters`, in the area's own config file, with their classes in the area's `Doctrine/`: the area owns both, so it adds one without editing the shared `doctrine.php`.

### Lifecycle

The client reboots the kernel between requests, Symfony's default, so each request after the first builds a new container and a new manager, as production does. If building a manager prepared the database, the second request would erase the test's seed. The state therefore lives in the process, in `TestDatabase`, never in a container service:

1. At each test's start, the extension's subscriber calls `TestDatabase::testStarted()`, which closes the connections the kernel opened in the previous test and marks the database stale. DoctrineBundle already closes every connection when its kernel shuts down, which `KernelTestCase` does after every test; this closes one reopened afterwards.
2. `TestDatabaseMiddleware` wraps the driver, and its `connect()` has `TestDatabase` prepare the database before connecting, once per test. On SQLite that deletes the process's `test.sqlite` with its `-journal`, `-wal` and `-shm` sidecars, since a stale one would replay onto the fresh copy, and copies the template over it. On a server `ServerDatabase` wipes the process's database, after running the clean-ups queued for it. DBAL connects lazily, so building a manager prepares nothing, and a test that never connects pays nothing.
3. The schema is built once per process, at the first preparation: from every manager the registry holds, through a manager built over that manager's configuration and event manager on a connection of `TestDatabase`'s or `ServerDatabase`'s own. Neither `statementsRun()` nor the connecting connection sees it, and preparing never reaches the connection being opened; a nested preparation throws rather than recursing. On SQLite the template goes to the process's `database/template.sqlite`, deleted and rebuilt by every process, never reused from an earlier run; on a server `ServerDatabase` drops and creates the process's database and builds it there.
4. `entityManager()` fetches from the current container on every call, so after a request it answers the rebooted kernel's manager.

A few premises live in one kernel's memory across requests: a second-level cache region an earlier request warmed, which a delete must evict, or a `kernel.reset` service that must clear what one request left before the next. A rebooted kernel starts with an empty region and fresh services, so it cannot fail such a case; those cases alone hand `createLiveComponent()` a client with `disableReboot()`, and every other case keeps the reboot, so no case leans on memory production never shares between requests.

`tests/Infrastructure/Doctrine/TestDatabaseTest.php` pins the lifecycle: a seed survives two requests through a rebooting client, and the next test starts empty with an identifier of 1. Its second case means something only after the first, in the same process. Its third crosses the boundary inside one case, calling `testStarted()` as the subscriber does, because between two real tests the kernel's shutdown already closes the connection and would hide a `testStarted()` that closed nothing; `ServerDatabaseTest` and `FailingWriteTest` cross it the same way.
Its fourth seeds an entity only the `secondary` manager maps, and pins that its manager and connection are not the default's, that the default manager refuses its class, and that its table starts empty with an identifier of 1.

### Why not roll each test back instead?

Symfony applications usually get a clean database per test, across kernel reboots, from `dama/doctrine-test-bundle`: it keeps one static connection per process, opens a transaction before each test and rolls it back afterwards, and turns the application's own transactions into savepoints. It would replace the per-test preparation above, though not the schema build, the per-process database or the URL each process publishes, which it leaves to the suite. Two guarantees of the contract break under it:

- **Fresh identity counters.** A rolled-back insert still consumes MySQL's `AUTO_INCREMENT` value and PostgreSQL's sequence value, so identifiers would restart at 1 on SQLite alone, and a test leaning on one would pass on SQLite and fail only at the server gates.
- **DDL inside a test.** `FailingWrite` creates a table and a trigger while the test runs, and MySQL commits implicitly before such a statement, which ends the wrapping transaction and leaves the test's rows to the next test.

A trial on these pins confirmed both, and found a third: with two connections to one SQLite database, the bundle's transaction on one holds the lock the other waits for, so a case that writes through the `secondary` manager deadlocks. The suite therefore keeps its own preparation.

### Platform-pinned managers

A premise that compares platforms, such as a shape check that only PostgreSQL's guid type makes necessary, needs a manager whose platform the test names rather than the run. `InteractsWithDatabase::platformEntityManager()` builds one over the world's mapping:

- **SQLite** answers a manager on an in-memory database of its own, its schema built by `TestDatabase::buildSchema()`, the same build the world's preparation runs, and `EnableForeignKeys` added by hand, because `doctrine.php` registers it only on a SQLite run. The same manager serves a case that needs a second manager beside the world's, such as a reader rebound with `withEntityManager()` that must read nothing the world seeded: it is isolated, empty and mapped like the world, with nothing for the test to build.
- **MySQL and PostgreSQL** answer a manager over a connection that never opens: told its server version, DBAL names the platform without connecting, which is all a platform read needs, so nothing on it may run a statement.

Each clones the world's ORM configuration and shares only the world's event manager, so the mapping's listeners still run; nothing else the world could see is shared. Its connection carries neither the profiling middleware nor `TestDatabaseMiddleware`, so its statements stay out of `statementsRun()` and it never prepares the world's database. It has a metadata cache of its own, because loaded metadata can depend on the platform (the identifier strategy `AUTO` resolves to) and the shared cache would hand a manager on one platform another's. The second-level cache is off, since its regions belong to the world's container, and the repository factory is Doctrine's default, since a repository service answers for the world's manager whatever manager asked for it.

`tests/Infrastructure/Concerns/InteractsWithDatabaseTest.php` pins `statementsRun()` (what it counts and leaves out, its renumbering, its reset at `seed()`), the isolation, the separate caches and repository factory, the foreign keys and the platform reads without a connection, on all three gates.

### The secondary manager

The `secondary` manager lets a case map its record class on a manager the registry serves other than the default, so shipped code that reaches the default manager or connection instead of the one that maps the class fails.
It maps only `tests/Fixtures/src/SecondaryEntity/`, an owner and its children (`Observatory` and its `Telescope`s), so any path still on the default manager throws `MappingException`.
`InteractsWithDatabase::seed()` and `reload()` resolve the manager per entity class through `entityManagerFor()`, and `seed()` flushes and clears the default manager and each manager it persisted through; `entityManager()` and `statementsRun()` stay on the default manager and connection.

- **Its own connection.** A transaction opened on the default connection would still cover a write through a manager on that connection, so a seam that opens the wrong one would pass; on a connection of its own, the write runs outside it.
- **Its own metadata cache.** `AbstractClassMetadataFactory::getMetadataFor()` reads the cache before the mapping, under a key made of the class name alone, so in the default's pool the default manager would answer a `secondary` class from what the `secondary` manager cached, and every case would pass vacuously.
  `TestDatabaseTest` pins that the default manager refuses the class.
- **The same database.** Both connections read one URL, so the rig covers the second manager's tables unchanged: `TestDatabase::createSchema()` builds every manager the registry holds, `TestDatabase::prepare()` records both connections and prepares once per test at whichever connects first, `testStarted()` closes both, and `ServerDatabase` reads the tables and identity counters it wipes after the schema is built.
  A second database would need a second URL, SQLite file and template, a second per-worker server database with its wipe, and more server connections per worker, to exercise Doctrine's connection routing rather than Sylament's.
- **Its namespace.** It sits outside `Sylament\Tests\Fixtures\Entity`, because DoctrineBundle's registry answers the first manager whose mapping prefix claims a class, so a subfolder of `Entity/` would resolve to the default manager.
- **SQLite's locks.** The journal is a rollback journal in memory, so a connection holding a read lock inside an open transaction blocks the other connection's commit; no case holds a transaction open on one connection while the other writes.
- **The residual gap.** Both connections reach one database, so a raw query over the wrong connection still finds the table; only the mapping and the transaction's connection tell the managers apart.

### SQLite runs as a file

The test connection turns off `synchronous` and keeps its journal in memory, because the file lives for one test. Measured, 200 cycles of preparing, seeding one row and reading it back took 78.5 ms with SQLite's defaults and 41.3 ms with both pragmas. The middleware runs them after connecting, below the profiling middleware, so `statementsRun()` never counts them.

### The middleware order

DoctrineBundle sorts the `doctrine.middleware` services by descending priority, and DBAL wraps the driver in that order, so the highest priority is the innermost layer. `EnableForeignKeys` (SQLite only, priority 100) sits innermost, `TestDatabaseMiddleware` (50) around it, and DoctrineBundle's profiling middleware (its own priority 10) outside both. DoctrineBundle builds one instance of each per connection from the registered definition, which is therefore abstract.

What runs as a connection opens stays out of `statementsRun()` by two separate means:

- **The order hides the `PRAGMA`s.** `EnableForeignKeys` runs `PRAGMA foreign_keys=ON` while it connects, and `TestDatabaseMiddleware` its two durability pragmas on the connection it gets back, both below the profiling layer, which wraps the connection only once they have run. Keep both above priority 10: one placed outside the profiling layer would have its `PRAGMA`s counted on every SQLite connection.
- **Connections of their own hide the preparation.** `TestDatabaseMiddleware` prepares before it connects, and nothing preparing runs reaches the kernel's connection: the schema build and every wipe run on connections `TestDatabase` and `ServerDatabase` open through `DriverManager` themselves, which carry no middleware, and the per-test SQLite preparation is a file copy, which runs no statement.

`statementsRun()` checks that the default connection carries the profiling middleware before it reads the holder, because an unprofiled connection collects nothing, and a test asserting that no statement ran would then pass whatever the code did.

A recorder of the suite's own is not needed: DoctrineBundle's profiling already collects each statement's SQL, prepared statements included and recorded when they execute, and marks a transaction as `"START TRANSACTION"`, `"COMMIT"` and `"ROLLBACK"`, quotes included.

## Why does the Doctrine rig live in the root suite's infrastructure?

The Doctrine rig sits in `tests/Infrastructure/Doctrine/` and `tests/Infrastructure/PHPUnit/` (`Sylament\Tests\Infrastructure\Doctrine\`, `\PHPUnit\`), beside the root suite's own infrastructure, which builds on it. The root `composer.json` `autoload-dev` entry for `Sylament\Tests\` covers it, so it needs no autoload entry or package of its own.

It is dev-only. The root `tests/` belongs to no package, so none of it ships in a split package, and nothing under any `src/` imports it: PHPStan's `disallowedNamespaces` refuses a `Sylament\Tests\` name anywhere outside `tests/`. Two consequences follow:

- PHPStan analyses it at level max like shipped code, because it sits under `tests/`, whose infrastructure it covers.
- `StaticAnalysisSuppressionTest`, which scans `packages/*/src`, does not see it, PHPStan's `disallowedMethodCalls` allows everything under `tests/`, and `ManagerInjectionTest` reports only a method that a class outside `Sylament\Tests\` declares.
  The infrastructure is free to use what those checks forbid in shipped code, such as asking the registry for its default manager.

The root suite pins the pieces at their mirrored paths (`tests/Infrastructure/Doctrine/<Class>Test.php`), against the world's database, each only for the behaviour the suite relies on.

## What is in the rig?

| Piece | Job |
|---|---|
| `TestPlatform` | Reads `SYLAMENT_TEST_DATABASE_URL`: unset or empty means SQLite, a file per process, `mysql://` or `postgresql://` (or `pgsql://`) names a server, any other scheme throws. |
| `ServerDatabase` | The process's one database on a server, `<base>_<run>` or a worker's `<base>_<run>-<TEST_TOKEN>` (below): `prepare()` creates it at its first use and wipes it before every later test. `cleanUpBeforeNextWipe()` queues statements to drop a test's own trigger or helper table. |
| `TestDatabase`, `TestDatabaseMiddleware`, `TestDatabaseExtension`, `TestDatabaseTestStarted` | The root suite's one database per test, its preparation on connect, and the extension that publishes the database's URL, claims the process's directory and tells the database where each test starts (above). |
| `SqlNormalizer` | Renumbers Doctrine's minted aliases (`s0_` → `a0_`, `t0` → `p0`, result aliases by stem), so a pinned statement survives a Doctrine release that renumbers them. |
| `DriverValues` | Canonicalises driver values: MySQL and PostgreSQL return `SUM` and `AVG` as decimal strings where SQLite returns numbers. |
| `FailingWrite` | Makes the (n+1)-th row deleted from an entity's table or a many-to-many's join table, or updated in an entity's table, fail on every platform, through a counter and a trigger, so a test can watch a transaction roll back; a join table has no entity class to name, so it is reached through its owner and association, and an update counts in a table of its own. |

## How does a server run give every test an empty, isolated database?

`ServerDatabase` gives a server run what the SQLite template gives a SQLite run:

- Each process has one database: `<base>_<run>`, where `<base>` is the database the URL names and `<run>` is `SYLAMENT_TEST_RUN`, or `default`, and in a parallel worker `<base>_<run>-<TEST_TOKEN>`. The hyphen keeps the names apart: a run's name holds only `a-z`, `0-9` and `_`, so a plain `_<TEST_TOKEN>` suffix would give run `x_1` and worker 1 of run `x` one database, while with the hyphen no worker's name is a run's and two workers' names differ in their run or their token. Every statement that names a database quotes it, so neither server minds the hyphen. A URL that names no database is refused, since there is no name to derive the process's from.
- At its first use in a process, it drops and creates the database and builds the schema. Before every later test, it runs the clean-ups queued since the last wipe, then wipes it.
- A wipe finds the tables that hold rows in one query, deletes those rows, and restarts every identity counter that moved: MySQL's `AUTO_INCREMENT` and PostgreSQL's sequences. A `TRUNCATE` of every table would replace each table's file on every test, which cost PostgreSQL about 35 ms a test for some 130 tables even on a workstation, and far more on CI's disks, where it doubled the PostgreSQL job.
- The PostgreSQL server itself runs with `fsync`, `synchronous_commit` and `full_page_writes` off, in `compose.yaml` and in CI's service alike, because a test database never needs to survive a crash.

It runs all of this on connections of its own, so none of it reaches the kernel's connection or `statementsRun()`:

- One connection to the server carries `DROP DATABASE` and `CREATE DATABASE` (on PostgreSQL through the `postgres` database, with `WITH (FORCE)`).
- One housekeeping connection to the process's database carries the schema build and every wipe, and holds the session settings: on MySQL `foreign_key_checks = 0`, `information_schema_stats_expiry = 0` and 10-second lock timeouts; on PostgreSQL `lock_timeout = '10s'` and `session_replication_role = replica`, which keeps the foreign-key triggers from firing so a wipe deletes tables in any order, as `foreign_key_checks = 0` does on MySQL; it needs a superuser, which the `postgres` user of `compose.yaml` and CI is.

Both stay open for the life of the process, beside the connections the tests hold, which is why a worker holds two or three, and four while a test uses the `secondary` connection. `SYLAMENT_TEST_RUN` keeps two runs' databases apart, not their connections: every concurrent run draws on the server's one connection limit, which is why the `server-gates` skill runs one server suite at a time.

`tests/Infrastructure/Doctrine/ServerDatabaseTest.php` pins the wipe (every table emptied and every identity counter restarted, including one a rolled-back insert moved while its table stayed empty), a worker's name apart from every run's, and the refusal of a URL that names no database.

## How is a database wiped?

- **PostgreSQL:** one `TRUNCATE … RESTART IDENTITY CASCADE` over every table.
- **MySQL:** truncating every table was too slow per wipe, so `ServerDatabase` asks which tables hold rows and `DELETE`s only those. It then resets `AUTO_INCREMENT` to 1 only on the tables whose counter moved.

Both run under the bounded lock timeouts above, so a wipe that meets a lock left by a test fails loudly instead of hanging the run.

## Why does SQLite enforce foreign keys?

MySQL and PostgreSQL refuse a row whose foreign key points nowhere. SQLite accepts it unless foreign keys are switched on. Without the middleware, the default SQLite run would pass tests that fail on both servers, for example a delete by key that orphans a child row.

## Why is a per-platform expectation written out literally?

A helper that computes the expected value for each platform tends to mirror the product's own logic, so it agrees with the product whether the product is right or not. A literal `match (TestPlatform::current())` arm states the fact that was observed on each platform. The facts already pinned this way are recorded in the trail:

- a searched boolean prints `true` on PostgreSQL and `1` elsewhere: `docs/progress/schemas/search-constraint.md`, "A field that holds no character data is cast to text on PostgreSQL";
- the delete by key under enforced foreign keys: `docs/progress/actions/delete-action.md`, "The by-key arm is a DQL delete over the plucked keys";
- the key shapes and the property test: `docs/progress/schemas/record-key.md`, "The shapes the fixtures pin".

A skipped test states its platform fact in the skip message, so the skip says why the premise cannot exist there rather than just that it was turned off.

## How does a maker case keep out of the fixture project?

A maker writes real files, and MakerBundle's root is the kernel's project directory, `tests/Fixtures`, so a maker that finds no path of its own would write into the fixture source tree, which the services glob then registers.
`InteractsWithMakers::mapMakerNamespace()` therefore maps `App\` on the registered Composer loader to `<worker directory>/storage/makers/src`, which is where the shared writer's PSR-4 lookup, and a panel fixture that discovers under that directory, put a class; `TestCase::tearDown()` restores the map and removes `storage/` with it.
A maker whose output is not a class, a template under `twig.default_path`, a theme or a provider under the project directory, takes that directory as a constructor argument, and the case hands it one under `storage/makers/`, so nothing needs an environment of its own.
The guard is a fingerprint of the fixture tree's `src/`, `templates/` and `config/` taken when the case first reaches a maker and compared at teardown, which fails a case that left a file there; `makerTester()` wraps a maker in MakerBundle's own command over the file manager and generator the kernel builds, since `FileManager` is `@internal` and only MakerBundle constructs it.

## Which tests render a support Twig component?

The root suite renders every `<twig:SylamentSupport:…>` tag in `tests/Packages/Support/Twig/Components/`. Each package's tests under `tests/Packages/` render the support components its own templates use, so a change to a support component also runs against those packages' tests.

Which packages reach a component follows whichever package needed it. Derive the current map rather than trusting a written list:

```bash
for c in packages/support/templates/components/*/; do
  n=$(basename "$c")
  echo "$n: $(grep -rlE "SylamentSupport:${n}([^A-Za-z0-9]|\$)" packages/*/templates tests/Packages \
    | sed -E 's#packages/([a-z]+)/templates/.*#\1:templates#; s#tests/Packages/([A-Za-z]+)/.*#\1:tests#' | sort -u | tr '\n' ' ')"
done
```

A hit under a package's `templates/` means that package's tests render the component. So do the tests of every package that renders that package's templates in turn: `panels` renders tables' `Table` partial and forms' controls.

`InputWrapper` is the case to remember: tables' `TextInputColumn` and `SelectColumn` cells render it directly, and `panels` renders the forms controls that compose it, so a change to it runs against the forms, tables and panels tests alike.

## Why does a test that asserts a toast run as a live request?

A notification is a session flash: `Notification::send()` reads the session off the `RequestStack`, and an in-process call on a host object has no request carrying one, so `callMountedAction()` throws `SessionNotFoundException` before it can toast. A test that asserts a toast, or anything the toast's re-render paints, therefore drives the host through `InteractsWithLiveComponents` (`createLiveComponent()` and `call()`). A case that only checks state stays in-process, which is cheaper.

## Which fixtures carry a composite identifier?

Every package that keys a record exercises both composite flavours in a test: two scalar fields, and an association plus a scalar. `OrderLine` (two scalar fields) and `InvoiceLine` (an association plus a scalar) sit in the shared `tests/Fixtures/src/Entity/`. A new by-key site is tested over both.

Panels' composite cases run over the `admin` panel's `OrderLineResource` and `InvoiceLineResource` where those serve, and otherwise over resources of a non-default panel of their own in `tests/Fixtures/src/Panels/`, because `PanelRegistry::getDefault()` answers the first default panel registered, so a second `default()` would change the panel every page built outside a route answers for.

The codec's own shape battery, with a fixture per supported identifier shape, is described in [record-key.md](../progress/schemas/record-key.md#the-shapes-the-fixtures-pin).
