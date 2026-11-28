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

  const trigger = origin.closest("[data-sylament-action-event]");
  if (!(trigger instanceof HTMLElement)) {
    return;
  }

  const name = trigger.dataset.sylamentActionEvent;
  if (name === undefined || name === "") {
    return;
  }

  const raw = trigger.dataset.sylamentActionEventData;
  const data = raw === undefined ? {} : (JSON.parse(raw) as Record<string, unknown>);
  const to = trigger.dataset.sylamentActionDispatchTo;
  const nearest = trigger.closest<HTMLElement>('[data-controller~="live"]');

  try {
    if (trigger.dataset.sylamentActionDispatchSelf !== undefined && nearest !== null) {
      (await resolveLiveHost(nearest)).emitSelf(name, data);

      return;
    }

    const host = nearest ?? document.querySelector<HTMLElement>('[data-controller~="live"]');
    if (host === null) {
      return;
    }

    (await resolveLiveHost(host)).emit(name, data, to === undefined || to === "" ? null : to);
  } catch {
    // resolveLiveHost rejects for an element the live application never registers (a lazy or
    // boot race); a dispatch with no reachable live component is silent, matching Livewire.
  }
}
