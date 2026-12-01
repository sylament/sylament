---
paths:
  - "/apps/website/**"
  - "/docs/public/**/*.php"
  - "/.dockerignore"
description: What the stateless docs server may do, and what reaches it.
---
# Website server rules

- **Keep the server stateless:** no database, ORM, stored session, cookie or write outside the cache directory, because any container of the pool answers any request and a cold one starts with nothing; the request-scoped in-memory session and the subscriber that strips every cookie keep `Notification::send()` working without storing anything.
- **Use in an example only what a `--no-dev` install carries,** never a package only the root's `require-dev` holds (`league/commonmark`, `symfony/security-core`), because the image installs nothing else: such an example compiles and passes every gate in a development checkout while every interaction on its host answers 500.
- **Call a root `require-dev` library (`nikic/php-parser`, `league/commonmark`) only on a path the compile alone takes, never one a live request reaches:** the image lacks it, so the served kernel registers the compiled class map (`ExampleClassLoader::registerMap()`) instead of parsing.
- **Check a running server with `apps/website/bin/smoke <base-url> <build-dir>`,** which re-renders every compiled live root and fetches one panel route, expecting 200 and no `Set-Cookie`; CI runs it against the image it built and against the public site after each deploy, and `--health` is for a server whose `/health` is reachable, which the public site's never is.
- **Run a change to `worker/` or `wrangler.jsonc` under `pnpm --dir apps/website exec wrangler dev` before landing it,** because no gate bundles or type-checks the Worker, so CI meets it first in the deploy after the merge to `main`; a change to `docker/` is replayed by CI's `website` job, which builds the image and runs the smoke against it.
- **Write an example as server code:** no I/O, network, environment, filesystem or global state, because the container loads it on every live request, so a stray read or call runs in production.
- **Load an example file only through `ExampleClassLoader::requireOnce($file, $sourceRoot)`,** which refuses a missing file or a path outside the source root with a 400, because the `example` prop of a live request names the file and a forged one must not include any other PHP file of the image.
- **Take a secret only from the environment, never commit or log one, and give `prod` no default for it:** the container receives `APP_SECRET` alone, from the Worker, and the compile reads the same variable, so a second source would sign pages the server then refuses, and a default in the repository would let anyone sign a forged prop.
- **Give the container no outbound network** (`enableInternet: false`), and never write code that needs one, because nothing a request runs may reach out or leak what it holds.
- **Add a backend path to the Worker's allowlist and to `run_worker_first` in `wrangler.jsonc` one path at a time, never as a catch-all,** since everything the Worker forwards reaches PHP; `/health` is the Worker's readiness probe and is never routed from outside.
- **Set every forwarded header the front controller trusts in the Worker, overwriting what the client sent** (`X-Forwarded-For` from `CF-Connecting-IP`): the app trusts them from any address, so a header the Worker leaves through lets a client choose its own.
- **Keep debug off in `prod`** and answer errors with a generic page, because a stack trace on a public URL shows the code and its paths.
- **Leave the pool size (`POOL_SIZE` in `worker/index.ts`) to the owner:** Cloudflare sets no spend cap on containers, so the pool times one `basic` instance is the only cost bound.
- **Commit every `heroicons:*` icon shipped code can render under `apps/website/assets/icons/heroicons/`:** the server has no network to fetch one, so an interaction drawing an uncommitted icon answers 500 while every compiled page looks fine; `WebsiteIconCoverageTest` fails on a missing one.
- **Keep `LOCAL_DEV` in the gitignored `apps/website/.dev.vars` for `wrangler dev` only, never as a Worker var or secret:** it turns off the `eu` jurisdiction, which workerd lacks, and set in production it would drop the pin.
- **Keep the image's build-context allowlist in the root `.dockerignore`,** because wrangler builds with the Dockerfile on stdin, so BuildKit reads only the context root's ignore file and never one beside the Dockerfile.

Background: `docs/internals/website.md`.
