---
description: The eight toolkit-wide formatting defaults a date, money or number formatter falls back to when the component that renders it names none.
ports:
  - vendor/filament/support/src/Concerns/HasDefaultDataFormattingSettings.php
owns:
  - packages/support/src/Concerns/HasDefaultDataFormattingSettings.php
---
# HasDefaultDataFormattingSettings (support)

`Sylament\Support\Concerns\HasDefaultDataFormattingSettings` ports Filament's trait method for method: four `string|Closure` display formats, three `iso*` twins and a nullable `defaultNumberLocale`, each with a fluent setter and an `evaluate()`ing getter.
It sits in support's root `Concerns/`, not under `Components/Concerns/`, because what composes it is a root object rather than a nested component: Filament puts it on `Table` and `Schema`, and so does the port, on [`Tables\Table`](../tables/table.md) and [`Schemas\Schema`](../schemas/schema.md), which implement [`Contracts\HasDefaultDataFormattingSettings`](contracts.md) for the [formatting traits](can-format-state.md).
The date, money and numeric families of [`CanFormatState`](can-format-state.md), which `TextColumn` and infolists' `TextEntry` compose, the summarizers' money and numeric formatting, a [`date()` group's title](../tables/grouping.md#a-date-group-is-a-half-open-day-range-bound-with-the-fields-own-type) and [`Range::minimalDateTimeDifference()`](../tables/summarizer.md) read the five settings that are not `iso*`, off the table or, for an entry, off the schema it stands in.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`defaultCurrency()` / `getDefaultCurrency()`](../../../packages/support/src/Concerns/HasDefaultDataFormattingSettings.php) | [`HasDefaultDataFormattingSettings`](../../../vendor/filament/support/src/Concerns/HasDefaultDataFormattingSettings.php) | done | — | [semantics](#the-currency-default-is-a-lowercase-code-and-stays-one) |
| [`defaultDateDisplayFormat()` / `defaultDateTimeDisplayFormat()` / `defaultTimeDisplayFormat()` and their getters](../../../packages/support/src/Concerns/HasDefaultDataFormattingSettings.php) | [`HasDefaultDataFormattingSettings`](../../../vendor/filament/support/src/Concerns/HasDefaultDataFormattingSettings.php) | done | — | [semantics](#the-three-display-formats-are-php-format-strings-because-the-reader-is-datetimeimmutableformat) |
| [`defaultNumberLocale()` / `getDefaultNumberLocale()`](../../../packages/support/src/Concerns/HasDefaultDataFormattingSettings.php) | [`HasDefaultDataFormattingSettings`](../../../vendor/filament/support/src/Concerns/HasDefaultDataFormattingSettings.php) | done | — | [semantics](#a-null-number-locale-means-ask-the-process-not-no-locale) |
| [`defaultIsoDateDisplayFormat()` / `defaultIsoDateTimeDisplayFormat()` / `defaultIsoTimeDisplayFormat()` and their getters](../../../packages/support/src/Concerns/HasDefaultDataFormattingSettings.php) | [`HasDefaultDataFormattingSettings`](../../../vendor/filament/support/src/Concerns/HasDefaultDataFormattingSettings.php) | done | — | [semantics](#the-three-iso-defaults-ship-with-no-reader) |
| [Composition on `Schema`](../../../packages/schemas/src/Schema.php) | [`Schemas\Schema`](../../../vendor/filament/schemas/src/Schema.php) | done | — | [semantics](#a-modal-takes-its-own-schemas-defaults) · [diverges](#a-nested-schema-asks-the-schema-around-it) |

## Semantics

### The currency default is a lowercase code, and stays one

`'usd'`, exactly as Filament ships it — not `'USD'`.
ICU's `NumberFormatter::formatCurrency()` accepts either case, so the lowercase default is harmless where it is read, and changing it would silently break a consumer comparing `getDefaultCurrency()` against Filament's documented value.

### The three display formats are PHP format strings, because the reader is `DateTimeImmutable::format()`

`'M j, Y'`, `'M j, Y H:i:s'` and `'H:i:s'` are byte-identical to Filament's, which is not a coincidence: Carbon's `translatedFormat()` takes PHP `date()` tokens too, and only differs from `format()` by translating month and day names.
The port reads them through `DateTimeImmutable::format()`, so English output matches Carbon's exactly and month and day names in every other locale wait on locale-aware date formatting, which the message catalogues do not cover, recorded at [`text-column.md`](../tables/text-column.md).

### A null number locale means "ask the process", not "no locale"

`getDefaultNumberLocale()` is the only nullable setting, and `null` is the shipped default.
Its readers, `money()` and `numeric()` on a column and on a summarizer, chain `$locale ?? $settings->getDefaultNumberLocale() ?? \Locale::getDefault()`, and Symfony's `Request::setLocale()` keeps `\Locale::getDefault()` in step with the request locale, so an unset default follows the request rather than pinning `en`.
Filament's tail is `config('app.locale')`, which is the same intent one framework over.

### The three `iso*` defaults ship with no reader

`'L'`, `'LLL'` and `'LT'` are moment.js locale presets, not PHP format strings: handed to `DateTimeImmutable::format()`, `L` is the leap-year flag and `T` the timezone abbreviation, so `'LT'` renders `1UTC` for a date in 2024.
They are carried because the setters are part of Filament's public surface and a migrating consumer's `defaultIsoDateDisplayFormat()` call must not fatal; the `isoDate()` family that reads them is [blocked on locale-aware formatting](can-format-state.md#the-iso-family-waits-on-locale-aware-formatting-and-only-on-that).

### A modal takes its own schema's defaults

The schema of an action's modal is a root of its own, not nested in the schema the action was opened from, so a `defaultCurrency()` on an infolist reaches no entry in a modal opened from it, as in Filament.
`Schema::configureUsing()` reaches both.

## Divergences

### A nested schema asks the schema around it

A setting of the five that a schema was not told is asked of the schema that holds the component it belongs to, and so on outward, before the shipped literal answers.
Filament reads the nearest schema alone, so `defaultCurrency()` on the root misses an entry inside a `Section`.

`configureUsing()` runs on every schema, a nested one included, so a schema a component makes for its children forgets the five after it, through the `@internal` `forgetDataFormattingSettings()`: a default reaches it from the root, and what the root was told beats the default.
A `Schema` the developer hands to a component (`components(Schema::make()->…)`) is not made by the component, so it keeps what its own calls and `configureUsing()` set, which cannot be told apart, and its children ask it.
The `iso*` settings are read by nothing and are not inherited.
A class that extends `Table` or `Schema` and redeclares one of the five properties types it nullable, `string|Closure|null`, or PHP refuses to load it.
