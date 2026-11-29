import { Controller } from "@hotwired/stimulus";
import { resolveLiveHost } from "@sylament/support";

let listening = false;

export default class extends Controller<HTMLElement> {
  static afterLoad(): void {
    if (listening) {
      return;
    }
    listening = true;

    document.addEventListener("click", (event) => void handleDispatchClick(event), {
      capture: true,
    });
  }
}

async function handleDispatchClick(event: Event): Promise<void> {
  const origin = event.target;
  if (!(origin instanceof Element)) {
    return;
  }

  const trigger = origin.closest("[data-sy-action-event]");
  if (!(trigger instanceof HTMLElement)) {
    return;
  }

  const name = trigger.dataset.syActionEvent;
  if (name === undefined || name === "") {
    return;
  }

  const data = parseEventData(name, trigger.dataset.syActionEventData);
  const to = trigger.dataset.syActionDispatchTo;
  const nearest = trigger.closest<HTMLElement>('[data-controller~="live"]');

  if (trigger.dataset.syActionDispatchSelf !== undefined && nearest !== null) {
    (await resolveLiveHost(nearest)).emitSelf(name, data);

    return;
  }

  const host = nearest ?? document.querySelector<HTMLElement>('[data-controller~="live"]');
  if (host === null) {
    return;
  }

  (await resolveLiveHost(host)).emit(name, data, to === undefined || to === "" ? null : to);
}

function parseEventData(name: string, raw: string | undefined): Record<string, unknown> {
  if (raw === undefined) {
    return {};
  }

  try {
    return JSON.parse(raw) as Record<string, unknown>;
  } catch (error) {
    throw new SyntaxError(
      `data-sy-action-event-data of the "${name}" dispatch is not JSON: ${raw}`,
      {
        cause: error,
      },
    );
  }
}
