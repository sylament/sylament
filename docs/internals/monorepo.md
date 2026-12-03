# The monorepo

How the nine bundles share one Composer project, why the two lockfiles are treated differently, what the split to per-package repositories requires, and what the Taskfile lists.

## One vendor through path repositories

The repository root is the only Composer project. Its `composer.json` declares one path repository, `packages/*`, and requires every bundle as `self.version`, so Composer symlinks each package into the root `vendor/` and resolves the whole graph once. The root `autoload` maps only the website: each package's classes load through its own `autoload` from `vendor/sylament/<pkg>`, as in an application. There is one lockfile and one `vendor/`. A `packages/*/vendor/` or `packages/*/composer.lock` is leftover cruft from running Composer inside a package; delete it.

The root package is `sylament/sylament`, and it is also what an application working from a checkout requires. The demo declares two path repositories, `../sylament` and `../sylament/packages/*`, and requires `sylament/sylament` at `@dev`; the root's `self.version` requirements then pull in all nine bundles, and Composer symlinks each one, so an edit in the monorepo is live in the application at once.

Sub-package manifests carry production `require` entries only, meaning their real inter-bundle and third-party dependencies. Every dev tool goes in the root `require-dev`.

## Lockfile policy

The root `composer.lock` is gitignored. This is a library monorepo: resolution floats within the declared constraints, and CI resolves fresh, which is what consumers of the split packages do too. A consequence worth knowing is that two checkouts can resolve different dev-tool versions. CI failures that do not reproduce locally usually come from newer tools or runtime libraries.

So a change runs `composer update` before it lands, not when work starts: an upgrade's fallout (a new Rector or PHPStan finding, a Filament file the trail links moving, a Doctrine feature moving to its own package) then shows up before CI sees it, and lands in a commit of its own rather than mixed into the feature, whose Filament source it would otherwise shift mid-port.

`pnpm-lock.yaml` is committed, because the pinned JavaScript toolchain must rebuild the committed `assets/dist` byte-for-byte. CI checks that it does.

## The split

Each push to `main`, and each tag, is split into read-only per-package repositories under the `sylament` organisation by the `split-monorepo` job in `.github/workflows/ci.yml`. The job runs only after four gate jobs pass: `php` (every check on PHP 8.5, the suite again on 8.6), `php-mysql` and `php-postgresql` (the suite on each platform), and `assets` (the committed `dist` against a fresh build).

The job pushes with `ACCESS_TOKEN`, an environment secret of the `split` environment, whose deployment branches and tags are limited to `main` and tags, because a repository secret is readable by a workflow edited on any pushed branch, and this token publishes what Packagist serves. It is a fine-grained token with access to the nine split repositories only and "Contents: read and write", so a leak cannot reach any other repository; it expires, so it is renewed before its expiry date. Only the two split steps receive it, never the checkout.

The split action copies a package's files over a clone of its split repository and pushes a new commit, so an older run that finished last would publish older code on top of a newer one. The job therefore runs one split per package at a time (a `concurrency` group per package, which queues every waiting split instead of letting a newer one replace it, so a later push never cancels a tag's), and a branch run whose commit `main` has moved past skips its push, as the deploy does, because the newer run publishes that package.

Every package must therefore be self-contained. It declares its own dependencies, because a split repository cannot inherit them through a sibling; `composer test:dependencies` checks each package's PHP against its own manifest ([dependencies.md](dependencies.md#the-dependency-check)). Each package's `.gitattributes` export-ignores `/assets/tsconfig.json` and, where the package has them, `/assets/scripts` and the TypeScript sources under `/assets/src/controllers` and `/assets/src/utils`; `/assets/src/styles` ships, because a custom theme compiles it ([stability.md](stability.md#stylesheet-entries)).

## The Taskfile

A contributor's commands live in three manifests (the root `composer.json` and `package.json`, and `apps/website/package.json`) and in one-liners only a skill or CI named, such as starting the database servers or dropping one run's databases. `Taskfile.yaml` lists them all for `task --list`, each with a description, the frequent ones with a short alias.

It is an index, not their home. Each task runs a script, a tool's own command or a shell one-liner, and CI, `CLAUDE.md` and the skills keep calling the scripts (a skill that needs a one-liner names its task and its copy in the file), so nothing requires go-task: a contributor without it reads the command from the file. That is also why go-task has no row in the [grants table](dependencies.md#third-party-grants), which records what a manifest or the image declares. Moving the commands into the Taskfile would have made go-task a requirement of CI and of every contributor, and `pnpm -r build` needs each workspace's own scripts anyway.

A task carries its script's name, so the docs and the listing share one vocabulary; the root pnpm scripts sit under `assets:`, since `test:lint` already names PHP-CS-Fixer in Composer, and the website's under `site:`. An index drifts when a script is added and its task is not, so `TaskfileTest` fails on a manifest script no task runs. No scan checks that a `task` command named in the instruction files exists, because the browser-pass skill names the demo's own tasks.

## Editing a package manifest

After editing a package's `composer.json`, run `composer update sylament/<pkg>`. A plain `dump-autoload` reads the stale lock metadata that Composer keeps for path packages.

Run it in each checkout separately. Symfony's `ContainerBuilder::willBeAvailable()` decides whether a feature is enabled by reading Composer's `InstalledVersions` runtime metadata. A checkout whose `vendor/composer/installed.json` predates the manifest change keeps such features switched off, and nothing reports it.
