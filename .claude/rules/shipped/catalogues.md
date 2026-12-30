---
paths:
  - "packages/*/translations/**"
description: How translation catalogues are named and keyed, which domains a package names, validator messages.
---
# Catalogue rules

- **A package's messages live in `packages/<pkg>/translations/<domain>+intl-icu.en.yaml`,** which the bundle loads with no wiring (`shipped/bundles.md`), and the `+intl-icu` suffix makes the translator format them as ICU; the gate refuses any other file name or format.
- **The domain is Filament's Laravel namespace renamed:** `filament::` → `sylament` (support), `filament-schemas::` → `sylament-schemas`, `filament-actions::` → `sylament-actions`, `filament-forms::` → `sylament-forms`, `filament-infolists::` → `sylament-infolists`, `filament-tables::` → `sylament-tables`, `filament-notifications::` → `sylament-notifications`, `filament-panels::` → `sylament-panels`, so a Filament user finds each key under the matching domain.
- **A key is snake_case segments joined by `.`,** each segment `[a-z0-9_]+`, the shape Symfony's documentation gives keyword keys (`label.username`); the gate refuses a `/`, a `-` or a capital.
- **A key Filament has is its key path under one fixed transform:** drop the `filament-<pkg>::` namespace, turn each `/` into `.` and each `-` into `_`, and change nothing else (`filament-actions::create.single.label` → `create.single.label` in `sylament-actions`, `filament-panels::resources/pages/edit-record.breadcrumb` → `resources.pages.edit_record.breadcrumb` in `sylament-panels`), so importing Filament's locales stays mechanical.
- **Nest a key's segments as YAML maps, one map per segment, a Filament lang file's path segments included** (`components/badge.php`'s `actions.delete.label` → `components:` › `badge:` › `actions:` › `delete:` › `label:`), so a Filament locale imports as a dump of its arrays; the loader joins the segments back with `.`, and no key may be both a leaf and a prefix.
- **Single-quote every value** (`label: 'Save'`, doubling a `'`), because an ICU message opening with `{` otherwise parses as a YAML map; double-quote only a value holding a line break, written `\n`.
- **Quote a key YAML reads as another type** (`'true'`, `'false'`, `'null'`, a number), since the parser refuses a non-string key.
- **Every key is a string literal at its call site** (`new TranslatableMessage('literal', …, 'sylament-x')`, `'literal'|trans(domain: 'sylament-x')`); turn a key Filament interpolates into a `match` over literal keys, because the extractor `TranslationCatalogueTest` runs sees only literals.
- **Name only the package's own domain, `validators`, or the domain of a `sylament/*` package its `composer.json` requires:** the split publishes each package alone, so a higher package's domain renders a raw key there; a key Filament reaches upward for is re-homed into the using package's domain under Filament's key path in the catalogue's shape.
- **A catalogue holds only the keys its own package's code uses;** a key a dependent reads from a lower domain is added to the lower catalogue together with the dependent's code, so no catalogue carries an unused key.
- **Our English wins under a shared key,** and the trail entry recording where it differs from Filament's `en` text stays, because Filament's locales map onto the key, not the text.
- **A twin text Filament keys twice takes the key of the package whose code renders it** (Section's collapse labels: `components.section.actions.*` in `sylament`), so one catalogue owns it.
- **A port-added text gets a new key beside Filament's in the same shape,** recorded in the trail entry of the code using it, never an ICU `select` folded into Filament's key, so Filament's locales still map one-to-one.
- **Write messages in ICU:** `{label}` arguments and `{count, plural, one {…} other {…}}`; Filament's `:label` placeholders and `trans_choice()` plurals map onto them.
- **Type an argument a plural's arms also print** (`{total, plural, one {{total, number} result} other {…}}`), because `MessageFormatter` refuses an argument used both as the plural selector and untyped (`U_ARGUMENT_TYPE_MISMATCH`); an untyped argument elsewhere prints an integer as bare digits, and `number` groups it (`5,000`); the selector's own count is also printed with `#`, which groups by locale like `{count, number}` and needs no typing.
- **A composed text is one parameterized message** (`Search {label}`), never two messages joined, because word order differs by locale.
- **A count text a controller updates keeps the shown number a separate argument, never `#`** (`{count, plural, one {{shown} record selected} other {{shown} records selected}}`): the server renders the message once per plural category of the locale with a sample number as `count` and `shown` = `__COUNT__` for the controller to replace, so a `#` would print the sample, not the token; a client-substituted value is a token argument the same way (`tag` = `__TAG__`).
- **Validator messages go in `packages/<pkg>/translations/validators.en.yaml`,** flat, each English id a quoted key, with `{{ param }}` placeholders, not ICU, because Symfony's validator translates a constraint's `message` in that domain under that id.
- **A validator message id never interpolates:** pass a label or a limit as a constraint parameter, so the id stays one catalogue entry.
- **Spell every catalogue text and validator message id in American English (`authorized`, `color`), as Filament's `en` does,** because a validator id is its English text, so respelling one later renames the id an application maps.

Background: `docs/internals/i18n.md`.
