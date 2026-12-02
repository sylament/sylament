---
paths:
  - "packages/*/src/{Columns,Components,Concerns,Filters,Query,State,Uploads}/**"
  - "packages/actions/src/*.php"
  - "packages/panels/src/{Pages,Resources,Twig/Components}/**"
description: What code that reads a live request may trust, and how it resolves what the client names.
---
# Security rules

- **Treat as written by an attacker every `#[LiveArg]`, every argument of an `#[Exposed]` method, every writable `LiveProp`, and every `LiveProp` mapped to the query string, writable or not,** because UX's checksum covers only the props the server sent, and the query string seeds a mapped prop at mount.
- **Validate a client-written prop where it is read (`getTableRecordsPerPage()`, `getTableFilterState()`), never only in its `onUpdated` hook,** because UX skips the hook for a write to one key of an array prop (`tableFilters.status`) and for the query string's seed.
- **Read a value of the wrong shape as absent before any cast, `trim()` or index,** because a crafted payload puts an array where a scalar belongs, and the `TypeError` is a 500.
- **Look up a column, filter, constraint, operator or component the client names among those the developer declared (`getSortableVisibleColumn()`), and bind its value with `setParameter()`,** because a field or operator name cannot be bound, so one taken from the request reaches any mapped field.
- **Resolve a record the client names through the host's own scoped query,** never by its class and key alone, because the key carries no checksum and would reach a record the host never lists.
- **Batch a key list the client sizes (`IdentifierConstraint::batch()`, `chunk()` for a write),** because one statement over composite keys takes time quadratic in a number the client chooses.
- **Decide whether a field is filled by its raw state (`blank($this->getRawState())`), never the cast one, when the answer chooses its constraints,** because a cast can null a tampered value and leave the raw one unguarded.

Background: `docs/progress/tables/host-can-paginate-records.md`, `docs/progress/tables/host-has-filters.md`, `docs/progress/tables/host-has-bulk-actions.md`, `docs/progress/schemas/interacts-with-schemas.md`, `docs/progress/schemas/record-key-contract.md`, `docs/progress/forms/select.md`, `docs/progress/panels/nested-resources.md`.
