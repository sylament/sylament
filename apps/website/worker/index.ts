import { DurableObject } from "cloudflare:workers";

interface Env {
  BACKEND: DurableObjectNamespace<Backend>;
  ASSETS: Fetcher;
  APP_SECRET: string;
  LOCAL_DEV?: string;
}

const PORT = 8080;
const POOL_SIZE = 2;
const INACTIVITY_TIMEOUT_MS = 10 * 60 * 1000;
const MAX_BODY_BYTES = 65_536;
const WAKE_PATH = "/_wake";
const BACKEND_PATHS = [/^\/_components\//, /^\/docs-preview(\/|$)/];
const DOCS_ROOT_COPY = "/docs.md";

export class Backend extends DurableObject<Env> {
  private starting: Promise<void> | undefined;
  // Whether `/health` answered since the container last started, so a request probes only the
  // first time this instance sees a container it did not confirm, not on every forward.
  private ready = false;

  constructor(ctx: DurableObjectState, env: Env) {
    super(ctx, env);
    const container = ctx.container;
    if (container?.running) {
      void ctx.blockConcurrencyWhile(() => container.setInactivityTimeout(INACTIVITY_TIMEOUT_MS));
    }
  }

  async fetch(request: Request): Promise<Response> {
    this.starting ??= this.startAndWaitForPort().finally(() => {
      this.starting = undefined;
    });
    await this.starting;

    if (new URL(request.url).pathname === WAKE_PATH) {
      return new Response(null, { status: 204 });
    }

    const original = new URL(request.url);
    const url = new URL(request.url);
    url.protocol = "http:";
    url.host = "container";
    const forwarded = new Request(url, request);
    forwarded.headers.delete("host");
    forwarded.headers.set("X-Forwarded-Host", original.host);
    forwarded.headers.set("X-Forwarded-Proto", original.protocol.replace(":", ""));
    forwarded.headers.set(
      "X-Forwarded-Port",
      original.port || (original.protocol === "https:" ? "443" : "80"),
    );
    // Cloudflare appends to an inbound X-Forwarded-For, so only CF-Connecting-IP is the client's own.
    const clientIp = request.headers.get("CF-Connecting-IP");
    if (clientIp) forwarded.headers.set("X-Forwarded-For", clientIp);
    else forwarded.headers.delete("X-Forwarded-For");

    return this.container().getTcpPort(PORT).fetch(forwarded);
  }

  private container(): NonNullable<DurableObjectState["container"]> {
    const container = this.ctx.container;
    if (!container) throw new Error("This Durable Object has no container binding");
    return container;
  }

  private async startAndWaitForPort(): Promise<void> {
    if (!this.env.APP_SECRET) {
      throw new Error(
        "APP_SECRET is not set, so the container would sign with another secret than the compile",
      );
    }

    const container = this.container();
    const image = container.images.base;
    const info = await container.inspect();

    // Wrangler never restarts a running container on deploy, so roll a stale image over here.
    if (info && info.image !== "" && info.image !== image) {
      await container.destroy();
      this.ready = false;
    }

    if (!container.running) {
      container.start({
        image,
        instance: "basic",
        enableInternet: false,
        env: { APP_SECRET: this.env.APP_SECRET },
      });
      this.ready = false;
    }
    await container.setInactivityTimeout(INACTIVITY_TIMEOUT_MS);

    if (this.ready) return;

    const port = container.getTcpPort(PORT);
    for (let attempt = 0; attempt < 150; attempt++) {
      try {
        const response = await port.fetch("http://container/health", {
          signal: AbortSignal.timeout(1000),
        });
        await response.body?.cancel();
        if (response.ok) {
          this.ready = true;
          return;
        }
      } catch {
        // The port may not be listening yet.
      }
      await scheduler.wait(200);
    }
    throw new Error("Container did not become ready on port 8080");
  }
}

/** Picks the pool member from the client's address, so the member `/_wake` warms is the one its clicks reach. */
function poolIndex(request: Request): number {
  const clientIp = request.headers.get("CF-Connecting-IP");
  if (!clientIp) return Math.floor(Math.random() * POOL_SIZE);

  // FNV-1a, 32 bits: a stable spread over the pool, with no cryptographic need.
  let hash = 0x811c9dc5;
  for (let i = 0; i < clientIp.length; i++) {
    hash = Math.imul(hash ^ clientIp.charCodeAt(i), 0x01000193) >>> 0;
  }
  return hash % POOL_SIZE;
}

/** Reads the body up to the cap, so an oversized one is refused before any container starts. */
async function readCappedBody(request: Request): Promise<ArrayBuffer | null | "too-large"> {
  if (request.body === null) return null;

  const reader = request.body.getReader();
  const chunks: Uint8Array[] = [];
  let length = 0;
  for (;;) {
    const { done, value } = await reader.read();
    if (done) break;
    length += value.byteLength;
    if (length > MAX_BODY_BYTES) {
      await reader.cancel();
      return "too-large";
    }
    chunks.push(value);
  }

  const body = new Uint8Array(length);
  let offset = 0;
  for (const chunk of chunks) {
    body.set(chunk, offset);
    offset += chunk.byteLength;
  }
  return body.buffer;
}

async function forwardToBackend(request: Request, env: Env): Promise<Response> {
  const declared = Number(request.headers.get("content-length"));
  if (declared > MAX_BODY_BYTES) return new Response("Payload Too Large", { status: 413 });

  // A `Request` with GET or HEAD cannot hold a body, so such a body is dropped, not forwarded.
  const bodiless = request.method === "GET" || request.method === "HEAD";
  const body = bodiless ? null : await readCappedBody(request);
  if (body === "too-large") return new Response("Payload Too Large", { status: 413 });

  // workerd has no jurisdictions, so only `wrangler dev` (through `.dev.vars`) sets LOCAL_DEV.
  const namespace = env.LOCAL_DEV ? env.BACKEND : env.BACKEND.jurisdiction("eu");
  const response = await namespace.get(namespace.idFromName(`web-${poolIndex(request)}`)).fetch(
    new Request(request.url, {
      method: request.method,
      headers: request.headers,
      body,
      redirect: "manual",
    }),
  );

  // The server is stateless and never sets a cookie; dropping it here holds that at the one place
  // every backend response passes, whatever the container does.
  const stateless = new Response(response.body, response);
  stateless.headers.delete("Set-Cookie");
  return stateless;
}

/** Whether the request asks for Markdown at least as much as for HTML, which no browser does. */
function prefersMarkdown(request: Request): boolean {
  const quality = new Map<string, number>();
  for (const range of (request.headers.get("Accept") ?? "").split(",")) {
    const [type = "", ...parameters] = range.split(";").map((part) => part.trim().toLowerCase());
    const q = parameters.find((parameter) => parameter.startsWith("q="));
    quality.set(type, q ? Number(q.slice(2)) : 1);
  }

  const markdown = quality.get("text/markdown") ?? 0;
  const html = quality.get("text/html") ?? quality.get("text/*") ?? quality.get("*/*") ?? 0;
  return markdown > 0 && markdown >= html;
}

/**
 * Finds a page's Markdown copy at the path an agent asks for, the page's URL with `.md` in place of
 * its trailing slash, where an overview's copy is not: that one is its folder's `index.md`.
 */
async function markdownCopy(request: Request, env: Env, path: string): Promise<Response | null> {
  for (const candidate of [path, `${path.slice(0, -3)}/index.md`]) {
    const asset = await env.ASSETS.fetch(new Request(new URL(candidate, request.url), request));
    if (asset.status === 404) {
      await asset.body?.cancel();
      continue;
    }

    const copy = new Response(asset.body, asset);
    const page = new URL(candidate.replace(/(\/index)?\.md$/, "/"), request.url);
    copy.headers.set("Content-Type", "text/markdown; charset=utf-8");
    // A search engine then lists the page, never its copy.
    copy.headers.set("Link", `<${page.href}>; rel="canonical"`);
    if (candidate !== new URL(request.url).pathname) copy.headers.set("Content-Location", candidate);
    return copy;
  }

  return null;
}

/** Serves a docs page as its Markdown copy to a request that prefers Markdown, and a copy by either of its paths. */
async function serveDocs(request: Request, env: Env, pathname: string): Promise<Response> {
  if (pathname.endsWith(".md")) {
    return (await markdownCopy(request, env, pathname)) ?? env.ASSETS.fetch(request);
  }

  if (!pathname.endsWith("/")) return env.ASSETS.fetch(request);

  const copy = prefersMarkdown(request)
    ? await markdownCopy(request, env, `${pathname.slice(0, -1)}.md`)
    : null;
  const asset = copy ?? (await env.ASSETS.fetch(request));
  const response = new Response(asset.body, asset);
  response.headers.append("Vary", "Accept");
  return response;
}

export default {
  fetch(request: Request, env: Env): Promise<Response> | Response {
    const pathname = new URL(request.url).pathname;

    if (pathname === WAKE_PATH) {
      if (request.method !== "POST") {
        return new Response("Method Not Allowed", { status: 405, headers: { Allow: "POST" } });
      }
      return forwardToBackend(request, env);
    }

    if (BACKEND_PATHS.some((pattern) => pattern.test(pathname))) {
      return forwardToBackend(request, env);
    }

    const reads = request.method === "GET" || request.method === "HEAD";
    if (reads && (pathname === DOCS_ROOT_COPY || pathname.startsWith("/docs/"))) {
      return serveDocs(request, env, pathname);
    }

    return env.ASSETS.fetch(request);
  },
} satisfies ExportedHandler<Env>;
