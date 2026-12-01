---
name: demo
description: Use when verifying a feature in a browser through the peer demo app at ../demo, an unofficial scratch space.
---
# The peer demo

`../demo` is a separate git repo that consumes this monorepo through symlinked path repositories, so a code change here is live there at once. Run every command below from `../demo`, and commit demo changes in that repo, never here.

The demo is an unofficial scratch space for checks the docs previews cannot make, such as server round-trips: no change owes it a card, its existing cards stay as they are, and a card you add is optional scratch.

## 1. Read the map

Read `../demo/CLAUDE.md` first. It holds the layout, the card bases and templates, the structure of the `/admin`, `/studio` and `/desk` panels, the app-owned configuration, the commands and the test buckets. It does not load by itself from a session started in this repo.

## 2. Sync and start

1. After changing any `packages/*/composer.json` here, run `composer update "sylament/*"` in `../demo`; path packages' metadata is read from the lock, so the change is invisible until you do.
2. `task up` starts the docker Postgres, the Symfony server and the proxy.
3. `task seed` migrates the **dev** database and seeds it. Run it before every browser pass: `task test` migrates only the test database, so a dev database behind a new migration fails with `SQLSTATE[42703] column … does not exist`, which looks like a code defect and is not one.
4. `task css:watch` keeps Tailwind rebuilt while you edit templates; without a TTY run `symfony console tailwind:build` instead, because the watcher stops there while a one-off build still rebuilds the CSS.
5. On macOS 27, re-sign the demo's pinned Tailwind 4.1.11 binary with `codesign --force -s - var/tailwind/v4.1.11/tailwindcss-macos-arm64` before the first build, because macOS 27 kills it (exit 137) until it is re-signed; 4.3.4 and later run without it.
6. Run database tools through the Symfony CLI (`symfony console …`, `symfony php vendor/bin/phpunit`), which injects the docker database's random host port.
7. To use a controller the demo has not met yet, run `composer update "sylament/*"` in `../demo`: Flex's sync adds the new controller to `assets/controllers.json` even when Composer reports nothing to modify (and drops undeclared entries), where StimulusBundle registers only what that file lists. `sylament:install` adds it too, but it rewrites `importmap.php`, where the demo may hold uncommitted changes, and needs the network.

## 3. Verify in a browser

1. Find the URL: `symfony server:status` prints the local port, which is 8000 only when no other project holds it; `https://sylament.wip` works through the Symfony proxy in a browser that uses its PAC.
2. Use the Playwright MCP headless against `https://127.0.0.1:<port>`, never Claude in Chrome, which Martin keeps out of this repo's browser checks; the `.wip` domain does not resolve without the proxy's PAC.
3. After editing a demo PHP class mid-pass, wait a few seconds and make one warm-up request: opcache revalidates every 2 seconds (`opcache.revalidate_freq`), so the first request can still run the old code.
4. When counting live requests, scope the count to the card under test by its `data-live-name-value`: the tables page carries a polling card (`LazyLoadedTableCard`, `poll('10s')`) that adds requests of its own.
5. If a CLI database command hangs with "could not initiate GSSAPI security context", prefix it with `PGGSSENCMODE=disable`; libpq's GSSAPI negotiation against the docker Postgres can stall each connect for about a minute, in a sandboxed shell or after a VPN left a Kerberos realm behind.
6. When done, delete `.playwright-mcp/` and any response-body files the Playwright MCP saved in this repo's root. Both repos gitignore `.playwright-mcp`, so this is cleanup, not a commit guard.

## 4. Reset

`symfony console app:demo:seed --fresh` truncates and reseeds, which undoes what cards over `query()` and the admin pages wrote during the pass.
