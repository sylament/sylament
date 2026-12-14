---
title: Records
description: Choose the records a table lists from a Doctrine query or from rows you give it, then paginate, search, sort, lazy-load and poll them.
---

Records are the rows a table lists, and the tables package (`sylament/tables`) takes them from a Doctrine query's results or from rows you give it.
A table takes its records from `query()`, `records()` or `relationship()`, and when it has several, `records()` wins over `query()`, which wins over `relationship()`.
A resource sets the query from its entity, as [Resources](../panels/resources.md#scoping-the-record-query) explains.
A Live Component of your own sets it in `table()`, as [Rendering a table in a Live Component](../live-components/tables.md#declaring-the-table) explains.

`query()` takes a Doctrine `QueryBuilder`, which Doctrine's [The QueryBuilder](https://www.doctrine-project.org/projects/doctrine-orm/en/current/reference/query-builder.html) explains.
The example lists every post through the entity manager the component takes in its constructor, and shows the title of each.

<Example name="tables/records/query" no-preview />

## Paginating the records

A table paginates its records by default.
`paginationPageOptions()` sets the page sizes the user chooses from, which are 5, 10, 25 and 50 unless you set them.
The page size is 10 when the options hold 10 and the first option otherwise, and `defaultPaginationPageOption()` sets another.
The user chooses the page size in a select beside the page buttons, which appears when the options number more than one.
An option written `'all'` lists every record, and the session remembers the page size the user chooses.
`paginated(false)` turns pagination off and lists every record on one page with no footer, and `paginated()` also takes the page options as an array.
The example offers 5, 10 and 25 records a page and starts at 5, so the twelve posts take three pages.

<Example name="tables/records/pagination-page-options" record="Post" />

The preview binds the table to the blog's posts.

`extremePaginationLinks()` adds buttons for the first and the last page beside the buttons for the previous and the next page.
The button for the last page shows only when the table knows the total of its records.
The example starts at 5 records a page, so the first page shows the last page button beside the next page button.

<Example name="tables/records/pagination-extreme-links" record="Post" />

The preview binds the table to the blog's posts.

`paginationMode()` takes a `PaginationMode` case.
`PaginationMode::Default` counts the records to show their total and the page numbers.
`PaginationMode::Simple` runs no count, which suits a table whose count is slow.
The mode reads one record past the page to know whether a next page exists, and shows no total and no page numbers.
A `records()` table chooses between the two by the `Paginator` its closure returns, as [Paginating records from outside Doctrine](#paginating-records-from-outside-doctrine) explains.
The example shows "Showing 1 to 5 results" and a button for the next page.

<Example name="tables/records/pagination-simple" record="Post" />

The preview binds the table to the blog's posts.

## Sorting by default

`defaultSort()` orders the records by a column name or a property path.
The direction is `'asc'` unless you give another.
The path needs no column of the table.
A column the user clicked sorts first, and the default sort orders the records that column leaves tied.
The direction you give orders those records whichever direction the user chose, and the default sort marks no column header as sorted.
[Column features](columns.md#sorting-by-a-column) explains `sortable()`, which lets the user sort by a column.
The example lists the posts from the most viewed to the least viewed.

<Example name="tables/records/default-sort" record="Post" />

The preview binds the table to the blog's posts.

A closure in place of the column receives `$query` and `$direction`.
It returns the name or path to sort by, or orders `$query` itself and returns it.
`SortDirections::from()`, from `Sylament\Schemas\Query\SortDirections`, turns `$direction` into the `SortDirection` that Doctrine's `addOrderBy()` takes.
The example orders the posts by status, and by title within each status.

<Example name="tables/records/default-sort-closure" record="Post" />

The preview binds the table to the blog's posts, rooted at the alias `record`.

<UtilityInjection set="table" extras="Table::defaultSort" />

| Method | What it does |
| --- | --- |
| `defaultKeySort(false)` | Drops the ordering by the record's identifier that ends every sort, which keeps records with equal values in one order across pages |

## Searching more properties

A table draws its search box when one of its columns is searchable, as [Column features](columns.md#searching-a-column) explains.
The table's own `searchable()` takes an array of properties to search beside the columns.
Each is a property path that can cross an association, such as `'author.name'`.
`searchable(false)` hides the box even when a column is searchable.
The example makes no column searchable and adds the author's name to the table's search, so typing `Hopper` lists the three posts Grace Hopper wrote.

<Example name="tables/records/search-extra-paths" record="Post" />

The preview binds the table to the blog's posts.

A closure in the array receives `$query` and `$search`.
`$search` is one word of the text the user typed, or the whole text when the table does not split it.
It returns a DQL condition that the matching records meet.
The example matches the status exactly, so typing `draft` lists the three draft posts.

<Example name="tables/records/search-closure" record="Post" />

The preview binds the table to the blog's posts, rooted at the alias `record`.

<UtilityInjection set="table" extras="Table::searchable" />

## Modifying the query

`modifyQueryUsing()` adds a scope to the table's query.
Its closure receives `$query` and returns it with the conditions added, or adds them to `$query` and returns nothing.
Each call adds a scope, and the scopes run in the order of the calls.
A scope applies when the table lists its records.
It also applies when the table reads one record by its key, for a row action, a cell action or an edited cell.
Those therefore cannot reach a record a scope hides.
`$isResolvingRecord` is `true` for the read of one record and `false` while the table lists its records.
A condition names the query's root alias, which is `record` in a resource's query.
The example lists only the published posts, which are six of the twelve.

<Example name="tables/records/modify-query" record="Post" />

The preview binds the table to the blog's posts, rooted at the alias `record`.

<UtilityInjection set="table" extras="Table::modifyQueryUsing" />

## Listing records from outside Doctrine

`records()` takes a closure that returns the rows to list, for records that live outside Doctrine, such as an API or a file.
A row is an object or an array keyed by field names, and a column reads its value by name from either.
The table identifies each row by a key, which a selection and a row action use to find the row again.
An array row's key is its `__key` entry, or its position in the returned list when it has none.
An object row's key is its `id` property, and a row without a readable `id` throws a `LogicException`.
A closure that returns a plain array lists every row it returns, with no pagination footer.
The example lists three posts from rows written in the closure, each keyed by its `__key` entry.

<Example name="tables/records/records-rows" />

The closure searches, sorts and paginates the rows itself, from what the user chose.
The names that shape a query, which are `modifyQueryUsing()`, `defaultSort()`, `defaultKeySort()`, `searchUsing()`, `splitSearchTerms()` and the array of `searchable()`, have no effect on such a table.
A searchable column, or `searchable()` alone, draws the search box, and a sortable column draws the sort button.
Validate what the closure receives before your code uses it, `$filters` included, because the browser sends it.
The example lists releases from a `ReleaseFeed` service, which receives the text the user searched for and the column the user sorts by.

<Example name="tables/records/records-service" no-preview />

<UtilityInjection set="table" extras="Table::records" />

| Method | What it does |
| --- | --- |
| `getTableRecordKey()` | Overridden on the component, keys the object rows of a `records()` table that have no readable `id` |
| `ArrayRecord::keyName()` | Renames `__key`, the entry that keys an array row, for every table. Call it once from a `ConfiguresDefaults` service, as [Global settings](../support/global-settings.md) explains |

## Paginating records from outside Doctrine

A `records()` closure that paginates its rows returns them as a `Paginator`, which is `Sylament\Support\Pagination\Paginator`.
It carries the rows of one page with the counts the footer needs.
The closure slices its data with `$page` and `$recordsPerPage`, because the `Paginator` slices nothing.
`totalRecordCount` is the number of rows across every page, and the footer draws the page numbers from it.
A `null` total makes the paging simple, and the footer shows the previous and next page buttons.
`hasMoreRecords` then tells it whether a next page exists.
`page` must be 1 or more and `recordsPerPage` a positive integer or `'all'`, and anything else throws an `InvalidArgumentException`.
`$recordsPerPage` is `null` on a table with pagination turned off, and the example then hands the `Paginator` `'all'`.
The example returns one page of releases with the total of the matching ones, from a `ReleaseFeed` service that slices and counts them.

<Example name="tables/records/paginator" no-preview />

## Setting the search placeholder

`searchPlaceholder()` sets the text of the empty search box in the table's toolbar.
A message made by `t()` shows the text in the user's language, as [Text](../support/text.md#translating-a-text) explains.
The example shows "Search posts by title" in the empty search box.

<Example name="tables/records/search-placeholder" record="Post" />

The preview binds the table to the blog's posts.

| Method | What it does |
| --- | --- |
| `searchDebounce()` | Sets how long the box waits after the last keystroke, written `'500ms'` or `'1s'`, with `'500ms'` the default, and any other text throws an `InvalidArgumentException`. It also sets the field of each column's own search |
| `searchOnBlur()` | Searches when a changed text leaves the box or the user presses Enter, in place of while the user types. `searchDebounce()` then has no effect |

## Splitting the search into words

`splitSearchTerms()` splits the text the user searches for into words, which a table does by default.
The table splits the text at blanks and keeps a phrase in double quotes as one word.
A record matches when each word matches a searchable column or property, so more words narrow the list.
`splitSearchTerms(false)` searches the whole text as one word, and the setting also splits the text of a column's own search field.
By default, searching for `application Symfony` lists the two posts whose titles hold both words.
The example turns the splitting off, so the same search lists no post.

<Example name="tables/records/split-search-terms" record="Post" />

The preview binds the table to the blog's posts.

## Searching with your own query

`searchUsing()` replaces the table's search with a closure that narrows the query itself.
The closure receives `$query` and `$search`, the whole text the user typed, and the value it returns is ignored.
It never runs for a blank text.
While it is set, the searchable columns, the properties of `searchable()` and `splitSearchTerms()` play no part in the table's search.
The search of each column's own field still applies first.
The example matches the posts whose title starts with the text, so typing `Doctrine` lists one post.
The default search also lists "Mapping entities with Doctrine".
The title column's `searchable()` draws the search box.

<Example name="tables/records/search-using" record="Post" />

The preview binds the table to the blog's posts, and roots their query at the alias `record`.

<UtilityInjection set="table" extras="Table::searchUsing" />

## Loading the records lazily

`lazyLoaded()` makes the table draw a [Loading indicator](../support/loading-indicator.md) and read no records on its first render.
The browser then asks for the records as soon as the table connects, whether or not the table is in view.
A slow query therefore does not delay the rest of the page.
The example shows the loading indicator, and then the posts when the browser has asked for them.

<Example name="tables/records/lazy-loaded" record="Post" />

The preview binds the table to the blog's posts.

## Persisting the search and sort in the session

`persistSearchInSession()` and `persistSortInSession()` store the user's search text and sorted column in the session, and the table restores them on the user's next visit.
A search text or a sort that the page's URL carries wins over the stored one, as [Rendering a table in a Live Component](../live-components/tables.md#keeping-the-tables-state-in-the-url) explains.
The example makes the table remember the search and the sort of the user.

<Example name="tables/records/persist-in-session" no-preview />

| Method | What it does |
| --- | --- |
| `persistColumnSearchesInSession()` | Remembers the text of each column's own search field the same way |

## Polling for changes

`poll()` makes the browser render the table again at an interval, so the table shows records that changed.
The interval is written `'500ms'`, `'10s'` or `'1.5s'`, and `poll()` without one polls every `'10s'`.
Any other interval, such as `'1m'` or a bare number, throws an `InvalidArgumentException` when the table renders.
The table stops polling while the user reorders its records, as [Table](table.md#reordering-the-records) explains.
The example renders the table again every 30 seconds.

<Example name="tables/records/poll" no-preview />

## Listing a relationship's records

`relationship()` takes a closure that returns a `Relationship`, `Sylament\Schemas\State\Relationship`, which names an owner record and the property of its association.
The table lists the associated entities, so its columns read their fields.
The closure runs once per table, because it usually reads the owner from the database.
Without a `defaultSort()`, the table orders the records as the association's `#[ORM\OrderBy]` does.
The example lists the posts of the author whose id the component holds, through the author's `posts` association.

<Example name="tables/records/relationship" no-preview />
