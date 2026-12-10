---
title: HTML
description: Print HTML you wrote in a schema, with no element of its own around it.
---

`Html` is a schema component of the schemas package (`sylament/schemas`) that prints HTML you wrote.

Create one with `Html::make()` and its content.
The example prints the sentence "Orders placed before 2 pm ship the same day." with the time in bold.

<Example name="schemas/html/simple" />

`Html` adds no element around its content, so the HTML you pass is all it draws.
The schema still gives it a cell of its grid, which [Layout](layout.md) places like the cell of any component.

[Component features](components.md) explains the names every schema component has, such as `hidden()` and `visible()`.

A string is printed as HTML, while a [Text](text.md) escapes it, so tags in the string are tags the browser draws.
A `Twig\Markup` prints the same way.
A `Template` renders a Twig template, as [Text](../support/text.md#rendering-a-template-as-a-text) explains.
Content that is `null` or only whitespace prints nothing, though the component keeps its cell in the grid.

A `Markup` or a `Template` among a schema's components becomes an `Html`, as a string or a message becomes a `Text`.
Call `Html::make()` yourself to print a message as HTML.

A message made by `t()` is translated, as [Text](../support/text.md#translating-a-text) explains, and the translation is printed as HTML, its parameters included.
The example translates a sentence whose `%days%` parameter holds markup, and the user reads "30 days" in bold.

<Example name="schemas/html/message" />

The preview has no translations, so the sentence shows as written with its parameter filled in.

> [!WARNING]
> `Html` prints its content as it is, so never pass it text a user entered, as a string or as a message parameter.
