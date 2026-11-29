import { Controller } from "@hotwired/stimulus";
import { resolveLiveHost } from "@sylament/support";
let listening = false;
class dispatch_controller_default extends Controller {
  static afterLoad() {
    if (listening) {
      return;
    }
    listening = true;
    document.addEventListener("click", (event) => void handleDispatchClick(event), {
      capture: true
    });
  }
}
async function handleDispatchClick(event) {
  const origin = event.target;
  if (!(origin instanceof Element)) {
    return;
  }
  const trigger = origin.closest("[data-sy-action-event]");
  if (!(trigger instanceof HTMLElement)) {
    return;
  }
  const name = trigger.dataset.syActionEvent;
  if (name === void 0 || name === "") {
    return;
  }
  const data = parseEventData(name, trigger.dataset.syActionEventData);
  const to = trigger.dataset.syActionDispatchTo;
  const nearest = trigger.closest('[data-controller~="live"]');
  if (trigger.dataset.syActionDispatchSelf !== void 0 && nearest !== null) {
    (await resolveLiveHost(nearest)).emitSelf(name, data);
    return;
  }
  const host = nearest ?? document.querySelector('[data-controller~="live"]');
  if (host === null) {
    return;
  }
  (await resolveLiveHost(host)).emit(name, data, to === void 0 || to === "" ? null : to);
}
function parseEventData(name, raw) {
  if (raw === void 0) {
    return {};
  }
  try {
    return JSON.parse(raw);
  } catch (error) {
    throw new SyntaxError(
      `data-sy-action-event-data of the "${name}" dispatch is not JSON: ${raw}`,
      {
        cause: error
      }
    );
  }
}
export {
  dispatch_controller_default as default
};
//# sourceMappingURL=dispatch_controller.js.map
