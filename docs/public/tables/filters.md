---
title: Filters
description: Narrow a table's rows with filters, lay the filters out and choose when the user applies them.
---

A filter narrows the records a table lists to the ones the user chooses, and the tables package (`sylament/tables`) provides it.
The package also provides the table settings that lay the filters out.
`filters()` lists a table's filters, and a table with no visible filter draws no filter controls.

A table with filters shows a funnel button in its toolbar, with a badge that counts the active filters.
The button opens a panel that holds the field of each filter, a Reset link and an Apply filters button.

[Select filter](select-filter.md) and [Ternary filter](ternary-filter.md) build their own field, and a `Filter` runs the query you write, as [Narrowing the query](#narrowing-the-query) explains.
The table lists new rows only after the user clicks Apply filters, which [Applying filters as the user changes them](#applying-filters-as-the-user-changes-them) changes.
`filters()` replaces the filters set before it, and [Adding filters to those already set](#adding-filters-to-those-already-set) explains how to add to them.
Its second argument, `layout:`, takes a case of [Choosing the filters layout](#choosing-the-filters-layout).
A Live Component of your own must host schemas to show filters, as [Rendering a table in a Live Component](../live-components/tables.md#hosting-filters-and-actions) explains.

The example lists the title and status of each post, with a select filter for the status.
Open the filters, choose "Draft" under Status and click Apply filters, and the table lists the three draft posts under the chip "Status: Draft".

<Example name="tables/filters/simple" record="Post" />

The preview binds the table to the blog's posts.

## Common features

Every Sylament filter has the features of this group.

### Narrowing the query

`Filter::make()` takes the filter's name, which is required, and `query()` takes the closure that adds the filter's conditions to the table's query.
The name keys the filter's state and gives its label, as [Labeling a filter](#labeling-a-filter) explains.
A `Filter` draws a [Checkbox](../forms/checkbox.md), and the table runs its `query()` only while the user has ticked the box.
A filter without that checkbox, such as a `SelectFilter` or a filter with `form()`, runs its `query()` on every request.
The closure of such a filter must check `$data`.

> [!CAUTION]
> The filter state comes from the browser, so a filter never restricts the records a user may reach.
> Restrict them with the table's `modifyQueryUsing()`, as [Records](records.md#modifying-the-query) explains.

> [!WARNING]
> A bare `orWhere()` in `query()` widens the whole query, the search and the other filters included.
> Group the alternatives with `$query->expr()->orX()` and add them with `andWhere()`.

The closure receives the table's query as `$query`, which it changes in place, and what it returns is ignored.
Name the parameter `$query`, because the table passes the query by name only.
`$data` holds the state of the filter's fields keyed by field name, such as `isActive` for the checkbox.
A condition names the query's root alias, which is `record` in a resource's query.
The example lists the title and status of each post, and a Published filter.
Tick the box and click Apply filters, and the table lists the six published posts.

<Example name="tables/filters/query" record="Post" />

<UtilityInjection set="filter" extras="BaseFilter::query" />

The preview binds the table to the blog's posts, rooted at the alias `record`.

| Method | What it does |
| --- | --- |
| `baseQuery()` | Adds conditions in a pass that runs before the `query()` of every filter, with the same `$query` and `$data` |
| `modifyQueryUsing()` | Another name for `query()` |
| `modifyBaseQueryUsing()` | Another name for `baseQuery()` |
| `excludeWhenResolvingRecord()` | Skips the `query()` of the filter when the table reads one row's record back for an action, while `baseQuery()` still applies |

### Labeling a filter

`label()` labels the filter's field, and the label is also the text of the filter's chip until `indicator()` sets another.
Without it, the label is the name in words, so `publishedAt` gives "Published at".
A dotted name gives the words before its first dot, so `author.name` gives "Author".
The example labels the checkbox "Featured posts only".
Tick it and click Apply filters, and the table lists the four featured posts under a chip with the same text.

<Example name="tables/filters/label" record="Post" />

The preview binds the table to the blog's posts.

| Method | What it does |
| --- | --- |
| `translateLabel()` | Translates the label, or the label made from the name, as a key of the translator's `messages` domain, as [Text](../support/text.md#translating-a-text) explains for texts |

### Building the filter's form

`form()` replaces the field the filter draws with the components you pass, such as the two dates of a range.
The table puts them in a group named after the filter, so `$data` holds their values keyed by component name.
The filter has no checkbox, so its `query()` runs on every request and must skip the blank values itself.
`columns()` sets how many columns the form has, two when you pass no number.
A number gives that many columns from the `lg` breakpoint up and one on narrower windows, and an array sets the count per breakpoint.
The example filters the posts by a date range in two columns, with `filtersFormWidth()` widening the panel.
Choose February 1 as the start and March 1 as the end, click Apply filters, and the table lists the four posts published in February.

<Example name="tables/filters/form" record="Post" />

The preview binds the table to the blog's posts, rooted at the alias `record`.
It shows the two columns once your browser window reaches the `lg` breakpoint.

### Applying a filter by default

`default()` sets the state a filter starts with, and ticks the checkbox of a `Filter` when you pass no argument.
The table fills the filters form with the defaults when it mounts and applies them from the first render.
Reset restores the defaults, while removing a chip clears its filter instead, as [Indicating the filter's state](#indicating-the-filters-state) explains.
Filters that the URL or the session restores replace every default, as [Persisting the filters in the session](#persisting-the-filters-in-the-session) explains.
On a `SelectFilter` the default is the key of an option, or a list of keys with `multiple()`.
On a `TernaryFilter` it is `true` or `false`.
A filter with its own `form()` takes its defaults from its fields' `default()`, and refuses a `default()` of its own, though a `default()` that `configureUsing()` spreads onto every filter is left alone.
The example ticks the Published filter by default, so the table lists the six published posts when it first renders.

<Example name="tables/filters/default" record="Post" />

The preview binds the table to the blog's posts.

### Indicating the filter's state

`indicator()` and `indicateUsing()` set the chips that show the active filters.
Each active filter shows a chip in the Active filters row between the toolbar and the table.
A chip has a button that clears its filter, where Reset restores the defaults.
A Remove all filters button after the chips clears every filter whose chips can all be removed.
A `Filter` shows its label as its chip while its box is ticked.
A `SelectFilter` or a `TernaryFilter` shows the label and the choice, as in "Status: Draft".
`indicator()` replaces the label part of the chip with your text.
The example names the chip "Only published posts".
Tick Published and click Apply filters, and the table lists the six published posts under that chip.

<Example name="tables/filters/indicator" record="Post" />

The preview binds the table to the blog's posts.

`indicateUsing()` replaces the chips of the filter with the ones its closure returns.
The closure returns a string, an `Indicator` or a list of them.
A string key of the list names the field whose value removing that chip clears, and a numeric key clears the whole filter.
The example gives each bound of the date range a chip.
Choose February 1 as the start and March 1 as the end, and click Apply filters.
The table lists the four posts published in February under the chips "From 2026-02-01" and "Before 2026-03-01".
Removing the first chip clears only the start.

<Example name="tables/filters/indicate-using" record="Post" />

<UtilityInjection set="filter" extras="BaseFilter::indicateUsing" />

The preview binds the table to the blog's posts, rooted at the alias `record`.

`Indicator::make()` builds a chip you control from its text, and `indicator()` takes it in place of a string.
A chip is a badge in the primary color unless `color()` sets another, which takes a color name as [Colors](../styling/colors.md#coloring-a-component) explains.
`removable(false)` hides the chip's remove button, and the user clears the filter in the panel.
The Remove all filters button disappears when no chip can be removed.
The example shows a green chip with no remove button.
Tick Published and click Apply filters, and untick it and click Apply filters again to clear the chip.

<Example name="tables/filters/indicator-object" record="Post" />

The preview binds the table to the blog's posts.

| Method | What it does |
| --- | --- |
| `removeField()` | Names the field of the filter's form that removing the chip clears, as a string key of `indicateUsing()` does |
| `resetState()` | Sets the values the fields of a filter's `form()` take when the user removes its chip, in place of an empty value |

### Changing the filter's field

`modifyFormFieldUsing()` changes the field the filter draws: a checkbox on a `Filter`, and a select on a `SelectFilter` and a `TernaryFilter`.
The closure receives the field as `$field`, changes it and returns it.
The example adds helper text to the checkbox with `helperText()`, as [Field features](../forms/fields.md#adding-helper-text) explains.
Open the filters, and the text shows under the Published checkbox.

<Example name="tables/filters/modify-form-field" record="Post" />

<UtilityInjection set="filter" extras="BaseFilter::modifyFormFieldUsing" />

The preview binds the table to the blog's posts.

### Hiding a filter

`hidden()` removes a filter while its condition holds, and `visible()` keeps it only while its condition holds.
A hidden filter leaves the filters form, shows no chip and adds nothing to the query.
`hidden()` wins when both are set.
The example defines a Published filter and a Drafts filter and hides the second, so the panel holds only Published.

<Example name="tables/filters/hidden" record="Post" />

The preview binds the table to the blog's posts.

| Method | What it does |
| --- | --- |
| `hiddenOn()` | Hides the filter while the table's Live Component is an instance of a class you pass, or of one in a list |
| `visibleOn()` | Shows the filter only while the table's Live Component is an instance of a class you pass, or of one in a list |

### Spanning columns of the filters form

`columnSpan()` makes a filter span several columns of the filters form, and `columnSpanFull()` makes it span the whole row.
`columnSpan(2)` spans two columns from the `lg` breakpoint up and one on narrower windows, and an array sets the span per breakpoint.
A filter spans one column unless you set a span.
The form has one column in the `Dropdown` and `Modal` layouts, so a span shows only where the form has more.
`filtersFormColumns()` and the layout set the columns, as [Sizing the filters form](#sizing-the-filters-form) explains.
The example lays the form out in two columns in the `AboveContent` layout.
The status select spans both columns, and the two checkboxes share the next row.

<Example name="tables/filters/column-span" record="Post" />

The preview binds the table to the blog's posts, and shows the two columns once your browser window reaches the `lg` breakpoint.

| Method | What it does |
| --- | --- |
| `columnStart()` | Starts the filter on a column of the filters form, in place of the next free one |

## Choosing the filters layout

`filtersLayout()` takes a `FiltersLayout` case that decides where the filters form sits.
`FiltersLayout::Dropdown` is the default, and the funnel button opens a panel under it.
`FiltersLayout::AboveContent` draws no button and puts the form between the active filters and the table, in two to five columns as the window widens.
`FiltersLayout::BelowContent` draws the same form after the table and before the pagination.
The example moves the form above the table.
Tick Published and click Apply filters, and the table lists the six published posts.

<Example name="tables/filters/layout-above-content" record="Post" />

The preview binds the table to the blog's posts.

`FiltersLayout::Modal` opens the form in a modal headed Filters from the funnel button, with Apply filters and Reset in the modal's footer.
The example opens the filters in a modal.
Click the funnel button, tick Published and click Apply filters, and the table lists the six published posts.

<Example name="tables/filters/layout-modal" record="Post" />

The preview binds the table to the blog's posts.

`FiltersLayout::AboveContentCollapsible` folds the `AboveContent` form behind a funnel button, and shows it open while a filter is active.
The example starts folded.
Click the funnel button, tick Published and click Apply filters, and the table lists the six published posts.

<Example name="tables/filters/layout-collapsible" record="Post" />

The preview binds the table to the blog's posts.

`FiltersLayout::Hidden` draws no button and no form, while the filters still narrow the rows with their defaults and show their chips.
A chip keeps its remove button, and a filter the user removes there cannot be applied again, since the layout draws no form.
Return the chip from `indicateUsing()` as an `Indicator` with `removable(false)` to keep the filter applied.
The example ticks Published by default, so the table lists the six published posts under the chip "Published".

<Example name="tables/filters/layout-hidden" record="Post" />

The preview binds the table to the blog's posts.

## Showing a toggle in place of the checkbox

Only `Filter` has `toggle()`, `checkbox()` and `formComponent()`, because it is the filter that draws a checkbox.
`toggle()` draws a [Toggle](../forms/toggle.md) in its place, labeled with the filter's label.
The query and the chip read the switch as they read the checkbox.
The example draws Featured as a switch.
Switch it on and click Apply filters, and the table lists the four featured posts.

<Example name="tables/filters/toggle" record="Post" />

The preview binds the table to the blog's posts.

| Method | What it does |
| --- | --- |
| `checkbox()` | Draws the checkbox again, which is the default |
| `formComponent()` | Draws the field class you pass in place of the checkbox, and the class must hold a boolean |

## Applying filters as the user changes them

`deferFilters()` decides when the table applies the filters.
By default the filters form holds a draft, so the rows, the chips and the badge change only when the user clicks Apply filters.
`deferFilters(false)` applies each change as the user changes a field, and hides the Apply filters button.
Each applied change returns the table to page 1 and clears the selection, which [Table actions](actions.md#keeping-selected-records-when-filtering) explains how to keep.
On a table that defers its filters, removing a chip or clicking Reset also applies whatever else the user changed in the panel.
The example applies the Published filter as soon as it changes.
Tick it, and the table lists the six published posts without a click on Apply filters.

<Example name="tables/filters/defer" record="Post" />

The preview binds the table to the blog's posts.

## Persisting the filters in the session

`persistFiltersInSession()` stores the applied filters in the user's session, and the table restores them when the user comes back.
A filter state that the page's URL carries wins over the stored one, as [Rendering a table in a Live Component](../live-components/tables.md#keeping-the-tables-state-in-the-url) explains.
Restored filters replace the `default()` of every filter, also of one the stored filters do not name.
The example makes the table remember the status the user chose.

<Example name="tables/filters/persist-in-session" no-preview />

## Sizing the filters form

`filtersFormColumns()` sets the columns of the filters form.
The form has one column in the `Dropdown` and `Modal` layouts.
In the `AboveContent`, `AboveContentCollapsible` and `BelowContent` layouts it has two columns from `sm`, three from `lg`, four from `xl` and five from `2xl`.
A number you set wins in every layout and gives that many columns from the `lg` breakpoint up.
An array sets the count per breakpoint.
`filtersFormWidth()` takes a CSS length such as `'32rem'`.
It sets the width of the dropdown panel, which is `20rem` unless you set it.
In the `Modal` layout it caps the width of the modal.
The example gives the dropdown panel two columns and widens it to `32rem`, so the Published and Featured checkboxes sit side by side.

<Example name="tables/filters/size" record="Post" />

The preview binds the table to the blog's posts, and shows the two columns once your browser window reaches the `lg` breakpoint.

| Method | What it does |
| --- | --- |
| `filtersFormMaxHeight()` | Caps the height of the dropdown panel at a CSS length, and the panel scrolls past it |

## Hiding the filter indicators

`hiddenFilterIndicators()` removes the Active filters row, which holds the chips of the filters and of the search, and Remove all filters.
The filters still narrow the rows, and the badge on the funnel button still counts them.
The example ticks Published by default and hides the chips, so the table lists the six published posts and draws no row of chips.

<Example name="tables/filters/hidden-indicators" record="Post" />

The preview binds the table to the blog's posts.

## Moving the reset action to the footer

`filtersResetActionPosition()` takes a `FiltersResetActionPosition` case.
`FiltersResetActionPosition::Header` is the default and draws Reset as a link beside the heading of the filters panel.
`FiltersResetActionPosition::Footer` draws it as a button after Apply filters.
Reset restores the `default()` of each filter in place of emptying it, and on a table that defers its filters it applies at once.
The `Modal` layout always draws Reset in its footer.
The example moves Reset after Apply filters.
Untick Published, click Apply filters and then Reset, and the table lists the six published posts again.

<Example name="tables/filters/reset-position" record="Post" />

The preview binds the table to the blog's posts.

## Customizing the filter actions

`filtersTriggerAction()`, `filtersApplyAction()` and `filtersRemoveAllAction()` configure the three actions of the filters.
They are the button that opens the filters, Apply filters and Remove all filters, which sits after the chips.
Each closure receives its `Action` as `$action`, changes it through the methods [Action features](../actions/actions.md) explains, and returns it.
Name the parameter `$action`.
The example relabels Apply filters as "Show posts".
Tick Published and click Show posts, and the table lists the six published posts.

<Example name="tables/filters/apply-action" record="Post" />

<UtilityInjection set="table" extras="Table::filtersApplyAction" />

The preview binds the table to the blog's posts.

| Method | What it does |
| --- | --- |
| `filtersTriggerAction()` | Configures the funnel button that opens the filters, with the same `$action` |

## Adding filters to those already set

`pushFilters()` adds filters after those a table already holds, where `filters()` replaces every filter set before it.
`filters()` also replaces filters a `Table::configureUsing()` pushed, since the table's own configuration runs after it.
A later call that names a filter again replaces it, while one call that lists two filters of one name throws.
The example sets a status filter and adds a Featured filter after it.

<Example name="tables/filters/push-filters" no-preview />
