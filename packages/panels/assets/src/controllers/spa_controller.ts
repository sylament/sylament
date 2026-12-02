import { Controller } from "@hotwired/stimulus";

interface TurboWindow extends Window {
  Turbo?: { session: { drive: boolean } };
}

const escapeRegExp = (text: string): string => text.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");

/** Filament's `Str::is`: anchored, `*` matches anything, every other character is literal. */
const toPattern = (glob: string): RegExp =>
  new RegExp(`^${glob.split("*").map(escapeRegExp).join(".*")}$`, "su");

const urlOf = (event: Event): string | null => {
  const detail: unknown = event instanceof CustomEvent ? event.detail : null;

  if (typeof detail === "object" && detail !== null && "url" in detail) {
    const url: unknown = detail.url;

    if (typeof url === "string") {
      return url;
    }

    if (url instanceof URL) {
      return url.href;
    }
  }

  return null;
};

const isRestoreVisit = (event: Event): boolean => {
  const detail: unknown = event instanceof CustomEvent ? event.detail : null;

  return (
    typeof detail === "object" &&
    detail !== null &&
    "action" in detail &&
    detail.action === "restore"
  );
};

/**
 * Switches Turbo Drive on or off for the panel, and sends a URL the panel excepts to the browser.
 *
 * Off, Drive is disabled and any page visit that still starts (a live redirect, `Turbo.visit()`,
 * a `data-turbo="true"` link) becomes a full load; frames work as authored. Back and Forward
 * within a page reload it too: Turbo restores its snapshot of the page there, and the reload lets
 * the unsaved-changes alert's `beforeunload` prompt on a dirty form.
 */
export default class extends Controller<HTMLElement> {
  static values = {
    enabled: { type: Boolean, default: false },
    urlExceptions: { type: Array, default: [] },
  };

  declare readonly enabledValue: boolean;
  declare readonly urlExceptionsValue: string[];

  #patterns: RegExp[] = [];
  #restoring = false;

  connect(): void {
    this.#patterns = this.urlExceptionsValue.map(toPattern);

    const turbo = (window as TurboWindow).Turbo;

    if (turbo !== undefined) {
      turbo.session.drive = this.enabledValue;
    }

    document.addEventListener("turbo:click", this.#onClick);
    document.addEventListener("turbo:before-prefetch", this.#onBeforePrefetch);
    document.addEventListener("turbo:before-visit", this.#onBeforeVisit, { capture: true });
    document.addEventListener("turbo:visit", this.#onVisit);
    document.addEventListener("turbo:before-render", this.#onBeforeRender);
  }

  disconnect(): void {
    document.removeEventListener("turbo:click", this.#onClick);
    document.removeEventListener("turbo:before-prefetch", this.#onBeforePrefetch);
    document.removeEventListener("turbo:before-visit", this.#onBeforeVisit, { capture: true });
    document.removeEventListener("turbo:visit", this.#onVisit);
    document.removeEventListener("turbo:before-render", this.#onBeforeRender);
  }

  #onClick = (event: Event): void => {
    const url = urlOf(event);

    if (this.enabledValue && url !== null && this.#isExcepted(url)) {
      event.preventDefault();
    }
  };

  #onBeforePrefetch = (event: Event): void => {
    if (event.target instanceof HTMLAnchorElement && this.#isExcepted(event.target.href)) {
      event.preventDefault();
    }
  };

  #onBeforeVisit = (event: Event): void => {
    const url = urlOf(event);

    if (url === null || (this.enabledValue && !this.#isExcepted(url))) {
      return;
    }

    event.preventDefault();
    window.location.assign(url);
  };

  #onVisit = (event: Event): void => {
    this.#restoring = !this.enabledValue && isRestoreVisit(event);

    if (this.#restoring) {
      window.location.reload();
    }
  };

  #onBeforeRender = (event: Event): void => {
    if (this.#restoring) {
      this.#restoring = false;
      event.preventDefault();
    }
  };

  #isExcepted(url: string): boolean {
    if (this.#patterns.length === 0) {
      return false;
    }

    const location = new URL(url, window.location.href);
    const candidates = [location.href, location.pathname + location.search];

    return this.#patterns.some((pattern) =>
      candidates.some((candidate) => pattern.test(candidate)),
    );
  }
}
