---
title: Layout
description: Lay a schema's components out in columns per breakpoint, and span, order and space them.
---

Layout is the grid that places a schema's components in columns, and the schemas package (`sylament/schemas`) provides it.

A schema is the list of components that a form or a page renders.
Most components that hold others, such as a [Section](section.md), lay them out in a grid, and `columns()` sets how many columns it has.
`columns(2)` makes two columns from the `lg` breakpoint up and one column on narrower windows, and `columns()` with no argument means the same.
The example lays the four fields of a shipping address out in two columns from the `lg` breakpoint.

<Example name="schemas/layout/columns" />

The preview shows the two columns once your browser window reaches the `lg` breakpoint.

A component with no `columns()` call has one column, except a [Fieldset](fieldset.md) and a [Grid](grid.md), which have two from the `lg` breakpoint.
A tab takes the columns of its [Tabs](tabs.md), and a step the columns of its [Wizard](wizard.md), unless it sets its own.

`Radio`, `CheckboxList` and `ToggleButtons` set the columns of their options with `columns()` too, as [Radio](../forms/radio.md#placing-the-options-inline-or-in-columns) explains.

## Setting the columns of a whole form

`columns()` on a `Schema` sets the columns of the components at the top of a form, which has one column without it.
A resource's `form()` receives the schema to call it on, and builds the form of its create and edit pages, as [Resources](../panels/resources.md#building-the-form) explains.
The example lays out the title and the slug of a post in two columns from the `lg` breakpoint.

<Example name="schemas/layout/form-columns" />

The preview shows the two columns once your browser window reaches the `lg` breakpoint.

A schema you pass to a component's `components()` takes the columns of that component and ignores its own.

| Method | What it does |
| --- | --- |
| `inline()` | Lays the components of a `Schema` out in a row that wraps onto the next line, in place of the grid, and drops its `columns()` |

## Setting the columns per breakpoint

`columns()` also takes an array keyed by breakpoint: `default`, `sm`, `md`, `lg`, `xl` and `2xl`, the breakpoints of Tailwind CSS's [Responsive design](https://tailwindcss.com/docs/responsive-design).
`default` sets the columns at every width, and each other key sets them from its breakpoint up.
A later `columns()` call changes the breakpoints it names and keeps the others.
The example lays four profile fields out in one column, in two columns from the `md` breakpoint and in four from the `xl` breakpoint.

<Example name="schemas/layout/breakpoints" />

The preview follows the width of your browser window.

## Setting the columns by the container's width

`gridContainer()` makes a component a container that the `@`-prefixed keys of it and of the components inside it measure.
A key of `columns()`, `columnSpan()`, `columnStart()` or `columnOrder()` that starts with `@`, from `@3xs` to `@7xl`, then applies from that width of the container.
The widths are those of Tailwind CSS's [container size reference](https://tailwindcss.com/docs/responsive-design#container-size-reference).
The unprefixed keys keep following the window, so the grid below keeps `Grid`'s two columns from `lg` until its container reaches `@md`.
The example lays four profile fields out in two columns once the grid is as wide as the `@md` container size.
It lays them out in four columns once the grid reaches `@xl`.

<Example name="schemas/layout/container-breakpoints" />

The preview follows the width of the grid, not of your browser window.

## Spanning several columns

`columnSpan()` makes a component span several columns of its grid.
`columnSpan(2)` spans two columns from the `lg` breakpoint and one column on narrower windows.
`columnSpan('full')` spans the whole row from the `lg` breakpoint, and `columnSpanFull()` spans it at every width.
An array sets the span per breakpoint, as `columns()` does.
The example gives a post's title two of three columns from the `lg` breakpoint, and its summary the whole row at every width.

<Example name="schemas/layout/column-span" />

## Starting a component in a later column

`columnStart()` starts a component on a column of its grid, in place of the next free one.
`columnStart(3)` starts it on the third column from the `lg` breakpoint, and an array sets the start per breakpoint, as `columns()` does.
The example starts the postcode on the third column of a three-column grid, which leaves the second column of its row empty.

<Example name="schemas/layout/column-start" />

## Growing a component in a row

`grow()` sets whether a component fills the space left in its row.
A [Flex](flex.md) places its components side by side and grows each of them.
`grow(false)` keeps one as wide as its content.
The example places a search field and an author field in one row.
The search field fills the row, and the author field keeps the width of its input.

<Example name="schemas/layout/grow" />

## Changing the gap between components

`gap()` sets whether a schema spaces the components it holds, and `gap(false)` removes the space.
Call it on a component for the components it holds, or on a `Schema` for the components at the top of a form.
Every component inside takes the setting unless it sets its own.
The example stacks three checkboxes in one column with no space between them.

<Example name="schemas/layout/gap" />

`dense()` halves the space between the components instead of removing it, on a component and on a `Schema` as `gap()` is.
A `Schema` that calls `inline()` is dense unless it sets `dense(false)`.
A `Flex` row always spaces its components, and `dense()` narrows that space.
An [Actions](actions.md) row keeps its own spacing.
The example halves the space between four fields in a grid of two columns.

<Example name="schemas/layout/dense" />

## Ordering the components per breakpoint

`columnOrder()` sets the position of a component among the others of its grid by number, the lowest first.
`columnOrder(1)` sets it from the `lg` breakpoint, and an array sets the order per breakpoint, as `columns()` does.
Give every component of the grid an order, because a component without one sits before them all.
Only the order on screen changes: the Tab key and screen readers follow the order of the list.
The example places the slug before the title from the `lg` breakpoint, while the Tab key still reaches the title first.

<Example name="schemas/layout/column-order" />
