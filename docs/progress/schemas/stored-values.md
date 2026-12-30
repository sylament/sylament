---
description: What the database holds for a managed record, read from Doctrine's original data, and whether a managed record differs from it.
ports: []
owns:
  - packages/schemas/src/State/StoredValues.php
---
# StoredValues (schemas)

[`Sylament\Schemas\State\StoredValues`](../../../packages/schemas/src/State/StoredValues.php) is the one place that reads Doctrine's original data.
[`ImageEntry`](../infolists/image-entry.md#a-path-gets-a-url-only-when-the-database-or-nothing-a-client-sent-vouches-for-it) and [`ImageColumn`](../tables/image-column.md#a-column-signs-only-stored-paths-once-a-form-has-written) ask it which paths a record stores, beside the host's `hasMappedRecord()`.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`read()` / `isStored()` / `hasChanges()`](../../../packages/schemas/src/State/StoredValues.php) | — (Sylament-only) | done | — | [semantics](#what-cannot-be-known-counts-as-not-stored-or-as-changed) |
| [`HasSchemas::hasMappedRecord()`](../../../packages/schemas/src/Concerns/HasSchemas.php) | — (Sylament-only) | done | — | [semantics](#the-host-says-whether-a-form-wrote-onto-a-record) |

## Semantics

### What cannot be known counts as not stored or as changed

Doctrine keeps the original value of a field as PHP holds it, so an object in a column is the same instance the record has, and a form that writes into it changes both.
`read()` therefore answers nothing below such an object, and `hasChanges()` counts a record holding one as changed; enums and dates are compared by their value.
A value that only looks changed costs one image in one response.

A new, a detached and an unmapped record hold nothing.
An uninitialized record is unchanged and is not loaded to learn that.
Every ORM manager of the registry is asked, or the one manager it is given.

### The host says whether a form wrote onto a record

`Schema::getData()` ends in the host's `validateSchemaRecord()`, which raises the flag before anything can return or throw.
The flag lives on the host, not on the schema, because an action's modal schema is forgotten when the modal closes while the row behind it still shows the record.
It is no `LiveProp`: a new request reads the record anew.
