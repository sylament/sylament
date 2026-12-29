---
paths:
  - "/tests/Packages/**"
  - "/tests/Infrastructure/**"
  - "/tests/Fixtures/src/**"
  - "/tests/Datasets/**"
  - "/tests/TestCase.php"
  - "/tests/TestCaseTest.php"
  - "/tests/Pest.php"
description: How a booted-kernel test drives a live host, a render or a page, and covers the database.
---
# Kernel test rules

## Kinds of test

- **One base class, no `Unit/`/`Integration/` split, no marker:** every test under `tests/Packages/` boots the kernel before it runs (`tests/Pest.php`).
- **`make()` a component that needs the container in the test, a helper's argument or a closure dataset row,** each of which runs after the boot, never in a plain dataset row, which is built when the file loads, before any boot.
- **Call `bootKernel()` only to boot another environment** (`$this::bootKernel(['environment' => 'registered_colors'])`), which replaces the hook's kernel, never to get the container.
- **Behavior is the default kind:** drive a component as its user does, rendering it or calling it, and assert what comes out.
- **Drive a live host through `$this->createLiveComponent()` and the testing API** (`fillForm()`, `callAction()`, `assertFormSet()`), never through UX's `TestLiveComponent` itself, because the tester answers a failed validation as a browser sees it and rethrows any other exception the host threw.
- **Sign a user in through the tester's `actingAs()` with a `Fixtures\Infrastructure\User`** (firewall `main`), because its provider returns that user unchanged on every request, so the roles you built it with hold, with no row to seed. A case that reads the user's name or avatar signs in a `Fixtures\Panels\SignInDesk\NamedUser` (`HasName`, `HasAvatar`) through the browser's `loginUser()`, because that provider returns it unchanged too.
- **On a desk behind a firewall of its own (`config/packages/security.php`), sign in a user of that firewall's provider and name the firewall, a seeded `Account` reloaded first** (`actingAs($this->reload($account), 'account_desk')`), because a live request posts under the page's path, where a user signed in on `main` is a guest and is sent to the login page, and an account page reads the user through the Doctrine manager at its mount, which holds no row the test only seeded.
- **Render a schema component through `$this->renderSchemaComponent()`,** which places it in a schema as a page renders it, so the markup asserted is the markup a page shows; render any other view component through `$this->renderViewComponent()` and a `<twig:>` component through UX's `$this->renderTwigComponent()`, so no area grows a render path of its own, and an area helper that first builds what a component needs (`TablesHelpers::renderSummarizer()`) ends in one of them; how the markup is then asserted is in `testing/scope.md`.
- **Follow `testing/locales.md` in a test that switches locale, reads the default domain or drives a localized host,** which loads only on the fixture catalogues and routes.
- **Open a page through `$this->visit()`,** a GET through its route: any answer but a success rethrows the exception behind it, so a broken page fails with its cause, not an error page's markup, and a redirect, never followed, fails naming its `Location`.
- **Read what the tester's requests left in the session on its own client** (`createLiveComponent(…, client: $client)`, then `$client->followRedirect()` after a redirect, or `$this->visit($uri, client: $client)`): `test.client` is not shared, so `visit()` without `client:` opens a session without the flash or remembered state they left, and a second tester's mount reads none either, since the tester mounts outside any request.
- **Read what a request did from a fixture service through `$this::getContainer()` after the call** (`HookLog`), never from a `LiveProp` kept for the test: the client reboots the kernel before every request after its first, so the container read after a call is the one that call ran in.
- **Read what a live host's mount recorded after the tester's first `render()` and before any call or `set()`** (`HookLog`): the tester mounts only on its first use, in the test's own kernel, and the request after its first reboots that kernel.
- **Drive the actions of a host the test process resolves differently through the tester's raw `call()` and `set()`:** a non-default panel's page whose actions mint a URL of its panel (`EditRecord`'s Cancel link), and a host on a localized route, after `setRouteLocale()`, whose keys are slugged from translated text; `callAction()` and every helper that reads the mounted action (`callMountedAction()`, `fillForm()`, `assertActionMounted()`) resolve it on the host hydrated in the test process, in the default panel and locale.
- **A database test sits in the file of the class whose behavior it pins,** beside that class's other cases, seeds with `$this->seed()`, reads back with `$this->reload()` and `$this->statementsRun()`, counted from the last `seed()` or request, so assert a count within one request; fetches `$this->entityManager()` on every use, never across a request; every test starts on an empty database with fresh ids; the platform comes from the run's environment (`composer test:mysql`), never from the test, save a premise that compares platforms (below).
- **Assert a `src/SecondaryEntity/` record's writes through its rows** (`$this->reload()`, or a repository from `$this->entityManagerFor()`), never through `$this->statementsRun()`: `seed()` and `reload()` go through the manager that maps the record's class, but the count reads the default connection alone, so a write through the `secondary` manager never shows in it, and an empty count there proves only that the default connection ran nothing.
- **The platform rule.** A database test runs on SQLite, MySQL and PostgreSQL, or is skipped by premise with `->skip(<condition>, '<the platform fact>')`, and a differing expectation is written literally per platform with `match (TestPlatform::current())`, never computed by a helper that mirrors the product and would agree with it either way.
- **Compare aggregates through `DriverValues::numeric()` and fail a write on purpose with `FailingWrite::afterDeletes()` (`afterUpdates()` for an update, `afterJoinTableDeletes()` for a many-to-many's join table),** since each covers the platform differences a hand-written version misses.
- **A test that adds a trigger or helper table on a server** registers its removal with `ServerDatabase::cleanUpBeforeNextWipe()`, as `FailingWrite` does; a wipe empties tables and drops nothing.
- **A premise that compares platforms takes `$this->platformEntityManager()`,** the one manager whose platform the test names (SQLite in memory, or MySQL or PostgreSQL for platform reads, its connection never opening).
- **A case that needs a second manager beside the world's takes `platformEntityManager()`'s SQLite one,** or, when a live request must write through a manager the registry never serves, a fixture service building it over the world's connection (`Actions\SecondManager`).
- **A case whose record class another registry-served manager maps uses an entity of `src/SecondaryEntity/`** and reaches its manager with `$this->entityManagerFor()`.
- **Drive a maker through `$this->registeredMakerTester('make:…')` (the command MakerBundle's kernel registers) or `$this->makerTester(new MakeXCommand(…))` (built by hand, over the file manager and generator the kernel builds), and call `$this->mapMakerNamespace()` first,** which maps `App\` to `makerProject()` on the Composer loader and fails the case at teardown when a file appeared under `tests/Fixtures`: the root suite maps no `App\` and MakerBundle's root is the fixture project, so a maker that resolves no path of its own would write there.
- **Hand a maker that writes a template, a theme or a provider its directory under `makerProject()` as a constructor argument, never `%twig.default_path%`,** which is the fixture project's `templates/`.

Background: `docs/internals/testing.md`.
