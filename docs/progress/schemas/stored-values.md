---
description: What the database holds for a record, whatever was written onto it since, and whether a managed record differs from it.
ports: []
owns:
  - packages/schemas/src/State/StoredValues.php
---
# StoredValues (schemas)

[`Sylament\Schemas\State\StoredValues`](../../../packages/schemas/src/State/StoredValues.php) is the one place that knows what the database holds.
[`ImageEntry`](../infolists/image-entry.md#an-image-entry-shows-only-what-the-database-stores-unless-told-otherwise) and [`ImageColumn`](../tables/image-column.md#a-column-signs-what-the-database-stores) ask it before they give a path a URL.
It is one service a request, forgotten at `kernel.reset`, and it hears `onFlush`, `postPersist`, `postUpdate` and `postFlush` on every entity manager through DoctrineBundle's `doctrine.event_listener` tag, and `kernel.view` and `kernel.exception`.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`isMapped()` / `read()`](../../../packages/schemas/src/State/StoredValues.php) | — (Sylament-only) | done | — | [semantics](#what-a-record-stores) |
| [`differ()`](../../../packages/schemas/src/State/StoredValues.php) | — (Sylament-only) | done | — | [semantics](#what-differs-from-the-database) |
| [`onFlush()` / `postPersist()` / `postUpdate()` / `postFlush()` / `onDraw()` / `reset()`](../../../packages/schemas/src/State/StoredValues.php) | — (Sylament-only) | done | — | [semantics](#when-original-data-answers) · [semantics](#what-nothing-here-can-see) |

## Semantics

### When original data answers

Doctrine's original data is what the unit of work last computed, not what the database holds: a flush that is rolled back or vetoed moves it to what was typed.
Nothing tells a commit from a rollback afterwards, so none is inferred: nothing differs from the database when everything the flushes wrote is in it, however it came there.

A flush is noted as it is computed and as each record is written: the values of its changed fields and to-one associations, the latest of each winning.
A removal is not noted, since it moves no original data and leaves no record managed.
A listener may write more than was scheduled, so `postPersist` and `postUpdate` add to the notes, and `postFlush` notes what is still scheduled, computed and never written.
Outside any other transaction Doctrine has just committed, so `postFlush` forgets what that flush noted and an ordinary save costs no statement more.
Each flush keeps its own list of what to forget, so one inside another, or one that fails, leaves the other's records noted, to be asked for.

When somebody asks, every noted value is read from the database, one row a record with its foreign keys, and not while a transaction is open.
All there, the notes are forgotten and original data answers again.
While one is missing, every read goes to the database.
Nothing is certain either while a flush wrote rows of a join table, which have no row of a record to ask for, or once PHP has freed a noted record, whose values can then not be compared.
So in the response of a save inside a transaction that wrote a collection, or that freed what it wrote, a path only the developer allows shows the default image.

### What a record stores

A record with a computed change set, an object a column holds other than an enum, a date, a `Uid` or a readonly one, and every record while something noted is missing, is read from the database again, by its identifier, as arrays and past the result cache and the second-level cache, with the relations the path crosses joined.
Otherwise original data answers, and the snapshot of a collection, so an item added by its owning side alone is not read until the record is loaded anew, which fails closed.

A read that fails or finds nothing stores nothing, and so do a new, a detached and an unmapped record.
A path is mapped or not by the class alone, subclasses of a related one included, whether or not the record is managed.

### What differs from the database

`differ()` is true while a noted value is missing from the database, a managed record has a computed change set or a value that is not its original one, a manager is closed or holds a record still to be inserted, or the record asked about is of a mapped class and the database never held it.
Both sides of a field are compared as its type writes them, so a date counts at its column's precision and a `Uuid` by its value.
A value the database changes as it stores it, such as a rounded decimal, is never found again, which hides allowed images after a save inside a transaction and not after an ordinary one.
It is asked only where a client can have written: in a live request and in one whose method is not safe.
Every ORM manager of the registry is asked, never the default one alone.

Once the request's own code has run and the response is being drawn, the answer is kept until the next flush, so a table of rows over getters walks the managed records once.
A closure that writes onto a record while the page is drawn is therefore not seen by the images after it.

### What nothing here can see

- A row written past the unit of work, by a DQL or DBAL statement, inside a transaction that is rolled back after the record was loaded or refreshed.
- A record written onto and then detached or cleared before any flush: no manager holds it and no flush noted it.
- A property Doctrine does not map, so a getter over one is not compared.
- A transaction that is still open while the page renders and is rolled back afterwards.
- A second-level cache region left holding what a rolled back transaction wrote, which a later request loads as the record's original data.
