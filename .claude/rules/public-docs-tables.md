---
paths:
  - "/docs/public/tables/**"
  - "/docs/public/live-components/tables.md"
description: Which tables page each table, column and filter name lives on, and how a column or filter page points at the names it does not explain.
---
# Tables docs rules

These lines bind the homes of `public-docs-homes.md` and the page types of `public-docs-page-types.md` to the tables pages; a name an editable column takes from a forms trait keeps the home `public-docs-forms.md` gives it.

- **Give a `Table` setting that serves a task crossing other classes a section on that task's page (the data source, pagination, search and sort on Records, `tables/records.md`; the filters' layout and form on Filters; grouping, summaries, the actions and the selection, the column manager on theirs), and every other `Table` name a section on Table (`tables/table.md`),** because a developer looks for a setting beside the task it serves, and one page would otherwise hold some 150 names from 30 traits.
- **Give a name every column has (`Column` declares or composes it) or several columns share through a tables trait (`color()`, `copyable()`, an editable column's constraints and hooks) a section on Column features (`tables/columns.md`), and a name every filter has a `###` under the `## Common features` of Filters (`tables/filters.md`), a concept page in Validation's shape,** because a developer of any column or filter looks for it in one place, and the table's filter settings belong to no filter.
- **Keep `icon()` and `icons()` on each column's page,** because on an `IconColumn` the icon is the cell, while on a `TextColumn` it sits beside the text with `iconPosition()` and `iconColor()`.
- **Home `summarize()` on Summaries (`tables/summaries.md`), though the column kind declares it,** because every example there needs it, as Validation holds a field's constraints.
- **Link the kind's features page (Column features, Filters) once in the opening of every column and filter page,** because only a form field's page gets feature tags, so the opening is where a column or filter page says the shared names exist.
- **Name on an editable column's page, linked, the names it takes from a forms trait (`options()`, `disableOptionWhen()`, `onColor()`, `step()`), and explain none of them,** because the field's page already explains them, and a second copy drifts.
- **Home `ViewColumn` on Custom columns (`tables/custom-columns.md`, `## Rendering a template as a column`),** because it adds only `make()` to `template()` and `templateData()`, as `ViewField` and `View` do.
- **Home `SortDirections::from()`, which turns a sort closure's `$direction` into the `SortDirection` Doctrine's `addOrderBy()` takes, on Records' `## Sorting by default`, and call it in every example that orders by a direction,** because Doctrine deprecates a string direction, and the global enum written bare fails once the example is pasted into a namespaced class.
- **Declare an example's Live Component that uses `HasTable` without `final`,** because PHPStan analyses `HasFilters` in the context of the class, and a final host without `InteractsWithSchemas` makes its schema-host guard unreachable, so the rest of each method reads as `mixed`.
- **Home the host's names (`HasTable`, `InteractsWithTable`, `table()`, `sy_render_table()`, `getTableUrlMapping()`) on Rendering a table in a Live Component (`live-components/tables.md`),** because a Live Component of your own is where a developer writes them, and a panel page links there.

Background: `docs/internals/website.md`, "Why a kind's shared names have one page".
