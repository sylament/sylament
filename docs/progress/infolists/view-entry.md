---
description: The `ViewEntry` escape hatch, an entry whose entire body is a Twig template the user writes.
ports:
  - vendor/filament/infolists/src/Components/ViewEntry.php
owns:
  - packages/infolists/src/Components/ViewEntry.php
---
# ViewEntry (infolists)

[`Sylament\Infolists\Components\ViewEntry`](../../../packages/infolists/src/Components/ViewEntry.php) is the escape hatch: an entry whose entire body is a Twig template the user writes.
It adds no state handling, no chrome and no options of its own; what a consumer calls on it comes from [`Entry`](entry.md) and, above it, support's [`ViewComponent`](../support/view-component.md): `template()`, `templateData()` and `defaultTemplate()`.
Filament's class is `class ViewEntry extends Entry {}`; the port adds the fail-fast `getTemplate()` override [`ViewField`](../forms/view-field.md) carries, for the reason recorded there ([why the throw is not on the base](../forms/view-field.md#the-missing-template-throw-lives-on-viewfield-rather-than-the-base)).
`view()` → `template()` and `viewData()` → `templateData()` are the Blade → Twig translation the [idiom table](../translations.md#idiom) records, not renames.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| Construction (`ViewEntry::make('title')->template(…)`) | [`Components/ViewEntry.php`](../../../vendor/filament/infolists/src/Components/ViewEntry.php) | done | — | — |
| `template()` / `templateData()` ⟵ `view()` / `viewData()` | [`support/Components/ViewComponent.php`](../../../vendor/filament/support/src/Components/ViewComponent.php) | done | — | [view-component.md](../support/view-component.md) |
| The template receives the entry as `component` | [`$viewIdentifier = 'entry'`](../../../vendor/filament/infolists/src/Components/Entry.php) | done | — | [diverges](../support/view-component.md#the-instance-is-always-exposed-as-component) |
| The template opens its own entry wrapper | [`infolists/docs/09-custom-entries.md`](../../../vendor/filament/infolists/docs/09-custom-entries.md) | done | — | [semantics](#the-wrapper-is-the-templates-to-open) |
| [Fail-fast on a missing template](../../../packages/infolists/src/Components/ViewEntry.php) | [`ViewComponent::getView()`](../../../vendor/filament/support/src/Components/ViewComponent.php) | done | — | [diverges](../forms/view-field.md#the-missing-template-throw-lives-on-viewfield-rather-than-the-base) |

## Semantics

### The wrapper is the template's to open

A `ViewEntry` renders **only** what its template renders, as [a `ViewField` does](../forms/view-field.md#the-wrapper-is-the-templates-to-open): no label, slot, link or button appears unless the template opens the wrapper itself.
The fixture is the shape to copy:

```twig
<twig:component :is="component.getEntryWrapperView" :entry="component">
    {{ component.getState }}
</twig:component>
```

`component.getEntryWrapperView` is the wrapper the entry or its schema names, else [`EntryWrapper`](../schemas/has-entry-wrapper.md#an-entry-wrapper-resolves-as-a-field-wrapper-does), and `:entry="component"` is how the wrapper reaches everything the entry was given.
The template reads the state as `component.getState`, as often as it likes, because [one render draws one read](entry.md#a-render-draws-one-read-of-the-state).
What the entry offers beyond its wrapper is the template's to honor or ignore: the placeholder, the tooltip, the extra attributes and a `url()` that answers per value.
