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
const isRestoreVisit = (event) => {
  const detail = event instanceof CustomEvent ? event.detail : null;
  return typeof detail === "object" && detail !== null && "action" in detail && detail.action === "restore";
};
class spa_controller_default extends Controller {
  static values = {
    enabled: { type: Boolean, default: false },
    urlExceptions: { type: Array, default: [] }
  };
  #patterns = [];
  #restoring = false;
  connect() {
    this.#patterns = this.urlExceptionsValue.map(toPattern);
    const turbo = window.Turbo;
    if (turbo !== void 0) {
      turbo.session.drive = this.enabledValue;
    }
    document.addEventListener("turbo:click", this.#onClick);
    document.addEventListener("turbo:before-prefetch", this.#onBeforePrefetch);
    document.addEventListener("turbo:before-visit", this.#onBeforeVisit, { capture: true });
    document.addEventListener("turbo:visit", this.#onVisit);
    document.addEventListener("turbo:before-render", this.#onBeforeRender);
  }
  disconnect() {
    document.removeEventListener("turbo:click", this.#onClick);
    document.removeEventListener("turbo:before-prefetch", this.#onBeforePrefetch);
    document.removeEventListener("turbo:before-visit", this.#onBeforeVisit, { capture: true });
    document.removeEventListener("turbo:visit", this.#onVisit);
    document.removeEventListener("turbo:before-render", this.#onBeforeRender);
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
  #onVisit = (event) => {
    this.#restoring = !this.enabledValue && isRestoreVisit(event);
    if (this.#restoring) {
      window.location.reload();
    }
  };
  #onBeforeRender = (event) => {
    if (this.#restoring) {
      this.#restoring = false;
      event.preventDefault();
    }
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
