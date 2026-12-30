---
description: The formatting a state goes through before it is shown, from dates, numbers and money to HTML, markdown, truncation and affixes, shared by the text column and, for the part that reads no date or word, the summarizers.
ports:
  - vendor/filament/infolists/src/Components/Concerns/CanFormatState.php
  - vendor/filament/tables/src/Columns/Concerns/CanFormatState.php
  - vendor/filament/support/src/Concerns/CanConfigureCommonMark.php
owns:
  - packages/support/src/Components/Concerns/CanConfigureCommonMark.php
  - packages/support/src/Components/Concerns/CanFormatState.php
  - packages/support/src/Components/Concerns/CanFormatValue.php
---
# CanFormatState (support)

[`CanFormatState`](../../../packages/support/src/Components/Concerns/CanFormatState.php) is what [`TextColumn`](../tables/text-column.md) and infolists' [`TextEntry`](../infolists/text-entry.md) format their state with.
It composes [`CanFormatValue`](../../../packages/support/src/Components/Concerns/CanFormatValue.php), the members a figure needs as much as a value does, which [the summarizer's formatting trait](../tables/summarizer.md) composes too, and which composes [`CanConfigureCommonMark`](../../../packages/support/src/Components/Concerns/CanConfigureCommonMark.php).
Every closure they evaluate for a value, a format's arguments and `timezone()` included, receives [the value and the record it was read off](has-related-record.md#a-getter-asked-about-an-item-injects-it-and-one-asked-about-none-reads-the-whole-state), the raw value even after `formatStateUsing()` replaced it.
The traits sit in support because nothing in them needs a table: a composing class answers `getDataFormattingSettings()`, the object whose [defaults](has-default-data-formatting-settings.md) apply, and `describeForFormatting()`, what a failure message calls it (`column [price]`, `summarizer [App\Sum]`).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`formatStateUsing()`](../../../packages/support/src/Components/Concerns/CanFormatValue.php) | [`CanFormatState::formatStateUsing()`](../../../vendor/filament/tables/src/Columns/Concerns/CanFormatState.php) | done | — | [diverges](#formatstateusing-accepts-a-literal-where-filament-accepts-only-a-closure) |
| [`formatState()` — a value and the record it was read off](../../../packages/support/src/Components/Concerns/CanFormatState.php) | [`CanFormatState::formatState()`](../../../vendor/filament/tables/src/Columns/Concerns/CanFormatState.php) | done | — | [has-related-record.md](has-related-record.md) · [diverges](#formatstate-throws-for-a-state-it-cannot-stringify) · [diverges](#a-date-with-no-format-prints-as-datetime-does) · [diverges](#formatstate-always-returns-a-string-where-filament-passes-a-scalar-through) |
| [`getFormattedState()`](../../../packages/support/src/Components/Concerns/CanFormatState.php) | — (Sylament-only) | done | — | [diverges](#getformattedstate-replaces-the-embedded-views-local-preamble) |
| `hasStateFormatting()` — the raw-state fast path | [`CanFormatState::hasStateFormatting()`](../../../vendor/filament/tables/src/Columns/Concerns/CanFormatState.php) | skipped | — | [diverges](#hasstateformatting-has-nothing-to-guard) |
| [`limit()`](../../../packages/support/src/Components/Concerns/CanFormatValue.php) / [`words()`](../../../packages/support/src/Components/Concerns/CanFormatState.php) — character and word truncation | [`CanFormatState`](../../../vendor/filament/tables/src/Columns/Concerns/CanFormatState.php) | done | — | [diverges](#limit-composes-slice-rather-than-calling-symfonys-truncate) |
| [`prefix()` / `suffix()`](../../../packages/support/src/Components/Concerns/CanFormatValue.php) | [`CanFormatState`](../../../vendor/filament/tables/src/Columns/Concerns/CanFormatState.php) | done | — | [semantics](#a-markup-state-skips-truncation-and-affixing-escapes-whichever-side-is-not-already-markup) · [semantics](#a-cells-text-may-be-a-message-and-formatstate-translates-it-before-anything-reads-it-as-a-string) |
| [`html()` / `markdown()`](../../../packages/support/src/Components/Concerns/CanFormatValue.php) | [`CanFormatState`](../../../vendor/filament/tables/src/Columns/Concerns/CanFormatState.php) | done | — | [semantics](#html-sanitizes-in-php-and-markdown-converts-before-it-does) · [diverges](#markdown-throws-for-the-package-it-suggests-rather-than-falling-through) |
| [`commonMarkOptions()` / `commonMarkExtensions()` and their getters](../../../packages/support/src/Components/Concerns/CanConfigureCommonMark.php) | [`CanConfigureCommonMark`](../../../vendor/filament/support/src/Concerns/CanConfigureCommonMark.php) | done | — | [semantics](#html-sanitizes-in-php-and-markdown-converts-before-it-does) |
| [`date()` / `dateTime()` / `time()` / `since()`, the four `*Tooltip()` twins and `timezone()` / `getTimezone()`](../../../packages/support/src/Components/Concerns/CanFormatState.php) | [`CanFormatState`](../../../vendor/filament/tables/src/Columns/Concerns/CanFormatState.php) | done | — | [semantics](#one-timezone-chain-answers-for-every-date-arm) · [diverges](#the-date-family-formats-through-datetimeimmutable-so-only-english-reads-right) |
| `isoDate()` / `isoDateTime()` / `isoTime()` and their three tooltips | [`CanFormatState`](../../../vendor/filament/tables/src/Columns/Concerns/CanFormatState.php) | blocked | locale-aware formatting | [detail](#the-iso-family-waits-on-locale-aware-formatting-and-only-on-that) · [has-default-data-formatting-settings.md](has-default-data-formatting-settings.md#the-three-iso-defaults-ship-with-no-reader) |
| Month and day names and `since()`'s words in the request's locale | [`CanFormatState`](../../../vendor/filament/tables/src/Columns/Concerns/CanFormatState.php) (`translatedFormat()`, `diffForHumans()`) | blocked | locale-aware formatting | [detail](#dates-and-relative-times-read-in-english-only) · [diverges](#the-date-family-formats-through-datetimeimmutable-so-only-english-reads-right) |
| [`money()` / `numeric()`](../../../packages/support/src/Components/Concerns/CanFormatValue.php) | [`CanFormatState`](../../../vendor/filament/tables/src/Columns/Concerns/CanFormatState.php) | done | — | [semantics](#the-money-and-numeric-arms-are-numberformatter-with-two-sentinels) · [diverges](#numeric-refuses-a-formatter-failure-rather-than-rendering-false) |
| Negative-zero suppression in `money()` / `numeric()` | [`CanFormatState`](../../../vendor/filament/tables/src/Columns/Concerns/CanFormatState.php) | todo | — | [detail](#money-and-numeric-print-a-negative-zero-that-laravels-number-suppresses) |

## Details

### Dates and relative times read in English only

The date family and `since()` print English month, day and relative-time words in every locale, where Filament's follow the application's (`CanFormatState::date()` and `since()`; the comparison is [the divergence](#the-date-family-formats-through-datetimeimmutable-so-only-english-reads-right)), and a `Range` summarizer's date range ([summarizer.md](../tables/summarizer.md)) and a date group's title ([grouping.md](../tables/grouping.md)) share the gap.
**Next step:** choose the formatting engine, `IntlDateFormatter` behind a converter from `date()` letters, or Carbon behind the formatting seam, which reverses the divergence's "Carbon is not adopted" and needs a dependency grant, and replace `format()` and `diff_for_humans()` with it.

### The `iso*` family waits on locale-aware formatting, and only on that

`isoDate()`, `isoDateTime()`, `isoTime()` and their three tooltips take moment.js locale presets such as `L`, `LLL` and `LT`, which name a *locale's* preferred date shape rather than a token sequence.
`DateTimeImmutable::format()` has no such concept: handing it `'L'` emits the leap-year flag.
Answering them means ICU locale data and a locale to read it under, which locale-aware formatting supplies and the message catalogues do not, so the setters stay blocked rather than shipping a partial port that formats wrongly.
Nothing else blocks them: the three defaults they read are already on [`HasDefaultDataFormattingSettings`](has-default-data-formatting-settings.md), carried unread for exactly this.

### `money()` and `numeric()` print a negative zero that Laravel's `Number` suppresses

Filament formats through Laravel's `Number::currency()` and `Number::format()`, which pass the value through `withoutNegativeZero()` first: a negative amount that formats the same as its absolute value at the chosen precision is printed as zero.
The port calls `NumberFormatter::formatCurrency()` and `NumberFormatter::format()` on the value directly, so `-0.001` renders `-$0.00` under `money('USD')` and `-0.00` under `numeric(decimalPlaces: 2)` where Filament renders `$0.00` and `0.00`.
The separator branch is unaffected where it is `number_format()`, which runs when `decimalPlaces` is given, because Filament's calls `number_format()` directly too.
Without `decimalPlaces` it formats through the `'en'` `NumberFormatter`, keeping up to three decimals or `maxDecimalPlaces`, then swaps in the separators, as Filament does, and has the same negative-zero behavior as the formatter arm.

## Semantics

### A `Markup` state skips truncation, and affixing escapes whichever side is not already `Markup`

`formatState()` captures `$isMarkup` before deciding whether to call `truncateState()`, and skips it whenever the state is already `Markup`, either because it arrived that way or because [the `HasLabel` unwrap](#a-cells-text-may-be-a-message-and-formatstate-translates-it-before-anything-reads-it-as-a-string) returned one.
The unwrap translates a label that is a message first ([contracts](contracts.md#text-a-contract-answers-may-be-a-message-which-its-reader-translates)), and a translation is a string, so a translated label is truncated and escaped like any plain state.
That check runs on the state alone, before `affixState()` ever sees a prefix or suffix, so a `Markup` *affix* against a still-plain state does not suppress it: `limit()` / `words()` still truncate the state first, and only then does the affix step decide whether to escape or promote.
Cutting into already-escaped markup mid-tag would corrupt it; cutting a plain string that only later picks up an escaped affix cannot.

`affixState()` then holds one invariant across both directions: the returned value never mixes raw and unescaped text, so whichever of the state or its affix is *not* already `Markup` gets escaped, and the result is promoted to `Markup` either way.
A `Markup` prefix or suffix against a plain state escapes the state and trusts the affix raw; a plain prefix or suffix concatenated onto an already-`Markup` state is escaped before it is appended, trusting the state raw instead.

### One timezone chain answers for every date arm

`getTimezone()` is `evaluate($this->timezone) ?? date_default_timezone_get()`, and every date arm reads the same chain: the per-call `$timezone` argument first, then the component's `timezone()`, then the process default.
Filament forks: `getTimezone()` reads `FilamentTimezone::get()` when `isDateTime()` and `config('app.timezone')` otherwise, and `time()` sets `isTime` but never `isDateTime`, so it lands on the config branch while `dateTime()` lands on the facade one.
There is no `TimezoneManager` here to fork on, so the fork collapses; the forms `DateTimePicker` reads the same process default, which is what makes one chain the consistent answer rather than merely the shorter one.

The five family markers are set the way Filament sets them, asymmetries included: `dateTime()` sets `isDateTime` and then delegates to `date()`, which sets `isDate` as well, so a `dateTime()` component reports true for both.
Reading `isDate()` as *"and not a datetime"* is the mistake the shape invites.

### The money and numeric arms are `NumberFormatter` with two sentinels

`money()` and `numeric()` share three guards before any formatting: a blank state returns `null`, a non-numeric state is passed through unchanged, and the locale is `$locale ?? $settings->getDefaultNumberLocale() ?? \Locale::getDefault()`, with a `BackedEnum` unwrapped whichever link answers.
`$settings` is what the abstract `getDataFormattingSettings()` answers, the table for a column and a summarizer ([has-default-data-formatting-settings.md](has-default-data-formatting-settings.md)).
Symfony's `Request::setLocale()` calls `\Locale::setDefault()`, so that tail *is* the request locale under a request, the translation of Filament's `config('app.locale')`.

Two arguments are sentinels rather than plain defaults, and both are easy to misread.
`money()`'s `$divideBy` defaults to **`0`**, and the division runs only when the evaluated value is truthy, so the default divides by nothing rather than by zero.
And `numeric()`'s two separators default to [`ArgumentValue::Default`](enums.md), a pure enum no caller can forge: passing *either* separator, `null` included, routes the whole call to the separator branch, while leaving both untouched keeps the locale-aware `NumberFormatter`.
A boolean flag could not express that, because `null` is a legal separator value and would be indistinguishable from *not passed*.

Precision in the locale arm follows Laravel's `Number::format()`: `maxDecimalPlaces` sets `MAX_FRACTION_DIGITS` and wins outright over `decimalPlaces`, which otherwise sets `FRACTION_DIGITS`; with neither, the formatter's locale default applies.

### `html()` sanitizes in PHP, and `markdown()` converts before it does

The fork sits in `formatState()` after the `HasLabel` / `BackedEnum` unwrap and before the truncation gate; Filament's sits before its `HasLabel` unwrap, so a label is sanitized here and passed through raw there.
When `isHtml()`, which is true whenever `isMarkdown()` is, Filament's own definition, the state is converted from markdown if asked, then sanitized, then flagged `$isMarkup`.
That flag is the one the pipeline already reads as *skip truncation* (cutting into escaped markup mid-tag would corrupt it) and as *escape the plain side* when an affix joins, so `html()` inherits both behaviors without a line of its own.

The sanitizer runs **last**, always.
A CommonMark converter passes raw HTML through by design, which is what `html_input` configures, so sanitizing before conversion would guard nothing, and it is the only guard standing in front of the `Markup` the template renders raw.
It arrives through a `#[Required]` setter, so a component built with `new` rather than through the container has none and `html()` throws a `LogicException` naming the fix rather than emitting unsanitized markup.

Symfony's `default` sanitizer is what a consumer gets unless it configures otherwise, and it strips relative `href`/`src`, `class` and `style`.
A consumer that wants Filament's allowances configures `framework.html_sanitizer.sanitizers.default`; this port names no sanitizer of its own, so one application-level setting governs every component.

### A cell's text may be a message, and `formatState()` translates it before anything reads it as a string

`description()`, `prefix()` and `suffix()` take a message.
`formatState()` translates a message the pipeline holds, whether `formatStateUsing()` answered it or the state is an enum that implements `TranslatableInterface` and no `HasLabel` (an enum with both keeps its `HasLabel` label), before the `is_scalar` test, the `Markup` decision, the limit and the affixes.
A message is never `Markup`, so a translated label that holds HTML is escaped as text, and the translation is what lets the cell print it at all: Symfony's `TranslatableMessage` has no `__toString()`, so an untranslated message reaching Twig fails the render.

## Divergences

### The date family formats through `DateTimeImmutable`, so only English reads right

Filament parses with `Carbon::parse()` and prints with `translatedFormat()`, which is `date()`'s token set with month and day *names* translated.
This port normalizes with a three-arm match, a `DateTimeInterface` through `DateTimeImmutable::createFromInterface()`, an `int` as `@<timestamp>` and a string through `new DateTimeImmutable($state)`, and prints with `format()`.
Carbon is not adopted: [principles §2](../../internals/principles.md) sends us to the platform mechanism, and the whole of what Carbon adds here is the name translation.

The consequence is bounded: output matches Carbon's for English, and for any other locale the month and day names stay English.
That is locale-aware formatting's to close, beyond the message catalogues, and closing it does not change this API, only what `format()` is replaced with.
`since()` has the same shape one level up: it reads [`diff_for_humans()`](helpers.md), a pure port of `CarbonInterval::forHumans()`'s single-unit cascade, whose words are English by construction.

A fourth arm is a throw rather than a coercion: a float, an array or an object that is not a `DateTimeInterface` names the component in a `LogicException` instead of being pushed through `new DateTimeImmutable((string) $state)`, which Carbon's `parse()` would attempt and fail at less legibly.
A malformed *string* still throws from `DateTimeImmutable` itself, exactly as `parse()` does.

### `markdown()` throws for the package it suggests, rather than falling through

`league/commonmark` is a `suggest` of `sylament/support`, which ships the converter call, and of `sylament/tables`, not a `require` of either: a [guarded optional integration](../../internals/dependencies.md#the-guarded-optionals-and-their-pins) like flysystem in support.
The guard is `class_exists(GithubFlavoredMarkdownConverter::class)` at the one place the converter is constructed, and its else-arm is a `LogicException` naming the package and the command that installs it.

The alternative, falling through to the unconverted text, would render a document's raw markdown, sanitized and therefore *plausible*, with nothing in any log.
A component that asked for markdown and silently got none is the failure this refuses.

`markdown()` and `commonMarkOptions()` / `commonMarkExtensions()` themselves are unguarded, since they only assign, so configuring markdown on an install without the package is legal right up to the render.
That is deliberate: the throw names the component, which a container-time failure could not.

The absent branch cannot be exercised by uninstalling, so the guard is pinned by use, every markdown case running its present arm, which a renamed converter class dead-ends, and a manifest scan keeps the package a `suggest`, so promoting the dependency fails the suite.

### `numeric()` refuses a formatter failure rather than rendering `false`

`NumberFormatter::format()` and `NumberFormatter::formatCurrency()` return `string|false`, and `false` stringifies to `''`.
Filament goes through Laravel's `Number` helpers, which pass that straight out.
Here both `numeric()` and `money()` run their result through one private check that throws a `LogicException` naming the component, so a currency code ICU cannot resolve surfaces as an error rather than as empty text, which is indistinguishable from a null state.

### `getFormattedState()` replaces the embedded view's local preamble

`getFormattedState()` has no Filament counterpart: it is `formatState(getState())`, with the one related record the state has, under a name, the translation [named above](../tables/text-column.md#the-cell-renders-a-twig-partial-where-filament-emits-an-embedded-view) for the one value `toEmbeddedHtml()`'s preamble computed in two steps, and one of the [names with no Filament source](../translations.md#names-with-no-filament-source).

It formats the *whole* column state in one call, which is why it is not what [`getStateItems()`](has-state-items.md#getstateitems-is-the-cells-value-list) calls: a cell can hold more than one value, so the item list reads `getState()` and `formatState()` directly, per item.
On a multi-value state it is therefore not the value the cell paints.
`formatState()` handed the column's array reaches the array-to-JSON arm, so a `['a', 'b']` state answers `'["a","b"]'` where the rendered cell reads `a, b`, because the join is `getStateItems()`'s, one pass per value.
So this is the column's *state* run through the pipeline once, not a preview of the cell: a caller wanting what the cell shows reads the item list.

### `formatStateUsing()` accepts a literal where Filament accepts only a closure

Filament types `formatStateUsing(?Closure $callback)` and then evaluates `$this->formatStateUsing ?? $state`, so the *null* case falls back to the state and a non-null case is always a closure.
Sylament types the parameter `mixed` and branches on null explicitly, which means `->formatStateUsing('fixed')` is legal and pins every cell to the literal.

This aligns the pair with `state()` / `getStateUsing()` on [`Column`](../tables/has-cell-state.md#state-is-getstateusing-under-another-name), which Filament itself types `mixed`: a literal-or-closure setter is the port's default shape, and `evaluate()` returns a non-closure untouched, so the widening costs nothing.
Every closure Filament accepts works unchanged; a literal is the only addition.

### `limit()` composes `slice()` rather than calling Symfony's `truncate()`

`AbstractString::truncate($length, $ellipsis)` counts the ellipsis *toward* `$length`: it slices to `$length` minus the ellipsis's length before appending it, so `truncate(30, '...')` returns 30 characters total.
Laravel's `Str::limit()`, which Filament calls and whose semantics this port preserves, appends the ellipsis *after* the slice, so `limit(30)` returns 30 characters **plus** the ellipsis.
Calling `truncate()` here would silently cost a migrating Filament user three characters per cell, so `truncateCharacters()` composes `slice()` / `trimEnd()` / `append()` by hand instead, and a case pins the difference.

A second, inherited delta rides along.
Laravel's `Str::limit()` truncates by *display width* (`mb_strwidth()`, where a fullwidth CJK character consumes two units of the limit), where Sylament's `u($state)->length()` / `slice()` count *grapheme clusters* (`grapheme_strlen()` / `grapheme_substr()`): one unit per user-perceived character regardless of display width, which is not a raw code-point count either.
A migrating Filament user with CJK content gets roughly twice as many characters into the same numeric `limit()` here as Laravel gave them.
The port is faithful to `Str::limit()`'s *ellipsis placement*, not its *width counting*; the two are independent behaviors.

### `formatState()` throws for a state it cannot stringify

Filament never explicitly casts state to a string: `formatState()` passes it untouched into `Str::limit()`, string concatenation, and eventually Blade's `{{ }}`, so an object with no `__toString()` reaching that far fails wherever PHP's implicit string coercion first runs, uncontrolled and with no component named in the error.
Sylament's pipeline casts once, explicitly (`(string) $state`, ahead of truncation and affixing), and PHPStan level max will not let that cast stand for a `mixed`-typed value without proof it is safe.
`formatState()` checks `is_scalar($state) || $state instanceof Stringable` immediately before the cast and throws a `LogicException` naming the component when neither holds, the same fail-fast check as the [`true` arm of `color()`/`icon()`](state-decorations.md#an-explicit-true-color-or-icon-throws-where-filament-lets-it-through-and-crashes).
A scalar, a `Stringable` (including `Markup`), an array (already coerced to JSON above), a `HasLabel` (already unwrapped above), a `TranslatableInterface` (already translated above), a `BackedEnum` (unwrapped to its backing value immediately after) and a date ([printed as `dateTime()` prints it](#a-date-with-no-format-prints-as-datetime-does)) never reach the check.

That enum unwrap is Filament's, reached from the other end, and it is what keeps the throw narrow.
Filament's pipeline ends in Blade's `{{ }}` → `e()`, which turns a `BackedEnum` into its `->value` before escaping ([`helpers.php`](../../../vendor/laravel/framework/src/Illuminate/Support/helpers.php)), so an enum that implements none of support's state contracts still prints there.
Without the same unwrap here the guard would reach it first, and that is the ordinary shape of a Doctrine `enumType` column, because `HasLabel` is opt-in: a page rendering one would fatal.
What is left for the throw is a genuinely unstringable object, an entity, a DTO or a closure, which has no print of its own in either framework.

### A date with no format prints as `dateTime()` does

Eloquent hands Filament a Carbon object, which prints itself as `2024-03-05 14:30:00`, so a date column with no `date()` call shows a date there.
Doctrine hands the port a `DateTimeInterface` with no `__toString()`, so `formatState()` prints a date that reaches [the stringify guard](#formatstate-throws-for-a-state-it-cannot-stringify), read off the record or answered by `formatStateUsing()`, exactly as `dateTime()` with no arguments does: in the default date and time format of the component's settings and in its `timezone()`.
The text differs from Carbon's, but it follows the table's `defaultDateTimeDisplayFormat()`, which a raw print would ignore.
The limits and the affixes then apply as they do to any text.

A date object that implements `Stringable`, such as Carbon's, keeps printing itself, and `isDateTime()` stays false, because no format was asked for.
A [summarizer](../tables/summarizer.md) prints no date this way and still throws, because its figure is whatever the driver or a `using()` closure answers, and a date among them is a value to format on purpose.

### `hasStateFormatting()` has nothing to guard

Filament's `hasStateFormatting()` reports whether any of the twelve formatting properties is configured (`formatStateUsing`, the character and word limits, the two affixes, the two HTML flags and the five family markers), so `formatState()` can return the raw state, or a `HasLabel`'s label, without running the pipeline.
The port has no such fast path: the branch it optimizes here is a Twig template reading one getter, not a PHP method with a dozen inline steps, and a predicate over a property list invites forgetting a property when a setter is added.
If the pipeline ever grows expensive enough to matter, the memo belongs on `getFormattedState()`, one place with no property list to keep in sync.
The behavioral trace of the missing fast path is [`formatState()` always returning a string](#formatstate-always-returns-a-string-where-filament-passes-a-scalar-through).

### `formatState()` always returns a string, where Filament passes a scalar through

The port casts once, explicitly (`(string) $state`), so `formatState(42)` is `'42'`, `formatState(1.5)` is `'1.5'` and `formatState(true)` is `'1'`.
Filament's returns the scalar untouched: with no formatting configured its `hasStateFormatting()` fast path returns `$state` before any branch runs, and even configured it never casts, so `Str::limit()` and the affix concatenation coerce where they happen to run, and the state reaches Blade as whatever it was.

The cast is [the stringify guard's other half](#formatstate-throws-for-a-state-it-cannot-stringify) and the reason `getStateItems()` can type its `content` entries `string|Markup|null` at all.
It costs nothing at the render, since Twig prints `42` and `'42'` identically, so the difference is only visible to a **caller** that reads `formatState()` or `getFormattedState()` back in PHP and compares with `===`.
The declared return type stays Filament's `mixed` rather than being narrowed to match: `formatStateUsing` is `mixed`, so PHPStan cannot see through `evaluate()`'s generic, which is what [`formatStateForItem()`](has-state-items.md#formatstateforitem-throws-for-a-format-result-the-pipeline-cannot-produce) exists to bridge.
