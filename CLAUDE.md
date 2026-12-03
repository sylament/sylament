# Sylament

Sylament ports Filament's PHP packages to Symfony: nine bundles under `packages/`, one Composer project, two pnpm workspaces.
`support` is the base. `schemas`, `actions` and `forms` form one dependency cycle (`actions` ⇄ `schemas`, `actions` ⇄ `forms`, `forms` → `schemas`), `tables` builds on all three, `notifications` on `actions`, and `panels` composes everything; `infolists` and `widgets` are placeholders.
A component's status is its row in the port trail; what to build next is decided outside the repository.

## Map

| Path | Holds |
| --- | --- |
| `packages/<pkg>/src/` | `Sylament\<Pkg>\` (PSR-4) |
| `packages/<pkg>/templates/` | Twig: `components/` are `<twig:>` tags, `partials/` are rendered from PHP |
| `packages/<pkg>/assets/` | pnpm workspace `@sylament/<pkg>`; `dist/` is committed |
| `packages/<pkg>/translations/` | its catalogues: `<domain>+intl-icu.en.yaml` under Filament's keys |
| `tests/` | the root Pest suite, `Sylament\Tests\` (PSR-4): one kernel and one base class for every package |
| `tests/Packages/`, `tests/Website/` | the tests of each package and the website, mirroring its `src/` |
| `tests/Fixtures/` | its kernel and per-area fixtures, laid out as a Symfony app |
| `tests/Infrastructure/` | the machinery every test shares, and in `{Doctrine,PHPUnit}/` the Doctrine rig (dev-only) |
| `tests/Architecture/` | the repository scans, the translation gates, the rule hook and the port-trail tools |
| `vendor/filament/` | Filament's source |
| `docs/progress/` | the port trail: status and reasoning per component |
| `docs/internals/` | the reasoning behind the rules, and the dev-only infrastructure |
| `docs/public/` | the public docs: `.md` pages, their examples beside them |
| `apps/website/` | the website (`Sylament\Website\`): compiler, served kernel, Worker, image, Astro + Starlight `shell/` |
| `brand/` | the logo: SVGs (`*-currentcolor.svg` for code), PNGs, favicons; the mascot |

## Rules for every task

Two principles outrank every rule below; their tests and worked cases are in `docs/internals/principles.md`.

- **Symfony idiom behind Filament's API.** Keep what the user types, and build what is behind it the Symfony way: a dependency arrives through the constructor or `#[Required]`, never a facade, service locator, global or static reach into a service, and no API hides from PHPStan (`__call()`, magic properties), because a Laravel mechanism does not become acceptable by arriving through Filament; a Laravel name is fine.
- **The ecosystem before invention.** Use a Symfony package, wrap it when its API differs from ours, or add only the piece it lacks beside it, because its maintainers then carry the rest; replace one only for a named, checkable gap.

1. **Filament first.** Read `vendor/filament/<pkg>` before designing, and keep its public class, method and trait names and its closure-injection parameter names; translate only idioms (Eloquent → Doctrine, Livewire → UX LiveComponent, Blade → Twig, `Htmlable` → `Twig\Markup`, `__()` → an injected translator). A rename passes the gate in `docs/progress/renames.md` first.
2. **Dependencies.** Build on what the Symfony team maintains, the stack it sits on (Twig, Doctrine) and established tooling (Pest, PHPStan); outside that circle, write our own runtime code, but use a well-known dev tool rather than a check of our own. `symfony/*` packages are pre-approved; any other vendor needs explicit sign-off first. Each package declares what its own `src/` and `templates/` use, because the split publishes every package alone.
3. **One Composer project.** Never run `composer install` inside `packages/*`: there is one root `vendor/`. After editing a package's `composer.json`, run `composer update sylament/<pkg>` in each checkout, since features gated on Composer's runtime metadata stay off until you do.
4. **Static analysis.** PHPStan runs at level max and shipped `src/` carries no inline `@phpstan-ignore`: fix the cause, and put an error that genuinely cannot be fixed in a baseline file, where it is counted and reviewable.
5. **Comments** state only what the code cannot. Reasoning belongs in `docs/progress/` or `docs/internals/`; never delete reasoning that has no home there yet.
6. **Name arguments** instead of padding defaults to reach a later parameter, in PHP and in Twig.
7. **Reuse before writing.** Check `packages/support/src/helpers.php` before writing Laravel-helper-shaped code, and prefer the construct the language or library ships over manual mechanics.
8. **Same change:** a feature lands with its `docs/progress/` entry.

## Commands

| Task | Command |
| --- | --- |
| everything on SQLite: the root suite, the docs check, PHP-CS-Fixer and Rector dry-runs, PHPStan, Twig lint, dependencies | `composer test` |
| the root suite in parallel, in one process; one package of it, one file of it | `composer test:pest`, `XDEBUG_MODE=off vendor/bin/pest`; `vendor/bin/pest tests/Packages/<Pkg>`, `vendor/bin/pest tests/Packages/<Pkg>/<path>Test.php` |
| MySQL, PostgreSQL: `composer test:pest` on a server | `composer test:mysql`, `composer test:postgresql` (skill: `server-gates`) |
| one tool | `composer test:static` (PHPStan), `test:lint` (PHP-CS-Fixer), `test:rector`, `test:twig` |
| apply Rector, PHP-CS-Fixer and Twig-CS-Fixer | `composer format` |
| regenerate the port-trail indexes | `composer docs:index` |
| compile or check the public docs; build the site; run it locally | `composer docs:compile`, `docs:check`; `pnpm --dir apps/website build`, `pnpm --dir apps/website exec wrangler dev` (setup: `public-docs.md`) |
| build or watch every asset workspace | `pnpm build`, `pnpm watch` |
| TypeScript, Biome check, Biome fix | `pnpm test:types`, `pnpm test:lint`, `pnpm format` |

## Definition of done

- `composer update` run before landing, its fallout fixed in a commit of its own: CI resolves fresh, so a stale `vendor/` hides what CI will fail on (`docs/internals/monorepo.md`).
- `composer test` green.
- `composer test:mysql` and `composer test:postgresql` green at a landing that changes a `.php`, `.twig` or `composer.json` file, or whose `composer update` moved a `doctrine/*` package; an inner loop may stay on SQLite.
- `pnpm test:types` and `pnpm test:lint` green.
- `composer format` applied; no hand-formatting.
- Public docs are written in dedicated passes, never with the feature: a feature lands without a `docs/public/` page, and a change that makes an existing page wrong fixes it.
- Closing a milestone: run the `docs-audit` skill.
- Instruction files current: a change that makes a rule or skill wrong, or sets a convention for files no rule covers, updates or creates the `.claude/rules/` or `.claude/skills/` file in the same change (shape: `.claude/rules/instructions.md`).

## Rule files

Rules in `.claude/rules/` load after any tool call that touches a file their `paths:` match: Claude Code loads them for Read, Edit, Write and a plain single-file view (`cat`, `sed -n`, `grep -n`), and the rule hook (`tests/Architecture/Rules/`) for other Bash commands. A rule arrives after the call that touched its files, so read it before you create a file it covers. A lane in a worktree outside the repo gets none, so its plan task names the rules it reads first.

| File | Paths | Covers |
| --- | --- | --- |
| `bundles.md` | `packages/*/src/*Bundle.php`, `packages/*/src/DependencyInjection/**` | How a bundle wires its services, config tree, asset path and components. |
| `catalogues.md` | `packages/*/translations/**` | How translation catalogues are named and keyed, which domains a package names, validator messages. |
| `ci.md` | `/.github/**` | How the CI workflow pins its actions and scopes its secrets. |
| `colors.md` | `packages/*/src/Colors/**`, `packages/support/src/Twig/Extension/ColorExtension.php` | How a colour is named, how a contrast policy picks its shade, and how policies register. |
| `css.md` | `packages/*/assets/src/styles/**` | How component stylesheets are written, scoped and coloured, and what the CSS build generates. |
| `docs.md` | `/docs/progress/**`, `/docs/internals/**` | Where documentation lives, and the rules every docs file follows. |
| `frontend.md` | `packages/*/assets/**/*.{ts,mjs,json}`, `packages/*/assets/dist/**`, `/package.json`, `/pnpm-workspace.yaml`, `/tsconfig.base.json`, `/biome.json` | TypeScript, the asset workspaces, the JS build, and how controllers and libraries ship. |
| `instructions.md` | `/CLAUDE.md`, `/.claude/**` | How instruction files are placed, scoped, sized and kept free of history. |
| `makers.md` | `packages/*/src/Commands/**` | How a maker keeps its runs apart, what its stubs may call and how it refuses an unported option. |
| `manifests.md` | `/composer.json`, `packages/*/composer.json`, `packages/*/assets/package.json`, `packages/*/.gitignore`, `/apps/website/{package.json,docker/Dockerfile}` | What manifests and ignore files declare, require versus suggest, and deliberate omissions. |
| `panels.md` | `packages/panels/src/**/*.php` | How a shipped panel page or relation manager declares itself a live component. |
| `php.md` | `packages/*/src/**/*.php` | How shipped PHP is written, from closure evaluation and typing to traits, identity and comments. |
| `public-docs.md` | `/docs/public/**`, `/apps/website/**` | How docs pages, their examples, previews and the site shell are written. |
| `security.md` | `packages/*/src/{Columns,Components,Concerns,Filters,Query,State,Uploads}/**`, `packages/actions/src/*.php`, `packages/panels/src/{Pages,Resources,Twig/Components}/**` | What code that reads a live request may trust, and how it resolves what the client names. |
| `stability.md` | `packages/*/src/**`, `packages/*/templates/**`, `packages/*/assets/src/**`, `packages/*/translations/**` | What each shipped surface promises extenders, and how names are marked and deprecated. |
| `test-database.md` | `/tests/Fixtures/src/Entity/**`, `/tests/Fixtures/src/SecondaryEntity/**`, `/tests/Infrastructure/Doctrine/**`, `/tests/Fixtures/src/*/Doctrine/**`, `/tests/Fixtures/config/packages/*.php` | The root suite's database, entities and Doctrine fixtures, statement counts and cleanup. |
| `test-infrastructure.md` | `/tests/Fixtures/**`, `/tests/Infrastructure/**`, `/tests/TestCase.php`, `/tests/TestCaseTest.php`, `/tests/Pest.php`, `/phpunit.dist.xml` | The root suite's kernel, configuration, fixture areas, writable paths and run isolation. |
| `test-kinds.md` | `/tests/Packages/**`, `/tests/Infrastructure/**`, `/tests/Fixtures/src/**`, `/tests/Datasets/**`, `/tests/TestCase.php`, `/tests/TestCaseTest.php`, `/tests/Pest.php` | How a booted-kernel test drives a live host, a render or a page, and covers the database. |
| `test-locales.md` | `/tests/Fixtures/translations/**`, `/tests/Fixtures/config/routes/*.php` | Fixture translation domains, per-locale overrides, default-domain keys and localised routes. |
| `test-scope.md` | `/tests/Packages/**`, `/tests/Fixtures/src/*/Selectors.php` | How much a package test covers, how it asserts a render, and what never gets a test. |
| `testing-api.md` | `packages/*/src/Testing/**` | How a testing-API helper is ported, its visibility and status, and its package guards. |
| `tests.md` | `/tests/**` | Where a root-suite test lives, and what every test file follows. |
| `trail.md` | `/docs/progress/**` | How a port-trail file is shaped, where status lives, what it owns, and how it is written. |
| `twig.md` | `packages/*/templates/**` | Template layout, component invocation, props and attributes in the bundles' templates. |
| `website-server.md` | `/apps/website/**`, `/docs/public/**/*.php`, `/.dockerignore` | What the stateless docs server may do, and what reaches it. |

## Where a new fact goes

| It is… | It goes to |
| --- | --- |
| needed by every task | this file |
| about certain files | the `.claude/rules/` file whose `paths:` cover them, or a new one |
| a multi-step procedure | `.claude/skills/<name>/SKILL.md` |
| a reason, an alternative, history | `docs/progress/` or `docs/internals/` |
| a component's status | its row in `docs/progress/` |
| a plan, a backlog, what to build next | outside the repository |
| a how-to for application developers | its page in `docs/public/` |
