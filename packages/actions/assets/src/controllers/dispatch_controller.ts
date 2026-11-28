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

  const raw = trigger.dataset.syActionEventData;
  const to = trigger.dataset.syActionDispatchTo;
  const nearest = trigger.closest<HTMLElement>('[data-controller~="live"]');

  try {
    const data = raw === undefined ? {} : (JSON.parse(raw) as Record<string, unknown>);

    if (trigger.dataset.syActionDispatchSelf !== undefined && nearest !== null) {
      (await resolveLiveHost(nearest)).emitSelf(name, data);

      return;
    }

    const host = nearest ?? document.querySelector<HTMLElement>('[data-controller~="live"]');
    if (host === null) {
      return;
    }

    (await resolveLiveHost(host)).emit(name, data, to === undefined || to === "" ? null : to);
  } catch {
    // Malformed event data, or resolveLiveHost rejecting for an element the live application never
    // registers (a lazy or boot race): a dispatch nothing can deliver is silent, matching Livewire.
  }
}
