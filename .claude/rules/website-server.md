---
paths:
  - "/apps/website/**"
  - "/docs/public/**/*.php"
  - "/.dockerignore"
description: What the stateless docs server may do and what reaches it, and how the compiler's kernel, the head contract and the shell are kept.
---
# Website server rules

- **Keep the server stateless:** no stored session, cookie, database that outlives its request, or write outside the cache directory, because any container of the pool answers any request and a cold one starts with nothing; each request builds its own in-memory database from the docs fixtures on its first query, and the request-scoped in-memory session and the subscriber that strips every cookie keep `Notification::send()` working without storing anything.
- **Replay into a request's database only what its host's signed `writes` prop carries, and only an `INSERT`, `UPDATE` or `DELETE` on a table the docs entity manager maps, recorded once its transaction committed, and refuse the write that would take the log past 16 KiB,** because the prop is all a preview keeps between requests, a statement the database undid would shift every later id, and the body must stay under the Worker's 64 KiB.
- **Use in an example only what a `--no-dev` install carries,** never a package only the root's `require-dev` holds (`league/commonmark`, `symfony/security-core`), because the image installs nothing else: such an example compiles and passes every gate in a development checkout while every interaction on its host answers 500.
- **Call a root `require-dev` library (`nikic/php-parser`, `league/commonmark`) only on a path the compile alone takes, never one a live request reaches:** the image lacks it, so the served kernel registers the compiled class map (`ExampleClassLoader::registerMap()`) instead of parsing.
- **Check a running server with `apps/website/bin/smoke <base-url> <build-dir>`,** which re-renders every compiled live root, fetches one panel route and creates an author through the `author` select of `forms/select/create-option-form`, expecting 200 and no `Set-Cookie`, the author back with the returned props and gone with the compiled ones; CI runs it against the image it built and against the public site after each deploy, and `--health` is for a server whose `/health` is reachable, which the public site's never is.
- **Run a change to `worker/` or `wrangler.jsonc` under `pnpm --dir apps/website exec wrangler dev` before landing it,** because no gate bundles or type-checks the Worker, so CI meets it first in the deploy after the merge to `main`; a change to `docker/` is replayed by CI's `website` job, which builds the image and runs the smoke against it.
- **Write an example as server code:** no I/O, network, environment, filesystem or global state, because the container loads it on every live request, so a stray read or call runs in production.
- **Load an example file only through `ExampleClassLoader::requireOnce($file, $sourceRoot)`,** which refuses a missing file or a path outside the source root with a 400, because the `example` prop of a live request names the file and a forged one must not include any other PHP file of the image.
- **Take a secret only from the environment, never commit or log one, and give `prod` no default for it:** the container receives `APP_SECRET` alone, from the Worker, and the compile reads the same variable, so a second source would sign pages the server then refuses, and a default in the repository would let anyone sign a forged prop.
- **Give the container no outbound network** (`enableInternet: false`), and never write code that needs one, because nothing a request runs may reach out or leak what it holds.
- **Add a backend path to the Worker's allowlist and to `run_worker_first` in `wrangler.jsonc` one path at a time, never as a catch-all,** since everything the Worker forwards reaches PHP; `/health` is the Worker's readiness probe and is never routed from outside.
- **Keep `/docs/*` and `/docs.md` Worker-first for GET and HEAD only, and never forward one to the backend:** static assets cannot choose a file by a header, so the Worker answers a page's URL with its Markdown copy when `Accept` ranks `text/markdown` at least as high as HTML, and a copy at its page's URL with `.md` in place of the trailing slash, where an overview's `index.md` is not; `llms.txt` promises both.
- **Set a Markdown copy's headers in the Worker and a fixed header of any other static file in `shell/public/_headers`,** because a copy's canonical page is computed from its path, which a `_headers` rule cannot do.
- **Set every forwarded header the front controller trusts in the Worker, overwriting what the client sent** (`X-Forwarded-For` from `CF-Connecting-IP`): the app trusts them from any address, so a header the Worker leaves through lets a client choose its own.
- **Keep debug off in `prod`** and answer errors with a generic page (a 400 or 413 says "Reload the page to start again.", from `apps/website/templates/bundles/TwigBundle/Exception/`), because a stack trace on a public URL shows the code and its paths.
- **Leave the pool size (`POOL_SIZE` in `worker/index.ts`) to the owner:** Cloudflare sets no spend cap on containers, so the pool times one `basic` instance is the only cost bound.
- **Commit every `heroicons:*` icon shipped code can render under `apps/website/assets/icons/heroicons/`:** the server has no network to fetch one, so an interaction drawing an uncommitted icon answers 500 while every compiled page looks fine; `WebsiteIconCoverageTest` fails on a missing one.
- **Keep `LOCAL_DEV` in the gitignored `apps/website/.dev.vars` for `wrangler dev` only, never as a Worker var or secret:** it turns off the `eu` jurisdiction, which workerd lacks, and set in production it would drop the pin.
- **Keep the image's build-context allowlist in the root `.dockerignore`,** because wrangler builds with the Dockerfile on stdin, so BuildKit reads only the context root's ignore file and never one beside the Dockerfile.

## The compiler and the shell

- **The compiler lives in `apps/website/` (`Sylament\Website\`) and renders examples through its own kernel, a default install of Sylament's bundles, never the root suite's fixture kernel;** the fixture kernel overrides templates and draws placeholder icons, and a preview must show what an application renders. Configure it only as an application would.
- **Keep the head contract in its order, written once by `AssetWriter`:**
  1. `<style>@layer starlight, properties, theme, base, components, utilities;</style>`, without which Starlight's later layers override Sylament's previews;
  2. the importmap from `apps/website/config/importmap.php`, which must map `@symfony/ux-live-component`, because support's live-host module imports it and a missing entry stops every controller;
  3. support's `index.css` and `fonts.css`;
  4. the bootstrap module, which registers UX's `live` controller, then every controller a package's `symfony.controllers` declares (the file upload's excepted) under its StimulusBundle identifier, wakes the backend once when the document holds a live root, bridges Starlight's `data-theme` to Sylament's `.dark`, and clears the state a `submit` preview printed at the first write to that preview's model (UX's `model:set` hook).

  The compiler writes it to `head.json`, which `shell/astro.config.mjs` hands to Starlight, and into every frame with Sylament's own layer order.
- **Never write a sidebar entry in the shell:** the compiler writes `sidebar.json` from `docs/public/navigation.yaml`, and `shell/astro.config.mjs` only reads it and hands it to Starlight, so an entry added there would be missing from `llms.txt`.
- **Map every bare specifier a dist file imports in `config/importmap.php`:** a third-party library as an exact-version jsDelivr `+esm` URL, `@symfony/ux-live-component` and `@sylament/support` as their copies under `/sylament/`; `ImportmapTest` fails on a missing one.
- **Never add Starlight's Tailwind plugin:** its layer order reuses Sylament's Tailwind layer names; the look goes in through Starlight's variables in `shell/src/styles/docs.css`, which reads the tokens in `tokens.css`, with as few rules and component overrides as possible.
- **Keep `shell/src/components/PageTitle.astro`, the shell's one component override, a wrapper:** it renders Starlight's own title, then the link and the copy button of the page's `markdownUrl` frontmatter and the tags of its `featureTags`, which the compiler writes and `shell/src/content.config.ts` declares, because Starlight's schema drops an undeclared key, and a replaced shell only renders or ignores a key.
- **Start every `docs.css` selector at a Starlight structure or at a `sy-docs-` element the compiler or a docs host writes, and never let one restyle Sylament's markup, placing a notification on the page excepted:** the file is unlayered, so it beats Sylament's own layers, and a preview must keep the panel's look.
- **Keep `--force` on the site build:** Astro's content cache keeps a page's link to the code-block stylesheet, whose name changes with every code-block setting.
- **Pin `astro`, `@astrojs/starlight` and `wrangler` to exact versions in `apps/website/package.json`, and commit `apps/website/pnpm-lock.yaml` with it;** Starlight is pre-1.0 and its minors break, and the site installs on its own (`pnpm --dir apps/website install`), outside the root workspace, whose lockfile must not grow Astro's tree.
- **Never edit or commit what `shell/scripts/sync.mjs` copies in** (`shell/src/content/docs/docs/`, `shell/src/assets/brand/`, `shell/public/{assets,sylament,docs-frames,docs}/`, `shell/public/llms.txt`, `shell/public/favicon.svg`); every build regenerates it, and a `brand/` file reaches the site only this way.

Background: `docs/internals/website.md`.
