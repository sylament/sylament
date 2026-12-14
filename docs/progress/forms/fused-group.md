---
description: The container fusing several controls into one bordered box under a single label, rendered through forms' `FieldWrapper` with its children's chrome off.
ports:
  - vendor/filament/schemas/src/Components/FusedGroup.php
  - vendor/filament/forms/resources/views/components/plain-field-wrapper.blade.php
  - vendor/filament/schemas/resources/css/components/fused-group.css
owns:
  - packages/forms/assets/src/styles/components/fused-group.css
  - packages/forms/src/Components/FusedGroup.php
  - packages/forms/templates/components/PlainFieldWrapper/
  - packages/forms/templates/partials/FusedGroup/
---
# FusedGroup (forms)

[`Sylament\Forms\Components\FusedGroup`](../../../packages/forms/src/Components/FusedGroup.php) — the container that fuses several controls into one bordered box under a single label: a ring and a rounded corner pair on the child schema, a divider between the children, and every child's own wrapper chrome switched off.
It extends the schemas [`Component`](../schemas/component.md) rather than [`Field`](field.md) — it holds no state of its own and binds no path — yet it renders **as** a field: the group's label, required mark, helper text, error list and ten slots all come from forms' [`FieldWrapper`](field.md), with the group itself handed in as the `field`.

It lives in **forms**, not schemas, which is the one structural departure from Filament — see [below](#fusedgroup-lives-in-forms-not-schemas).

The seam that switches the children off is schemas' [`Schema::fieldWrapperView()`](../schemas/schema.md#a-schemas-field-wrapper-view-reaches-one-component-up): every child schema names `PLAIN_FIELD_WRAPPER_VIEW`, forms' `PlainFieldWrapper` component, and each child field renders the wrapper its [`getFieldWrapperView()`](../schemas/component.md#a-components-field-wrapper-resolves-its-own-view-then-its-containers-then-forms-default) resolves.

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
| [`FusedGroup/index.html.twig` — the group root inside its field wrapper](../../../packages/forms/templates/partials/FusedGroup/index.html.twig) | [the wrapper rendering in `toEmbeddedHtml()`](../../../vendor/filament/schemas/src/Components/FusedGroup.php) | done | — | [semantics](#the-plain-wrapper-drops-the-label-affixes-so-an-inline-checkbox-fuses-to-nothing) · [diverges](#the-group-renders-through-fieldwrapper-instead-of-a-second-copy-of-it) · [diverges](#extraattributes-lands-on-the-field-wrapper-not-on-the-group-root) · [diverges](#the-group-root-carries-aria-invalid-while-a-child-field-has-an-error) · [semantics](#a-keyless-group-emits-no-label-id-and-no-aria-labelledby) |
| [`fused-group.css` — the ring, the dividers and the corner rules](../../../packages/forms/assets/src/styles/components/fused-group.css) | [`components/fused-group.css`](../../../vendor/filament/schemas/resources/css/components/fused-group.css) | done | — | [semantics](#the-corner-rules-reach-through-two-elements-the-schema-partial-nests) |
| [`PLAIN_FIELD_WRAPPER_VIEW`](../../../packages/forms/src/Components/FusedGroup.php) naming the [`PlainFieldWrapper` component](../../../packages/forms/templates/components/PlainFieldWrapper/index.html.twig) | [`plain-field-wrapper.blade.php`](../../../vendor/filament/forms/resources/views/components/plain-field-wrapper.blade.php) · [`FusedGroup::makeChildSchema()`](../../../vendor/filament/schemas/src/Components/FusedGroup.php) | done | — | [semantics](#the-plain-wrapper-view-names-a-real-component) · [diverges](#plainfieldwrapper-forwards-the-callers-attributes-to-its-root) |
| [the one-column group's stacked dividers](../../../packages/forms/assets/src/styles/components/fused-group.css) | [`ComponentAttributeBag::grid()`'s `fi-grid-cols` gate](../../../vendor/filament/support/src/View/ComponentAttributeBag.php) | todo | — | [detail](#a-one-column-fused-group-renders-the-side-by-side-dividers) |
| `EntanglesStateWithSingularRelationship` / `CanEntangleWithSingularRelationships` | [`FusedGroup implements CanEntangleWithSingularRelationships`](../../../vendor/filament/schemas/src/Components/FusedGroup.php) | todo | — | [entangles-state-with-singular-relationship.md](../schemas/entangles-state-with-singular-relationship.md) |
| `HasNestedRecursiveValidationRules` arm of the error collection | [the `{$statePath}.*` branch](../../../vendor/filament/schemas/src/Components/FusedGroup.php) | skipped | — | [diverges](#the-error-collection-keeps-the-first-failing-field-and-nothing-else) |

## Blocks

An application overrides `PlainFieldWrapper`'s block in `templates/components/SylamentForms/PlainFieldWrapper.html.twig`, which extends `@!SylamentForms/components/PlainFieldWrapper/index.html.twig` and declares no `{% props %}`, and `FusedGroup`'s in `templates/bundles/SylamentFormsBundle/partials/FusedGroup/index.html.twig`, which extends the same path under `@!SylamentForms/partials/FusedGroup/`.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `plain_field_wrapper_label` | [`PlainFieldWrapper`](../../../packages/forms/templates/components/PlainFieldWrapper/index.html.twig) | a child field's screen-reader-only label (`label()`) | `<div class="sy-fo-field-label sy-sr-only">` or `<label class="sy-fo-field-label sy-sr-only">`, the alternatives of one `{% if labelAsHeading %}`, inside `{% if field.getLabel is not null %}` | no |
| `fused_group_control` | [`partials/FusedGroup/index.html.twig`](../../../packages/forms/templates/partials/FusedGroup/index.html.twig) | the group with its child schema | the `role="group"` root `<div class="sy-fo-fused-group">` | yes; before the wrapper tag |

## Details

### A one-column fused group renders the side-by-side dividers

The child schema's root always carries `sy-grid-cols` ([why](../support/component-attribute-bag.md#the-sy-grid-cols-marker-class-is-emitted-unconditionally)), and `fused-group.css` styles that marker with `divide-x divide-y-0` and horizontal corner rounding.
Filament emits `fi-grid-cols` only above one default column, so its one-column group stacks with `divide-y`, where the port's gets the side-by-side treatment.
**Next step:** gate `sy-grid-cols` on more than one default column in `GridExtension::getGridAttributes()`, as Filament does, and assert the class in a fused-group render test.

## Semantics

### A pre-built `Schema` handed in as a component never meets the plain-view hook

`makeChildSchema()` is what stamps `PLAIN_FIELD_WRAPPER_VIEW` onto a child schema, and [`HasChildComponents::getChildSchema()`](../../../packages/schemas/src/Components/Concerns/HasChildComponents.php) only calls it when it is **building** the schema — for the `default` key too, which is why a direct child's `getContainer()` names the plain wrapper at all.
Hand a slot an already-built `Schema` instance rather than a component array and that branch is skipped: the instance is re-parented and configured, never made, so it keeps whatever wrapper view it already had (normally none) and its fields render full chrome inside the box.
Filament behaves identically — its `makeChildSchema()` sits in the same position — so this is faithful rather than a gap, and the fix if it ever bites is the same in both codebases: pass components, not a `Schema`.

### The plain wrapper drops the label affixes, so an inline checkbox fuses to nothing

`Checkbox` and `Toggle` are inline by default ([`CanBeInline`](../../../packages/forms/src/Components/Concerns/CanBeInline.php) starts `true` in forms) and an inline one puts its control into `FieldWrapper`'s `labelPrefix` block, leaving `content` empty.
`PlainFieldWrapper` renders `content` and the screen-reader label and nothing else, so either field dropped into a `FusedGroup` renders **no control at all** — no error, no empty box, just a label.

That is parity, not a gap opened here.
Filament's [`plain-field-wrapper.blade.php`](../../../vendor/filament/forms/resources/views/components/plain-field-wrapper.blade.php) declares four props — `field`, `id`, `label`, `labelTag` — so the `label-prefix` `Field::wrapEmbeddedHtml()` passes it lands in `$attributes` and is never emitted, and vendor's inline checkbox disappears the same way.
Fusing a checkbox is unsupported on both sides; supporting it means rendering the affixes in the plain wrapper, which would be an invention rather than a port.

### The corner rules reach through two elements the schema partial nests

Vendor's first/last-corner selectors are `& > :first-child .fi-input-wrp`, a **descendant** match under a direct child.
Our [`Schema` partial](../../../packages/schemas/templates/partials/Schema/index.html.twig) puts two elements where Filament puts one — a `sy_grid_column()` div wrapping a `.sy-sc-component` div — between `.sy-sc` and the field.
The translation is still literal: `:first-child` still names the grid-column div, `divide-*` still splits the direct children, and the descendant part still reaches the wrapper through the extra level.
Nothing had to be re-selected, which is the only reason the stylesheet could be ported unchanged.

### A keyless group emits no label id and no `aria-labelledby`

The group root sets `aria-labelledby` to `<id>-label` only when the group has an id and a label, and `FieldWrapper` gives its heading label an id only when `field.getId is not empty`.
A group without a key therefore emits neither `id="-label"` nor an `aria-labelledby` pointing at it, as Filament guards both on `filled($groupId)` and `filled($id)`, and for the same reason its error list carries no `-error` id and its `aria-describedby` names no error.

### The plain wrapper view names a real component

`PLAIN_FIELD_WRAPPER_VIEW` is `SylamentForms:PlainFieldWrapper`, Filament's `filament-forms::plain-field-wrapper` under forms' component name, and `makeChildSchema()` names it on every child schema, as Filament's does.
A field in one of those schemas renders through it because the field templates dispatch on [`getFieldWrapperView()`](../schemas/component.md#a-components-field-wrapper-resolves-its-own-view-then-its-containers-then-forms-default), so the constant must name a registered component: the dispatch fails with UX's "Unknown component" on a name none carries.
`PlainFieldWrapper` renders the root `FieldWrapper` renders, with `data-field-wrapper` and both extra-attribute bags, a screen-reader label, a heading `div` under `labelAsHeading`, and `content`, and nothing else; it is a component of its own, as Filament's is a view of its own, so an application overrides the fused look without touching the full wrapper.
`Field::getDescriptionIds()` and `getHelperTextId()` return nothing for a field whose wrapper is this one, since it renders neither a helper text nor an error list.

## Divergences

### FusedGroup lives in forms, not schemas

Filament ships `Filament\Schemas\Components\FusedGroup`, and that class imports three **forms** concerns — `CanBeMarkedAsRequired`, `HasExtraFieldWrapperAttributes` and `HasHelperText` — a forms contract (`HasNestedRecursiveValidationRules`), and `Forms\Components\Field` for its error walk; what it renders is forms' field-wrapper chrome.
Filament can host it in schemas because its packages are installed together: `filament/filament` requires every one of them, while `filament/schemas` itself requires only `actions` and `support`.
That is the upward import from schemas into forms this port cannot reproduce: `forms` depends on `schemas`, and the CI split publishes each package standalone, so a `sylament/schemas` reaching a forms symbol breaks the moment it is installed alone.
Nothing it needs can move down with it, so the lowest package that reaches all of it is `forms` and the class goes **up**, where [`CanBeMarkedAsRequired` goes down](../translations.md#canbemarkedasrequired-moves-down-into-schemas) by the same criterion.
Recorded in [translations.md](../translations.md#fusedgroup-moves-up-into-forms); the class name, its methods and its behaviour are unchanged, and the CSS class follows the package (`fi-sc-fused-group` → `sy-fo-fused-group`) rather than keeping a `-sc-` segment naming a package that does not hold it.
Every class the stylesheet's rules reach into keeps the code of the package it belongs to, and support's carry none: `.sy-sc`, `.sy-sc-component` and `.sy-sc-actions` from schemas, `.sy-input-wrp` and `.sy-input` from support, `.sy-fo-field` from forms.

### The group renders through `FieldWrapper` instead of a second copy of it

Filament's `toEmbeddedHtml()` inlines the whole field-wrapper markup a second time — label column, content column, error list — because it needs to pass its own error variables in, and only falls back to rendering the actual wrapper view when a custom one is set.
Ours renders the group root inside the wrapper its `getFieldWrapperView()` names, forms' `FieldWrapper` unless the group names another, and stops: our wrapper already reads everything a group supplies (`getLabel`, `isLabelHidden`, `getId`, `isMarkedAsRequired`, `getErrorMessages`, `getExtraFieldWrapperAttributes` and the ten slot schemas) off the `field` it is handed, so the errors arrive through `getErrorMessages()` like any field's and no second copy is needed.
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

### `PlainFieldWrapper` forwards the caller's attributes to its root

Filament's `plain-field-wrapper` builds a fresh `FilamentComponentAttributeBag` for its root and drops the attributes a caller passes to the component, a `class` included.
Ours ends the root's `sy_attrs()` call with the component's own attributes, as [`FieldWrapper`](field.md#extra-attribute-precedence-is-fixed-by-source-order) does, so a caller's `class` and `data-*` reach the `.sy-fo-field` root and the two wrappers behave alike.
It reverses by dropping `attributes.all` from that call in the [template](../../../packages/forms/templates/components/PlainFieldWrapper/index.html.twig).
