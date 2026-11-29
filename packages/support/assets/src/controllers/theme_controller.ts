import { Controller } from "@hotwired/stimulus";
import type { ThemeMode } from "../types/events.js";

const STORAGE_KEY = "sylament.theme";
const MODES = ["light", "dark", "system"] as const satisfies readonly ThemeMode[];
const ACTIVE_CLASS = "sy-active";
const CHANGED_EVENT = "sy:theme-changed";
const SCRIPT_STATE = Symbol.for("sylament.theme");

let warnedMissingScript = false;

export default class extends Controller<HTMLElement> {
  static targets = ["button"];
  static values = { defaultMode: { type: String, default: "system" } };

  declare readonly buttonTargets: HTMLElement[];
  declare readonly defaultModeValue: string;

  #mode: ThemeMode = "system";

  connect(): void {
    if (!Reflect.has(window, SCRIPT_STATE) && this.application.debug && !warnedMissingScript) {
      warnedMissingScript = true;
      console.warn(
        "The theme switcher needs the ThemeScript partial (@SylamentSupport/partials/ThemeScript/index.html.twig) on its page: without it no sy:theme-changed is applied. A page whose dark mode is forced or disabled prints no partial, so a switcher there presses its buttons, but nothing applies or stores the mode.",
      );
    }

    window.addEventListener(CHANGED_EVENT, this.#onChanged);
    this.#mode = this.#currentMode();
    this.#press();
  }

  disconnect(): void {
    window.removeEventListener(CHANGED_EVENT, this.#onChanged);
  }

  select(event: Event): void {
    const mode = (event.currentTarget as HTMLElement).dataset.theme;

    if (!this.#isMode(mode) || mode === this.#mode) {
      return;
    }

    this.dispatch("theme-changed", { target: window, prefix: "sy", detail: { mode } });
  }

  #onChanged = (event: Event): void => {
    const mode: unknown = event instanceof CustomEvent ? event.detail?.mode : undefined;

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
  #currentMode(): ThemeMode {
    const state: unknown = Reflect.get(window, SCRIPT_STATE);
    const applied: unknown =
      typeof state === "object" && state !== null ? Reflect.get(state, "mode") : undefined;

    if (this.#isMode(applied)) {
      return applied;
    }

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

  #isMode(value: unknown): value is ThemeMode {
    return typeof value === "string" && (MODES as readonly string[]).includes(value);
  }

  #press(): void {
    for (const button of this.buttonTargets) {
      const active = button.dataset.theme === this.#mode;
      button.classList.toggle(ACTIVE_CLASS, active);
      button.setAttribute("aria-pressed", active ? "true" : "false");
    }
  }
}
