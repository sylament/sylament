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

export class Backend extends DurableObject<Env> {
  private starting: Promise<void> | undefined;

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
    forwarded.headers.set("X-Forwarded-Port", original.protocol === "https:" ? "443" : "80");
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
    }

    if (!container.running) {
      container.start({
        image,
        instance: "basic",
        enableInternet: false,
        env: { APP_SECRET: this.env.APP_SECRET },
      });
    }
    await container.setInactivityTimeout(INACTIVITY_TIMEOUT_MS);

    const port = container.getTcpPort(PORT);
    for (let attempt = 0; attempt < 150; attempt++) {
      try {
        const response = await port.fetch("http://container/health", {
          signal: AbortSignal.timeout(1000),
        });
        await response.body?.cancel();
        if (response.ok) return;
      } catch {
        // The port may not be listening yet.
      }
      await scheduler.wait(200);
    }
    throw new Error("Container did not become ready on port 8080");
  }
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
  const index = Math.floor(Math.random() * POOL_SIZE);
  return namespace.get(namespace.idFromName(`web-${index}`)).fetch(
    new Request(request.url, {
      method: request.method,
      headers: request.headers,
      body,
      redirect: "manual",
    }),
  );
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

    return env.ASSETS.fetch(request);
  },
} satisfies ExportedHandler<Env>;
