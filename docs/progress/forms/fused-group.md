---
description: The container fusing several controls into one bordered box under a single label, rendered through forms' `FieldWrapper` with its children's chrome off.
ports:
  - vendor/filament/schemas/src/Components/FusedGroup.php
  - vendor/filament/schemas/src/Concerns/HasFieldWrapper.php
  - vendor/filament/forms/resources/views/components/plain-field-wrapper.blade.php
  - vendor/filament/schemas/resources/css/components/fused-group.css
owns:
  - packages/forms/assets/src/styles/components/fused-group.css
  - packages/forms/src/Components/FusedGroup.php
  - packages/forms/templates/partials/FusedGroup/
---
# FusedGroup (forms)

[`Sylament\Forms\Components\FusedGroup`](../../../packages/forms/src/Components/FusedGroup.php) — the container that fuses several controls into one bordered box under a single label: a ring and a rounded corner pair on the child schema, a divider between the children, and every child's own wrapper chrome switched off.
It extends the schemas [`Component`](../schemas/component.md) rather than [`Field`](field.md) — it holds no state of its own and binds no path — yet it renders **as** a field: the group's label, required mark, helper text, error list and ten slots all come from forms' [`FieldWrapper`](field.md), with the group itself handed in as the `field`.

It lives in **forms**, not schemas, which is the one structural departure from Filament — see [below](#fusedgroup-lives-in-forms-not-schemas).

The seam that switches the children off is schemas' [`Schema::fieldWrapperView()`](../schemas/schema.md), pure data there; forms honors exactly one value, the `PLAIN_FIELD_WRAPPER_VIEW` constant this class declares, and `FieldWrapper` branches on it.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make(array\|Closure $schema = [])`](../../../packages/forms/src/Components/FusedGroup.php) | [`FusedGroup::make()`](../../../vendor/filament/schemas/src/Components/FusedGroup.php) | done | — | [diverges](#fusedgroup-lives-in-forms-not-schemas) |
| [`setUp()` → `gap(false)`](../../../packages/forms/src/Components/FusedGroup.php) | [`FusedGroup::setUp()`](../../../vendor/filament/schemas/src/Components/FusedGroup.php) | done | — | — |
| [`label()` / `hiddenLabel()`](../../../packages/schemas/src/Components/Concerns/HasLabel.php) | [`Components\Concerns\HasLabel`](../../../vendor/filament/schemas/src/Components/Concerns/HasLabel.php) | done | — | [has-label.md](../schemas/has-label.md) |
| [`helperText()`](../../../packages/forms/src/Components/Concerns/HasHelperText.php) | [`Components\Concerns\HasHelperText`](../../../vendor/filament/forms/src/Components/Concerns/HasHelperText.php) | done | — | [field.md](field.md) |
| [`extraFieldWrapperAttributes()`](../../../packages/forms/src/Components/Concerns/HasExtraFieldWrapperAttributes.php) | [`Components\Concerns\HasExtraFieldWrapperAttributes`](../../../vendor/filament/forms/src/Components/Concerns/HasExtraFieldWrapperAttributes.php) | done | — | [field.md](field.md) |
| [the ten slot setters `aboveLabel()` … `belowErrorMessage()`](../../../packages/forms/src/Components/FusedGroup.php) | [`FusedGroup::aboveLabel()` …](../../../vendor/filament/schemas/src/Components/FusedGroup.php) | done | — | [schema.md](../schemas/schema.md#a-message-child-is-an-escaped-text) |
| [`makeChildSchema()` — plain view on every child schema, `alignEnd()` on the after-label slot](../../../packages/forms/src/Components/FusedGroup.php) | [`FusedGroup::makeChildSchema()`](../../../vendor/filament/schemas/src/Components/FusedGroup.php) | done | — | [semantics](#a-pre-built-schema-handed-in-as-a-component-never-meets-the-plain-view-hook) |
| [`configureChildSchema()` — inline + embedded + small actions on the six inline slots](../../../packages/forms/src/Components/FusedGroup.php) | [`FusedGroup::configureChildSchema()`](../../../vendor/filament/schemas/src/Components/FusedGroup.php) | done | — | — |
| [`isRequired()` — any default-slot child field is required-marked](../../../packages/forms/src/Components/FusedGroup.php) | [`FusedGroup::isRequired()`](../../../vendor/filament/schemas/src/Components/FusedGroup.php) | done | — | — |
| [`getErrorMessages()` — the first path-bearing child field carrying any](../../../packages/forms/src/Components/FusedGroup.php) | [the collection loop in `toEmbeddedHtml()`](../../../vendor/filament/schemas/src/Components/FusedGroup.php) | done | — | [diverges](#the-error-collection-keeps-the-first-failing-field-and-nothing-else) |
| [`FusedGroup/index.html.twig` — the group root inside `FieldWrapper`](../../../packages/forms/templates/partials/FusedGroup/index.html.twig) | [the wrapper rendering in `toEmbeddedHtml()`](../../../vendor/filament/schemas/src/Components/FusedGroup.php) | done | — | [semantics](#the-plain-branch-drops-the-label-affixes-so-an-inline-checkbox-fuses-to-nothing) · [diverges](#the-group-renders-through-fieldwrapper-instead-of-a-second-copy-of-it) · [diverges](#extraattributes-lands-on-the-field-wrapper-not-on-the-group-root) · [diverges](#the-group-root-carries-aria-invalid-while-a-child-field-has-an-error) · [semantics](#a-keyless-group-emits-no-label-id-and-no-aria-labelledby) |
| [`fused-group.css` — the ring, the dividers and the corner rules](../../../packages/forms/assets/src/styles/components/fused-group.css) | [`components/fused-group.css`](../../../vendor/filament/schemas/resources/css/components/fused-group.css) | done | — | [semantics](#the-corner-rules-reach-through-two-elements-the-schema-partial-nests) |
| [`Schema::fieldWrapperView()` (the seam) + `PLAIN_FIELD_WRAPPER_VIEW`](../../../packages/schemas/src/Concerns/HasFieldWrapper.php) | [`Concerns\HasFieldWrapper`](../../../vendor/filament/schemas/src/Concerns/HasFieldWrapper.php) | done | — | [diverges](#only-the-plain-wrapper-view-is-honored) |
| [the one-column group's stacked dividers](../../../packages/forms/assets/src/styles/components/fused-group.css) | [`ComponentAttributeBag::grid()`'s `fi-grid-cols` gate](../../../vendor/filament/support/src/View/ComponentAttributeBag.php) | todo | — | [detail](#a-one-column-fused-group-renders-the-side-by-side-dividers) |
| Component-tier `HasFieldWrapper` (own → container → default) | [`Components\Concerns\HasFieldWrapper`](../../../vendor/filament/schemas/src/Components/Concerns/HasFieldWrapper.php) | todo | — | [detail](#the-component-tier-hasfieldwrapper-twin-is-not-ported) |
| `EntanglesStateWithSingularRelationship` / `CanEntangleWithSingularRelationships` | [`FusedGroup implements CanEntangleWithSingularRelationships`](../../../vendor/filament/schemas/src/Components/FusedGroup.php) | todo | — | [entangles-state-with-singular-relationship.md](../schemas/entangles-state-with-singular-relationship.md) |
| `HasNestedRecursiveValidationRules` arm of the error collection | [the `{$statePath}.*` branch](../../../vendor/filament/schemas/src/Components/FusedGroup.php) | skipped | — | [diverges](#the-error-collection-keeps-the-first-failing-field-and-nothing-else) |

## Details

### The Component-tier `HasFieldWrapper` twin is not ported

Filament carries the same trait twice: on the container (`Concerns\`), where a schema declares the view its fields use, and on the component (`Components\Concerns\`), whose `getFieldWrapperView()` resolves own → container → the framework default.
Only the container tier ships here, because that is the tier `FusedGroup` writes to and the only one anything reads: our wrapper, `Field::getDescriptionIds()` and `getHelperTextId()` ask `getContainer().getFieldWrapperView()` directly, so a per-**component** override has no consumer.
Porting the twin is a small addition once one exists — the resolution order is the whole of it.

### A one-column fused group renders the side-by-side dividers

The child schema's root always carries `sy-grid-cols` ([why](../support/component-attribute-bag.md#the-sy-grid-cols-marker-class-is-emitted-unconditionally)), and `fused-group.css` styles that marker with `divide-x divide-y-0` and horizontal corner rounding.
Filament emits `fi-grid-cols` only above one default column, so its one-column group stacks with `divide-y`, where the port's gets the side-by-side treatment.
**Next step:** gate `sy-grid-cols` on more than one default column in `GridExtension::getGridAttributes()`, as Filament does, and assert the class in a fused-group render test.

## Semantics

### A pre-built `Schema` handed in as a component never meets the plain-view hook

`makeChildSchema()` is what stamps `PLAIN_FIELD_WRAPPER_VIEW` onto a child schema, and [`HasChildComponents::getChildSchema()`](../../../packages/schemas/src/Components/Concerns/HasChildComponents.php) only calls it when it is **building** the schema — for the `default` key too, which is why a direct child's `getContainer()` carries the flag at all.
Hand a slot an already-built `Schema` instance rather than a component array and that branch is skipped: the instance is re-parented and configured, never made, so it keeps whatever wrapper view it already had (normally none) and its fields render full chrome inside the box.
Filament behaves identically — its `makeChildSchema()` sits in the same position — so this is faithful rather than a gap, and the fix if it ever bites is the same in both codebases: pass components, not a `Schema`.

### The plain branch drops the label affixes, so an inline checkbox fuses to nothing

`Checkbox` and `Toggle` are inline by default ([`CanBeInline`](../../../packages/forms/src/Components/Concerns/CanBeInline.php) starts `true` in forms) and an inline one puts its control into `FieldWrapper`'s `labelPrefix` block, leaving `content` empty.
The plain branch renders `content` and the screen-reader label and nothing else, so either field dropped into a `FusedGroup` renders **no control at all** — no error, no empty box, just a label.

That is parity, not a gap opened here.
Filament's [`plain-field-wrapper.blade.php`](../../../vendor/filament/forms/resources/views/components/plain-field-wrapper.blade.php) declares four props — `field`, `id`, `label`, `labelTag` — so the `label-prefix` `Field::wrapEmbeddedHtml()` passes it lands in `$attributes` and is never emitted, and vendor's inline checkbox disappears the same way.
Fusing a checkbox is unsupported on both sides; supporting it means rendering the affixes in the plain branch, which would be an invention rather than a port.

### The corner rules reach through two elements the schema partial nests

Vendor's first/last-corner selectors are `& > :first-child .fi-input-wrp`, a **descendant** match under a direct child.
Our [`Schema` partial](../../../packages/schemas/templates/partials/Schema/index.html.twig) puts two elements where Filament puts one — a `sy_grid_column()` div wrapping a `.sy-sc-component` div — between `.sy-sc` and the field.
The translation is still literal: `:first-child` still names the grid-column div, `divide-*` still splits the direct children, and the descendant part still reaches the wrapper through the extra level.
Nothing had to be re-selected, which is the only reason the stylesheet could be ported unchanged.

### A keyless group emits no label id and no `aria-labelledby`

The group root sets `aria-labelledby` to `<id>-label` only when the group has an id and a label, and `FieldWrapper` gives its heading label an id only when `field.getId is not empty`.
A group without a key therefore emits neither `id="-label"` nor an `aria-labelledby` pointing at it, as Filament guards both on `filled($groupId)` and `filled($id)`, and for the same reason its error list carries no `-error` id and its `aria-describedby` names no error.

## Divergences

### FusedGroup lives in forms, not schemas

Filament ships `Filament\Schemas\Components\FusedGroup`, and that class imports three **forms** concerns — `CanBeMarkedAsRequired`, `HasExtraFieldWrapperAttributes` and `HasHelperText` — a forms contract (`HasNestedRecursiveValidationRules`), and `Forms\Components\Field` for its error walk; what it renders is forms' field-wrapper chrome.
Filament can host it in schemas because its packages are installed together: `filament/filament` requires every one of them, while `filament/schemas` itself requires only `actions` and `support`.
That is the upward import from schemas into forms this port cannot reproduce: `forms` depends on `schemas`, and the CI split publishes each package standalone, so a `sylament/schemas` reaching a forms symbol breaks the moment it is installed alone.
Nothing it needs can move down with it, so the lowest package that reaches all of it is `forms` and the class goes **up**, where [`CanBeMarkedAsRequired` goes down](../translations.md#canbemarkedasrequired-moves-down-into-schemas) by the same criterion.
Recorded in [translations.md](../translations.md#fusedgroup-moves-up-into-forms); the class name, its methods and its behaviour are unchanged, and the CSS class follows the package (`fi-sc-fused-group` → `sy-fo-fused-group`) rather than keeping a `-sc-` segment naming a package that does not hold it.
Every class the stylesheet's rules reach into keeps the code of the package that emits it: `.sy-sc`, `.sy-sc-component` and `.sy-sc-actions` from schemas, `.sy-input-wrp` from support, `.sy-fo-field` and `.sy-fo-input` from forms.

### The group renders through `FieldWrapper` instead of a second copy of it

Filament's `toEmbeddedHtml()` inlines the whole field-wrapper markup a second time — label column, content column, error list — because it needs to pass its own error variables in, and only falls back to rendering the actual wrapper view when a custom one is set.
Ours renders the group root inside `<twig:SylamentForms:FieldWrapper :field="component">` and stops: our wrapper already reads everything a group supplies (`getLabel`, `isLabelHidden`, `getId`, `isMarkedAsRequired`, `getErrorMessages`, `getExtraFieldWrapperAttributes` and the ten slot schemas) off the `field` it is handed, so the errors arrive through `getErrorMessages()` like any field's and no second copy is needed.
The visible consequence is that the group's chrome cannot drift from a field's — one template renders both — and the cost is that the group inherits the wrapper's error-list shape rather than Filament's message/messages split, which the next note covers.

### The error collection keeps the first failing field and nothing else

Filament's loop tracks three things per child — a single message, a message list, and whether HTML messages are allowed — collapses a one-element list back to the scalar, and checks a second `"{$statePath}.*"` key for a child implementing `HasNestedRecursiveValidationRules`.
None of that has a referent here: our wrapper [shows every message for a path in one `<ul>`](field.md#error-display-shows-every-message-for-the-path), there is no HTML-messages switch, and the port of `HasNestedRecursiveValidationRules` [emits its nested constraints on the field's own path](can-be-validated.md#nested-constraints-land-as-one-all-where-laravel-keys-a-path), so the own-path lookup already finds their messages and a `.*` key has nothing to catch.
So `getErrorMessages()` walks the default-slot child fields in order and returns the first non-empty message list it finds — Filament's `break` semantics, minus the shapes our wrapper has no use for.
The group therefore shows one field's errors at a time, exactly as Filament's does.

### `extraAttributes()` lands on the field wrapper, not on the group root

Vendor merges `getExtraAttributes()` into the **inner** `.fi-sc-fused-group` bag, beside `id`, `role` and the two aria attributes; the outer field wrapper takes `getExtraFieldWrapperAttributes()` alone.
Ours hands both bags to `FieldWrapper`, which merges them onto the outer `.sy-fo-field` div, so an `extraAttributes(['data-x' => '1'])` on a group lands one element higher than Filament puts it and the group root carries only what the template computes.
It falls out of [rendering through `FieldWrapper`](#the-group-renders-through-fieldwrapper-instead-of-a-second-copy-of-it) rather than being chosen: the wrapper reads every attribute source off the `field` it is handed, and a component-tier bag it did not consume would simply be dropped.
Splitting them means passing the group's own bag through the template's `sy_attrs()` call on the group root and teaching `FieldWrapper` to skip `getExtraAttributes` for a plain-view container — a divergence from our own one-wrapper rule, so it waits for a caller that needs it.

### The group root carries `aria-invalid` while a child field has an error

Filament's group root carries `id`, `role`, `aria-labelledby` and an `aria-describedby` naming its helper text and `{$groupId}-error`, and no `aria-invalid`: the invalid state sits on the child controls alone.
Ours carries the same `aria-describedby`, the error id landing on the list `FieldWrapper` renders, and adds `aria-invalid="true"` while [`getErrorMessages()`](#the-error-collection-keeps-the-first-failing-field-and-nothing-else) holds a message, marking the group itself invalid where Filament marks only the control that failed.
The child controls carry their own `aria-invalid` as well, and no `aria-describedby`, since their plain wrappers render no description.
It reverses by dropping the attribute from the [partial](../../../packages/forms/templates/partials/FusedGroup/index.html.twig).

### Only the plain wrapper view is honored

Filament's seam is a view **name**: any Blade view a user publishes can be named through `fieldWrapperView()`, and `toEmbeddedHtml()` resolves it at render time.
Ours stores the string and interprets exactly one value — `FusedGroup::PLAIN_FIELD_WRAPPER_VIEW` — which forms' [`FieldWrapper`](../../../packages/forms/templates/components/FieldWrapper/index.html.twig) branches on.
The value is Filament's `filament-forms::plain-field-wrapper` with the vendor prefix swapped, and it is an opaque token: nothing resolves it as a template path, so a user template name put there does nothing rather than half-working.
Schemas stores it and interprets nothing, which is what keeps the seam legal across the package boundary.
A real custom-wrapper capability wants a Twig component name and a resolution step in `FieldWrapper`; it is wanted for parity and unbuilt.
