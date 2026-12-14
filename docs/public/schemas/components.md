---
title: Component features
description: Hide, disable and bind any schema component, and add attributes to it.
---

The schema components of the schemas package (`sylament/schemas`) share features such as hiding, disabling and binding to a record.
They are `Section`, `Tabs`, `Tab`, `Wizard`, `Step`, `Fieldset`, `Grid`, `Group`, `Flex`, `Text`, `Icon`, `Actions`, `Html`, `LiveComponent`, `EmbeddedSchema`, `RenderHook`, `View` and the components you write.
The forms package's [`FusedGroup`](../forms/fused-group.md) has them too.
A form field has the same names, which [Field features](../forms/fields.md) explains for fields.
`RenderHook` marks a position for render hooks of your own, as [Render hooks](../customization/render-hooks.md#adding-a-hook-position-to-a-schema) explains.

Other names of a component that holds others are explained where their task is.
[Layout](layout.md) places a component in the grid with `columns()` and `columnSpan()`.
`statePath()` nests the state of the fields inside it under a key, as [Field lifecycle](../forms/field-lifecycle.md#nesting-the-state-under-a-key) explains.
`live()` makes every field inside it live, as [Reactive fields](../forms/reactive-fields.md#making-every-field-of-a-section-live) explains.
`relationship()` saves the fields inside it into a related record, as [Saving relationships](../forms/saving-relationships.md#saving-a-related-record-through-a-group) explains.

## Common features

Every schema component has these features, and on a component that holds others they act on everything inside it.

### Hiding a component

`hidden()` removes a schema component from its schema while its condition holds, and `visible()` shows it only while its condition holds.
A hidden component takes no place in the grid.
On one that holds others, such as a `Section`, everything inside it is hidden with it.
The fields inside are neither validated nor in the state your code receives, so a required field the user cannot see never blocks the submit.
`dehydratedWhenHidden()` on the component keeps them in both, as [Field lifecycle](../forms/field-lifecycle.md#keeping-a-hidden-fields-state) explains.
The form reacts to a change of the field the condition reads only while that field is live, as [Reactive fields](../forms/reactive-fields.md) explains.
Otherwise it shows the change with the next request.
The example shows a shipping address section that appears while the toggle is on, and `visible()` takes the opposite condition.
The street is required, and with the toggle off the form still submits.
Submit with the toggle off, and your code receives `'has_shipping_address' => false` and no address fields.

<Example name="schemas/components/hidden" submit />

<UtilityInjection set="layout" />

`hiddenWhenAllChildComponentsHidden()` hides a component while every component inside it is hidden, so a section with nothing to show draws no empty card.
A later `hidden()` call replaces it.
The example hides both coupon fields until the toggle is on, and the coupon section disappears with them.

<Example name="schemas/components/hidden-when-all-children-hidden" />

| Method | What it does |
| --- | --- |
| `hiddenOn()` | Hides the component only on the operation you pass, `Operation::Create`, `Operation::Edit` or `Operation::View`. A later `hidden()` replaces it. |
| `visibleOn()` | Shows the component only on the operation you pass, as `hiddenOn()` takes it. |

### Disabling the fields inside a component

`disabled()` disables a schema component, and on one that holds others, such as a `Section`, it disables every field inside it.
The fields inside leave the state your code receives, and the form still validates them, so a required field inside needs a value.
`dehydrated()` on the component keeps their values in that state, as [Field lifecycle](../forms/field-lifecycle.md#leaving-a-field-out-of-the-dehydrated-state) explains.
The example disables a section that holds the company's name and VAT number, both required, which `default()` fills only for the preview so the form validates.
An order note stays outside it.
Submit with a note, and your code receives the note and neither company field.

<Example name="schemas/components/disabled" submit />

| Method | What it does |
| --- | --- |
| `disabledOn()` | Disables the component only on the operation you pass, as `hiddenOn()` takes it; a later `disabled()` replaces it. |

### Binding a component to another record

`record()` gives a schema component a record of its own in place of the schema's.
Closures of the components inside it receive that record as `$record`, or `null` when you pass a class name.
`unique()` and `exists()` of the fields inside that name no entity, which [Validation](../forms/validation.md#checking-the-database) explains, take it from the record's class.
That class is the one of an entity or an object, or the class name you pass.
The example checks the author's email against the `Author` entity, though the form binds no record.
Submit `ada@example.com`, the email of a seeded author, and the field shows an error.
Submit another address, and your code receives it.

<Example name="schemas/components/record" submit />

The preview binds its form to no record, so the group's binding supplies the class.

## Adding attributes to a component

Every Sylament schema component except `EmbeddedSchema`, `Html`, `Icon`, `LiveComponent` and `RenderHook` takes `extraAttributes()`.
It adds HTML attributes to the component's root element, to its panel on a `Step`, and to its button and its panel on a `Tab`.
A `View` and a component you write print them where their template does, as [Custom schema components](custom-components.md) explains.
A second call replaces the first unless you pass `merge: true`, which adds to it.
The example narrows a shipping address section with a `style` attribute.

<Example name="schemas/components/extra-attributes" />

| Method | What it does |
| --- | --- |
| `id()` | Sets the `id` of the root element of `Actions`, `Fieldset`, `Grid`, `Group`, `Section`, `Tabs` and `Wizard`, and of a `FusedGroup`'s box, which otherwise follows `key()`. On a `Tab` or a `Step` it sets the id of the panel, and the button takes it followed by `-tab`. |
| `key()` | Sets the key that identifies the component, which `id()` follows unless you set one. `isInheritable: false` keeps it out of the keys of the components inside. |
