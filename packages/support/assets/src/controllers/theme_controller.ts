import { Controller } from "@hotwired/stimulus";

const STORAGE_KEY = "sylament.theme";
const MODES = ["light", "dark", "system"] as const;
const ACTIVE_CLASS = "sy-active";
const DARK_CLASS = "dark";

type Mode = (typeof MODES)[number];

export default class extends Controller<HTMLElement> {
  static targets = ["button"];
  static values = { defaultMode: { type: String, default: "system" } };

  declare readonly buttonTargets: HTMLElement[];
  declare readonly defaultModeValue: string;

  #mediaQuery: MediaQueryList | null = null;

  connect(): void {
    this.#mediaQuery = window.matchMedia("(prefers-color-scheme: dark)");
    this.#mediaQuery.addEventListener("change", this.#onSystemChange);
    this.#render(this.#currentMode());
  }

  disconnect(): void {
    this.#mediaQuery?.removeEventListener("change", this.#onSystemChange);
    this.#mediaQuery = null;
  }

  select(event: Event): void {
    const mode = (event.currentTarget as HTMLElement).dataset.theme;

    if (!this.#isMode(mode)) {
      return;
    }

    try {
      window.localStorage.setItem(STORAGE_KEY, mode);
    } catch {
      // Storage unavailable: the choice still applies, it just won't persist.
    }

    this.#render(mode);
    this.dispatch("changed", { detail: { mode } });
  }

  #onSystemChange = (): void => {
    if (this.#currentMode() === "system") {
      this.#render("system");
    }
  };

  /**
   * The stored choice wins, then the default mode, the same fallback the ThemeScript partial applies;
   * an absent key, an unavailable storage and an unrecognised value all fall to the default.
   */
  #currentMode(): Mode {
    let stored: string | null = null;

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

  #isMode(value: string | null | undefined): value is Mode {
    return typeof value === "string" && (MODES as readonly string[]).includes(value);
  }

  #render(mode: Mode): void {
    const dark = mode === "dark" || (mode === "system" && (this.#mediaQuery?.matches ?? false));
    document.documentElement.classList.toggle(DARK_CLASS, dark);

    for (const button of this.buttonTargets) {
      const active = button.dataset.theme === mode;
      button.classList.toggle(ACTIVE_CLASS, active);
      button.setAttribute("aria-pressed", active ? "true" : "false");
    }
  }
}
