---
title: Embedded schema
description: Render one of the Live Component's own schemas in place inside another schema.
---

`EmbeddedSchema` is a schema component of the schemas package (`sylament/schemas`) that renders, in place, one of the schemas its Live Component declares.
[Component features](components.md) explains the names every schema component has.

`EmbeddedSchema` renders the schema object itself and not a copy, so the fields inside keep their state paths and their state.
Hiding an `EmbeddedSchema` only stops it rendering the schema.
`getState()` on that schema still checks its fields and returns their values, so hide the fields themselves to leave them out.

Create one with `EmbeddedSchema::make()` and the name of a schema the Live Component declares, as [Rendering a schema in a Live Component](../live-components/schemas.md#declaring-the-components-schemas) explains.
The example declares a `form` schema of two fields and a `page` schema that places the embedded form in a Contact details section.
Render `page` in the component's template with [`sy_render_schema()`](../live-components/schemas.md#rendering-the-schema-in-the-template), and the user sees the two fields inside the section.

<Example name="schemas/embedded-schema/simple" no-preview />

A panel's [list page](../panels/list-records.md), a `ManageRelatedRecords` page and a [relation manager](../panels/relation-managers.md) use `form()` and `infolist()` for their modals.
One that also shows such a schema itself must list its name in `schemas()`.
Otherwise the actions of the schema do not run, and a `Select` in it that searches on the server finds nothing.

> [!WARNING]
> Embed only a schema that the component's template does not also render.
> A schema shown twice repeats the `id` of every field, so a label in the second copy points at the input of the first.
