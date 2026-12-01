import { Controller } from "@hotwired/stimulus";
import { resolveLiveHost } from "@sylament/support";
const MOUNTED_ACTIONS_MODEL = "mountedActions";
const toArray = (value) => Array.isArray(value) ? value : [];
const valueAt = (data, key) => key.split(".").reduce(
  (value, segment) => typeof value === "object" && value !== null ? value[segment] : void 0,
  data
);
class unsaved_changes_controller_default extends Controller {
  static values = {
    savedHash: { type: String, default: "" },
    dataModel: { type: String, default: "" },
    guardActions: { type: Boolean, default: false },
    spa: { type: Boolean, default: false },
    message: { type: String, default: "" }
  };
  #component = null;
  #baseline = null;
  #navigating = false;
  #leaving = false;
  #unsubscribe = null;
  #generation = 0;
  async connect() {
    const generation = ++this.#generation;
    let component;
    try {
      component = await resolveLiveHost(this.element);
    } catch {
      return;
    }
    if (generation !== this.#generation) {
      return;
    }
    this.#component = component;
    this.#baseline = this.#serialise();
    const onRenderStarted = (_html, backendResponse) => {
      this.#navigating = backendResponse.response.headers.get("Location") !== null;
    };
    const onRenderFinished = () => {
      this.#navigating = false;
    };
    component.on("render:started", onRenderStarted);
    component.on("render:finished", onRenderFinished);
    this.#unsubscribe = () => {
      component.off("render:started", onRenderStarted);
      component.off("render:finished", onRenderFinished);
    };
    window.addEventListener("beforeunload", this.#onBeforeUnload);
    if (this.spaValue) {
      document.addEventListener("turbo:before-visit", this.#onBeforeVisit);
    }
  }
  disconnect() {
    this.#generation++;
    this.#unsubscribe?.();
    this.#unsubscribe = null;
    window.removeEventListener("beforeunload", this.#onBeforeUnload);
    document.removeEventListener("turbo:before-visit", this.#onBeforeVisit);
    this.#component = null;
    this.#baseline = null;
  }
  /** A morph re-stamps the marker in place without reconnecting the controller, so the re-arm rides this callback. */
  savedHashValueChanged() {
    if (this.#component !== null) {
      this.#baseline = this.#serialise();
    }
  }
  #onBeforeUnload = (event) => {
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
  #onBeforeVisit = (event) => {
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
      { once: true }
    );
    this.#leaving = true;
    setTimeout(() => {
      if (!started) {
        this.#leaving = false;
      }
    }, 0);
  };
  #isDirty() {
    return this.#isDataDirty() || this.#hasMountedActions();
  }
  /** A single `Select` holding no option reads `""` for the `null` its prop started as, which is no change. */
  #isDataDirty() {
    const component = this.#component;
    if (component === null || this.dataModelValue === "") {
      return false;
    }
    const model = this.dataModelValue;
    const dirty = component.valueStore.getDirtyProps();
    const original = component.valueStore.getOriginalProps();
    const isChange = (key) => !(dirty[key] === "" && (valueAt(original, key) ?? null) === null);
    if (Object.keys(dirty).some(
      (key) => (key === model || key.startsWith(`${model}.`)) && isChange(key)
    )) {
      return true;
    }
    return this.#serialise() !== this.#baseline;
  }
  #hasMountedActions() {
    return this.guardActionsValue && this.#component !== null && toArray(this.#component.getData(MOUNTED_ACTIONS_MODEL)).length > 0;
  }
  #serialise() {
    if (this.#component === null || this.dataModelValue === "") {
      return null;
    }
    return JSON.stringify(this.#component.getData(this.dataModelValue));
  }
}
export {
  unsaved_changes_controller_default as default
};
//# sourceMappingURL=unsaved_changes_controller.js.map
