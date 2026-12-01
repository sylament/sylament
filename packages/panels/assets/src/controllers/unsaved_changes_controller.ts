import { Controller } from "@hotwired/stimulus";
import { resolveLiveHost } from "@sylament/support";
import type { Component } from "@symfony/ux-live-component";

const MOUNTED_ACTIONS_MODEL = "mountedActions";

const toArray = (value: unknown): unknown[] => (Array.isArray(value) ? value : []);

const valueAt = (data: unknown, key: string): unknown =>
  key
    .split(".")
    .reduce<unknown>(
      (value, segment) =>
        typeof value === "object" && value !== null
          ? (value as Record<string, unknown>)[segment]
          : undefined,
      data,
    );

/**
 * Guards navigation away from a page whose live state, or whose mounted action, is unsaved: a full
 * load through `beforeunload`, and under Turbo Drive a visit through `turbo:before-visit`, which
 * guards the data only, as Filament's SPA arm does. Back and Forward are Turbo's, unguarded.
 */
export default class extends Controller<HTMLElement> {
  static values = {
    savedHash: { type: String, default: "" },
    dataModel: { type: String, default: "" },
    guardActions: { type: Boolean, default: false },
    spa: { type: Boolean, default: false },
    message: { type: String, default: "" },
  };

  declare readonly savedHashValue: string;
  declare readonly dataModelValue: string;
  declare readonly guardActionsValue: boolean;
  declare readonly spaValue: boolean;
  declare readonly messageValue: string;

  #component: Component | null = null;
  #baseline: string | null = null;
  #navigating = false;
  #leaving = false;
  #unsubscribe: (() => void) | null = null;
  #generation = 0;

  async connect(): Promise<void> {
    const generation = ++this.#generation;
    let component: Component;

    try {
      component = await resolveLiveHost(this.element);
    } catch {
      // No live host answered, so there is no state to guard: stay inert rather
      // than prompting on every navigation over an empty baseline.
      return;
    }

    if (generation !== this.#generation) {
      return;
    }

    this.#component = component;
    this.#baseline = this.#serialise();

    const onRenderStarted = (_html: string, backendResponse: { response: Response }): void => {
      this.#navigating = backendResponse.response.headers.get("Location") !== null;
    };
    const onRenderFinished = (): void => {
      this.#navigating = false;
    };

    component.on("render:started", onRenderStarted);
    component.on("render:finished", onRenderFinished);
    this.#unsubscribe = (): void => {
      component.off("render:started", onRenderStarted);
      component.off("render:finished", onRenderFinished);
    };

    window.addEventListener("beforeunload", this.#onBeforeUnload);

    if (this.spaValue) {
      document.addEventListener("turbo:before-visit", this.#onBeforeVisit);
    }
  }

  disconnect(): void {
    this.#generation++;
    this.#unsubscribe?.();
    this.#unsubscribe = null;
    window.removeEventListener("beforeunload", this.#onBeforeUnload);
    document.removeEventListener("turbo:before-visit", this.#onBeforeVisit);
    this.#component = null;
    this.#baseline = null;
  }

  /** A morph re-stamps the marker in place without reconnecting the controller, so the re-arm rides this callback. */
  savedHashValueChanged(): void {
    if (this.#component !== null) {
      this.#baseline = this.#serialise();
    }
  }

  #onBeforeUnload = (event: BeforeUnloadEvent): void => {
    if (this.#navigating || this.#leaving || !this.#isDirty()) {
      return;
    }

    event.preventDefault();
    event.returnValue = true;
  };

  /**
   * Another listener that prevented the visit (an exception sent to the browser) or a live redirect
   * is not this arm's to ask about; an accepted confirm marks the page as leaving, so a visit Turbo
   * turns into a full load does not prompt a second time through `beforeunload`.
   */
  #onBeforeVisit = (event: Event): void => {
    if (event.defaultPrevented || this.#navigating || !this.#isDataDirty()) {
      return;
    }

    if (!confirm(this.messageValue)) {
      event.preventDefault();

      return;
    }

    let started = false;

    document.addEventListener(
      "turbo:visit",
      () => {
        started = true;
      },
      { once: true },
    );
    this.#leaving = true;
    setTimeout(() => {
      if (!started) {
        this.#leaving = false;
      }
    }, 0);
  };

  #isDirty(): boolean {
    return this.#isDataDirty() || this.#hasMountedActions();
  }

  /** A single `Select` holding no option reads `""` for the `null` its prop started as, which is no change. */
  #isDataDirty(): boolean {
    const component = this.#component;

    if (component === null || this.dataModelValue === "") {
      return false;
    }

    const model = this.dataModelValue;
    const dirty: Record<string, unknown> = component.valueStore.getDirtyProps();
    const original: unknown = component.valueStore.getOriginalProps();
    const isChange = (key: string): boolean =>
      !(dirty[key] === "" && (valueAt(original, key) ?? null) === null);

    if (
      Object.keys(dirty).some(
        (key) => (key === model || key.startsWith(`${model}.`)) && isChange(key),
      )
    ) {
      return true;
    }

    return this.#serialise() !== this.#baseline;
  }

  #hasMountedActions(): boolean {
    return (
      this.guardActionsValue &&
      this.#component !== null &&
      toArray(this.#component.getData(MOUNTED_ACTIONS_MODEL)).length > 0
    );
  }

  #serialise(): string | null {
    if (this.#component === null || this.dataModelValue === "") {
      return null;
    }

    return JSON.stringify(this.#component.getData(this.dataModelValue));
  }
}
