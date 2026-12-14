import { Controller } from "@hotwired/stimulus";

const stacks = new Set<HTMLElement>();

/** Appends server-rendered toast HTML delivered by the `sy:notification` browser event. */
export default class extends Controller<HTMLElement> {
  connect(): void {
    stacks.add(this.element);
  }

  disconnect(): void {
    stacks.delete(this.element);
  }

  receive(event: CustomEvent<{ html?: unknown }>): void {
    const html = event.detail?.html;

    if (typeof html !== "string") {
      return;
    }

    if (this.element !== [...stacks].find((stack) => stack.isConnected)) {
      return;
    }

    this.element.insertAdjacentHTML("beforeend", html);
  }
}
