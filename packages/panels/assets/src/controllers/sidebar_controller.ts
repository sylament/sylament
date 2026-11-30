import { Controller } from "@hotwired/stimulus";

const STORAGE_KEY = "sylament.panels.sidebar.collapsedGroups";
const DESKTOP_OPEN_KEY = "sylament.panels.sidebar.desktopOpen";
const OPEN_CLASS = "sy-pa-sidebar-open";
const COLLAPSED_CLASS = "sy-collapsed";
const DESKTOP_COLLAPSED_CLASS = "sy-pa-sidebar-collapsed";
const RAIL_CLASS = "sy-pa-body-has-sidebar-collapsible-on-desktop";
const FULLY_COLLAPSIBLE_CLASS = "sy-pa-body-has-sidebar-fully-collapsible-on-desktop";
const GROUP_BUTTON_SELECTOR = ".sy-pa-sidebar-group-btn[aria-expanded]";
const ITEM_BUTTON_SELECTOR = ".sy-pa-sidebar-item-btn";
const ITEM_LABEL_SELECTOR = ".sy-pa-sidebar-item-label";

export default class extends Controller<HTMLElement> {
  static targets = ["sidebar", "toggleButton", "expandButton", "collapseButton"];

  declare readonly sidebarTarget: HTMLElement;
  declare readonly hasSidebarTarget: boolean;
  declare readonly toggleButtonTarget: HTMLElement;
  declare readonly hasToggleButtonTarget: boolean;
  declare readonly expandButtonTargets: HTMLElement[];
  declare readonly collapseButtonTargets: HTMLElement[];

  #morphObserver: MutationObserver | null = null;

  #closeBeforeCache = (): void => {
    this.close();
  };

  #closeOnItemClick = (event: MouseEvent): void => {
    if (
      event.target instanceof Element &&
      this.hasSidebarTarget &&
      this.sidebarTarget.contains(event.target) &&
      event.target.closest(ITEM_BUTTON_SELECTOR) !== null
    ) {
      this.close();
    }
  };

  connect(): void {
    this.element.addEventListener("click", this.#closeOnItemClick);
    document.addEventListener("turbo:before-cache", this.#closeBeforeCache);

    this.#applyCollapsedGroups();
    this.#applyDesktopState();
  }

  disconnect(): void {
    this.element.removeEventListener("click", this.#closeOnItemClick);
    document.removeEventListener("turbo:before-cache", this.#closeBeforeCache);
  }

  /**
   * The live sidebar's refresh morphs the server's markup over what this controller wrote, so the stored
   * groups and the rail's titles are re-applied after every change inside it; each write happens only when
   * its value differs, which is what keeps the observer from feeding itself.
   */
  sidebarTargetConnected(sidebar: HTMLElement): void {
    this.#morphObserver?.disconnect();
    this.#morphObserver = new MutationObserver(() => {
      this.#applyCollapsedGroups();
      this.#syncItemTitles();
    });
    this.#morphObserver.observe(sidebar, {
      subtree: true,
      childList: true,
      attributes: true,
      attributeFilter: ["class", "aria-expanded", "data-group-label", "title"],
    });
  }

  sidebarTargetDisconnected(): void {
    this.#morphObserver?.disconnect();
    this.#morphObserver = null;
  }

  toggle(): void {
    this.#syncToggleButton(this.element.classList.toggle(OPEN_CLASS));
  }

  close(): void {
    this.element.classList.remove(OPEN_CLASS);
    this.#syncToggleButton(false);
  }

  /**
   * An Escape a dropdown or a modal inside the shell already consumed closes that layer only.
   */
  closeOnEscape(event: KeyboardEvent): void {
    if (event.key === "Escape" && !event.defaultPrevented) {
      this.close();
    }
  }

  expand(): void {
    this.#setDesktopOpen(true);
    this.#focusFirstRendered(this.collapseButtonTargets);
  }

  collapse(): void {
    this.#setDesktopOpen(false);
    this.#focusFirstRendered(this.expandButtonTargets);
  }

  toggleGroup(event: Event): void {
    const group = (event.currentTarget as HTMLElement).closest<HTMLElement>("[data-group-label]");

    if (group === null) {
      return;
    }

    const collapsed = group.classList.toggle(COLLAPSED_CLASS);
    this.#syncGroupButton(group, collapsed);
    this.#persistCollapsedGroups();
  }

  #setDesktopOpen(open: boolean): void {
    try {
      window.localStorage.setItem(DESKTOP_OPEN_KEY, JSON.stringify(open));
    } catch {
      // Storage unavailable: collapsing still works, it just won't persist.
    }

    document.documentElement.classList.toggle(DESKTOP_COLLAPSED_CLASS, !open);
    this.#syncItemTitles();
  }

  /**
   * The head script applied the same state before the first paint; this re-applies it after a
   * Turbo visit, which swaps the body and keeps `<html>`, and clears it on a panel that cannot collapse.
   */
  #applyDesktopState(): void {
    const isCollapsible =
      this.element.classList.contains(RAIL_CLASS) ||
      this.element.classList.contains(FULLY_COLLAPSIBLE_CLASS);

    document.documentElement.classList.toggle(
      DESKTOP_COLLAPSED_CLASS,
      isCollapsible && this.#readStored(DESKTOP_OPEN_KEY) === false,
    );
    this.#syncItemTitles();
  }

  /**
   * A rail item shows its icon alone, so its label becomes its native title while the rail is collapsed;
   * an attribute is written only when it changes.
   */
  #syncItemTitles(): void {
    if (!this.hasSidebarTarget) {
      return;
    }

    const isRail =
      this.element.classList.contains(RAIL_CLASS) &&
      document.documentElement.classList.contains(DESKTOP_COLLAPSED_CLASS);

    for (const item of this.sidebarTarget.querySelectorAll<HTMLElement>(ITEM_BUTTON_SELECTOR)) {
      const label = item.querySelector(ITEM_LABEL_SELECTOR)?.textContent?.trim() ?? "";

      if (isRail && label !== "") {
        if (item.getAttribute("title") !== label) {
          item.setAttribute("title", label);
        }
      } else if (item.hasAttribute("title")) {
        item.removeAttribute("title");
      }
    }
  }

  #focusFirstRendered(buttons: HTMLElement[]): void {
    buttons.find((button) => button.getClientRects().length > 0)?.focus();
  }

  #applyCollapsedGroups(): void {
    const collapsed = this.#readCollapsedGroups();

    if (collapsed === null) {
      this.#persistCollapsedGroups();

      return;
    }

    for (const group of this.#collapsibleGroupElements()) {
      const label = group.dataset.groupLabel ?? "";
      const isCollapsed = collapsed.includes(label);

      if (group.classList.contains(COLLAPSED_CLASS) !== isCollapsed) {
        group.classList.toggle(COLLAPSED_CLASS, isCollapsed);
      }

      this.#syncGroupButton(group, isCollapsed);
    }
  }

  #persistCollapsedGroups(): void {
    const labels = this.#collapsibleGroupElements()
      .filter((group) => group.classList.contains(COLLAPSED_CLASS))
      .map((group) => group.dataset.groupLabel ?? "");

    try {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify(labels));
    } catch {
      // Storage unavailable: collapsing still works, it just won't persist.
    }
  }

  /**
   * Null means "no usable stored state" — absent key, unavailable storage, or an unreadable
   * value — and the caller seeds the key from the server-rendered state instead of applying one.
   */
  #readCollapsedGroups(): string[] | null {
    const parsed = this.#readStored(STORAGE_KEY);

    return Array.isArray(parsed)
      ? parsed.filter((label): label is string => typeof label === "string")
      : null;
  }

  #readStored(key: string): unknown {
    let raw: string | null = null;

    try {
      raw = window.localStorage.getItem(key);
    } catch {
      return null;
    }

    if (raw === null) {
      return null;
    }

    try {
      return JSON.parse(raw);
    } catch {
      return null;
    }
  }

  /**
   * A non-collapsible group renders the same label class on a plain element with no disclosure
   * wiring, so the button filter is what keeps stored state off it: collapsing one would hide its
   * items with no affordance to reopen them.
   */
  #collapsibleGroupElements(): HTMLElement[] {
    if (!this.hasSidebarTarget) {
      return [];
    }

    return Array.from(
      this.sidebarTarget.querySelectorAll<HTMLElement>("[data-group-label]"),
    ).filter((group) => this.#groupButton(group) !== null);
  }

  #groupButton(group: HTMLElement): Element | null {
    return group.querySelector(GROUP_BUTTON_SELECTOR);
  }

  #syncGroupButton(group: HTMLElement, collapsed: boolean): void {
    const button = this.#groupButton(group);
    const expanded = collapsed ? "false" : "true";

    if (button !== null && button.getAttribute("aria-expanded") !== expanded) {
      button.setAttribute("aria-expanded", expanded);
    }
  }

  #syncToggleButton(open: boolean): void {
    if (this.hasToggleButtonTarget) {
      this.toggleButtonTarget.setAttribute("aria-expanded", String(open));
    }
  }
}
