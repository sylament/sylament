---
title: Flex
description: Place components side by side in one row outside the grid, sharing its width unless a component keeps its own.
---

`Flex` is a schema component of the schemas package (`sylament/schemas`) that places its components side by side in one row, outside the schema's grid.

Create one with `Flex::make()` and the components in the row, which `components()` also sets.
Every component in the row grows to share its width, and an action in the row never grows.
The example places a first name and a last name field in one row, and each takes half of it.

<Example name="schemas/flex/simple" />

A grid gives every component the width of a column.
`grow(false)` keeps a component in a row as wide as its content, as [Layout](layout.md#growing-a-component-in-a-row) explains.
A `Flex` ignores `columns()`, and its components ignore `columnSpan()`, `columnStart()` and `columnOrder()`.
[Layout](layout.md) explains these names for a grid.

`dense()` narrows the space between the components, as [Layout](layout.md#changing-the-gap-between-components) explains.
`statePath()` nests the state of the components under a key, as [Field lifecycle](../forms/field-lifecycle.md#nesting-the-state-under-a-key) explains.
`relationship()` saves the fields of the row into a related record, as [Saving relationships](../forms/saving-relationships.md#saving-a-related-record-through-a-group) explains.
[Component features](components.md) explains the names every schema component has, such as `hidden()`, `disabled()` and `extraAttributes()`.

## Placing the components side by side from a breakpoint

`from()` sets the breakpoint from which a `Flex` places its components side by side.
It takes `sm`, `md`, `lg`, `xl` or `2xl`, the breakpoints of Tailwind CSS's [Responsive design](https://tailwindcss.com/docs/responsive-design), and a Flex given any other value throws an `InvalidArgumentException` when it renders.
Below the breakpoint, the components stack in one column.
Without `from()`, the row keeps its components side by side at every width.
The example places the two fields side by side from the `md` breakpoint, and narrowing the browser window below it stacks them.

<Example name="schemas/flex/from" />

## Aligning the components vertically

`verticalAlignment()` aligns the components of a row to the top, the middle or the bottom of it, which shows when they differ in height.
`VerticalAlignment::Start` aligns them to the top, which is the default, `VerticalAlignment::Center` to the middle and `VerticalAlignment::End` to the bottom.
`verticallyAlignStart()`, `verticallyAlignCenter()` and `verticallyAlignEnd()` set the same cases.
With `from()`, the alignment applies from the breakpoint up, and the stacked column below it ignores it.
The example places a bio textarea beside a name field, and the name field sits level with the middle of the bio.

<Example name="schemas/flex/vertical-alignment" />

## Aligning the components horizontally

`alignment()` places the components of a row at the start, in the center or at the end of it, or spreads them across it.
It shows only while no component of the row grows, so give each component `grow(false)`.
`Alignment::Start` and `Alignment::Left` place them at the start, `Alignment::Center` in the center, and `Alignment::End` and `Alignment::Right` at the end.
`Alignment::Between` and `Alignment::Justify` put the space between the components, the first at the start and the last at the end.
`alignStart()`, `alignLeft()`, `alignCenter()`, `alignEnd()`, `alignRight()`, `alignBetween()` and `alignJustify()` set the same cases.
The example places two checkboxes at the two ends of the row.

<Example name="schemas/flex/alignment" />
