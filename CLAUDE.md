# Sylament

Sylament ports Filament's PHP packages to Symfony: nine bundles under `packages/`, one Composer project, two pnpm workspaces.
`support` is the base. `schemas`, `actions` and `forms` form one dependency cycle (`actions` ⇄ `schemas`, `actions` ⇄ `forms`, `forms` → `schemas`), `tables` builds on all three, `infolists` on `schemas` and `actions`, `notifications` on `actions`, and `panels` composes everything; `widgets` is a placeholder.
A component's status is its row in the port trail; what to build next is decided outside the repository.

## Map

| Path | Holds |
| --- | --- |
| `packages/<pkg>/src/` | `Sylament\<Pkg>\` (PSR-4) |
| `packages/<pkg>/stubs/` | the maker skeletons (`*.stub`), as in Filament |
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
| `docs/public/` | the public docs: `.md` pages, their examples beside them, and in `fixtures/` the classes the examples share |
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

`task --list` shows every command below and the one-liners for the database servers, test-run directories, the site and the sessions in this checkout, from `Taskfile.yaml`; go-task is optional, since each task only runs a script or a one-liner you can copy.

| Task | Command |
| --- | --- |
| everything on SQLite: the root suite, the docs check and the testing pages' tests, PHP-CS-Fixer and Rector dry-runs, PHPStan, Twig lint, dependencies, `composer validate --strict` of every manifest | `composer test` |
| the root suite in parallel, in one process; one package of it, one file of it | `composer test:pest`, `XDEBUG_MODE=off vendor/bin/pest`; `vendor/bin/pest tests/Packages/<Pkg>`, `vendor/bin/pest tests/Packages/<Pkg>/<path>Test.php` |
| MySQL, PostgreSQL: `composer test:pest` on a server | `composer test:mysql`, `composer test:postgresql` (skill: `server-gates`) |
| one tool | `composer test:static` (PHPStan), `test:lint` (PHP-CS-Fixer), `test:rector`, `test:twig`, `test:validate` (manifests) |
| apply Rector, PHP-CS-Fixer and Twig-CS-Fixer | `composer format` |
| regenerate the port-trail indexes | `composer docs:index` |
| compile or check the public docs, run the testing pages' tests; build the site; type-check and bundle its Worker; run it locally | `composer docs:compile`, `docs:check`, `docs:test`; `pnpm --dir apps/website build`; `pnpm --dir apps/website test:types`, `test:bundle` (after the build); `pnpm --dir apps/website exec wrangler dev` (setup: `website/server.md`) |
| build or watch every asset workspace | `pnpm build`, `pnpm watch` |
| TypeScript, Biome check, Biome fix | `pnpm test:types`, `pnpm test:lint`, `pnpm format` |

Read a gate's verdict from its own exit code and summary: run it unpiped, or send its output to a file (`> var/<name>.log 2>&1; echo $?`) and read the summary there, because a pipe into `tail` or `head` returns the last command's status and can cut the summary, so a failed run reads as green.

Stage a new file (`git add -N <file>`) and a deletion (`git rm`) before running the scans, because the scans built on `tests/Architecture/TrackedFiles.php` (trail, instruction files, documentation, rule hook, website icons) read the file list from `git ls-files`: an untracked file is invisible to them and an unstaged deletion is still listed, so a scan answers differently than on CI.

Stage each path as its own argument, never one a `git mv` or `git rm` already staged, and commit only when `git add` exits 0; then read `git show --stat HEAD`, because a path list passed as one word, or one naming a moved file's old path, fails as a whole, and the commit then takes only what was already staged.

Before you `git switch` or `git checkout` a branch in the main checkout, run `task sessions:list` (its one-liner is in `Taskfile.yaml`; yours is your shell's `$PPID`), and when it lists another session, ask Martin first, because a switch moves the HEAD and working tree of every session there.

## Definition of done

- `composer update` run before landing, its fallout fixed in a commit of its own: CI resolves fresh, so a stale `vendor/` hides what CI will fail on (`docs/internals/monorepo.md`).
- `composer test` green.
- `composer test:mysql` and `composer test:postgresql` green at a landing that changes a `.php`, `.twig` or `composer.json` file, or whose `composer update` moved a `doctrine/*` package; an inner loop may stay on SQLite.
- `pnpm test:types` and `pnpm test:lint` green.
- `composer format` applied; no hand-formatting.
- A change to a stylesheet, a template's rendered markup or a controller looked at in a browser before it lands (`browser-pass`, the docs site or `../demo`), because the suite asserts markup and classes, not what renders.
- A change that adds, changes or removes a name an application developer types updates its section in `docs/public/` in the same change, through the `docs-section` skill, when the page that section belongs to exists; a new page is written in a dedicated docs pass, so a feature whose page does not exist yet lands without one.
- Closing a milestone: run the `docs-audit` skill.
- Instruction files current: a change that makes a rule or skill wrong, or sets a convention for files no rule covers, updates or creates the `.claude/rules/` or `.claude/skills/` file in the same change (shape: `.claude/rules/repository/instructions.md`).

## Rule files

Rules in `.claude/rules/` load after any tool call that touches a file their `paths:` match: Claude Code loads them for Read, Edit, Write and a plain single-file view (`cat`, `sed -n`, `grep -n`), and the rule hook (`tests/Architecture/Rules/`) for other Bash commands. A rule arrives after the call that touched its files, so before you create a file, `ls` the folder it goes in: the hook loads the rules covering the files there. A lane in a worktree outside the repo gets none, so its plan task names the rules it reads first, matched by their `paths:` (`grep -r -A8 '^paths:' .claude/rules`).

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
