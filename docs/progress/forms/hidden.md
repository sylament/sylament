---
description: The `Hidden` field, which holds a value in one bare `<input type="hidden">` without showing one.
ports:
  - vendor/filament/forms/src/Components/Hidden.php
  - vendor/filament/forms/docs/21-hidden.md
owns:
  - packages/forms/src/Components/Hidden.php
  - packages/forms/templates/partials/Hidden/
---
# Hidden (forms)

`Sylament\Forms\Components\Hidden` is the field that holds a value without showing one.
It extends [`Field`](../../../packages/forms/src/Components/Field.php) and adds exactly two things over it: a `setUp()` that spans its grid column `'hidden'`, and a template that renders one `<input type="hidden">` and nothing else.
No wrapper, no label, no error message, no stylesheet.

Its whole API is `Hidden::make('token')` — everything else it exposes is `Field`'s.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [Construction &amp; rendering (`Hidden::make('token')`)](../../../packages/forms/src/Components/Hidden.php) | [`Components/Hidden.php`](../../../vendor/filament/forms/src/Components/Hidden.php) | done | — | [semantics](#a-hidden-field-is-not-a-private-one) |
| [`columnSpan(['default' => 'hidden'])`](../../../packages/forms/src/Components/Hidden.php) collapsing the schema slot | [`Hidden::setUp()`](../../../vendor/filament/forms/src/Components/Hidden.php) | done | — | [semantics](#the-slot-collapse-is-the-whole-styling-story) |
| [Embedded view → Twig template](../../../packages/forms/templates/partials/Hidden/index.html.twig), rendered with no field wrapper | [`Hidden::toEmbeddedHtml()`](../../../vendor/filament/forms/src/Components/Hidden.php) | done | — | [semantics](#nothing-wraps-the-input-and-nothing-should) |
| [`id` / `data-model` binding](../../../packages/forms/templates/partials/Hidden/index.html.twig) | [`Hidden::toEmbeddedHtml()`](../../../vendor/filament/forms/src/Components/Hidden.php) | done | — | — |
| [State rendered server-side into `value`](../../../packages/forms/templates/partials/Hidden/index.html.twig) | [`Hidden::toEmbeddedHtml()`](../../../vendor/filament/forms/src/Components/Hidden.php) | done | — | [diverges](#the-value-attribute-is-rendered-server-side-and-never-omitted) |
| [`extraAttributes()` merged onto the input](../../../packages/forms/templates/partials/Hidden/index.html.twig) | [`Hidden::toEmbeddedHtml()`](../../../vendor/filament/forms/src/Components/Hidden.php) | done | — | — |
| [No `name` attribute](../../../packages/forms/templates/partials/Hidden/index.html.twig) | [`Hidden::toEmbeddedHtml()`](../../../vendor/filament/forms/src/Components/Hidden.php) | done | — | [semantics](#the-input-carries-no-name-attribute) |
| `$publishedViewOverrideCheckPath` | [`Components/Hidden.php`](../../../vendor/filament/forms/src/Components/Hidden.php) | skipped | — | [diverges](toggle-buttons.md#there-is-nothing-to-publish-a-view-override-against) |

## Semantics

### Nothing wraps the input, and nothing should

Every other field's template opens the wrapper its [`getFieldWrapperView()`](field.md#a-field-wrapper-takes-field-labelasheading-and-three-slots) names, [`FieldWrapper`](../../../packages/forms/templates/components/FieldWrapper/index.html.twig) or [`PlainFieldWrapper`](../../../packages/forms/templates/components/PlainFieldWrapper/index.html.twig); this one opens neither, so a `Hidden` renders no `sy-fo-field` div, no `<label>` and no error message — `label()`, `helperText()`, `hint()` and the ten wrapper slots are inherited from `Field` and silently render nothing.
That is Filament-exact: `Hidden::toEmbeddedHtml()` returns `'<input ' . … . ' />'` and never calls `wrapEmbeddedHtml()`, the base helper that wraps every other embedded field.

The reason it is not an oversight in either codebase: the wrapper exists to show a label and an error, and a field the user cannot see has nothing to show.
Validation still runs — a `Hidden` is an ordinary field to [`validateSchema()`](../../../packages/schemas/src/Concerns/HasSchemas.php), which walks `getValidationConstraints()` and reads nothing about layout — but a violation on it has no element of its own to surface in, which is a reason to keep constraints off hidden fields rather than a reason to grow this template a wrapper.

One consequence changes where a setter lands.
`extraAttributes()` targets the **wrapper** element on every other field ([precedence](field.md#extra-attribute-precedence-is-fixed-by-source-order)); with no wrapper here it targets the input itself, which is again Filament-exact — `toEmbeddedHtml()` merges `getExtraAttributes()` straight into the input's bag.
`extraInputAttributes()` is not available at all: neither class composes [`HasExtraInputAttributes`](has-extra-input-attributes.md), so `extraAttributes()` is the only hatch, and it is the one that reaches the control.

### The slot collapse is the whole styling story

`setUp()` calls `columnSpan(['default' => 'hidden'])`, which [`GridExtension::getGridColumnAttributes()`](../../../packages/support/src/Twig/Extension/GridExtension.php) turns into `sy-hidden` on the **parent grid column** — the slot div schemas' own template emits around each child — so the schema collapses the gap the field would otherwise leave.
Nothing hides the input itself: `type="hidden"` already does that.

So `sy-fo-hidden` is a hook, not a style, and forms ships **no** `hidden.css`.
That is Filament's arrangement too — `fi-fo-hidden` appears in no stylesheet under [`forms/resources/css/`](../../../vendor/filament/forms/resources/css/) — and it is why this field earns no row in [`styles.md`](styles.md): there is no vendor stylesheet to diff against.
Reading the missing file as a gap is the mistake this note exists to prevent.

### The input carries no `name` attribute

Every single-control sibling emits a `name` beside `id` — `component.getName` on `TextInput`, `Textarea`, `Select`, `Checkbox` and `Toggle`, `component.getId` on the option fields, which need one shared name per radio group.
This one emits none, matching Filament, whose `toEmbeddedHtml()` merges `id`, `type` and the state binding and stops.
State reaches the host through `data-model` and the live component, exactly as it does for a `TextInput` — `name` only matters to a native form submit, which no field in this port relies on.
Adding it back would be a divergence, not a fix.

### A hidden field is not a private one

Filament's docs carry the warning verbatim, and it survives the port unchanged: the value is still editable by anyone who opens the browser's developer tools.
`Hidden` is for carrying a value the form needs, not for keeping one from the user — do not put sensitive or read-only data in it.
The state arrives back through the same `data-model` write path as any other field's, so the server must treat it as user input.

## Divergences

### The `value` attribute is rendered server-side, and never omitted

Filament emits only `wire:model` and lets Livewire fill the input once it boots.
The port renders `value: component.getState ?? ''`, so a server-rendered edit page carries the stored value before any JavaScript runs — the same class of addition as the [`checked` attribute](checkbox.md#the-checked-attribute-is-rendered-server-side) on `Checkbox` and the `value` on [`TextInput`](../../../packages/forms/templates/partials/TextInput/index.html.twig).

The `?? ''` renders an unset field as `value=""` rather than dropping the attribute, since `getState()` is null there and `sy_attrs()` drops a null.
Idiomorph takes two different branches for the two: a new input with no `value` attribute has the old element's value cleared and its attribute removed, while one carrying `value` is compared and updated only when it differs.
On a hidden input both branches end at the same empty value, because its `value` property writes through to the attribute, so the coalesce keeps the markup in step with `TextInput`'s rather than changing what a re-render leaves behind.
