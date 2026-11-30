import {
  autoUpdate,
  computePosition,
  flip as flipMiddleware,
  offset as offsetMiddleware,
  shift as shiftMiddleware
} from "@floating-ui/dom";
import { Controller } from "@hotwired/stimulus";
class dropdown_controller_default extends Controller {
  static targets = ["trigger", "panel"];
  static values = {
    placement: { type: String, default: "bottom-start" },
    offset: { type: Number, default: 8 },
    flip: { type: Boolean, default: true },
    teleport: { type: Boolean, default: false }
  };
  #isOpen = false;
  #stopPositioning = null;
  #panelObserver = null;
  #onPointerDown = (event) => {
    if (event.target instanceof Node && !this.element.contains(event.target)) {
      this.close();
    }
  };
  #onKeyDown = (event) => {
    if (event.key !== "Escape" || event.defaultPrevented || this.#holdsOpenDropdown()) {
      return;
    }
    event.preventDefault();
    this.close();
    this.#focusableTrigger()?.focus();
  };
  #onFocusOut = (event) => {
    if (event.relatedTarget instanceof Node && !this.element.contains(event.relatedTarget)) {
      this.close();
    }
  };
  #onPanelMutated = () => {
    if (!this.#isOpen || !this.hasPanelTarget || !this.panelTarget.hidden) {
      return;
    }
    this.#showPanel(this.panelTarget);
  };
  connect() {
    this.#focusableTrigger()?.setAttribute("aria-haspopup", "true");
    this.#syncExpanded(this.#isOpen);
  }
  disconnect() {
    this.close();
    this.#panelObserver?.disconnect();
    this.#panelObserver = null;
  }
  panelTargetConnected(panel) {
    this.#panelObserver?.disconnect();
    this.#panelObserver = new MutationObserver(this.#onPanelMutated);
    this.#panelObserver.observe(panel, { attributeFilter: ["hidden"] });
    if (!this.#isOpen) {
      if (!panel.hidden) {
        panel.hidden = true;
      }
      return;
    }
    this.#showPanel(panel);
  }
  panelTargetDisconnected(panel) {
    if (this.hasPanelTarget && this.panelTarget !== panel) {
      return;
    }
    this.#panelObserver?.disconnect();
    this.#panelObserver = null;
    this.#stopPositioning?.();
    this.#stopPositioning = null;
  }
  toggle() {
    if (this.#isOpen) {
      this.close();
      return;
    }
    this.open();
  }
  open() {
    if (this.#isOpen) {
      return;
    }
    this.#isOpen = true;
    this.#showPanel(this.panelTarget);
    document.addEventListener("pointerdown", this.#onPointerDown);
    document.addEventListener("keydown", this.#onKeyDown);
    this.element.addEventListener("focusout", this.#onFocusOut);
  }
  close() {
    if (!this.#isOpen) {
      return;
    }
    this.#isOpen = false;
    this.#stopPositioning?.();
    this.#stopPositioning = null;
    document.removeEventListener("pointerdown", this.#onPointerDown);
    document.removeEventListener("keydown", this.#onKeyDown);
    this.element.removeEventListener("focusout", this.#onFocusOut);
    if (this.hasPanelTarget) {
      this.panelTarget.hidden = true;
    }
    this.#syncExpanded(false);
  }
  #showPanel(panel) {
    panel.hidden = false;
    this.#syncExpanded(true);
    this.#startPositioning(panel);
  }
  #startPositioning(panel) {
    this.#stopPositioning?.();
    this.#stopPositioning = autoUpdate(this.triggerTarget, panel, () => {
      void this.#position(panel);
    });
  }
  async #position(panel) {
    panel.style.position = this.teleportValue ? "fixed" : "";
    const { x, y } = await computePosition(this.triggerTarget, panel, {
      placement: this.placementValue,
      strategy: this.teleportValue ? "fixed" : "absolute",
      middleware: [
        offsetMiddleware(this.offsetValue),
        ...this.flipValue ? [flipMiddleware()] : [],
        shiftMiddleware({ padding: 8 })
      ]
    });
    panel.style.left = `${x}px`;
    panel.style.top = `${y}px`;
  }
  /**
   * A nested dropdown's panel sits inside this one's, and this listener, registered first, hears
   * its Escape first: leaving it to the nested one closes one layer per key. Only a dropdown
   * controller's own panel target counts, since forms' select listbox shares the panel class and
   * hides by `display` instead.
   */
  #holdsOpenDropdown() {
    return this.hasPanelTarget && this.panelTarget.querySelector(
      `[${this.context.schema.targetAttributeForScope(this.identifier)}="panel"]:not([hidden])`
    ) !== null;
  }
  #syncExpanded(isOpen) {
    this.#focusableTrigger()?.setAttribute("aria-expanded", isOpen ? "true" : "false");
  }
  #focusableTrigger() {
    return this.triggerTarget.querySelector("button, a, [tabindex]") ?? this.triggerTarget;
  }
}
export {
  dropdown_controller_default as default
};
//# sourceMappingURL=dropdown_controller.js.map
