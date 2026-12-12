---
name: browser-pass
description: Use when checking a change in a browser, on the docs site under wrangler dev or against stored data in the peer demo app at ../demo.
---
# Browser pass

Two routes: the docs site for a `docs/public/` page and its previews, and the peer demo for what a preview cannot show, such as a stored upload, a signed-in user or data that outlives a page reload. Drive either with the Playwright MCP headless, never Claude in Chrome, which Martin keeps out of this repo's browser checks.

## The docs site

1. Have Docker running and a gitignored `apps/website/.dev.vars` holding `APP_SECRET=sylament-docs-development` and `LOCAL_DEV=1`.
2. Build and serve: `composer docs:compile && pnpm --dir apps/website build && pnpm --dir apps/website exec wrangler dev`. `wrangler dev` is a server, not a gate: start it in the background, wait until `curl` gets a 200 from `/docs/`, and stop it when the pass is done. Never check a static copy of the build instead, because it has no backend and its previews answer nothing. Stop `wrangler dev` before you rebuild the site and start it again after the build, because a rebuild while it watches `dist` can reload on Astro's temporary `.prerender` chunk (over 25 MiB) and stop with "Asset too large".
3. On every page you added or changed, check that the console shows no errors or unhandled rejections, that each interaction the page claims works, and click every button a preview shows, because a button can render and still answer 500 on a click.
4. When done, delete `var/playwright-mcp/`, where `.claude/settings.json` sends the Playwright MCP's screenshots, logs and saved responses.

### When the Playwright MCP is held

When the Playwright MCP misses its 30-second connect window at session start, ask Martin for an `/mcp` reconnect early, rather than reporting the look as owed. When it answers "Browser is already in use", because another session holds its browser, or still does not connect, drive headless system Chrome from a script of your own:

1. Serve on ports no other session holds, `pnpm --dir apps/website exec wrangler dev --port <free> --inspector-port <free>`, because two `wrangler dev` runs on the default ports collide.
2. Write the script as an ES module in the session's scratchpad, never in the repository. Import `chromium` from the `playwright-core` that the MCP's `npx` run left in the npm cache (`~/.npm/_npx/<hash>/node_modules/playwright-core/index.mjs`, by its `file://` URL, since Node resolves no bare specifier from the scratchpad), and start it with `chromium.launch({ channel: 'chrome' })`, which runs the installed Google Chrome and downloads no browser.
3. Before loading a page, subscribe to its `console` messages of type `error`, its `pageerror` events and every `response` with a status of 400 or above; load it with `waitUntil: 'networkidle'`.
4. Click each visible button of every inline preview (`.sy-docs-preview`) and of every page example's frame (`page.frameLocator('iframe.sy-docs-frame')`), wait for the network to settle after each click, then script whatever else the page claims, such as filling a field or confirming a modal.
5. Print what happened per page and read it against what the page claims, because the script cannot tell a promised answer from a defect: a 422 on a `submit` request is validation refusing an invalid form.

## In either route

- **Record what you saw per observable, never a bare pass or fail,** so the reader sees which claim each check covered; run a pass for any user-facing JavaScript or form change, because it catches what tests and reviews miss, such as FilePond's transform handing the upload seam a `Blob` where it expects a `File`.
- **Select the modal as `dialog.sy-modal`,** because it carries no `role` and `[role="dialog"]` matches the profiler toolbar; screenshot a top-layer `<dialog>` instead of reading its layout, because its `offsetParent` is `null` and its `::backdrop` reads transparent.
- **Click a forms toggle on `.sy-fo-toggle-track`,** because its input sits under the track.
- **Expect Escape in `input[type=search]` to clear it natively,** as in Filament, and a live 422 to log a console error; neither is a defect.
- **Force a layout read (`void document.documentElement.offsetHeight`) after toggling a theme class,** before trusting a `color-mix()` style or a screenshot.
- **Type with `pressSequentially()` where a `beforeunload` prompt matters,** because `fill()` grants no user activation, so no prompt appears; select-all on macOS is `Meta+A`, and a screenshot takes an absolute scratchpad path.
- **Log a live request's body through a `window.fetch` wrapper in `addInitScript()`,** because live-component bodies are multipart, which `request.postData()` does not show.

## The peer demo

`../demo` is a separate git repo that consumes this monorepo through symlinked path repositories, so a code change here is live there at once. Run every command below from `../demo`, and commit demo changes in that repo, never here.

The demo is an unofficial scratch space for checks the docs previews cannot make, such as a stored upload or a signed-in user: no change owes it a card, its existing cards stay as they are, and a card you add is optional scratch.

### 1. Read the map

Read `../demo/CLAUDE.md` first. It holds the layout, the card bases and templates, the structure of the `/admin`, `/studio` and `/desk` panels, the app-owned configuration, the commands and the test buckets. It does not load by itself from a session started in this repo.

### 2. Sync and start

1. After changing any `packages/*/composer.json` here, run `composer update "sylament/*"` in `../demo`; path packages' metadata is read from the lock, so the change is invisible until you do.
2. `task up` starts the docker Postgres, the Symfony server and the proxy.
3. `task seed` migrates the **dev** database and seeds it. Run it before every browser pass: `task test` migrates only the test database, so a dev database behind a new migration fails with `SQLSTATE[42703] column … does not exist`, which looks like a code defect and is not one.
4. `task css:watch` keeps Tailwind rebuilt while you edit templates; without a TTY run `symfony console tailwind:build` instead, because the watcher stops there while a one-off build still rebuilds the CSS.
5. On macOS 27, re-sign the demo's pinned Tailwind 4.1.11 binary with `codesign --force -s - var/tailwind/v4.1.11/tailwindcss-macos-arm64` before the first build, because macOS 27 kills it (exit 137) until it is re-signed; 4.3.4 and later run without it.
6. Run database tools through the Symfony CLI (`symfony console …`, `symfony php vendor/bin/phpunit`), which injects the docker database's random host port.
7. To use a controller the demo has not met yet, run `composer update "sylament/*"` in `../demo`: Flex's sync adds the new controller to `assets/controllers.json` even when Composer reports nothing to modify (and drops undeclared entries), where StimulusBundle registers only what that file lists. `sylament:install` adds it too, but it rewrites `importmap.php`, where the demo may hold uncommitted changes, and needs the network.

### 3. Verify in a browser

1. Find the URL: `symfony server:status` prints the local port, which is 8000 only when no other project holds it; `https://sylament.wip` works through the Symfony proxy in a browser that uses its PAC.
2. Point the Playwright MCP at `https://127.0.0.1:<port>`; the `.wip` domain does not resolve without the proxy's PAC.
3. After editing a demo PHP class mid-pass, wait a few seconds and make one warm-up request: opcache revalidates every 2 seconds (`opcache.revalidate_freq`), so the first request can still run the old code.
4. When counting live requests, scope the count to the card under test by its `data-live-name-value`: the tables page carries a polling card (`LazyLoadedTableCard`, `poll('10s')`) that adds requests of its own.
5. If a CLI database command hangs with "could not initiate GSSAPI security context", prefix it with `PGGSSENCMODE=disable`; libpq's GSSAPI negotiation against the docker Postgres can stall each connect for about a minute, in a sandboxed shell or after a VPN left a Kerberos realm behind.
6. When done, delete `var/playwright-mcp/` in this repo, where `.claude/settings.json` sends the Playwright MCP's output; it is gitignored, so this is cleanup, not a commit guard.

### 4. Reset

`symfony console app:demo:seed --fresh` truncates and reseeds, which undoes what cards over `query()` and the admin pages wrote during the pass.

### 5. Demo traps

- **Set `TEST_TOKEN=<tag>` before `doctrine:database:drop --env=test`,** because without it the drop takes the real `app_test`; restore that with `doctrine:database:create --env=test`, `doctrine:migrations:migrate --env=test`, then `task test`.
- **Remove `var/cache/test` after adding pages or routes in a demo clone,** because the test kernel keeps its compiled routes.
- **Run the demo's PHPUnit as `PGGSSENCMODE=disable XDEBUG_MODE=off symfony php vendor/bin/phpunit …`,** because with Xdebug on the Showcase bucket runs past 600 seconds, and without the GSS prefix every test errors as in §3.5.
- **Reorder FilePond with the real mouse API,** because `dragTo()` is a no-op there, and keep upload files under the MCP's allowed roots.
- **Check a live card with the demo's `createLiveComponent()` functional test when no browser tool connects.**
- **Fix the cause when a monorepo type widening re-words an entry of the demo's PHPStan baseline, and drop the entry; never add one,** because the gate then fails on an old, unchanged error.
- **Run `docker compose ps` in `../demo` before deciding who started a service, never `docker ps | head`,** because a truncated listing can hide Martin's own containers.
