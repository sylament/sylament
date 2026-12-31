---
title: Custom fields
description: Build a form field of your own, a class that extends Field and a Twig template that draws its input.
---

A custom field is a form field of your own, a class that extends `Sylament\Forms\Components\Field`, the base class the forms package (`sylament/forms`) provides.
It draws its input through a Twig template of your own.

Create one with `make:sylament-field`, a command the forms package adds to [MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html), which takes the field's class name:

```console
php bin/console make:sylament-field Rating
```

The command writes the class to `src/Sylament/Forms/Components/`, in the `App\Sylament\Forms\Components` namespace, and its template under Twig's default path, in `templates/sylament/forms/components/`.
A name with a sub-namespace, such as `Admin/Rating`, puts both one folder deeper.
The command runs only where MakerBundle is enabled, which a Symfony application does in its development environment, as [Installation](../getting-started/installation.md#installing-makerbundle) explains.

The example is the class the command writes for `Rating`, which names its template in its `$template` property.

<Example name="forms/custom-fields/rating" no-preview />

The template opens the field wrapper, which draws the field's label, helper text and error message, and draws a text input inside an [Input wrapper](../support/input-wrapper.md).

<Example name="forms/custom-fields/rating-template" no-preview />

Add `Rating::make('rating')` to a form as you add a shipped field.
It takes the names every field has, which [Field features](fields.md#common-features) and [Validation](validation.md#common-constraints) explain.

The class must be a service, because `make()` asks the container for it.
The `App\` resource of a Symfony application's `config/services.yaml` registers it, as [Service Container](https://symfony.com/doc/current/service_container.html) explains.
Its constructor can take the services the field needs, which the container autowires.
A method such as `stars()` takes each value that configures one field.

| Option | What it does |
| --- | --- |
| `--force`, `-F` | Overwrites the class and the template when either exists; without it, the command stops before it writes anything. |

## Binding the input with its data model

`getDataModel()` gives the input its `data-model` attribute, which binds the input to the field's state through [Live Components](https://symfony.com/bundles/ux-live-component/current/index.html).
The value the user enters then becomes the state the form validates and your code receives.
An input without the attribute is drawn, but its value never reaches the form.

The binding follows the field's `live()` and `debounce()`.
By default the value travels with the form's next request.
A live field sends it as the user changes it, as [Reactive fields](reactive-fields.md) explains.

`component.getState` is the field's state, and `?? ''` keeps the `value` attribute present while the state is empty.
`getDataModel()` also takes a state path, for an input bound to one key of the field's state, such as `component.getDataModel(component.getStatePath ~ '.min')`.

The example replaces the generated text input with a range input from 1 to 5, bound to the field's state.

<Example name="forms/custom-fields/range" no-preview />

A range input shows its middle value while the state is empty, and a user who leaves it there sends no value.
Give the field a matching `default()` ([Field features](fields.md#setting-a-default-value)) to avoid it.

A field is no Live Component, so a `#[LiveAction]` it needs goes on the component that holds the form.
A method of the field itself that the browser calls takes `#[Exposed]`, as [Custom schema components](../schemas/custom-components.md#exposing-a-method-to-the-browser) shows.

## Adding a configuration method

A configuration method keeps its value in a protected property, and a getter reads the value back through `evaluate()`.
`evaluate()` calls a closure and returns any other value as it is, so the method takes a closure as well as a value.
The closure receives the names a field's closure can take, which [Utility injection](../support/utility-injection.md#what-each-context-passes) lists.

The template reads the value through the getter, as `component.getStars`.

`setUp()` runs when `make()` builds the field, and gives every instance a default; call `parent::setUp()` first.

The example declares a `StarRating` field whose `stars()` sets how many stars it draws, five unless you call it.
Its `setUp()` gives every instance three as its default.

<Example name="forms/custom-fields/star-rating" no-preview />

| Method | What it does |
| --- | --- |
| `renderTemplate()` | Returns the `Markup` a `Template` renders to, and any other value as it is. Call it on the closure's result in a getter that returns text, so a `template()` value reaches the page rendered. |
| `translateText()` | Returns the translation of a message, such as one `t()` makes, and any other text as it is. Call it in a getter that returns text, so the template never prints a message's id. |

## Building the input's attributes

`sy_attrs()` renders the HTML attributes of the maps it receives, merged from left to right.
A later value replaces an earlier one, while a later `class`, `style`, `data-controller` or `data-action` adds to it.
An attribute whose value is `null` or `false` is left out, and one whose value is `true` renders with no value.
So `required: component.isMarkedAsRequired` renders `required` only on a required field.
An `aria-` attribute renders `true` and `false` as text instead, and a `data-` attribute renders `true` as text.

`component.getAccessibilityAttributes` gives the input `aria-describedby`, which names the field's helper text and error message.
It also gives `aria-invalid` while an error message shows.

The example adds a Stimulus controller of your own, `rating`, through the `stimulus_controller()` function of [StimulusBundle](https://symfony.com/bundles/StimulusBundle/current/index.html).

<Example name="forms/custom-fields/controller" no-preview />

| Function | What it does |
| --- | --- |
| `sy_classes()` | Joins class names, conditional maps and lists into one string, for the `class` attribute of a `<twig:>` tag. |
| `sy_styles()` | Joins style declarations, `{property: value}` maps and lists into one string, leaving out a `null` value, for the `style` attribute of a `<twig:>` tag. |

## Reading the form in the template

A field's template receives the field as `component`, with `get`, `operation` and `record` beside it.
`get.value()` reads the state of another field by its name, as `$get` does in a closure ([Utility injection](../support/utility-injection.md#getting-another-fields-state)).
`operation` is the operation the form runs under: `create` or `edit` on a resource's page, and the action's name in an action's modal.
A form whose host sets none gets the class of its Live Component instead.
`record` is the record the form is bound to, or `null`.

`value is sy_filled` tests that a value is filled: not `null`, an empty or whitespace-only string, or an empty array.

The example takes the range's largest value from a `scale` field of the same form, or five while that field is empty.

<Example name="forms/custom-fields/scale" no-preview />

The range follows the `scale` field as the user changes it only when that field is live.

## Reading a label as plain text

`sy_plain_text` reads a text that may hold HTML, such as a label made with a `Markup`.
It returns the plain text a reader sees, without its tags.
An attribute such as `title` or `aria-label` needs it, because it escapes what it prints.

The example gives the range a `title` that repeats the field's label.

<Example name="forms/custom-fields/plain-text" no-preview />

| Function | What it does |
| --- | --- |
| `sy_markup()` | Turns a string of HTML into a `Markup`, which a template prints as it is, or into `null` when the string is blank. |
| `value is sy_markup` | Tests that a value is a `Markup`. |

## Labeling a group of inputs

`labelAsHeading` on the field wrapper draws the label as a `<div>` in place of a `<label>`, for a field that draws several inputs.
A star rating, for example, draws a radio button per star.
A `<label>` points at one input, while the `<div>` takes the id `<field id>-label`, which the group names in `aria-labelledby`.

The example draws the `StarRating` field's stars as a group of radio buttons under the field's label.

<Example name="forms/custom-fields/star-rating-template" no-preview />

| Prop | What it does |
| --- | --- |
| `labelPrefix`, `labelSuffix` | Draw HTML before or after the label's text, inside the label, as a checkbox draws its box beside its label; pass each as a block. |
| `inlineLabelVerticalAlignment` | Aligns the label column of a field with an [inline label](fields.md#placing-the-label-beside-the-field): `start`, the default, `center` or `end`, as text or a `VerticalAlignment` case. |

## Replacing the field wrapper

`fieldWrapperView()` names the Twig component a field's template opens in place of the field wrapper, `SylamentForms:FieldWrapper`.
The template opens it through `component.getFieldWrapperView`.
Set it on a field, or on a schema or a layout component for the fields directly inside it.
A field inside a layout component nested deeper takes that component's wrapper, or the default one.

A wrapper of your own receives the field as its `field` prop, and the `labelAsHeading`, `inlineLabelVerticalAlignment`, `labelPrefix` and `labelSuffix` props.
It receives the template's markup as its `content` block.
It draws the slot schemas of [Field features](fields.md#adding-content-around-a-field) itself, with `sy_render_component()`, which [Custom schema components](../schemas/custom-components.md#rendering-the-child-components) explains.

The example opens the `Rating` field in a `CompactFieldWrapper` Twig component of your own.

<Example name="forms/custom-fields/wrapper" no-preview />

## Rendering a template as a field

`ViewField` renders the template you name with `template()`, without a class of your own, for a field that needs no configuration method.
Its template receives what a custom field's receives, and opens the field wrapper itself, as the generated one does.
A `ViewField` with no template throws when it renders.

`template()` draws a shipped field from a template of your own too, as [Overriding a component](../customization/components.md#drawing-a-component-with-a-template-of-your-own) explains.

`templateData()` adds variables to the template of any field, a custom one included, and a later call adds to the variables of an earlier one.

The example renders a range template that writes `max: max` where the range example writes `max: 5`.
It gives the template 10 as `max`.

<Example name="forms/custom-fields/view-field" no-preview />
