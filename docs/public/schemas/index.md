---
title: Schemas
description: Arrange fields and content in sections, tabs, steps and grids, and build schema components of your own.
---

The schemas package (`sylament/schemas`) lets you arrange the fields of a form and the content around them in sections, tabs, steps and grids.
Its components hold fields, text, icons, buttons and other components, and you can build your own.

A schema is the list of components that a form or a page renders.
Create a component with its class's `make()` method, give it the components it holds, then configure it with chained methods.
A schema lives where a form does, as [Forms](../forms/index.md#where-a-form-lives) explains.
[Rendering a schema in a Live Component](../live-components/schemas.md) shows how a Live Component of your own holds one.

The example shows an order form as an application builds it, in two tabs.
The Details tab holds a Customer section of two columns under a description, and a Shipping address fieldset.
The Notes tab holds a line of text above a textarea.
Submitting it empty shows an error beneath the name and the email.
Fill them in and submit, and your code receives one array that holds each field's value under its name, whatever the component around it.

<Example name="schemas/index/order" submit />

## Pages of the schemas package

- [Layout](layout.md): the columns of a schema, per breakpoint, and how a component spans, starts, grows and orders in them.
- [Component features](components.md): hiding, disabling and binding any schema component, and its attributes.
- [Section](section.md): a card under a heading, with collapsing, actions and content around it.
- [Tabs](tabs.md): components split into tabs, with icons, badges and a remembered active tab.
- [Wizard](wizard.md): a form split into steps, each validated before the next.
- [Fieldset](fieldset.md): a bordered fieldset under a legend.
- [Grid](grid.md): components in equal columns, with no frame around them.
- [Group](group.md): several components kept in one cell of the grid.
- [Flex](flex.md): components side by side in one row.
- [Text](text.md): a piece of text, with a size and a color.
- [Icon](icon.md): an icon, with a size and a color.
- [Actions](actions.md): a row of action buttons anywhere in a schema.
- [HTML](html.md): HTML you wrote, with no element of its own.
- [Live component](live-component.md): another Live Component mounted inside a schema.
- [Embedded schema](embedded-schema.md): one of the Live Component's own schemas rendered inside another.
- [Custom schema components](custom-components.md): a schema component of your own, its class and its template.
- [Testing](testing.md): PHPUnit tests that assert the state of a Live Component's schemas and choose the schema each helper tests.
