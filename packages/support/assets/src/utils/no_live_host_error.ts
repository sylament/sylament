/**
 * Thrown by `resolveLiveHost()` when no live root sits above the element, which a caller that
 * can stay inert without a host tells apart from a root that never connects.
 *
 * @internal
 */
export class NoLiveHostError extends Error {
  constructor(message: string) {
    super(message);
    this.name = "NoLiveHostError";
  }
}
