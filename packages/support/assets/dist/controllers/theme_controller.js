import { Controller } from "@hotwired/stimulus";
const STORAGE_KEY = "sylament.theme";
const MODES = ["light", "dark", "system"];
const ACTIVE_CLASS = "sy-active";
const CHANGED_EVENT = "sy:theme-changed";
const SCRIPT_STATE = /* @__PURE__ */ Symbol.for("sylament.theme");
let warnedMissingScript = false;
class theme_controller_default extends Controller {
  static targets = ["button"];
  static values = { defaultMode: { type: String, default: "system" } };
  #mode = "system";
  connect() {
    if (!Reflect.has(window, SCRIPT_STATE) && this.application.debug && !warnedMissingScript) {
      warnedMissingScript = true;
      console.warn(
        "The theme switcher needs the ThemeScript partial (@SylamentSupport/partials/ThemeScript/index.html.twig) on its page: without it no sy:theme-changed is applied. A page whose dark mode is forced or disabled prints no partial, so a switcher there presses its buttons, but nothing applies or stores the mode."
      );
    }
    window.addEventListener(CHANGED_EVENT, this.#onChanged);
    this.#mode = this.#currentMode();
    this.#press();
  }
  disconnect() {
    window.removeEventListener(CHANGED_EVENT, this.#onChanged);
  }
  select(event) {
    const mode = event.currentTarget.dataset.theme;
    if (!this.#isMode(mode) || mode === this.#mode) {
      return;
    }
    this.dispatch("theme-changed", { target: window, prefix: "sy", detail: { mode } });
  }
  #onChanged = (event) => {
    const mode = event instanceof CustomEvent ? event.detail?.mode : void 0;
    if (this.#isMode(mode)) {
      this.#mode = mode;
      this.#press();
    }
  };
  /**
   * The mode the ThemeScript partial last applied in this tab wins, so the switcher presses what the
   * page shows even with storage refused. Without the partial: the stored choice, then the default
   * mode; an absent key, an unavailable storage and an unrecognised value all fall to the default.
   */
  #currentMode() {
    const state = Reflect.get(window, SCRIPT_STATE);
    const applied = typeof state === "object" && state !== null ? Reflect.get(state, "mode") : void 0;
    if (this.#isMode(applied)) {
      return applied;
    }
    let stored = null;
    try {
      stored = window.localStorage.getItem(STORAGE_KEY);
    } catch {
      stored = null;
    }
    if (this.#isMode(stored)) {
      return stored;
    }
    return this.#isMode(this.defaultModeValue) ? this.defaultModeValue : "system";
  }
  #isMode(value) {
    return typeof value === "string" && MODES.includes(value);
  }
  #press() {
    for (const button of this.buttonTargets) {
      const active = button.dataset.theme === this.#mode;
      button.classList.toggle(ACTIVE_CLASS, active);
      button.setAttribute("aria-pressed", active ? "true" : "false");
    }
  }
}
export {
  theme_controller_default as default
};
//# sourceMappingURL=theme_controller.js.map
