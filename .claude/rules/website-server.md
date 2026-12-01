---
paths:
  - "/apps/website/{config,src,public,docker,worker}/**"
  - "/apps/website/wrangler.jsonc"
  - "/docs/public/**/*.php"
description: What the stateless docs server may do, and what reaches it.
---
# Website server rules

- **Keep the server stateless:** no database, ORM, stored session, cookie or write outside the cache directory, because any container of the pool answers any request and a cold one starts with nothing; the request-scoped in-memory session and the subscriber that strips every cookie keep `Notification::send()` working without storing anything.
- **Write an example as server code:** no I/O, network, environment, filesystem or global state, because the container loads it on every live request, so a stray read or call runs in production.
- **Take a secret only from the environment, never commit or log one:** the container receives `APP_SECRET` alone, from the Worker, and the compile reads the same variable, so a second source would sign pages the server then refuses.
- **Give the container no outbound network** (`enableInternet: false`), and never write code that needs one, because nothing a request runs may reach out or leak what it holds.
- **Add a backend path to the Worker's allowlist and to `run_worker_first` in `wrangler.jsonc` one path at a time, never as a catch-all,** since everything the Worker forwards reaches PHP; `/health` is the Worker's readiness probe and is never routed from outside.
- **Set every forwarded header the front controller trusts in the Worker, overwriting what the client sent** (`X-Forwarded-For` from `CF-Connecting-IP`): the app trusts them from any address, so a header the Worker leaves through lets a client choose its own.
- **Keep debug off in `prod`** and answer errors with a generic page, because a stack trace on a public URL shows the code and its paths.
- **Leave the pool size (`POOL_SIZE` in `worker/index.ts`) to the owner:** Cloudflare sets no spend cap on containers, so the pool times one `basic` instance is the only cost bound.
- **Commit every `heroicons:*` icon shipped code can render under `apps/website/assets/icons/heroicons/`:** the server has no network to fetch one, so an interaction drawing an uncommitted icon answers 500 while every compiled page looks fine; `WebsiteIconCoverageTest` fails on a missing one.
- **Keep `LOCAL_DEV` in the gitignored `apps/website/.dev.vars` for `wrangler dev` only, never as a Worker var or secret:** it turns off the `eu` jurisdiction, which workerd lacks, and set in production it would drop the pin.
- **Keep the image's build-context allowlist in the root `.dockerignore`,** because wrangler builds with the Dockerfile on stdin, so BuildKit reads only the context root's ignore file and never one beside the Dockerfile.

Background: `docs/internals/website.md`.
