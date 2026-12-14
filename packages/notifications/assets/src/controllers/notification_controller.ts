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

  connect(): void {
    if (this.durationValue <= 0) {
      return;
    }

    this.#remaining = this.durationValue;
    this.#hovered = this.element.matches(":hover");

    if (!this.#hovered) {
      this.#run();
    }
  }

  disconnect(): void {
    window.clearTimeout(this.#timer);
    this.#timer = undefined;
  }

  pause(event: Event & { params?: { reason?: string } }): void {
    if (this.#closing) {
      return;
    }

    const wasPaused = this.#hovered;

    this.#setReason(event.params?.reason, true);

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

  resume(event: Event & { params?: { reason?: string } }): void {
    this.#setReason(event.params?.reason, false);

    if (this.#closing || this.#hovered || this.#remaining === null || this.#timer !== undefined) {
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

  #setReason(reason: string | undefined, active: boolean): void {
    if (reason === "hover") {
      this.#hovered = active;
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
