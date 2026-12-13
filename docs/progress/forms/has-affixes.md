---
description: 'The prefix/suffix surface of the text-like controls and its contract: affix labels, icons and their colours, affix actions and the inline flags.'
ports:
  - vendor/filament/forms/src/Components/Concerns/HasAffixes.php
  - vendor/filament/forms/src/Components/Contracts/HasAffixes.php
owns:
  - packages/forms/src/Components/Concerns/HasAffixes.php
  - packages/forms/src/Components/Contracts/HasAffixes.php
---
# HasAffixes (forms)

`Sylament\Forms\Components\Concerns\HasAffixes` and its contract `Sylament\Forms\Components\Contracts\HasAffixes` — the prefix/suffix surface of the text-like controls: a label, an icon (with its own colour), and any number of actions on either side of the input, plus the inline flag that decides whether each side sits inside the input wrapper's border or beside it.
[`TextInput`](text-input.md), [`Select`](select.md), [`TagsInput`](tags-input.md) and [`DateTimePicker`](date-time-picker.md) compose it, the last passing it down to [`DatePicker`](date-picker.md) and [`TimePicker`](time-picker.md); Filament also composes it on `ColorPicker`, which has no port.

Three prebuilt affix actions ship against it, all [`TextInput`](text-input.md)'s — `ShowPasswordAction`, `HidePasswordAction` and `CopyAction` — and it is `cacheSuffixActions()`'s `prepareAction()` that gives `CopyAction`'s `copyMessage()` / `copyMessageDuration()` closures their `state` injection.
That state is the **field's own**, even inside a repeater item, since `prepareAction()` calls `schemaComponent()` and nothing else ([semantics](text-input.md#the-copy-message-closure-sees-the-render-time-state)).

The contract extends schemas' [`HasAffixActions`](../schemas/has-actions.md#the-affix-contract-is-typed-as-a-name-keyed-map), which is what lets `Schema`'s action cache find an affix action by name without knowing anything about forms.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`prefix()` / `suffix()` / `getPrefixLabel()` / `getSuffixLabel()`](../../../packages/forms/src/Components/Concerns/HasAffixes.php) | [`Concerns/HasAffixes.php`](../../../vendor/filament/forms/src/Components/Concerns/HasAffixes.php) | done | — | [semantics](#every-setter-also-writes-the-inline-flag-so-the-last-call-wins) · [semantics](#an-affix-label-may-be-a-message-and-the-templates-judge-the-translated-text) |
| [`prefixIcon()` / `suffixIcon()` / `getPrefixIcon()` / `getSuffixIcon()`](../../../packages/forms/src/Components/Concerns/HasAffixes.php) | [`Concerns/HasAffixes.php`](../../../vendor/filament/forms/src/Components/Concerns/HasAffixes.php) | done | — | — |
| [`prefixIconColor()` / `suffixIconColor()` / `getPrefixIconColor()` / `getSuffixIconColor()`](../../../packages/forms/src/Components/Concerns/HasAffixes.php) | [`Concerns/HasAffixes.php`](../../../vendor/filament/forms/src/Components/Concerns/HasAffixes.php) | done | — | [semantics](#the-icon-colour-defaults-nowhere-in-php) |
| [`prefixAction()` / `prefixActions()` / `suffixAction()` / `suffixActions()`](../../../packages/forms/src/Components/Concerns/HasAffixes.php) | [`Concerns/HasAffixes.php`](../../../vendor/filament/forms/src/Components/Concerns/HasAffixes.php) | done | — | [semantics](#the-plural-forms-append-and-a-closure-may-return-several-actions) |
| [`getPrefixActions()` / `cachePrefixActions()` / `getSuffixActions()` / `cacheSuffixActions()`](../../../packages/forms/src/Components/Concerns/HasAffixes.php) | [`Concerns/HasAffixes.php`](../../../vendor/filament/forms/src/Components/Concerns/HasAffixes.php) | done | — | [semantics](#the-cache-contributes-two-defaults-and-nothing-else) |
| [`inlinePrefix()` / `inlineSuffix()` / `isPrefixInline()` / `isSuffixInline()`](../../../packages/forms/src/Components/Concerns/HasAffixes.php) | [`Concerns/HasAffixes.php`](../../../vendor/filament/forms/src/Components/Concerns/HasAffixes.php) | done | — | [semantics](#every-setter-also-writes-the-inline-flag-so-the-last-call-wins) |
| [The contract](../../../packages/forms/src/Components/Contracts/HasAffixes.php) — the eight getters, `extends HasAffixActions` | [`Components/Contracts/HasAffixes.php`](../../../vendor/filament/forms/src/Components/Contracts/HasAffixes.php) | done | — | [translations](../translations.md#idiom) |

## Semantics

### An affix label may be a message, and the templates judge the translated text

`prefix()` and `suffix()` take a message, which `getPrefixLabel()` and `getSuffixLabel()` translate, so the contract's getters stay `string|Markup|null` and the templates' `is sy_filled` tests judge the translated text.

### Every setter also writes the inline flag, so the last call wins

`prefix()`, `suffix()`, `prefixIcon()`, `suffixIcon()` and the four action setters each take a second `bool|Closure $isInline` parameter defaulting to `false`, and each writes it through `inlinePrefix()` / `inlineSuffix()` before returning.
There is one flag per side, so the *last* affix call on that side decides it:

```php
TextInput::make('weight')->inlinePrefix()->prefix('kg')->isPrefixInline(); // false
TextInput::make('weight')->prefix('kg', isInline: true)->isPrefixInline();  // true
```

This is Filament's behaviour, kept deliberately — the two ways to say the same thing are part of the API migrating users have in their fingers, and the override direction is the one a fluent chain reads left to right.
The cost is that a standalone `inlinePrefix()` is only safe as the last word on its side.
`TextInput`'s `revealable()` and `copyable()`, `copyable(false)` included, add their actions through `suffixActions()` / `suffixAction()` and so reset the suffix flag too.

### The plural forms append, and a closure may return several actions

`prefixActions()` / `suffixActions()` spread onto the existing array rather than replacing it, and the singular forms are one-element calls into them — so `->prefixAction(a)->prefixActions([b])` holds both.
Each entry may be an `Action` or a closure, and the closure's result goes through [`wrap()`](../support/helpers.md), so it may return one action, a list of them, or `null` (contributing nothing).
Filament reaches `Arr::wrap` here; the port's helper has the same `null` → `[]` arm.

### The cache contributes two defaults and nothing else

`cachePrefixActions()` / `cacheSuffixActions()` key the prepared actions **by the action's own name**, which is what the schemas splice relies on — the [`cacheActions()`](../schemas/has-actions.md) merge spreads the maps, and integer keys would be renumbered and lose the lookup a mounted action needs.
A later action of the same name replaces an earlier one.

Each action is given exactly two defaults on the way in — `defaultSize(Size::Small)` and `defaultTemplate(Action::ICON_BUTTON_TEMPLATE)` (Filament's `defaultView(Action::ICON_BUTTON_VIEW)`, translated) — and then `prepareAction()`, which sets the schema component.
Both are *defaults*, so an explicit `size()` or `link()` on the action still wins.
No colour is contributed: an action wanting one sets it itself.

The cache is filled on first read and reused; a setter called afterwards does not invalidate it, so a consumer adding actions late calls `cachePrefixActions()` to rebuild.
Filament is identical.

### The icon colour defaults nowhere in PHP

`getPrefixIconColor()` / `getSuffixIconColor()` return `null` when unset — the `'gray'` default lives at the call site in the templates, as Filament's lives at its render call site (`?? 'gray'` in `Field`'s input-wrapper rendering).
Reading them in PHP therefore tells you what the caller asked for, not what renders.
