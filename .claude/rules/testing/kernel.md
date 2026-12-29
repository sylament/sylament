---
paths:
  - "/tests/Fixtures/config/**"
  - "/tests/Fixtures/src/Kernel.php"
description: How the fixture kernel is configured, in one file per extension, with its route order, environments and logger.
---
# Fixture kernel rules

- **Configure through files, one per extension:** `config/packages/<extension>.php`, `config/packages/<env>/*.php`, `config/services.php` and `config/routes/*.php`, the layout `MicroKernelTrait` imports; an area's own extension settings go in `config/packages/<area>.php`, and shared defaults stay in `<extension>.php`; the `Kernel` keeps only the bundle list, the project directory (`getProjectDir()`), the writable paths, the kernel parameters it adjusts (`getKernelParameters()`), the component-list and manager-injection passes, the compile-only read (`getCompiledContainer()`) and the route order.
- **Keep every area's firewalls and `access_control` rules in `config/packages/security.php`, the exception to a file per area, and put a new firewall above `main`,** because SecurityBundle refuses either key split over two files, and `main` has no `pattern`, so a firewall below it never matches.
- **Keep the route order:** `routes/live_component.php` (live routes under `/_components`), then the panel route loader, then every other `routes/*.php`; the kernel imports them in that order, not by name.
- **Prefix the panel route loader's import on its own expression** (`/en` in `prefixed_panel_routes`, `/en` and `/fr` in `localized_panel_routes`), never through a variable holding it: `ImportConfigurator` adds its routes when it is destroyed, so a held one lands after the next import.
- **Register every bundle in every environment.** An environment exists only for a configuration value that would change what other tests observe, is named after what it varies, and keeps its files in `config/packages/<env>/`, save a route import's prefix, which `configureRoutes()` branches on; it never changes the bundle list.
- **Leave the `logger` service as `config/services.php` sets it,** a `Logger` at `emergency`: FrameworkBundle's fallback prints every error a request logs to stderr, and the tester logs each exception it rethrows, so any other level or a file is noise nothing reads.

Background: `docs/internals/test-infrastructure.md`.
