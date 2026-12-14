import { Controller } from "@hotwired/stimulus";
const REMOVE_FALLBACK_MS = 400;
class notification_controller_default extends Controller {
  static values = {
    duration: { type: Number, default: 0 }
  };
  #timer;
  #remaining = null;
  #startedAt = null;
  #closing = false;
  #hovered = false;
  #focusedWithin = false;
  connect() {
    if (this.durationValue <= 0) {
      return;
    }
    this.#remaining = this.durationValue;
    this.#hovered = this.element.matches(":hover");
    this.#focusedWithin = this.element.contains(document.activeElement);
    if (!this.#hovered && !this.#focusedWithin) {
      this.#run();
    }
  }
  disconnect() {
    window.clearTimeout(this.#timer);
    this.#timer = void 0;
  }
  pause(event) {
    if (this.#closing) {
      return;
    }
    const wasPaused = this.#hovered || this.#focusedWithin;
    this.#setReason(event.type, true);
    if (wasPaused || this.#timer === void 0 || this.#remaining === null || this.#startedAt === null) {
      return;
    }
    this.#remaining = Math.max(0, this.#remaining - (performance.now() - this.#startedAt));
    window.clearTimeout(this.#timer);
    this.#timer = void 0;
    this.#startedAt = null;
  }
  resume(event) {
    this.#setReason(event.type, false);
    if (this.#closing || this.#hovered || this.#focusedWithin || this.#remaining === null || this.#timer !== void 0) {
      return;
    }
    this.#run();
  }
  close() {
    const element = this.element;
    this.#closing = true;
    window.clearTimeout(this.#timer);
    this.#timer = void 0;
    element.style.height = `${element.offsetHeight}px`;
    void element.offsetHeight;
    element.classList.add("sy-closing");
    element.style.height = "0";
    element.addEventListener("transitionend", (event) => {
      if (event.target === element) {
        element.remove();
      }
    });
    window.setTimeout(() => element.remove(), REMOVE_FALLBACK_MS);
  }
  handleActionClick(event) {
    const origin = event.target;
    if (!(origin instanceof Element)) {
      return;
    }
    const trigger = origin.closest("[data-sy-action-close]");
    if (!(trigger instanceof HTMLElement) || !this.element.contains(trigger)) {
      return;
    }
    this.close();
  }
  #setReason(eventType, active) {
    if (eventType === "mouseenter" || eventType === "mouseleave") {
      this.#hovered = active;
    } else if (eventType === "focusin" || eventType === "focusout") {
      this.#focusedWithin = active;
    }
  }
  #run() {
    this.#startedAt = performance.now();
    this.#timer = window.setTimeout(() => {
      this.#timer = void 0;
      this.#startedAt = null;
      this.#remaining = 0;
      this.close();
    }, this.#remaining ?? 0);
  }
}
export {
  notification_controller_default as default
};
//# sourceMappingURL=notification_controller.js.map
