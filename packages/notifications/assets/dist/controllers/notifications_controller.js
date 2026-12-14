import { Controller } from "@hotwired/stimulus";
const stacks = /* @__PURE__ */ new Set();
class notifications_controller_default extends Controller {
  connect() {
    stacks.add(this.element);
  }
  disconnect() {
    stacks.delete(this.element);
  }
  receive(event) {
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
export {
  notifications_controller_default as default
};
//# sourceMappingURL=notifications_controller.js.map
