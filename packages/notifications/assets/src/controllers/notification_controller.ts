import { Controller } from "@hotwired/stimulus";

const REMOVE_FALLBACK_MS = 400;

export default class extends Controller<HTMLElement> {
  static values = {
    duration: { type: Number, default: 0 },
  };

  declare readonly durationValue: number;

  #timer: number | undefined;
  #remaining: number | null = null;
  #startedAt: number | null = null;
  #closing = false;
  #hovered = false;
  #focusedWithin = false;

  connect(): void {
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

  disconnect(): void {
    window.clearTimeout(this.#timer);
    this.#timer = undefined;
  }

  pause(event: Event): void {
    if (this.#closing) {
      return;
    }

    const wasPaused = this.#hovered || this.#focusedWithin;

    this.#setReason(event.type, true);

    if (
      wasPaused ||
      this.#timer === undefined ||
      this.#remaining === null ||
      this.#startedAt === null
    ) {
      return;
    }

    this.#remaining = Math.max(0, this.#remaining - (performance.now() - this.#startedAt));
    window.clearTimeout(this.#timer);
    this.#timer = undefined;
    this.#startedAt = null;
  }

  resume(event: Event): void {
    this.#setReason(event.type, false);

    if (
      this.#closing ||
      this.#hovered ||
      this.#focusedWithin ||
      this.#remaining === null ||
      this.#timer !== undefined
    ) {
      return;
    }

    this.#run();
  }

  close(): void {
    const element = this.element;

    this.#closing = true;
    window.clearTimeout(this.#timer);
    this.#timer = undefined;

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

  handleActionClick(event: Event): void {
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

  #setReason(eventType: string, active: boolean): void {
    if (eventType === "mouseenter" || eventType === "mouseleave") {
      this.#hovered = active;
    } else if (eventType === "focusin" || eventType === "focusout") {
      this.#focusedWithin = active;
    }
  }

  #run(): void {
    this.#startedAt = performance.now();
    this.#timer = window.setTimeout(() => {
      this.#timer = undefined;
      this.#startedAt = null;
      this.#remaining = 0;
      this.close();
    }, this.#remaining ?? 0);
  }
}
