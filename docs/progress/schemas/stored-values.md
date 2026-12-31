---
description: What the database holds for a record, whatever was written onto it since, and whether a managed record differs from it.
ports: []
owns:
  - packages/schemas/src/State/StoredValues.php
---
# StoredValues (schemas)

[`Sylament\Schemas\State\StoredValues`](../../../packages/schemas/src/State/StoredValues.php) is the one place that knows what the database holds.
[`ImageEntry`](../infolists/image-entry.md#an-image-entry-shows-only-what-the-database-stores-unless-told-otherwise) and [`ImageColumn`](../tables/image-column.md#a-column-signs-what-the-database-stores) ask it before they give a path a URL.
It is one service a request, forgotten at `kernel.reset`, and it hears `onFlush`, `postPersist`, `postUpdate` and `postFlush` on every entity manager through DoctrineBundle's `doctrine.event_listener` tag, and `kernel.view`, `kernel.exception` and `kernel.response`.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`isMapped()` / `read()` / `isAmong()`](../../../packages/schemas/src/State/StoredValues.php) | — (Sylament-only) | done | — | [semantics](#what-a-record-stores) |
| [`differ()` / `holdsUnstoredValues()`](../../../packages/schemas/src/State/StoredValues.php) | — (Sylament-only) | done | — | [semantics](#what-differs-from-the-database) |
| [`withoutUnmappedValues()`](../../../packages/schemas/src/State/StoredValues.php) | — (Sylament-only) | done | — | [semantics](#what-the-mapped-values-alone-make-of-a-record) |
| [`onFlush()` / `postPersist()` / `postUpdate()` / `postFlush()` / `onDraw()` / `evictComputed()` / `reset()`](../../../packages/schemas/src/State/StoredValues.php) | — (Sylament-only) | done | — | [semantics](#when-original-data-answers) · [semantics](#a-rollback-leaves-the-second-level-cache-holding-what-was-written) · [semantics](#what-nothing-here-can-see) |

## Semantics

### When original data answers

Doctrine's original data is what the database holds for a record no flush of this request computed.
A computed record may hold something else there: it was written, scheduled and then vetoed, rolled back, changed by a listener, or mapped so that the write differs from what the record holds.
The owner of a written collection is computed too.
So every computed record is read from the database, and so is a record with a change set no flush wrote.
Nothing has to tell a commit from a rollback, or what a flush wrote from what it was handed.

A record is noted as a flush computes it and as it is written, by class and identifier, so one read anew after the manager was cleared is known again.
A record that waits for its generated identifier is noted once it has one, and one waiting to be inserted stores nothing, since it may carry another record's assigned key.

A record read from original data reaches a computed one through an association or a collection: the whole path is then read from the database, because who holds it may have been loaded while its flush was not committed.

After an ordinary save this costs one statement for each class that has a written record, however many of its records an image asks about, in the batches [`IdentifierConstraint::batch()`](record-key-contract.md#the-operations-and-their-dql) makes: the rows of all computed records of the class, and of all whose column holds an object that can be changed in place, are read together the first time one is asked for.
A path that crosses an association is read apart, record by record, which leaves the batch to the paths that cross none, and so is everything inside a transaction, where no row is kept.
Nothing is noted outside a request, where no client can have written and a long process would keep every record an import wrote.

### What a record stores

A computed record, one with a computed change set and an object a column holds other than an enum, a date, a `Uid` or a readonly one are read from the database again, by their identifier, as arrays and past the result cache and the second-level cache, with the relations the path crosses joined.
Otherwise original data answers, and the snapshot of a collection, so an item added by its owning side alone is not read until the record is loaded anew, which fails closed.

A read that fails or finds nothing stores nothing, and so do a new, a detached and an unmapped record.
A path is mapped or not by the class alone, subclasses of a related one included, whether or not the record is managed.
A null segment of a path is the key of an item, which a caller says since a client picks it: it stands for every record of a to-many and every entry of a list or a map, and no other segment is skipped.

### What differs from the database

`differ()` is true while a managed record has a change set or holds something the database does not, a manager is closed or holds a record still to be inserted, or the record asked about is of a mapped class and the database never held it.

A computed record is compared with its row, its fields and the foreign keys of its owning to-ones, and any other with its original data.
Both sides of a field are compared as its type writes them, so a date counts at its column's precision and a `Uuid` by its value.
Where one side is a PHP float the two compare as numbers, because a decimal column a property types as `float` holds `2.0` for the `2.00` the database answers, and a float a flush wrote is rounded to its column's scale first, since saving it again would write what the row holds.
A decimal string is compared without its trailing zeros, since a server pads the `1.5` a form wrote to `1.50`.
So a value the database changes as it stores it, such as a decimal string it rounds or a `CHAR` it pads, hides computed and allowed images for the request that wrote it, and a `blob` column, whose two streams never compare as one, for every request that wrote its record: both fail closed.
A `postLoad` listener that changes a mapped field, decrypting or trimming it, makes its record differ in every request a client wrote: Doctrine would write that change at the next flush, and telling it from a client's write would cost a comparison at every load.
The inverse side of an association of a computed record must point back at it, since only the owning side is written.
An identifier is compared with the one the record is managed under, because no flush writes a changed one.
While a transaction is open, every computed record counts as differing, and so does a computed record the application still holds after its manager let go of it, as after `flush()` and `clear()`.
A flush that wrote rows of a join table inside a transaction leaves nothing certain, because no row of a record shows them.

It is asked only where a client can have written: in a live request and in one whose method is not safe.
Every ORM manager of the registry is asked, never the default one alone.

Once the request's own code has run and the response is being drawn, the answer is kept until the next flush, so a table of rows over getters walks the managed records once.
A closure that writes onto a record while the page is drawn is therefore not seen by the images after it.

### What the mapped values alone make of a record

A getter may read a property Doctrine does not map, which a form can write and nothing can compare with the database.
`withoutUnmappedValues()` answers a copy of the record that holds what Doctrine maps and no more, made as Doctrine makes a record, without its constructor, so an unmapped property has its declared default.
An object a column holds that can be changed in place is taken from the record's row, since it may hold more than its type stores.
Every record the copy reaches is a copy too, each filled as it is first read, so a getter that crosses an association finds nothing typed there either, and no more of the graph is copied than it follows.
What a getter answers of the copy is therefore the server's as long as nothing [differs](#what-differs-from-the-database).
In a request no client can have written it answers the record itself.

### A rollback leaves the second-level cache holding what was written

Doctrine fills an entity's second-level cache as its own transaction commits, so a transaction around it that rolls back leaves the written values there, for every later request.
As the response is drawn, on `kernel.view` or `kernel.exception`, and as it leaves, on `kernel.response`, every computed record of a cached class is evicted, and so is every cached to-many association of a computed record, cached class or not.
The last of these is what a redirect after a rolled back write passes, which draws nothing.

### What nothing here can see

- A row written past the unit of work, by a DQL or DBAL statement, inside a transaction that is rolled back after the record was loaded or refreshed.
- A record written onto and then detached or cleared before any flush: no manager holds it and no flush noted it.
- A property Doctrine does not map, so a getter over one is compared only where a caller asks for [the mapped values alone](#what-the-mapped-values-alone-make-of-a-record).
- A transaction that is still open while the page renders and is rolled back afterwards: the read sees the uncommitted row.
- A query result cache filled inside a transaction that is rolled back.
  An application should not enable the result cache for a query it runs inside a transaction that can roll back, because every later request reads the rolled back values from it.
