import { Controller } from "@hotwired/stimulus";
import { callSchemaComponentMethod, NoLiveHostError, resolveLiveHost } from "@sylament/support";
import {
  Select
} from "../utils/select.js";
const REFRESH_EVENT = "sy:select-refresh-selected-option-label";
const SEARCH_METHOD = "getSearchResultsForJs";
const INLINE_PREFIX_CLASS = "sy-select-input-has-inline-prefix";
const CONTAINER_INLINE_PREFIX_CLASS = "sy-fo-select-ctn-has-inline-prefix";
class select_controller_default extends Controller {
  static values = {
    key: String,
    statePath: String,
    modelBinding: String,
    options: Array,
    selectedOptions: Array,
    canSelectPlaceholder: Boolean,
    searchable: Boolean,
    dynamicSearchResults: Boolean,
    initialNoOptionsMessage: Boolean,
    searchDebounce: Number,
    optionsLimit: Number,
    maxItems: Number,
    maxItemsMessage: String,
    htmlAllowed: Boolean,
    labelsWrap: Boolean,
    position: String,
    reorderable: Boolean,
    searchFields: Array,
    placeholder: String,
    searchPrompt: String,
    searchingMessage: String,
    noSearchResultsMessage: String,
    noOptionsMessage: String,
    loadingMessage: String,
    searchLabel: String,
    clearLabel: String,
    removeOptionLabel: String,
    badgeClass: String
  };
  #generation = 0;
  #component = null;
  #select = null;
  #binding = { render: true, debounce: 0 };
  #id = "";
  connect() {
    void this.#connect(++this.#generation);
  }
  disconnect() {
    this.#generation++;
    const component = this.#component;
    const select = this.#select;
    this.#component = null;
    this.#select = null;
    if (component !== null) {
      component.off("render:finished", this.#onRender);
      component.element.removeEventListener(REFRESH_EVENT, this.#onRefreshLabel);
    }
    select?.destroy();
    if (this.#id !== "") {
      this.element.id = this.#id;
      this.#id = "";
    }
    this.element.style.removeProperty("display");
  }
  reorderableValueChanged() {
    const select = this.#select;
    if (select === null) {
      return;
    }
    select.isReorderable = this.reorderableValue;
    void select.updateSelectedDisplay();
  }
  async #connect(generation) {
    let component;
    try {
      component = await resolveLiveHost(this.element);
    } catch (error) {
      if (error instanceof NoLiveHostError) {
        return;
      }
      throw error;
    }
    if (generation !== this.#generation) {
      return;
    }
    this.#component = component;
    this.#binding = parseBinding(this.modelBindingValue);
    const multiple = this.element.multiple;
    const state = this.#state(component);
    const selectedOptions = labelsOf(this.selectedOptionsValue);
    this.#id = this.element.id;
    this.element.removeAttribute("id");
    this.element.style.display = "none";
    const select = new Select({
      element: this.element,
      id: this.#id === "" ? null : this.#id,
      badgeClass: this.badgeClassValue,
      canOptionLabelsWrap: this.labelsWrapValue,
      canSelectPlaceholder: this.canSelectPlaceholderValue,
      clearLabel: this.clearLabelValue,
      getOptionLabelUsing: null,
      getOptionLabelsUsing: null,
      getOptionsUsing: null,
      getSearchResultsUsing: this.dynamicSearchResultsValue ? (query) => callSchemaComponentMethod(component, this.keyValue, SEARCH_METHOD, {
        search: query
      }).then((results) => optionsOf(Array.isArray(results) ? results : [])) : null,
      hasDynamicOptions: false,
      hasDynamicSearchResults: this.dynamicSearchResultsValue,
      hasInitialNoOptionsMessage: this.initialNoOptionsMessageValue,
      initialOptionLabel: !multiple && typeof state === "string" && state !== "" ? selectedOptions.find((entry) => entry.value === state)?.label ?? null : null,
      initialOptionLabels: multiple ? selectedOptions : [],
      initialState: state,
      isAutofocused: this.element.autofocus,
      isDisabled: this.element.disabled,
      isHtmlAllowed: this.htmlAllowedValue,
      isMultiple: multiple,
      isReorderable: this.reorderableValue,
      isSearchable: this.searchableValue,
      loadingMessage: this.loadingMessageValue,
      maxItems: this.hasMaxItemsValue ? this.maxItemsValue : null,
      maxItemsMessage: this.maxItemsMessageValue,
      noOptionsMessage: this.noOptionsMessageValue,
      noSearchResultsMessage: this.noSearchResultsMessageValue,
      onStateChange: (value) => this.#onStateChange(value),
      options: optionsOf(this.optionsValue),
      optionsLimit: this.optionsLimitValue,
      placeholder: this.placeholderValue,
      position: this.hasPositionValue ? this.positionValue : null,
      removeOptionLabel: this.removeOptionLabelValue,
      searchableOptionFields: [...this.searchFieldsValue],
      searchDebounce: this.searchDebounceValue,
      searchingMessage: this.searchingMessageValue,
      searchLabel: this.searchLabelValue,
      searchPrompt: this.searchPromptValue,
      state,
      statePath: this.statePathValue
    });
    select.rememberLabels(selectedOptions);
    if (this.element.classList.contains(INLINE_PREFIX_CLASS)) {
      select.container.classList.add(CONTAINER_INLINE_PREFIX_CLASS);
    }
    this.#mirrorAria(select);
    this.#select = select;
    component.on("render:finished", this.#onRender);
    component.element.addEventListener(REFRESH_EVENT, this.#onRefreshLabel);
  }
  #onStateChange(value) {
    const component = this.#component;
    if (component === null) {
      return;
    }
    component.set(
      this.statePathValue,
      Array.isArray(value) ? [...value] : value ?? "",
      this.#binding.render,
      this.#binding.debounce
    );
  }
  #onRender = () => {
    const select = this.#select;
    const component = this.#component;
    if (select === null || component === null || !this.element.isConnected) {
      return;
    }
    select.replaceOptions(optionsOf(this.optionsValue));
    select.rememberLabels(labelsOf(this.selectedOptionsValue));
    const state = this.#state(component);
    if (!sameState(state, select.state, this.element.multiple, this.reorderableValue)) {
      select.state = state;
      void select.updateSelectedDisplay();
      select.renderOptions();
    }
    if (this.element.disabled) {
      select.disable();
    } else {
      select.enable();
    }
    this.#mirrorAria(select);
  };
  /** The hidden `<select>` is what the server marks invalid, required or described; the combobox button is what the user operates. */
  #mirrorAria(select) {
    for (const name of ["aria-describedby", "aria-invalid", "aria-required"]) {
      const value = this.element.getAttribute(name);
      if (value === null) {
        select.selectButton.removeAttribute(name);
      } else {
        select.selectButton.setAttribute(name, value);
      }
    }
  }
  #onRefreshLabel = (event) => {
    const component = this.#component;
    if (component === null || event.target !== component.element || !(event instanceof CustomEvent)) {
      return;
    }
    const detail = event.detail;
    if (isRecord(detail) && detail.statePath === this.statePathValue) {
      this.#onRender();
      this.#select?.refreshLabels();
    }
  };
  /** The value store's entry for the state path, as the strings the engine compares. */
  #state(component) {
    const raw = component.valueStore.get(this.statePathValue);
    if (this.element.multiple) {
      if (Array.isArray(raw)) {
        return raw.filter((value) => !isBlank(value)).map(String);
      }
      return isBlank(raw) ? [] : [String(raw)];
    }
    return isBlank(raw) ? "" : String(raw);
  }
}
function parseBinding(directive) {
  const binding = { render: true, debounce: 0 };
  const modifiers = directive.split("|");
  modifiers.pop();
  for (const modifier of modifiers) {
    const match = /^(\w+)(?:\((.*)\))?$/.exec(modifier.trim());
    if (match === null) {
      continue;
    }
    const [, name, argument = ""] = match;
    if (name === "norender") {
      binding.render = false;
    } else if (name === "debounce") {
      binding.debounce = Number.parseInt(argument, 10) || 0;
    }
  }
  return binding;
}
function optionsOf(entries) {
  const list = [];
  for (const entry of entries) {
    if (!isRecord(entry)) {
      continue;
    }
    if (Array.isArray(entry.options)) {
      const group = { label: String(entry.label ?? ""), options: [] };
      for (const option of entry.options) {
        if (isRecord(option)) {
          group.options.push(optionOf(option));
        }
      }
      list.push(group);
    } else {
      list.push(optionOf(entry));
    }
  }
  return list;
}
function optionOf(entry) {
  return {
    label: String(entry.label ?? ""),
    value: String(entry.value ?? ""),
    isDisabled: Boolean(entry.isDisabled)
  };
}
function labelsOf(entries) {
  const labels = [];
  for (const entry of entries) {
    if (isRecord(entry)) {
      labels.push({ value: String(entry.value ?? ""), label: String(entry.label ?? "") });
    }
  }
  return labels;
}
function sameState(a, b, multiple, ordered) {
  if (!multiple) {
    return a === b;
  }
  const left = Array.isArray(a) ? ordered ? a : [...a].sort() : [];
  const right = Array.isArray(b) ? ordered ? b : [...b].sort() : [];
  return left.length === right.length && left.every((value, index) => value === right[index]);
}
function isRecord(value) {
  return typeof value === "object" && value !== null;
}
function isBlank(value) {
  return value === null || value === void 0 || value === "";
}
export {
  select_controller_default as default
};
//# sourceMappingURL=select_controller.js.map
