import { Controller } from "@hotwired/stimulus";
const escapeRegExp = (text) => text.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
const toPattern = (glob) => new RegExp(`^${glob.split("*").map(escapeRegExp).join(".*")}$`, "su");
const urlOf = (event) => {
  const detail = event instanceof CustomEvent ? event.detail : null;
  if (typeof detail === "object" && detail !== null && "url" in detail) {
    const url = detail.url;
    if (typeof url === "string") {
      return url;
    }
    if (url instanceof URL) {
      return url.href;
    }
  }
  return null;
};
class spa_controller_default extends Controller {
  static values = {
    enabled: { type: Boolean, default: false },
    urlExceptions: { type: Array, default: [] }
  };
  #patterns = [];
  connect() {
    this.#patterns = this.urlExceptionsValue.map(toPattern);
    const turbo = window.Turbo;
    if (turbo !== void 0) {
      turbo.session.drive = this.enabledValue;
    }
    document.addEventListener("turbo:click", this.#onClick);
    document.addEventListener("turbo:before-prefetch", this.#onBeforePrefetch);
    document.addEventListener("turbo:before-visit", this.#onBeforeVisit, { capture: true });
  }
  disconnect() {
    document.removeEventListener("turbo:click", this.#onClick);
    document.removeEventListener("turbo:before-prefetch", this.#onBeforePrefetch);
    document.removeEventListener("turbo:before-visit", this.#onBeforeVisit, { capture: true });
  }
  #onClick = (event) => {
    const url = urlOf(event);
    if (this.enabledValue && url !== null && this.#isExcepted(url)) {
      event.preventDefault();
    }
  };
  #onBeforePrefetch = (event) => {
    if (event.target instanceof HTMLAnchorElement && this.#isExcepted(event.target.href)) {
      event.preventDefault();
    }
  };
  #onBeforeVisit = (event) => {
    const url = urlOf(event);
    if (url === null || this.enabledValue && !this.#isExcepted(url)) {
      return;
    }
    event.preventDefault();
    window.location.assign(url);
  };
  #isExcepted(url) {
    if (this.#patterns.length === 0) {
      return false;
    }
    const location = new URL(url, window.location.href);
    const candidates = [location.href, location.pathname + location.search];
    return this.#patterns.some(
      (pattern) => candidates.some((candidate) => pattern.test(candidate))
    );
  }
}
export {
  spa_controller_default as default
};
//# sourceMappingURL=spa_controller.js.map
