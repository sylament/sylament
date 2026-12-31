---
description: The text entry, a value or a list of values formatted and drawn with badges, links, copy controls and affix actions.
ports:
  - vendor/filament/infolists/src/Components/TextEntry.php
  - vendor/filament/infolists/src/Components/Concerns/HasAffixes.php
  - vendor/filament/infolists/src/View/Components/TextEntryComponent/
  - vendor/filament/infolists/resources/css/components/text.css
owns:
  - packages/infolists/assets/src/styles/components/text-entry.css
  - packages/infolists/src/Colors/Components/TextEntryComponent/
  - packages/infolists/src/Components/Concerns/HasAffixActions.php
  - packages/infolists/src/Components/TextEntry.php
  - packages/infolists/templates/partials/TextEntry/
---
# TextEntry (infolists)

[`Sylament\Infolists\Components\TextEntry`](../../../packages/infolists/src/Components/TextEntry.php) is an [`Entry`](entry.md) that shows its state as text.
It composes what [`TextColumn`](../tables/text-column.md) composes: [the items of a state](../support/has-state-items.md), [the formatting of a value](../support/can-format-state.md), [the color, icon and tooltip of a state](../support/state-decorations.md), copying, wrapping, font, weight and line clamp.
It adds `prose()` and the actions beside its value.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`$template`](../../../packages/infolists/src/Components/TextEntry.php) + [the partial it names](../../../packages/infolists/templates/partials/TextEntry/index.html.twig) | [`TextEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/TextEntry.php) | done | — | [diverges](#the-partial-draws-the-columns-shape) |
| The placeholder over a blank state ([`getStateItems()`](../../../packages/infolists/src/Components/TextEntry.php)) | [`TextEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/TextEntry.php) | done | — | [diverges](#a-list-of-blank-values-shows-the-placeholder) |
| `badge()`, `bulleted()`, `listWithLineBreaks()`, `limitList()`, `expandableLimitedList()`, `size()` and their getters | [`TextEntry`](../../../vendor/filament/infolists/src/Components/TextEntry.php) | done | — | [has-state-items.md](../support/has-state-items.md) · [text-column.md](../tables/text-column.md#the-expand-toggles-render-only-where-there-is-something-to-expand) |
| Formatting, `html()` and `markdown()` | [`Concerns\CanFormatState`](../../../vendor/filament/infolists/src/Components/Concerns/CanFormatState.php) | done | — | [can-format-state.md](../support/can-format-state.md) · [semantics](#the-formatting-defaults-are-those-of-the-schema-the-entry-stands-in) · [diverges](infolists-bundle.md#textentry-shares-the-columns-formatting-trait-instead-of-porting-the-infolists-copy) |
| [`prose()` / `isProse()`](../../../packages/infolists/src/Components/TextEntry.php) | [`TextEntry::prose()`](../../../vendor/filament/infolists/src/Components/TextEntry.php) | done | — | [semantics](#prose-alone-prints-html-and-a-joined-list-is-prose-when-any-value-is) |
| Prose by default for a rich content attribute | [`TextEntry::isProse()`](../../../vendor/filament/infolists/src/Components/TextEntry.php) | todo | — | — |
| [`canWrapByDefault()`](../../../packages/infolists/src/Components/TextEntry.php), `wrap()`, `weight()`, `fontFamily()`, `lineClamp()` | [`TextEntry`](../../../vendor/filament/infolists/src/Components/TextEntry.php) | done | — | [has-weight.md](../support/has-weight.md) · [has-font-family.md](../support/has-font-family.md) |
| `color()`, `colors()`, `icon()`, `icons()`, `iconPosition()`, `iconColor()`, `tooltip()` | [`Concerns\HasColor`](../../../vendor/filament/infolists/src/Components/Concerns/HasColor.php) | done | — | [state-decorations.md](../support/state-decorations.md) · [text-column.md](../tables/text-column.md#a-badged-icon-goes-through-the-badges-own-props-and-loses-iconcolor-doing-it) |
| [`ItemComponent`](../../../packages/infolists/src/Colors/Components/TextEntryComponent/ItemComponent.php) and [`IconComponent`](../../../packages/infolists/src/Colors/Components/TextEntryComponent/ItemComponent/IconComponent.php): the color policies of a value and its icon | [`View/Components/TextEntryComponent`](../../../vendor/filament/infolists/src/View/Components/TextEntryComponent) | done | — | [text-column.md](../tables/text-column.md#the-item-policy-measures-the-dark-surface-against-gray-900) |
| `copyable()`, `copyableState()`, `copyMessage()`, `copyMessageDuration()` | [`CanBeCopied`](../../../vendor/filament/support/src/Concerns/CanBeCopied.php) | done | — | [copyable.md](../support/copyable.md) |
| The standalone copy item's name, *Copy {label}* | [`TextEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/TextEntry.php) | todo | — | [text-column.md](../tables/text-column.md#a-standalone-copy-item-is-named-by-its-text-where-filament-names-it-copy-label) |
| [`url()` on each value of a list](../../../packages/infolists/templates/partials/TextEntry/index.html.twig) | [`TextEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/TextEntry.php) | done | — | [semantics](#a-url-for-the-whole-entry-links-no-value) |
| [`prefixAction()`, `prefixActions()`, `suffixAction()`, `suffixActions()`](../../../packages/infolists/src/Components/Concerns/HasAffixActions.php) | [`Concerns\HasAffixes`](../../../vendor/filament/infolists/src/Components/Concerns/HasAffixes.php) | done | — | [diverges](#affix-actions-stand-beside-the-entrys-link-or-button) · [diverges](#the-affix-actions-have-a-trait-of-their-own-name) |
| `avg()`, `counts()`, `max()`, `min()`, `sum()` | [`TextEntry`](../../../vendor/filament/infolists/src/Components/TextEntry.php) | todo | — | — |
| `isoDate()`, `isoDateTime()`, `isoTime()` and their tooltips | [`Concerns\CanFormatState`](../../../vendor/filament/infolists/src/Components/Concerns/CanFormatState.php) | blocked | locale-aware formatting | [can-format-state.md](../support/can-format-state.md#the-iso-family-waits-on-locale-aware-formatting-and-only-on-that) |
| [`text-entry.css`](../../../packages/infolists/assets/src/styles/components/text-entry.css) | [`components/text.css`](../../../vendor/filament/infolists/resources/css/components/text.css), [`index.css`](../../../vendor/filament/infolists/resources/css/index.css) | done | — | — |

## Blocks

Each block wraps its region inside the region's condition.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `text_entry_placeholder` | [`partials/TextEntry/index.html.twig`](../../../packages/infolists/templates/partials/TextEntry/index.html.twig) | The placeholder, while the state is blank and a placeholder is set | `<p class="sy-in-placeholder">` | yes; the wrapper's content |
| `text_entry_item` | [`partials/TextEntry/index.html.twig`](../../../packages/infolists/templates/partials/TextEntry/index.html.twig) | One value with its badge, icon, link and copy control | `<li class="sy-in-text-item">` or `<span class="sy-in-text-item">` | yes; the wrapper's content |
| `text_entry_list_limited_message` | [`partials/TextEntry/index.html.twig`](../../../packages/infolists/templates/partials/TextEntry/index.html.twig) | The over-limit message with its expand and collapse toggles, while the values exceed the list limit | `<div class="sy-in-text-list-limited-message">` | yes; the wrapper's content |

## Semantics

### The formatting defaults are those of the schema the entry stands in

`getDataFormattingSettings()` answers the entry's container, so `defaultCurrency()` and its siblings reach an entry from [the schema around it, or one further out](../support/has-default-data-formatting-settings.md#a-nested-schema-asks-the-schema-around-it).

### `prose()` alone prints HTML, and a joined list is prose when any value is

`isHtml()` answers `true` under `prose()` as under `html()` and `markdown()`, so the value is sanitized and printed as markup.
A value takes the `sy-prose` look when it is prose or markdown.
A joined list is one element, so it takes the look when any of its values does, each asked with its own record.
An item hides what is wider than itself, since the line clamp sets `overflow: hidden` whether or not `lineClamp()` is called, as in Filament, so a long line of code or a wide table is cut at the edge of a narrow entry, with no way to scroll to the rest.

### A url for the whole entry links no value

A `url()` that reads neither `$state` nor `$relatedRecord` is [the wrapper's](entry.md#the-content-is-a-button-only-for-an-action-a-click-can-run), so no value inside is a link.
One that reads them links each value, and the wrapper is then neither link nor button, whatever `action()` says.

## Divergences

### The partial draws the columns shape

[`partials/TextEntry/index.html.twig`](../../../packages/infolists/templates/partials/TextEntry/index.html.twig) draws a value as the column's partial does: the [item never merged into the outer element](../tables/text-column.md#the-item-element-is-never-merged-into-the-outer-div), a [`<ul>` inside it](../tables/text-column.md#a-lists-ul-always-sits-inside-the-outer-div), a [tooltip as a `title`](../tables/column.md#a-tooltip-renders-as-a-native-title-and-markup-is-flattened-to-text), copying through `sylament--support--clipboard` and a limited list through [`sylament--support--limited-list`](../support/limited-list.md), whose toggles are `<span role="button">` elements that answer Enter and Space, where Filament's are `<div role="button">` without a key.
A badge passes its icon to [`Badge`](../support/badge.md), and `iconColor()` does not reach it.

### A list of blank values shows the placeholder

A state whose every value is blank, such as `['', null]`, draws the placeholder and no item.
Filament draws an empty item for each, which shows as separators with nothing between them.

### The affix actions have a trait of their own name

Filament's entry trait is `HasAffixes`, and holds actions only.
Forms' `HasAffixes` holds text and icon affixes beside the actions, whose `prefix()` and `suffix()` collide with the formatting's, so the entry's trait is `HasAffixActions`, after the [contract](../../../packages/schemas/src/Components/Contracts/HasAffixActions.php) it answers.

### Affix actions stand beside the entry's link or button

The partial hands its affix actions to the wrapper's [`contentPrefix` and `contentSuffix` slots](entry.md#the-wrapper-takes-what-stands-beside-its-link-or-button-apart), which draw them beside the content element.
Filament's partial draws them inside what the wrapper puts in its `<a>` or `<button>`.
A `<button>` inside a `<button>` is not HTML: a browser closes the outer one where the inner one starts, the page's root element ends early with it, and UX Live Component then refuses every response of the page.
Inside an `<a>`, a click on the affix also follows the link.
An application's own `entryWrapperView()` has to print both slots, or its text entries draw no affix actions.

Two controls stay inside the element, where Filament has them.
A link stored in an `html()`, `markdown()` or `prose()` value splits the entry's own `url()` link around it, since a link cannot hold a link.
A `copyable()` value under a `url()` or `action()` takes a click on its text for copying, so the link or action answers beside the text and by keyboard.
