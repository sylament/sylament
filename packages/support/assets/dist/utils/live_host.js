import { getComponent } from "@symfony/ux-live-component";
import { NoLiveHostError } from "./no_live_host_error.js";
const LIVE_ROOT_SELECTOR = '[data-controller~="live"]';
const LIVE_CONNECT_TIMEOUT_MS = 2e3;
async function resolveLiveHost(element) {
  const root = element.closest(LIVE_ROOT_SELECTOR);
  if (root === null) {
    throw new NoLiveHostError(`No live component host above ${describeElement(element)}.`);
  }
  try {
    return await getComponent(root);
  } catch {
    await new Promise((resolve, reject) => {
      const onConnect = (event) => {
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
            `The live controller on ${describe(root)} did not connect within ${LIVE_CONNECT_TIMEOUT_MS} ms.`
          )
        );
      }, LIVE_CONNECT_TIMEOUT_MS);
      root.addEventListener("live:connect", onConnect);
    });
    return getComponent(root);
  }
}
function describeElement(element) {
  const controller = element.getAttribute("data-controller");
  return `<${element.tagName.toLowerCase()}${controller === null ? "" : ` data-controller="${controller}"`}>`;
}
function describe(root) {
  const name = root.dataset.liveNameValue;
  const id = root.id === "" ? "" : `#${root.id}`;
  return `<${root.tagName.toLowerCase()}${id}>${name === void 0 ? "" : ` (${name})`}`;
}
export {
  resolveLiveHost
};
//# sourceMappingURL=live_host.js.map
