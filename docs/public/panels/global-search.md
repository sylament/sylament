---
title: Global search
description: "Search a panel's resources from its topbar: attributes, results, the query and a provider of your own."
---

Global search is the field in a panel's topbar that finds records across its resources, and the panels package (`sylament/panels`) provides it.
A resource takes part once it sets `$recordTitleAttribute`, which [Resources](resources.md#titling-a-record) explains, and registers a page that a result can link to.

The field opens the end group of the topbar, before the user menu.
On a panel without a topbar, which [Layout](layout.md#hiding-the-topbar) explains, it sits under the header of the sidebar.
It appears while the panel has global search on.
It also needs either a resource the signed-in user can search or a provider of your own.
The panel asks again on each request, so a user who may open none of the searchable resources sees no field.
In a panel with [SPA mode](spa-mode.md) on, the field keeps its term and its results across a visit.
Each search is a request under the panel's home path, whichever page draws the field.
The `access_control` rule for the whole panel therefore governs it, as [Installation](../getting-started/installation.md#covering-the-live-requests-of-a-page) explains.
A guest on a public page of a gated panel meets the firewall's answer to a keystroke.
A panel that no rule gates keeps the search for everyone.

While the search shows its results panel, Down in the field moves to the first result.
Up and Down then move through the results and their actions, and wrap around at either end.
Escape closes the panel, and so does a click outside the field and its results.

The field searches as the user types, once they pause, and it searches nothing for a blank term.
The results panel lists a category for each resource that found something, headed by the resource's plural record label, which [Resources](resources.md#labeling-the-records) explains.
Resources that share a plural label share one category, which lists the hits of each.
Each result links to a page and shows its title and details, with its actions under them.
When nothing matches, the panel says "No search results found."
The example searches the posts by title: `symfony` finds the three posts whose title holds it, under the heading "Posts".

<Example name="panels/global-search/basic" page="index" />

The preview frames the resource's list page in a panel of its own, and a result opens that page, the only one the resource registers.

## Searching more attributes

`getGloballySearchableAttributes()` returns the attributes of a record that global search matches against the term.
By default it returns `$recordTitleAttribute` alone, and a resource that returns no attribute is left out of global search.
An attribute can be a path through an association, such as `author.name`, which searches the related record.
How the words of a term match is in [Splitting the search into words](#splitting-the-search-into-words).
The example searches a post's title and its author's name: `Grace` finds the three posts of Grace Hopper, though no title holds her name.

<Example name="panels/global-search/attributes" page="index" />

## Adding details to a result

`getGlobalSearchResultDetails()` returns the lines a result shows under its title, as a map from a label to a value.
Without it, a result shows its title alone.
The result draws each entry as `Label: value`, and a list in place of a map draws its values without labels.
A value can be a message made with `t()`, which the search translates, as [Text](../support/text.md#translating-a-text) explains.
A label is printed as given, so an application in several languages translates it in the method.
The example adds a post's status and views under each title: `symfony` shows "Getting started with Symfony" with "Status: published" and "Views: 1520".

<Example name="panels/global-search/details" page="index" />

## Titling a result

`getGlobalSearchResultTitle()` returns the heading of a result, the record's title by default.
A message made with `t()` is translated, and a `Markup` prints as HTML, as [Text](../support/text.md#writing-html-in-a-text) explains.
The example adds the year of publication to each title: `symfony` shows "Getting started with Symfony (2026)" among the three posts.

<Example name="panels/global-search/title" page="index" />

## Adding a keyboard shortcut to the search

`globalSearchKeyBindings()` sets the keys that move focus to the search field from anywhere on the page.
A binding joins modifiers and one key with `+`, and its case is ignored.
The modifiers are `ctrl` or `control`, `alt` or `option`, `shift`, `command` or `meta`, and `mod`, which is Command on an Apple platform and Control elsewhere.
The pressed modifiers must match the binding's exactly, save Shift for a symbol such as `?`, which the key already spells.
While a modal that does not hold the field is open, the binding does nothing.
Give a binding a modifier, since the document hears its key while the user types in any other field too.

`globalSearchFieldSuffix()` sets a text at the end of the field.
Write the suffix as your users press the shortcut, such as `⌘K` on a Mac.
Both are settings of the panel provider that [Panel](panel.md) explains.
The example binds `mod+k` and shows `⌘K` in the field.

<Example name="panels/global-search/shortcut" no-preview />

## Linking a result to a page

`getGlobalSearchResultUrl()` returns the URL a result opens, for a record of the resource.
By default it is the page the resource registers under `view`, else the one under `edit`, else its list page, else none.
A resource nested under a parent, which [Nested resources](nested-resources.md) explains, answers none until you override it.
A record with no URL is not a result, so a resource that registers no page finds nothing until it overrides the method.
The default page is the `view` page when the user may view the record, else the `edit` page when the user may edit it.
The list page answers only when the user may view or edit the record and no other page fits.
A user who may do neither gets none, so the hit is left out of the results.
The example sends each result to the application's own page for the post, in a resource that registers no page.
It leaves out a post the user may not view.

<Example name="panels/global-search/link" no-preview />

> [!WARNING]
> An override of `getGlobalSearchResultUrl()` replaces those checks.
> It must ask the resource's own gate before it links a record, and answer `null` for a record the user may not open.

## Leaving a resource out of global search

`$isGloballySearchable` set to `false` leaves a resource out of global search: the default provider skips it, and it does not count toward showing the field.
`canGloballySearch()` decides it in code.
It is true while `$isGloballySearchable` is true, the resource has searchable attributes, and the user may use the resource, as [Resources](resources.md#authorizing-the-records-of-a-resource) explains for `canAccess()`.
A nested resource also needs the user to pass `canAccess()` of each of its ancestors.
An override that decides with a service the resource takes in its constructor calls `parent::canGloballySearch()` first, which keeps those access checks.
The example keeps the tags out of global search.
`symfony` finds the three posts, though a tag has that name, and only the Posts category answers.

<Example name="panels/global-search/left-out" page="index" />

## Modifying the search query

`getGlobalSearchRecordQuery()` returns the query a search starts from, which is the resource's `getRecordQuery()` by default, as [Resources](resources.md#scoping-the-record-query) explains.
Its root alias is `record`.
`modifyGlobalSearchQuery()` receives that query after the conditions for the term and before the limit, with the whole trimmed term as `$search`.
Both work on a Doctrine `QueryBuilder`, which Doctrine's [The QueryBuilder](https://www.doctrine-project.org/projects/doctrine-orm/en/current/reference/query-builder.html) explains.
The first returns the query to search, and the second changes it with `andWhere()`, `orderBy()` and the like.

The query only chooses which records the search reads.
Each hit then asks the resource's `canView()` and `canEdit()` whether the user may view or edit its record.
A record the user may open neither way is left out of the results, as [Linking a result to a page](#linking-a-result-to-a-page) explains.

The example searches only the published posts: `symfony` finds "Getting started with Symfony", the one of its three posts that is published.

<Example name="panels/global-search/query" page="index" />

The second example orders the hits newest first with `modifyGlobalSearchQuery()`: `symfony` lists "Shipping a Symfony application", "Testing a Symfony application" and "Getting started with Symfony".

<Example name="panels/global-search/query-modify" page="index" />

## Turning off global search

`globalSearch(false)` turns global search off for the panel: the field disappears and nothing is searched.
`globalSearch(true)` is the default, and a class name sets a provider of your own, which [Searching with a provider of your own](#searching-with-a-provider-of-your-own) explains.
The example turns it off for the vault panel.

<Example name="panels/global-search/off" no-preview />

## Adding actions to a result

`getGlobalSearchResultActions()` returns the actions a result draws as small links under it.
Each action is bound to the hit's record unless it holds one of its own, and a hidden action is left out.
Give each action a `url()`, which [Action features](../actions/actions.md#opening-a-url) explains.
A `dispatch()` also works, which [Action features](../actions/actions.md#dispatching-a-live-component-event) explains, since the search mounts no action.
An action with neither, and no `close()`, throws a `LogicException` when its result is built.
The example adds an Open link under each post that leads to its page on `example.com`.

<Example name="panels/global-search/actions" page="index" />

## Limiting the results

`$globalSearchResultsLimit` sets how many records of the resource global search reads, 50 by default.
The limit applies to each resource, so each category shows at most that many results.
It counts before a record with no URL is dropped, so a category can show fewer.
`getGlobalSearchResultsLimit()` returns it, and you override the method for a limit computed in code.
The example reads two posts: `symfony` matches three and shows two of them.

<Example name="panels/global-search/limit" page="index" />

## Sorting the categories

`$globalSearchSort` sets where the resource's category stands among the others, as an integer that sorts ascending.
A resource that sets none counts as `0`, so a negative sort comes before it.
Resources that share a sort keep the order the panel registers them in.
`getGlobalSearchSort()` returns it, and you override the method for a sort computed in code.
The example gives the posts a sort of `1`: `symfony` lists the Tags category, which counts `0`, before Posts.

<Example name="panels/global-search/sort" page="index" />

## Splitting the search into words

`$shouldSplitGlobalSearchTerms` decides whether global search splits the term into words, and it does by default.
A split term breaks at blanks, and a phrase in double quotes stays one word.
A record is a hit when each word matches one of its attributes.
`false` searches the whole term as one pattern.
`shouldSplitGlobalSearchTerms()` returns the property as a boolean, and you override it to decide in code.
The example turns the split off: `application symfony` finds nothing, where the split finds the two posts titled "… a Symfony application".

<Example name="panels/global-search/words" page="index" />

## Forcing a case-insensitive search

`$isGlobalSearchForcedCaseInsensitive` decides whether the search lowercases the term and each attribute before it compares them.
With `null`, the default, it does so on PostgreSQL only, `true` does so on every database, and `false` on none.
`isGlobalSearchForcedCaseInsensitive()` returns the property, and you override it to decide in code.
The example forces the lowercase comparison on every database.

<Example name="panels/global-search/case" no-preview />

## Debouncing the search

`globalSearchDebounce()` sets how long the field waits after the last keystroke before it searches, `500ms` by default.
It takes a number followed by `ms` or `s`, and a number alone counts as milliseconds.
Any other text throws an `InvalidArgumentException`.
`null` restores the default.
The example makes the field wait one second.

<Example name="panels/global-search/debounce" no-preview />

## Searching with a provider of your own

A global search provider is a class that implements `GlobalSearchProvider` and answers a term with the results to show.
It replaces the default provider, which searches the resources, so the field then shows only what your provider returns.
Symfony's autoconfiguration tags the class, and a provider registered without it takes the `SylamentPanelsBundle::GLOBAL_SEARCH_PROVIDER_TAG` tag.
A provider class that is no registered service throws when a page of the panel renders.

`getResults()` receives the trimmed term, never blank, and returns a `GlobalSearchResults` or `null`.
`null` shows no results panel at all.
`GlobalSearchResults::make()` with no category shows "No search results found."
`category()` takes the category's name and its `GlobalSearchResult` objects, and the name is printed as given, so translate it yourself.
A category with no results still shows its heading, and a second call with the same name replaces the first one's results.

A `GlobalSearchResult` takes a `title:` and a `url:`, then `details:` and `actions:`.
Those two work as [Adding details to a result](#adding-details-to-a-result) and [Adding actions to a result](#adding-actions-to-a-result) explain.
The example searches the staff directory and returns a Staff category whose results carry the directory ID as a detail.

<Example name="panels/global-search/provider" no-preview />

The example makes the campus panel search with that provider.

<Example name="panels/global-search/provider-panel" no-preview />
