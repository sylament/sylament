import { type Component } from "@symfony/ux-live-component";
/**
 * The live component that owns `element`: its closest live root (the element itself when it is
 * one), resolved through UX Live's registry. When the registry is not ready yet (the live
 * controller may connect after ours; `getComponent()` polls for ~55 ms and then rejects), it waits
 * for that root's `live:connect` for at most 2000 ms, then rejects naming the root.
 *
 * The returned promise rejects at once with a {@link NoLiveHostError} when neither `element` nor an
 * ancestor is a live root.
 */
export declare function resolveLiveHost(element: Element): Promise<Component>;
