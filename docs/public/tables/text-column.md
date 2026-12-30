---
title: Text column
description: Show a value as text, a date, a number, an amount, a badge, a list, an icon or HTML.
---

`TextColumn` is a table column of the tables package (`sylament/tables`) that shows the value of each row as text.

Create one with `TextColumn::make()` and the name of a property of the table's records, and list it in the table's `columns()`, as [Table](table.md) explains.
The example lists the title of each post.

<Example name="tables/text-column/simple" record="Post" />

The preview binds the table to the posts of the blog.

A value that is a case of an enum implementing `HasLabel` shows its label, as [Enums](../support/enums.md#labeling-the-cases) explains.
A message made by `t()` is translated, and a cell that holds several values joins them with commas.
[Column features](columns.md) explains the names every column has, such as `sortable()` and `searchable()`, and those several columns share, such as `color()`, `copyable()` and `wrap()`.

## Formatting dates

`date()` shows the value as a date, `dateTime()` as a date and a time, and `time()` as a time.
Each of the three takes a format as its first argument, as PHP's [DateTimeInterface::format](https://www.php.net/manual/en/datetime.format.php) writes it, and a time zone as its second.
Without a format, each uses the table's default for its kind, which [Table](table.md#setting-the-default-formats) explains.
A column that sets no format shows a date as `dateTime()` does without a format.
The example shows the publication date of each post, such as Jan 5, 2026.

<Example name="tables/text-column/date" record="Post" />

`timezone()` sets one time zone for every date format of the column, instead of PHP's default time zone.
A time zone passed to a format wins over it.
The example shows each publication with `dateTime()`, in the time of New York, such as Jan 5, 2026 04:00:00.

<Example name="tables/text-column/date-time" record="Post" />

The example shows the time of each publication with `time()`, 09:00:00 on every post.

<Example name="tables/text-column/time" record="Post" />

## Showing a badge

`badge()` draws each value of the cell as a badge, in the primary color unless you set another.
[Column features](columns.md#coloring-the-value) explains `color()`, which sets the color of a badge.
A cell that holds several values draws one badge for each.
The example shows the status of each post as a badge.

<Example name="tables/text-column/badge" record="Post" />

## Formatting numbers

`numeric()` shows the value as a number, with its digits grouped as the locale does, such as 1,520.
`decimalPlaces` sets the digits after the decimal point, `maxDecimalPlaces` caps them in place of `decimalPlaces`, and `locale` names the locale.
Without a `locale`, the table's `defaultNumberLocale()` decides, and without that the locale of the request.
The example shows how many times each post was viewed.

<Example name="tables/text-column/numeric" record="Post" />

`decimalSeparator` and `thousandsSeparator` set the characters of the number, and cancel `locale`; `maxDecimalPlaces` still caps the digits unless `decimalPlaces` is given.
The example shows each view count with two decimal places, a comma as the decimal separator and a dot between the thousands.

<Example name="tables/text-column/numeric-separators" record="Post" />

## Formatting money

`money()` shows the value as an amount in a currency.
The currency is an ISO 4217 code, such as `EUR`, and the table's `defaultCurrency()` applies without one.
`divideBy` divides the stored value, so `100` turns an amount stored in cents into units.
`decimalPlaces` sets the digits after the decimal point, and `locale` names the locale of the format.
The example lists two products with `records()`, which [Records](records.md#listing-records-from-outside-doctrine) explains, and shows their prices, stored in cents, in euros.

<Example name="tables/text-column/money" />

## Adding a description

`description()` draws a line of gray text under the value, or above it with `position: 'above'`.
The example draws the status of each post above its title and the name of its author under it.

<Example name="tables/text-column/description" record="Post" />

<UtilityInjection set="column" />

## Listing several values

`listWithLineBreaks()` puts each value of a list, such as the `tags.name` of a post, on its own line.
[Column features](columns.md#naming-the-value-a-column-shows) explains how a column reads a list.
The example lists the tags of each post, one under another.

<Example name="tables/text-column/list-line-breaks" record="Post" />

`bulleted()` marks each value with a bullet, and a single value too.
The example lists the tags of each post as a bulleted list.

<Example name="tables/text-column/list-bulleted" record="Post" />

`limitList()` shows only the first values of the list, three unless you pass another number, and a message counts the others.
The example shows two tags of each post, and "and 1 more" under the one post that has three, on the second page.

<Example name="tables/text-column/list-limit" record="Post" />

`expandableLimitedList()` turns that message into a toggle that shows or hides the other values, and needs `listWithLineBreaks()` or `bulleted()`.
The example shows "Show 1 more" under the tags of the post that has three, on the second page.

<Example name="tables/text-column/list-expandable" record="Post" />

## Shortening long text

`limit()` cuts the value after a number of characters, 100 unless you pass another, and adds `...`.
The `end` argument replaces the `...`.
The example cuts each title after 20 characters.

<Example name="tables/text-column/limit" record="Post" />

`words()` cuts the value after a number of words in the same way, and takes the same `end` argument.
The example shows the first three words of each title.

<Example name="tables/text-column/words" record="Post" />

`lineClamp()` clamps the value to a number of lines with CSS.
The text only wraps onto lines when the column sets `wrap()`, which [Column features](columns.md#wrapping-the-content) explains.
The example clamps a long summary to two lines.

<Example name="tables/text-column/line-clamp" />

## Adding an icon

`icon()` draws an icon beside the value, named as [Icons](../styling/icons.md#naming-an-icon) explains.
A value that is a case of an enum implementing `HasIcon` shows the icon of the case, as [Enums](../support/enums.md#giving-the-cases-icons) explains.
The example draws a document icon before each title.

<Example name="tables/text-column/icon" record="Post" />

`icons()` picks the icon from the value: each key is an icon, and its value is the state that shows it.
An entry with no key is the icon for every other state, so put it first, because the last entry that matches wins.
The example draws a pencil beside a draft, an exclamation mark beside a post in review and a check beside a published one.

<Example name="tables/text-column/icons" record="Post" />

`icon()` also takes a closure that returns the icon for each value, or `null` for none.
The example draws a check beside the published posts only.

<Example name="tables/text-column/icon-closure" record="Post" />

<UtilityInjection set="column" extras="TextColumn::icon" />

`iconPosition()` takes `IconPosition::Before`, the default, or `IconPosition::After`, or the strings `'before'` and `'after'`; any other string throws a `ValueError`.
The example draws the icon after each title.

<Example name="tables/text-column/icon-position" record="Post" />

`iconColor()` paints the icon in a color, as [Colors](../styling/colors.md#what-a-color-can-be) explains.
The example draws a warning-colored icon before each title.

<Example name="tables/text-column/icon-color" record="Post" />

## Showing a relative date

`since()` shows the value as the time since it in one unit, such as 8 months ago, counted from now.
The example shows how long ago each post was published.

<Example name="tables/text-column/since" record="Post" />

## Showing a date in a tooltip

`dateTimeTooltip()` shows the date and the time of the value in the tooltip of the cell.
`dateTooltip()` shows the date only and `timeTooltip()` the time only, and each takes a format and a time zone like the column's own date methods.
Each of these sets the column's `tooltip()`, which [Column features](columns.md#adding-a-tooltip) explains, so the one called last wins.
The example shows how long ago each post was published, and the user sees its exact date and time on pointing at it.

<Example name="tables/text-column/tooltip-date-time" record="Post" />

`sinceTooltip()` shows the time since the value in the tooltip.
The example shows the date and time of each publication, and the user sees how long ago it was on pointing at it.

<Example name="tables/text-column/tooltip-since" record="Post" />

## Adding a prefix or a suffix

`prefix()` puts text before the value, and `suffix()` puts text after it.
A string is escaped, and a Twig `Markup` is shown as HTML, as [Text](../support/text.md#writing-html-in-a-text) explains.
`limit()` and `words()` cut the value before the affixes are added, so a cut never removes them.
The example adds " views" after each view count.

<Example name="tables/text-column/affixes" record="Post" />

## Formatting the value with a closure

`formatStateUsing()` takes a closure that receives the value and returns the text to show.
A cell that holds several values runs it once for each value.
`limit()`, `words()`, `prefix()` and `suffix()` apply to the text it returns.
`date()`, `dateTime()`, `time()`, `since()`, `money()`, `numeric()` and `formatStateUsing()` each set the one formatter of the column, so the one you call last wins.
The example shows each status in capitals.

<Example name="tables/text-column/format-state-using" record="Post" />

<UtilityInjection set="column" extras="TextColumn::formatStateUsing" />

## Setting the font weight and family

`weight()` sets the font weight to a case of `FontWeight`: `Thin`, `ExtraLight`, `Light`, `Normal`, `Medium`, `SemiBold`, `Bold`, `ExtraBold` or `Black`.
`fontFamily()` sets the font family to a case of `FontFamily`: `Sans`, `Serif` or `Mono`.
The example shows the titles in bold and the statuses in the monospace family.

<Example name="tables/text-column/weight-and-family" record="Post" />

## Sizing the text

`size()` sets the size of the text to a case of `TextSize`: `ExtraSmall`, `Small`, `Medium` or `Large`.
A column with no `size()` is `Small`, and on a badge `size()` sets the size of the badge.
The example shows the titles in the large size.

<Example name="tables/text-column/size" record="Post" />

`size()` also takes a closure that returns the size for each value.
The example shows the status of each published post in the large size and the others in the small one.

<Example name="tables/text-column/size-closure" record="Post" />

<UtilityInjection set="column" extras="TextColumn::size" />

## Numbering the rows

`rowIndex()` shows the position of each row instead of a value, counting from 1, and `rowIndex(isFromZero: true)` counts from 0.
A table that paginates continues the numbers across its pages.
The column's state is the number, so `rowIndex()` replaces the value the column would read, as [Column features](columns.md#computing-the-state-of-a-cell) explains for `state()`.
The example numbers the posts, so the second page starts at 11.

<Example name="tables/text-column/row-index" record="Post" />

## Rendering HTML

`html()` shows the value as HTML instead of text.
Your application's default HTML sanitizer, which Symfony's [HTML Sanitizer](https://symfony.com/doc/current/html_sanitizer.html) documentation describes, sanitizes the value first.
The example shows the release notes of a version with bold and italic text.

<Example name="tables/text-column/html" />

## Rendering Markdown

`markdown()` converts the value from GitHub-flavored Markdown to HTML, sanitizes it as `html()` does, and shows it.
It needs the `league/commonmark` package, and a cell that renders without it throws a `LogicException` that names the package.

```console
composer require league/commonmark
```

The example shows release notes written in Markdown, which the column renders with bold and italic text.

<Example name="tables/text-column/markdown" no-preview />

`commonMarkOptions()` takes the options of the converter, as CommonMark's [Configuration](https://commonmark.thephpleague.com/2.x/configuration/) documentation lists them.
`commonMarkExtensions()` takes a list of CommonMark extensions, such as those in its [Extensions Overview](https://commonmark.thephpleague.com/2.x/extensions/overview/) documentation.
The example shows the raw HTML of a note as text and turns its straight quotes into curly ones.

<Example name="tables/text-column/markdown-options" no-preview />
