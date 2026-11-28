import { Controller } from "@hotwired/stimulus";
import Sortable from "sortablejs";
const ITEM_SELECTOR = "[data-sortable-item]";
const HANDLE_SELECTOR = "[data-sortable-handle]";
const ITEM_KEY_ATTRIBUTE = "data-sortable-item";
const GHOST_CLASS = "sy-sortable-ghost";
let initialized = false;
class sortable_controller_default extends Controller {
  static values = {
    animationDuration: { type: Number, default: 300 },
    group: String
  };
  #sortable = null;
  connect() {
    if (!initialized) {
      initialized = true;
      this.dispatch("sortable-init", {
        prefix: "sy",
        detail: { Sortable }
      });
    }
    const options = {
      group: this.groupValue === "" ? void 0 : this.groupValue,
      draggable: ITEM_SELECTOR,
      handle: HANDLE_SELECTOR,
      dataIdAttr: ITEM_KEY_ATTRIBUTE,
      animation: this.animationDurationValue,
      ghostClass: GHOST_CLASS,
      onEnd: this.#onEnd
    };
    this.dispatch("sortable-pre-connect", {
      prefix: "sy",
      detail: { options }
    });
    const instance = Sortable.create(this.element, options);
    this.#sortable = instance;
    this.dispatch("sortable-connect", {
      prefix: "sy",
      detail: { instance }
    });
  }
  disconnect() {
    this.#sortable?.destroy();
    this.#sortable = null;
  }
  #onEnd = (event) => {
    const { item, from, to, oldDraggableIndex, newDraggableIndex } = event;
    const reindexed = oldDraggableIndex !== newDraggableIndex;
    const moved = from !== to || reindexed;
    if (reindexed && newDraggableIndex !== void 0 && newDraggableIndex > 0) {
      const previous = to.querySelectorAll(`:scope > ${ITEM_SELECTOR}`)[newDraggableIndex - 1];
      if (previous !== void 0) {
        to.insertBefore(item, previous.nextSibling);
      }
    }
    if (!moved || this.#sortable === null) {
      return;
    }
    const detail = {
      items: this.#sortable.toArray(),
      item: item.getAttribute(ITEM_KEY_ATTRIBUTE),
      oldDraggableIndex: oldDraggableIndex ?? 0,
      newDraggableIndex: newDraggableIndex ?? 0
    };
    this.dispatch("sortable-end", { detail, bubbles: false, prefix: "sy" });
  };
}
export {
  sortable_controller_default as default
};
//# sourceMappingURL=sortable_controller.js.map
