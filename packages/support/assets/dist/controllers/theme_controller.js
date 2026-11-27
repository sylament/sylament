import { Controller } from "@hotwired/stimulus";
const STORAGE_KEY = "sylament.theme";
const MODES = ["light", "dark", "system"];
const ACTIVE_CLASS = "sy-active";
const DARK_CLASS = "dark";
class theme_controller_default extends Controller {
  static targets = ["button"];
  static values = { defaultMode: { type: String, default: "system" } };
  #mediaQuery = null;
  connect() {
    this.#mediaQuery = window.matchMedia("(prefers-color-scheme: dark)");
    this.#mediaQuery.addEventListener("change", this.#onSystemChange);
    this.#press(this.#currentMode());
  }
  disconnect() {
    this.#mediaQuery?.removeEventListener("change", this.#onSystemChange);
    this.#mediaQuery = null;
  }
  select(event) {
    const mode = event.currentTarget.dataset.theme;
    if (!this.#isMode(mode)) {
      return;
    }
    const changed = mode !== this.#currentMode();
    try {
      window.localStorage.setItem(STORAGE_KEY, mode);
    } catch {
    }
    this.#render(mode);
    if (changed) {
      this.dispatch("changed", { detail: { mode } });
    }
  }
  #onSystemChange = () => {
    if (this.#currentMode() === "system") {
      this.#render("system");
    }
  };
  /**
   * The stored choice wins, then the default mode, the same fallback the ThemeScript partial applies;
   * an absent key, an unavailable storage and an unrecognised value all fall to the default.
   */
  #currentMode() {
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
  /**
   * Applies the mode to `<html>` and the buttons. Only a pick and an operating-system change in `system` mode call it,
   * because at connect the class on `<html>` is the server's or the first-paint script's, which a forced or disabled
   * panel never lets the stored choice override.
   */
  #render(mode) {
    const dark = mode === "dark" || mode === "system" && (this.#mediaQuery?.matches ?? false);
    document.documentElement.classList.toggle(DARK_CLASS, dark);
    this.#press(mode);
  }
  #press(mode) {
    for (const button of this.buttonTargets) {
      const active = button.dataset.theme === mode;
      button.classList.toggle(ACTIVE_CLASS, active);
      button.setAttribute("aria-pressed", active ? "true" : "false");
    }
  }
}
export {
  theme_controller_default as default
};
//# sourceMappingURL=theme_controller.js.map
