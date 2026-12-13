---
title: Custom schema components
description: Build a schema component of your own, a class that extends Component and a Twig template that draws it and the components inside it.
---

A custom schema component is a schema component of your own, a class that extends `Sylament\Schemas\Components\Component`, the base class the schemas package (`sylament/schemas`) provides.
It draws itself through a Twig template of your own, and it can hold other components, which its template renders.

Create one with `make:sylament-component`, a command the schemas package adds to [MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html), which takes the component's class name:

```console
php bin/console make:sylament-component Card
```

The command writes the class to `src/Sylament/Schemas/Components/`, in the `App\Sylament\Schemas\Components` namespace, and its template under Twig's default path, in `templates/sylament/schemas/components/`.
A name with a sub-namespace, such as `Admin/Card`, puts both one folder deeper.
The command runs only where MakerBundle is enabled, which a Symfony application does in its development environment, as [Installation](../getting-started/installation.md#installing-makerbundle) explains.

The example is the class the command writes for `Card`.
It names its template in the `$template` property, as [Custom fields](../forms/custom-fields.md) explains for a field, and builds itself in a `make()` of its own.

<Example name="schemas/custom-components/card" no-preview />

The template receives the component as `component`, with `get`, `operation` and `record` beside it, as [Custom fields](../forms/custom-fields.md#reading-the-form-in-the-template) explains for a field's template.
The template puts the component's extra attributes and its `id()` on its root element with `sy_attrs()`, which [Custom fields](../forms/custom-fields.md#building-the-inputs-attributes) explains.
It draws the components inside it with `sy_render_component()`.

<Example name="schemas/custom-components/card-template" no-preview />

Add `Card::make()->components([...])` to a schema as you add a shipped component.
It takes the names every schema component has, such as `hidden()`, `disabled()` and `extraAttributes()`, which [Component features](components.md) explains.

The class must be a service, because `make()` asks the container for it.
The `App\` resource of a Symfony application's `config/services.yaml` registers it, as [Service Container](https://symfony.com/doc/current/service_container.html) explains.
Its constructor can take the services the component needs, which the container autowires.

| Option | What it does |
| --- | --- |
| `--force`, `-F` | Overwrites the class and the template when either exists; without it, the command stops before it writes anything. |

## Rendering the child components

`sy_render_component()` draws a schema, a schema component or an action inside a template, and draws nothing for `null`.
`component.getChildSchema` is the schema of the components given to `components()`, so `sy_render_component(component.getChildSchema)` draws the components inside the component.
A schema with no visible component draws nothing.

The child schema lays its components out in the grid of the component's `columns()`, and takes the component's `gap()` and `dense()`, which [Layout](layout.md) explains.
The template therefore draws no grid of its own.
The example puts two fields in a `Card` with two columns, which the user sees side by side from the `lg` breakpoint up.

<Example name="schemas/custom-components/card-columns" no-preview />

## Taking a value in make()

A `Component` has no `make()`, so the class writes its own.
It builds the instance with `static::newInstance()`, calls the setter that takes `make()`'s value, and ends with `configure()`.
A setter keeps its value in a property, and a getter reads it back through `evaluate()`, as [Custom fields](../forms/custom-fields.md#adding-a-configuration-method) explains for a field's configuration method.

Take the value through the setter, never through the constructor: the container autowires the constructor, so `make()` cannot pass it an argument.
The constructor takes services only.

`configure()` runs `setUp()` and the closures registered with `configureUsing()`, which [Global settings](../support/global-settings.md) explains.
Both run after the setter, so a `setUp()` that calls the same setter replaces the value `make()` took.
Give a default as the property's initial value instead.
The example gives `Callout` a heading that `make()` takes and `heading()` sets, which its template prints above the components inside it.

<Example name="schemas/custom-components/callout" no-preview />

The template prints the heading in bold above the components inside the callout.

<Example name="schemas/custom-components/callout-template" no-preview />

The closure receives the names a schema component's closure can take, which [Utility injection](../support/utility-injection.md#what-each-context-passes) lists.
The callout shows the bound post's title above a Title field, and New post while the schema is bound to none.

<Example name="schemas/custom-components/callout-closure" no-preview />

<UtilityInjection set="layout" />

## Holding components in named slots

A component holds components in named slots besides the ones `components()` gives it, such as a footer.
`childComponents()` takes the components and the slot's name, and `components()` fills the slot named `default`.
A setter of your own calls it, and a second call for one slot replaces the components of the first.

The template draws a slot with `component.getChildSchema('<slot>')`, which is `null` while nothing fills the slot, so a slot nobody filled draws nothing.
A slot lays out on the component's own `columns()`, `gap()` and `dense()`, never on columns of its own.

The fields in a slot belong to the form whether or not the template draws the slot.
They are validated, and they are in the state your code receives.
The example gives `Banner` a `footer()` slot, which its template draws after the components inside the banner.

<Example name="schemas/custom-components/banner" no-preview />

The template draws the default slot, then the footer.

<Example name="schemas/custom-components/banner-template" no-preview />

## Laying out items on the grid

`sy_grid()` lays out the items a template draws itself.
Use it for markup of your own, because the child schema already draws its grid.

Pass it `component.getColumns`, the columns of the component's `columns()`, and give its result to `sy_attrs()`.
The result holds the `class` and `style` the grid needs.
A number means that many columns from the `lg` breakpoint up and one column below it, and a map takes a number per breakpoint.
The example draws each entry of a `stats` variable in three columns from the `lg` breakpoint up.
A `View` passes the variable, as [Rendering a template as a component](#rendering-a-template-as-a-component) explains.

<Example name="schemas/custom-components/stats" no-preview />

The template lays one term and its value out per entry of `stats`, on the component's columns.

<Example name="schemas/custom-components/stats-template" no-preview />

`sy_grid()` fills its columns from left to right.
Pass `GridDirection::Column` as its second argument to fill them from top to bottom, which a template writes as `constant('Sylament\\Support\\Enums\\GridDirection::Column')`.

| Function | What it does |
| --- | --- |
| `sy_grid_column()` | Returns the `class` and `style` of one item of a `sy_grid()` container, for `sy_attrs()`. Its `span`, `start` and `order` apply from the `lg` breakpoint up, or per breakpoint as a map, and `span: 'full'` spans every column. An item needs it only to span columns, start in a later column or change its order. |

## Exposing a method to the browser

`#[Exposed]` marks a public method of a component that the browser can call.
A method without it cannot be called from the browser.

The host's `callSchemaComponentMethod` live action calls the method.
It takes the component's key as `componentKey`, the method's name as `method`, and its arguments as `arguments`, an object keyed by parameter name.
A Stimulus controller of your own calls the action through `callSchemaComponentMethod()` of `@sylament/support`, and finds its host with `resolveLiveHost()`, as [Controllers and events](../customization/javascript.md#calling-an-exposed-method-from-a-controller) explains.
The promise `callSchemaComponentMethod()` returns resolves with the method's result.

The call finds the component by its key, which the template passes to the controller as `component.getKey`.
A component has a key once you give it `key()` where you use it, as [Component features](components.md#adding-attributes-to-a-component) explains, or a state path.
The call finds a visible component only.
A disabled component's methods stay callable, so a method that must not run while the component is disabled checks `isDisabled()` itself.

The method receives the arguments by name: every key of the object must name a parameter, and every parameter without a default needs a key.
A call that does not match, a method without `#[Exposed]` and a component the key does not find all answer `null`.
The method must return a value `json_encode()` accepts, because anything else throws a `LogicException`.
Each call is a request of the Live Component, so the host renders again afterward.
The example exposes `slugify()`, which turns a title into a slug for a preview the browser shows while the user types.

<Example name="schemas/custom-components/slug-preview" no-preview />

The template passes the component's key to a Stimulus controller of your own, `slug-preview`, as a value, through the `stimulus_controller()` function of [StimulusBundle](https://symfony.com/bundles/StimulusBundle/current/index.html).
It marks the element that shows the slug as the controller's `slug` target, through `stimulus_target()`.

<Example name="schemas/custom-components/slug-preview-template" no-preview />

> [!WARNING]
> The browser writes the method's arguments, so an attacker can send any value.
> Validate them in the method, as in a controller, and check there that the user may call it.

## Accepting an uploaded file

A component that implements `AcceptsUploadedFiles` receives the files the browser uploads to it.
Its `acceptUploadedFile()` takes the file's key and the `UploadedFile`, and returns an array the browser receives, so the array must be JSON-encodable.
It returns `null` to refuse the file outright.
Your Stimulus controller receives the array.
Return `['ok' => false, 'message' => ...]` for a file you reject, and `['ok' => true, 'fileKey' => ...]` once you hold it.

The host's `uploadSchemaComponentFile` live action hands the file to `acceptUploadedFile()`.
A Stimulus controller of your own calls the action through `uploadSchemaComponentFile()` of `@sylament/support`, as [Controllers and events](../customization/javascript.md#uploading-a-file-from-a-controller) explains.
The action finds the component as `callSchemaComponentMethod` does, by its key among the visible components.
The file key must be one to 64 letters, digits or hyphens, and any other answers `null` without reaching the component.
The example accepts a PDF and moves it into a directory its constructor takes, and it refuses any other type with a message.

<Example name="schemas/custom-components/resume-upload" no-preview />

## Rendering a template as a component

`View` renders the template you name, without a class of your own, for a component that needs no configuration method.
`View::make()` takes the template's path, and `template()` and `templateData()` work as [Custom fields](../forms/custom-fields.md#rendering-a-template-as-a-field) explains for a field.
The template receives what a custom component's template receives, and the variables `templateData()` adds.
The example prints the total of an order from the `quantity` field of the same schema, and from the `unitPrice` and `currency` variables.

<Example name="schemas/custom-components/order-summary" no-preview />

The template reads the quantity as an integer, multiplies it by the unit price and prints the currency after it.

<Example name="schemas/custom-components/order-summary-template" no-preview />

The total follows the `quantity` field as the user changes it only when that field is live, as [Reactive fields](../forms/reactive-fields.md) explains.
