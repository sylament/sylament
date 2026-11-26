---
description: The `extraInputAttributes()` escape hatch for attributes on a field's control element, and the precedence the field templates give it.
ports:
  - vendor/filament/forms/src/Components/Concerns/HasExtraInputAttributes.php
owns:
  - packages/forms/src/Components/Concerns/HasExtraInputAttributes.php
---
# HasExtraInputAttributes (forms)

`Sylament\Forms\Components\Concerns\HasExtraInputAttributes` is the escape hatch for attributes on a field's **control element**, the sibling of `Field`'s [`HasExtraFieldWrapperAttributes`](field.md), which reaches the wrapper `<div>` instead.
Every field that renders a control composes it, one control or one per option: `TextInput`, `Textarea`, `Select`, `Checkbox`, `Radio`, `ToggleButtons`, `CheckboxList`, `DateTimePicker`, `FileUpload` and `TagsInput`, which is Filament's own set among the ported fields, plus `Toggle`, which Filament leaves out and the port composes anyway ([divergence](toggle.md#the-toggle-carries-extra-input-attributes-filaments-does-not)).
On [`Radio`](radio.md), [`ToggleButtons`](toggle-buttons.md) (across both of its templates) and [`CheckboxList`](checkbox-list.md) the bag reaches **every** option's control rather than picking one; the trait is the same either way, because where the bag lands is each template's business.
The tables `CheckboxColumn`, `TextInputColumn` and `SelectColumn` compose it too.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`extraInputAttributes()`](../../../packages/forms/src/Components/Concerns/HasExtraInputAttributes.php), the replace and `merge:` arms | [`Concerns/HasExtraInputAttributes.php`](../../../vendor/filament/forms/src/Components/Concerns/HasExtraInputAttributes.php) | in progress | — | [detail](#the-input-attribute-setter-registers-a-repeated-array-twice) |
| [`getExtraInputAttributes()` / `getExtraInputAttributeBag()`](../../../packages/forms/src/Components/Concerns/HasExtraInputAttributes.php) | [`Concerns/HasExtraInputAttributes.php`](../../../vendor/filament/forms/src/Components/Concerns/HasExtraInputAttributes.php) | done | — | — |
| Merged onto the control by each field's template | [`TextInput::toEmbeddedHtml()`](../../../vendor/filament/forms/src/Components/TextInput.php) | done | — | [semantics](#the-extras-beat-the-attributes-the-field-computes) |

## Details

### The input attribute setter registers a repeated array twice

Filament's `extraInputAttributes()` returns early under `merge: true` when the array it is given is strictly equal to one already registered ([`HasExtraInputAttributes.php:25`](../../../vendor/filament/forms/src/Components/Concerns/HasExtraInputAttributes.php)), so an identical array merged twice renders once.
The port's setter appends every merged registration ([`HasExtraInputAttributes.php:20`](../../../packages/forms/src/Components/Concerns/HasExtraInputAttributes.php)), so a repeated array's class tokens appear twice on the control, the same gap support's trait carries ([has-extra-attributes.md](../support/has-extra-attributes.md#merging-the-same-array-twice-registers-it-twice)).
**Next step:** return early when `is_array($attributes)` and `in_array($attributes, $this->extraInputAttributes, true)`, and pin a repeated-array merge.

## Semantics

### The extras beat the attributes the field computes

`extraInputAttributes(['inputmode' => 'email'])` wins over the `inputmode` a `numeric()` text input derives, and `['disabled' => false]` un-disables a `disabled()` control.
That is Filament's precedence rather than an addition on eight of the ten fields it also composes the trait on: `TextInput`, `Textarea`, `Select`, `Radio`, `CheckboxList`, `DateTimePicker`, `FileUpload` and `TagsInput` each build the control's attributes as `$this->getExtraInputAttributeBag()->merge([…the field's own…])`, and a bag's `merge()` treats its argument as **defaults** — so the extras are what survives.

The other two invert it, and the port overrides both to the order above.
[`Checkbox`](checkbox.md#the-checkboxs-extra-input-attributes-win-where-filaments-lose) merges the extras in **last**, so Filament's field attributes win; [`ToggleButtons`](toggle-buttons.md#the-extra-input-attributes-win-where-filaments-lose-by-going-last) never merges at all — it prints its own attributes as raw HTML and appends the extras bag after them, which a browser resolves **first**-wins, so the field's own `id`/`type`/`value` beat the extras there too.
One port-wide order beats copying a split vendor never explains.
([`Toggle`](toggle.md#the-toggle-carries-extra-input-attributes-filaments-does-not) is outside the question entirely: Filament composes no such trait on it, so there is no order to inherit.)

The port spells the same thing as `sy_attrs()` source order, which is later-source-wins, so the extras follow the field's own attributes: `sy_attrs({class: 'sy-fo-input', …}, component.getExtraInputAttributes)`.
Where a Stimulus controller binds the control (`TextInput`, `Textarea`, `Select`, `TagsInput`, `FileUpload`), its attributes follow the extras in `sy_attrs()` on purpose, so a caller's own target attribute cannot unbind the controller.
It reads backwards next to [the field wrapper](field.md#extra-attribute-precedence-is-fixed-by-source-order), where the extras source is *not* last — but the two settle different questions.
There, two user-facing setters contend for one element and the per-component one wins; here, a user-facing setter contends with the field's own computed markup, and the user wins.
Reverse this one and the hatch can override nothing, which is most of what an escape hatch is for.

Four attributes are exempt, and that is the bag's doing rather than a rule of this trait: `class` and `style` are token lists ([`ComponentAttributeBag`](../../../packages/support/src/Twig/ComponentAttributeBag.php) appends them where it replaces every other key but the next two), so an extra `class` adds to the field's `sy-fo-*` hook rather than removing it.
`data-controller` and `data-action` append the same way ([diverges](../support/component-attribute-bag.md#merge-also-appends-data-controller-and-data-action-each-token-once)), so a caller's own controller and actions sit beside the control's rather than replacing them or being replaced.
