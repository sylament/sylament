---
description: What the database holds for a record, whatever was written onto it since, and whether a managed record differs from it.
ports: []
owns:
  - packages/schemas/src/State/StoredValues.php
---
# StoredValues (schemas)

[`Sylament\Schemas\State\StoredValues`](../../../packages/schemas/src/State/StoredValues.php) is the one place that knows what the database holds.
[`ImageEntry`](../infolists/image-entry.md#an-image-entry-shows-only-what-the-database-stores-unless-told-otherwise) and [`ImageColumn`](../tables/image-column.md#a-column-signs-what-the-database-stores) ask it before they give a path a URL.
It is one service a request, forgotten at `kernel.reset`, and it hears `onFlush`, `postPersist` and `postUpdate` on every entity manager through DoctrineBundle's `doctrine.event_listener` tag.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`isMapped()` / `read()`](../../../packages/schemas/src/State/StoredValues.php) | — (Sylament-only) | done | — | [semantics](#what-a-record-stores) |
| [`differ()`](../../../packages/schemas/src/State/StoredValues.php) | — (Sylament-only) | done | — | [semantics](#what-differs-from-the-database) |
| [`onFlush()` / `postPersist()` / `postUpdate()` / `reset()`](../../../packages/schemas/src/State/StoredValues.php) | — (Sylament-only) | done | — | [semantics](#what-nothing-here-can-see) |

## Semantics

### What a record stores

Doctrine's original data is what the unit of work last computed, not what the database holds: a flush that is rolled back or vetoed, and a change set computed and never written, move it to what was typed.
So a record a flush or a change set touched in this request is read from the database again, by its identifier, as arrays and past the result cache and the second-level cache, with the relations the path crosses joined.
A record counts as touched when the flush writes it, when a written record points at it, before or after, and when a written collection holds it, because an inverse side is changed by writing the owning one.
A rolled back transaction, a vetoed or failed flush and a good save all come out right that way.
An object a column holds, other than an enum, a date, a `Uid` or a readonly one, is the instance the record has, so it is read from the database too.

A read that fails or finds nothing stores nothing, and so do a new, a detached and an unmapped record.
A path is mapped or not by the class alone, subclasses of a related one included, whether or not the record is managed.

### What differs from the database

`differ()` is true while a managed record, or the one asked about, holds something the database does not.
A record nothing touched is compared with its original data, and a touched one with its row: both sides of a field as its type writes them, so a date counts at its column's precision and a `Uuid` by its value, and an owned association by identifiers.
It is also true when a manager is closed or holds a record still to be inserted, when a record a flush wrote is held by no manager, when a record was removed with values of its own unsaved, and when the record asked about is of a mapped class and the database never held it.
It is asked only where a client can have written: in a live request and in one whose method is not safe.
Every ORM manager of the registry is asked, never the default one alone.

A cell or an image that asks it walks every managed record, so a table of rows over getters pays for that walk once an image in a live request.

### What nothing here can see

- A write outside the unit of work, a DQL or DBAL `UPDATE`, and a rollback of it after the record was loaded or refreshed.
- A record written onto and then detached or cleared before any flush: no manager holds it and no flush named it.
- A property Doctrine does not map, so a getter over one is not compared.
- A transaction that is still open while the page renders and is rolled back afterwards.
- A second-level cache region left holding what a rolled back transaction wrote, which a later request loads as the record's original data.
- An application that wires Doctrine without DoctrineBundle collects no listener, so a flush is not heard; the schemas manifest requires no Doctrine bundle.
