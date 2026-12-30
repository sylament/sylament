---
title: Custom columns
description: Build a table column of your own, a class that extends Column and a Twig template that draws its cell.
---

A custom column is a table column of your own, a class that extends `Sylament\Tables\Columns\Column`, the base class the tables package (`sylament/tables`) provides.
It draws its cell through a Twig template of your own.

Create one with `make:sylament-column`, a command the tables package adds to [MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html), which takes the column's class name:

```console
php bin/console make:sylament-column ProgressColumn
```

The command writes the class to `src/Sylament/Tables/Columns/`, in the `App\Sylament\Tables\Columns` namespace, and its template under Twig's default path, in `templates/sylament/tables/columns/`.
A name with a sub-namespace, such as `Admin/ProgressColumn`, puts both one folder deeper.
The command runs only where MakerBundle is enabled, which a Symfony application does in its development environment, as [Installation](../getting-started/installation.md#installing-makerbundle) explains.

The example is the class the command writes for `ProgressColumn`, which names its template in its `$template` property, as [Custom fields](../forms/custom-fields.md) explains for a field.

<Example name="tables/custom-columns/progress-column" no-preview />

The template prints the column's state in a `<div>` that carries the column's extra attributes.
It prints a backed enum as its value, a pure enum as its name and a date with its time.
Any other state prints as it is.
Edit it to print a state with no string form, such as an array.
The example is the template the command writes for `ProgressColumn`.

<Example name="tables/custom-columns/progress-column-template" no-preview />

Add `ProgressColumn::make('completion')` to a table's `columns()`, which [Table](table.md) explains, as you add a shipped column.
It takes the names every column has, which [Column features](columns.md#common-features) explains.

The class must be a service, because `make()` asks the container for it.
The `App\` resource of a Symfony application's `config/services.yaml` registers it, as [Service Container](https://symfony.com/doc/current/service_container.html) explains.
Its constructor can take the services the column needs, which the container autowires.

| Option | What it does |
| --- | --- |
| `--force`, `-F` | Overwrites the class and the template when either exists; without it, the command stops before it writes anything. |

## Reading the record in the template

A custom column's template receives the column as `component` and the row's record as `record`, so `record.title` reads one value of the row.
The record is an object, such as an entity, or an array row.
`component.getState` is the cell's state, which `state()` ([Column features](columns.md#computing-the-state-of-a-cell)) and `default()` ([Column features](columns.md#setting-a-default-value)) shape.
The template has no `state` variable of its own, so the generated template sets one from `component.getState`.

The table draws the cell around the template, with the column's vertical alignment ([Column features](columns.md#aligning-a-column)) and its `extraCellAttributes()` ([Column features](columns.md#adding-attributes-to-a-column)).
The cell links to a `url()` that reads neither `$state` nor `$relatedRecord` ([Column features](columns.md#linking-a-cell-to-a-url)), or runs the column's `action()` ([Column features](columns.md#running-an-action-from-a-cell)).

The placeholder and the tooltips are the template's to draw.
`component.getPlaceholder` gives the placeholder, which [Column features](columns.md#showing-a-placeholder-in-an-empty-cell) explains.
`component.getTooltip(state)` gives the tooltip of `tooltip()` ([Column features](columns.md#adding-a-tooltip)), with `state` the value the tooltip is for.
`component.getEmptyTooltip` gives the tooltip of `emptyTooltip()` for a cell with no value.
The `sy_plain_text` filter reads a tooltip made with a `Markup` as the plain text an attribute needs, as [Custom fields](../forms/custom-fields.md#reading-a-label-as-plain-text) explains.
The example replaces the generated template.
It draws the state, a percentage, as a `<progress>` element labeled with the record's title, with the tooltip as its `title`.
It draws the placeholder while the state is blank.

<Example name="tables/custom-columns/progress-bar-template" no-preview />

## Adding a configuration method

A configuration method of a custom column keeps its value in a protected property.
A getter reads it back through `evaluate()`, as [Custom fields](../forms/custom-fields.md#adding-a-configuration-method) explains for a field.
That section also covers `setUp()`, which gives every instance a default, and `translateText()`, which a getter that returns text calls.
The template reads the value through the getter, as `component.getCaption`.
The example declares a `CaptionedProgressColumn` whose `caption()` sets the text its template draws beside the bar.

<Example name="tables/custom-columns/captioned-progress-column" no-preview />

The template draws the bar from the state and the caption after it.

<Example name="tables/custom-columns/captioned-progress-column-template" no-preview />

The closure of a configuration method receives the names a column's closure can take, which [Utility injection](../support/utility-injection.md#what-each-context-passes) lists.
The example passes `caption()` a closure that returns `'Done'` from a state of 100 on, and `'In progress'` for a lower one.

<Example name="tables/custom-columns/caption-closure" no-preview />

<UtilityInjection set="column" />

## Rendering a template as a column

`ViewColumn` renders the template you name with `template()`, without a class of your own, for a column that needs no configuration method.
`ViewColumn::make()` takes the column's name, as a shipped column's does, and `template()` and `templateData()` work as [Custom fields](../forms/custom-fields.md#rendering-a-template-as-a-field) explains for a field.
Its template receives what a custom column's template receives, and the variables `templateData()` adds.
A `ViewColumn` with no template throws a `LogicException` when it renders.
The example renders the `views` column through a `views-bar` template and gives the template 2500 as `total`.

<Example name="tables/custom-columns/view-column" no-preview />

The template draws the state as a `<progress>` element whose largest value is `total`.

<Example name="tables/custom-columns/view-column-template" no-preview />
