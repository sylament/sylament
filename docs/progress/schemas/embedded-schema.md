---
description: The EmbeddedSchema component, which renders one of its host's own named schemas in place.
ports:
  - vendor/filament/schemas/src/Components/EmbeddedSchema.php
owns:
  - packages/schemas/src/Components/EmbeddedSchema.php
  - packages/schemas/templates/partials/EmbeddedSchema/
---
# EmbeddedSchema (schemas)

[`Sylament\Schemas\Components\EmbeddedSchema`](../../../packages/schemas/src/Components/EmbeddedSchema.php) renders **one of its host's own named schemas** in place.
It is how a host composes a schema out of other schemas it already declares: an action's modal schema can hold `EmbeddedSchema::make('form')` and get the page's form tree itself, rather than a second tree built from the same definition.
Its template is [`partials/EmbeddedSchema/index.html.twig`](../../../packages/schemas/templates/partials/EmbeddedSchema/index.html.twig).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make(string $name)`](../../../packages/schemas/src/Components/EmbeddedSchema.php) | [`make()` / `__construct()`](../../../vendor/filament/schemas/src/Components/EmbeddedSchema.php) | done | — | [diverges](#the-constructor-argument-arrives-through-the-setter) |
| [`name()` / `getName()`](../../../packages/schemas/src/Components/EmbeddedSchema.php) | [`name()` / `getName()`](../../../vendor/filament/schemas/src/Components/EmbeddedSchema.php) | done | — | — |
| [The partial's `sy_render_component()` emission](../../../packages/schemas/templates/partials/EmbeddedSchema/index.html.twig) | [`toEmbeddedHtml()`](../../../vendor/filament/schemas/src/Components/EmbeddedSchema.php) | done | — | [semantics](#the-partial-renders-the-schema-object-not-the-name) · [semantics](#embedding-a-schema-that-is-already-on-the-page-duplicates-its-ids) · [semantics](#hiding-an-embeddedschema-only-stops-its-render) · [semantics](#extraattributes-reaches-nothing-because-the-component-renders-no-element-of-its-own) |

## Semantics

### extraAttributes() reaches nothing, because the component renders no element of its own

`extraAttributes()` is accepted and reaches no element, as in Filament: the template prints the embedded schema bare, with no root element to carry the attributes.
Put the attributes on the embedded schema's own components, or on the schema it embeds.
A `configureUsing()` registered on `Component` sets them on every component, `EmbeddedSchema` among them, and the call is right for the components that do render an element, so nothing refuses it.

### The partial renders the schema object, not the name

The one-line partial is `{{ sy_render_component(component.getLiveComponent.getSchema(component.getName)) }}`: support's [`sy_render_component()`](../support/view-component.md), which takes a `ViewComponent` instance, and **not** schemas' [`sy_render_schema()`](schema-extension.md), which takes a string name and reads the host out of the template context's `this`.
A component partial has no `this`: `ViewComponent::render()` passes `component` and the component's own template data, so `sy_render_schema()` would throw there.
The host is reached the way every component reaches it, `getLiveComponent()` off the container chain, which is what Filament's `toEmbeddedHtml()` does (`$this->getLivewire()->getSchema(...)`).

### Embedding a schema that is already on the page duplicates its ids

The embed renders the host's schema object itself, and a component's id comes from its key path, not from where it is rendered.
So a page that embeds a schema it *also* renders in place emits every id in that tree twice, and a `<label for>` in the second copy resolves to the first copy's input.
The edit page's own edit modal ([panels](../panels/edit-record.md#the-edit-pages-own-edit-modal-is-the-page-form-itself)) is that shape: the modal is a magnified view of the form behind it, and it is the component's only consumer in the bundles.
Embedding a schema the page does *not* otherwise render costs nothing.
Filament has the same shape and no id scope to fix it with.

### Hiding an EmbeddedSchema only stops its render

The embed renders the host's root schema object and holds no state of its own, so `hidden()` drops that render and nothing else.
The schema is still validated and returned whole by its own `getState()`, because the host decides when it calls that.
To leave fields out of the state, hide the fields in the schema.

## Divergences

### The constructor argument arrives through the setter

Filament's `EmbeddedSchema` takes `$name` as a `final` constructor argument and builds through `app(static::class, ['name' => $name])`.
Every Sylament component is built by support's [`Component::newInstance()`](../support/component.md) through the component locator, which instantiates with no arguments, so `make()` follows the [`Flex`](flex.md#the-required-schema-arrives-through-components-not-a-constructor) shape: `newInstance()`, `name($name)`, then `configure()`.
The public signature is unchanged, including Filament's own asymmetry, where `make()` accepts only a `string` while `name()` also accepts a `Closure`.
