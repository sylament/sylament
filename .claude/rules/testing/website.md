---
paths:
  - "/tests/Website/**"
  - "/tests/Infrastructure/Website/**"
  - "/phpunit.docs-tests.dist.xml"
description: How a test of the docs app boots its kernel, drives a docs host or runs bin/docs, and where the testing pages' tests run.
---
# Docs app test rules

- **Boot a `tests/Website/` host test on the docs app's own kernel through `Infrastructure/Website/DocsKernel`,** because the website's examples must render as a default install does.
- **Run a docs host test that writes, or reads a write back, across requests on a `disableReboot()` client,** because the example file's value keeps the services of the container that first loaded it, so a rebooted kernel leaves its queries on the old database.
- **Drive a docs host whose example queries through the tester's raw `call()` and `set()`, never a helper that hydrates it in the test process (`callAction()`, `assertCanSeeTableRecords()`),** because the last request left that process's database open, so the handover throws.
- **Send a docs host that queries at mount (an entry example bound to a record) its live requests yourself, with the compiled page's signed props,** because the tester mounts it in the test process, whose query leaves the database open for its request.
- **Pair `DocsKernel::useSource()` in `beforeEach` with `DocsKernel::restore()` in `afterEach`,** because `useSource()` sets `KERNEL_CLASS`, `SYLAMENT_DOCS_VAR` and the example class loader for the whole process, so a test that skips `restore()` boots every later test of its worker on the docs kernel.
- **Build a served `prod` kernel in the test process through `DocsKernel::served()`, never `new Kernel($root, 'prod', false)`,** because a container dumps its paths relative to its own file, so a second source root would run the container class the process declared first, and with it the first root's paths.
- **Reset and re-register `ExampleClassLoader` before a served kernel handles a request whose example the process already loaded,** because the loader keeps the example's value with the services of the kernel that first built it, while production serves each request from a process of its own.
- **Point a `bin/docs` subprocess's `SYLAMENT_DOCS_SOURCE` and `SYLAMENT_DOCS_VAR` under `WorkerDirectory::path()`,** so concurrent runs never share a source root, kernel cache or build directory.
- **Write `DocsKernel::fixtures()` into a source root a test builds by hand,** as `useSource()` does, because DoctrineBundle refuses to build the docs kernel on a root without the fixtures' mapping directory.
- **Give a `bin/docs` subprocess `'APP_ENV' => false`,** because `phpunit.dist.xml` sets `APP_ENV=test`, which `bin/docs` would read as the environment, one the docs app does not define, instead of `docs`.
- **Run the tests the testing pages show (`docs/public/*/testing/*.php`) through `composer docs:test`, its own `phpunit.docs-tests.dist.xml` on `Infrastructure/Website/DocsTestsKernel`, never in the root suite,** because they are an application's tests on the docs app's own kernel, not on the fixture kernel and `TestCase` the root suite binds to everything under `tests/`; a test of that kernel's own rulings is a `KernelTestCase` at its mirrored path, listed in that file and skipped by the root suite (`docs/internals/testing.md`).

Background: `docs/internals/testing.md`.
