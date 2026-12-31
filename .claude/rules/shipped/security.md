---
paths:
  - "packages/*/src/{Columns,Components,Concerns,Filters,Query,State,Uploads}/**"
  - "packages/actions/src/*.php"
  - "packages/panels/src/{Auth,EventListener,Pages,Resources,Twig/Components}/**"
  - "packages/tables/src/{Table,Grouping}/**"
  - "packages/schemas/src/Identity/**"
  - "packages/forms/src/Validation/**"
description: What code that reads a live request may trust, and how it resolves what the client names.
---
# Security rules

- **Treat as written by an attacker every `#[LiveArg]`, every argument of an `#[Exposed]` method, every writable `LiveProp`, and every `LiveProp` mapped to the query string, writable or not,** because UX's checksum covers only the props the server sent, and the query string seeds a mapped prop at mount.
- **Validate a client-written prop where it is read (`getTableRecordsPerPage()`, `getTableFilterState()`), never only in its `onUpdated` hook,** because UX skips the hook for a write to one key of an array prop (`tableFilters.status`) and for the query string's seed.
- **Read a value of the wrong shape as absent before any cast, `trim()` or index,** because a crafted payload puts an array where a scalar belongs, and the `TypeError` is a 500.
- **Look up a column, filter, constraint, operator or component the client names among those the developer declared (`getSortableVisibleColumn()`), and bind its value with `setParameter()`,** because a field or operator name cannot be bound, so one taken from the request reaches any mapped field.
- **Build every `LIKE` on a client-typed term through `SearchConstraint::like()`, which escapes `%`, `_`, `[` and `!`,** because binding stops injection but a typed `%` or `_` is still a wildcard that widens the match.
- **Invoke a host method the client names (`HasActions::getAction()`) only when it takes no required argument, declares an `Action` return type and is no method of the host's contract, and mount the action only under its own `getName()` (`resolveAction()`),** because the name the client sends reaches any method of the host, one of the contract's is the host's own machinery (`getMountedAction()` answers a mounted action under a name that is not its own), and an action named otherwise would run under a name the developer never declared.
- **Answer `false` from `isSchemaReachable()` for a schema method a host declares without showing it, such as a `form()` that only feeds a modal, and list it in `schemas()` where the host does show it,** because `resolveSchemaByName()` otherwise builds it for any client that names it, and its actions and `#[Exposed]` methods run with no record.
- **Resolve a record the client names through the host's own scoped query,** never by its class and key alone, because the key carries no checksum and would reach a record the host never lists.
- **Bind no client `recordKey` to an action outside a table or schema, whose record is its page's or a `record(fn (array $arguments) => …)` closure's over the host's own scoped query, and refuse a key of such an action's root frame, or of a schema component's frame whose action takes that component's record, that differs from the one the resolved action mints (`HasActions::resolveActions()`),** because the key carries no checksum, so a bound key would let the client choose the record such an action runs on, and an uncompared one lets an action run on the record that took its component's place.
- **Ask `StoredValues` before giving a path a URL, as `ImageColumn` and `ImageEntry` do (`canResolveStoredFile()`), and hand a callback the path as the storage reads it (Flysystem's `WhitespacePathNormalizer`),** because a record holds what a client typed until it is read anew, and a signed URL opens a private file.
- **Batch a key list the client sizes (`IdentifierConstraint::batch()`, `chunk()` for a write),** because one statement over composite keys takes time quadratic in a number the client chooses.
- **Decide whether a field is filled by its raw state (`blank($this->getRawState())`), never the cast one, when the answer chooses its constraints,** because a cast can null a tampered value and leave the raw one unguarded.
- **Hand a write, a mutate hook or a `using()` closure the schema's `getState()`, never `getStateSnapshot()`, the raw state or the writable prop,** because only `getState()` prunes the bag to the keys its fields declare, so a key the client invents under any name would otherwise reach the record.
- **Re-ask a host's access check at `#[PostMount]` and on every live request before any `onUpdated` hook, from the hydrate callbacks of the props it reads, whichever arrives last, and at `#[PostHydrate(priority: 100)]` whenever it has not passed on the request (`CanAuthorizeAccess`), never only when its page or tab is drawn,** because a signed snapshot binds no user and outlives a revoked access, UX runs every `onUpdated` hook before any `#[PostHydrate]`, and a subclass that redeclares one of those props without its `hydrateWith:` never reports it.

Background: `docs/progress/tables/host-can-paginate-records.md`, `docs/progress/tables/host-has-filters.md`, `docs/progress/tables/host-has-bulk-actions.md`, `docs/progress/schemas/interacts-with-schemas.md`, `docs/progress/schemas/record-key-contract.md`, `docs/progress/forms/select.md`, `docs/progress/panels/nested-resources.md`, `docs/progress/panels/relation-manager.md`, `docs/progress/actions/has-actions.md`, `docs/progress/schemas/search-constraint.md`, `docs/progress/schemas/schema.md`, `docs/progress/schemas/stored-values.md`, `docs/internals/authorization.md`.
