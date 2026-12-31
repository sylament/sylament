---
paths:
  - "packages/{actions,forms,infolists,panels,schemas,tables}/src/**/*.php"
description: How shipped PHP reaches a record's manager, identifiers, keys, associations and DBAL types.
---
# Record rules

- **Resolve a DBAL type through its connection** (`getConfiguration()->getTypeProvider()->get($name)`), never `Type::getType()`, which DBAL 4.6 deprecates.
- **Reach a record's manager through `ManagerRegistry` by its class** (`RecordManager::of()`), or take its query's or caller's; never inject one or a DBAL `Connection`, because the default manager may serve another database (PHPStan's `disallowedMethodCalls` refuses an unnamed registry call).
- **Identity goes through `Identity\`.** Compare, select, group, order, chunk and batch record identifiers through `IdentifierConstraint`, and mint or decode keys through `RecordKey`, never through a single id column, because a record may be keyed by several fields or by an association.
- **Decode a client-supplied key before binding it.** On a malformed key, answer "no such record" without querying (`IdentifierConstraint::equals()` returns `null`), because an untyped bind lets `05` alias record 5 and turns a non-numeric key into a 500.
- **Construct an `AssociationReader` only in `CanAccessAssociations`' fallback;** rebind a held one with `withEntityManager()`, since `new` silently drops an application's subclass or decorator (PHPStan's `disallowedMethodCalls`).

Background: `docs/internals/php.md`, `docs/progress/schemas/record-key.md`, `docs/progress/schemas/association-reader.md`.
