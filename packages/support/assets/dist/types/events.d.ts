/**
 * The browser events Sylament promises to application code, typed onto the DOM's own event maps so
 * `addEventListener()` infers each `CustomEvent`'s detail.
 *
 * The file imports nothing: an AssetMapper application has no node_modules, so a reference to
 * sortablejs' or filepond's own declarations would not resolve there, and the library objects are
 * typed by the structural interfaces below, which the real objects satisfy.
 */
/** The theme modes `sy:theme-changed` carries, as both the command and the notification. */
export type ThemeMode = "light" | "dark" | "system";
/** `sy:theme-changed`, on `window`. */
export type ThemeChangedDetail = {
    mode: ThemeMode;
};
/** `sy:open-modal`, `sy:close-modal` and the four section events, on `window`: the target's id. */
export type ModalDetail = {
    id: string;
};
/** The SortableJS constructor, as far as a listener needs it: plugins mount on it. */
export interface SortableLibrary {
    create(element: HTMLElement, options?: Record<string, unknown>): SortableInstance;
    mount(...plugins: object[]): void;
}
/** A SortableJS instance, as far as a listener needs it. */
export interface SortableInstance {
    readonly el: HTMLElement;
    option(name: string, value?: unknown): unknown;
    toArray(): string[];
}
/** The FilePond module namespace, as far as a listener needs it: plugins register on it. */
export interface FilePondLibrary {
    create(element?: Element, options?: Record<string, unknown>): FilePondInstance;
    registerPlugin(...plugins: unknown[]): void;
}
/** A FilePond instance, as far as a listener needs it. */
export interface FilePondInstance {
    readonly element: Element | null;
    setOptions(options: Record<string, unknown>): void;
}
/** `sy:sortable-init`, once per page, before the first SortableJS instance is created. */
export type SortableInitDetail = {
    Sortable: SortableLibrary;
};
/** `sy:sortable-pre-connect`: the options `Sortable.create()` receives, mutated in place. */
export type SortablePreConnectDetail = {
    options: Record<string, unknown>;
};
/** `sy:sortable-connect`: the instance just created on the list element. */
export type SortableConnectDetail = {
    instance: SortableInstance;
};
/** `sy:sortable-end`, on the list element after a real move; it does not bubble. */
export type SortableEndDetail = {
    /** Every draggable child's key, in the new DOM order. */
    items: string[];
    /** The dragged child's key. */
    item: string | null;
    /** Positions among the draggable children only (the list may interleave chrome). */
    oldDraggableIndex: number;
    newDraggableIndex: number;
};
/** `sy:file-upload-init`, once per page, before the first FilePond instance is created. */
export type FileUploadInitDetail = {
    FilePond: FilePondLibrary;
};
/** `sy:file-upload-pre-connect`: the options `FilePond.create()` receives, mutated in place. */
export type FileUploadPreConnectDetail = {
    options: Record<string, unknown>;
};
/** `sy:file-upload-connect`: the instance just created on the field's input. */
export type FileUploadConnectDetail = {
    instance: FilePondInstance;
};
/** The events that bubble from an element: heard on it, its ancestors, `document` and `window`. */
type BubblingEvents = {
    "sy:sortable-init": CustomEvent<SortableInitDetail>;
    "sy:sortable-pre-connect": CustomEvent<SortablePreConnectDetail>;
    "sy:sortable-connect": CustomEvent<SortableConnectDetail>;
    "sy:file-upload-init": CustomEvent<FileUploadInitDetail>;
    "sy:file-upload-pre-connect": CustomEvent<FileUploadPreConnectDetail>;
    "sy:file-upload-connect": CustomEvent<FileUploadConnectDetail>;
    "sy:modal-dismissed": CustomEvent<Record<string, never>>;
};
declare global {
    interface WindowEventMap extends BubblingEvents {
        "sy:theme-changed": CustomEvent<ThemeChangedDetail>;
        "sy:open-modal": CustomEvent<ModalDetail>;
        "sy:close-modal": CustomEvent<ModalDetail>;
        "sy:collapse-section": CustomEvent<ModalDetail>;
        "sy:expand-section": CustomEvent<ModalDetail>;
        "sy:open-section": CustomEvent<ModalDetail>;
        "sy:toggle-section": CustomEvent<ModalDetail>;
        "sy:refresh-sidebar": CustomEvent<Record<string, never>>;
        "sy:refresh-topbar": CustomEvent<Record<string, never>>;
    }
    interface DocumentEventMap extends BubblingEvents {
    }
    interface ElementEventMap extends BubblingEvents {
        "sy:sortable-end": CustomEvent<SortableEndDetail>;
    }
}
export {};
