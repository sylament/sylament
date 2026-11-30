import { type Component, getComponent } from "@symfony/ux-live-component";
import { NoLiveHostError } from "./no_live_host_error.js";

const LIVE_ROOT_SELECTOR = '[data-controller~="live"]';
const LIVE_CONNECT_TIMEOUT_MS = 2000;

/**
 * The live component that owns `element`: its closest live root (the element itself when it is
 * one), resolved through UX Live's registry. When the registry is not ready yet (the live
 * controller may connect after ours; `getComponent()` polls for ~55 ms and then rejects), it waits
 * for that root's `live:connect` for at most 2000 ms, then rejects naming the root.
 *
 * The returned promise rejects at once with a {@link NoLiveHostError} when neither `element` nor an
 * ancestor is a live root.
 */
export async function resolveLiveHost(element: Element): Promise<Component> {
  const root = element.closest<HTMLElement>(LIVE_ROOT_SELECTOR);

  if (root === null) {
    throw new NoLiveHostError(`No live component host above ${describeElement(element)}.`);
  }

  try {
    return await getComponent(root);
  } catch {
    await new Promise<void>((resolve, reject) => {
      const onConnect = (event: Event): void => {
        if (event.target !== root) {
          return;
        }

        window.clearTimeout(timer);
        root.removeEventListener("live:connect", onConnect);
        resolve();
      };
      const timer = window.setTimeout(() => {
        root.removeEventListener("live:connect", onConnect);
        reject(
          new Error(
            `The live controller on ${describe(root)} did not connect within ${LIVE_CONNECT_TIMEOUT_MS} ms.`,
          ),
        );
      }, LIVE_CONNECT_TIMEOUT_MS);

      root.addEventListener("live:connect", onConnect);
    });

    return getComponent(root);
  }
}

function describeElement(element: Element): string {
  const controller = element.getAttribute("data-controller");

  return `<${element.tagName.toLowerCase()}${controller === null ? "" : ` data-controller="${controller}"`}>`;
}

function describe(root: HTMLElement): string {
  const name = root.dataset.liveNameValue;
  const id = root.id === "" ? "" : `#${root.id}`;

  return `<${root.tagName.toLowerCase()}${id}>${name === undefined ? "" : ` (${name})`}`;
}
