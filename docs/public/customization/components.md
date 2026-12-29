---
title: Overriding a component
description: "Draw a component from your own template, replace it everywhere, name your class, replace the loading indicator, delete selected records by key and key a table's session state."
---

Overriding a component changes the template that draws one instance of it, or the class that `make()` builds wherever the component is made.
`sylament/support` builds every component through the Symfony container, so a class of your own can take its place and take services in its constructor.
`template()` is the smallest override.
The example draws the email field from `templates/fields/email-input.html.twig` of your application, in place of the text input's own template.

<Example name="customization/components/email-input" no-preview />

## Drawing a component with a template of your own

`template()` names a Twig template that draws one instance of a component in place of the template it ships with.
Every Sylament component that draws a template has it: the fields and other schema components, schemas, columns, summarizers, actions, action groups, tables and notifications.
[Custom fields](../forms/custom-fields.md#rendering-a-template-as-a-field) explains it for a field, with `templateData()`, which adds variables to the template.

The template receives the component as `component`, the variables `templateData()` adds, and the variables of its kind.
A schema component adds `get`, `operation` and `record`, as [Custom fields](../forms/custom-fields.md#reading-the-form-in-the-template) explains, a column adds `record`, as [Custom columns](../tables/custom-columns.md#reading-the-record-in-the-template) explains, and a summarizer adds `state`.
A variable of `templateData()` replaces one of the same name.

A template that extends the shipped partial and overrides one of its blocks keeps the rest of its markup.
[Templates](templates.md#finding-a-template-and-its-blocks) explains how to find a partial's path and its blocks.
A template that extends nothing draws the whole component, so it must write everything its partial writes, as [Templates](templates.md#replacing-a-whole-template) explains.
A template that `template()` names extends the partial through `@SylamentForms/…`, so a bundle override of that partial still applies under it.
The example extends the partial of the text input and adds a note after its input, in the block that holds the input.

<Example name="customization/components/email-input-template" no-preview />

| Method | What it does |
| --- | --- |
| `Table::template()` | Draws the whole table from a template that extends `@SylamentTables/partials/Table/index.html.twig`; `content()`, which [Table](../tables/table.md#replacing-the-content-with-a-template) explains, replaces only the records |
| `getTemplate()` | Returns the template a component draws, the one `template()` set, else its shipped one; a class of yours overrides it to choose the template in code |

### Drawing an action with a template of your own

An action takes `template()` and `templateData()` too.
The look methods `button()`, `link()`, `iconButton()` and `badge()`, which [Action features](../actions/actions.md#drawing-the-action-as-a-button-or-a-link) explains, set the template too, so whichever of them or `template()` runs last wins.
A template that does not extend a shipped one wires the click itself, as [Controllers and events](javascript.md#calling-sylaments-live-actions-from-your-markup) explains.
A notification is stored as an array when it is sent and rebuilt when it draws.
The rebuild keeps only the five shipped templates, so an action with a template of your own draws as a link there.
The example gives the save action the template `templates/actions/save-button.html.twig` and the shortcut it shows.

<Example name="customization/components/save-action" no-preview />

The template extends the button's template, and adds the shortcut after the label.

<Example name="customization/components/save-action-template" no-preview />

### Drawing an action group's trigger with a template of your own

An action group takes `triggerTemplate()`, which draws only its trigger, the element that opens the dropdown.
The template receives the group as `group` and no `component`.
The trigger draws only while the group has a dropdown, as [Action group](../actions/action-group.md#showing-the-actions-without-a-dropdown) explains.
The example gives the account group the template `templates/actions/account-trigger.html.twig`.

<Example name="customization/components/account-menu" no-preview />

The template draws the trigger as an avatar image and the group's label.

<Example name="customization/components/account-trigger" no-preview />

## Replacing a component everywhere

`#[AsDecorator(decorates: Action::class)]` on a class that extends `Action` makes the container build that class wherever `Action::make()` runs.
[Service Decoration](https://symfony.com/doc/current/service_container/service_decoration.html) explains the attribute.
Every `Action::make()` then returns a new instance of the decorator, built with the services its constructor takes.
That includes the actions Sylament makes itself, such as the add button of a repeater.
A class that extends `Action`, such as `CreateAction`, keeps its own class.

A decorator must extend the class it decorates.
The container throws a `LogicException` that names `#[AsDecorator]` while it compiles.
It does so when a component's service is defined with another class or made an alias of another service.

A [page](../panels/pages.md) and a [relation manager](../panels/relation-managers.md) are replaced the same way, with `#[AsDecorator(decorates: EditPost::class)]` on a subclass of the page.
The route, the Live Component's name and its props stay the original's, and every request runs the decorator's overrides.
The container throws a `LogicException` while it compiles for a decorator without its own bare `#[AsLiveComponent]`, which every page carries.
It throws one for a decorator that declares a `#[LiveProp]` the original lacks, since that prop never reaches the browser.

A decorator of a page you register with `pages()` or `discoverPages()`, as [Pages](../panels/pages.md#adding-the-page-to-a-panel) explains, needs the original's [`$slug`](../panels/pages.md#linking-to-the-page).
It inherits `$slug` when the original declares one, and declares it otherwise, since a slug derives from the class name.
A decorator where `discoverPages()` finds it sets `$isDiscovered` to `false`, or the panel lists both classes and its routes throw.
A resource mints the URLs of its own pages, so those need none.
A page that takes its title from its class name shows the decorator's, so give the decorator the original's `$title`, as [Pages](../panels/pages.md#titling-the-page) explains.

A [plugin](../panels/plugins.md#adding-the-plugin-to-a-panel) is replaced by a subclass marked `#[AsDecorator]` too, which the plugin's `make()` then returns and `get()` finds.
The container throws a `LogicException` for a decorator that does not extend the plugin.

`configureUsing()` changes the defaults of a class, as [Global settings](../support/global-settings.md#configuring-a-class-and-its-subclasses) explains.
A decorator changes the class itself: a method it overrides, a service its constructor takes.
The example logs the name of every action the application makes.

<Example name="customization/components/audited-action" no-preview />

## Giving a class of your own a default name

`getDefaultName()` is a static method that returns the name `make()` uses when it gets none.
`Action`, `Field`, `Column` and `BaseFilter` declare it, and it returns `null` on each of them.
A class of yours that overrides it is made with `make()` alone, and a name you pass to `make()` wins.
The prebuilt actions override it, so `DeleteAction::make()` is named `delete`.
A field's default name is its state path too.

A field, a column or a filter with no name and no default name throws when `make()` runs.
An action with neither throws when something reads its name.

A table's `recordAction()` takes the class of an action where it takes the action's name, as [Table](../tables/table.md#linking-rows-to-a-record-url) explains, and reads its default name.
The testing helpers of actions and filters take the class of one where they take its name.
The actions package's [Testing](../actions/testing.md#calling-an-action) page explains the helpers of actions, and the tables package's [Testing](../tables/testing.md#filtering-the-table) page those of filters.
The example declares an action labeled Publish, which `PublishPostAction::make()` names `publishPost`.

<Example name="customization/components/publish-post-action" no-preview />

> [!WARNING]
> A closure you pass in `setUp()` takes the action as its `Action $action` parameter, never through `$this`.
> A modal and every item of a repeater run a copy of the action, so `$this` is another object, with no record and no arguments.

## Replacing the loading indicator

`Sylament\Support\Contracts\LoadingIndicator` is the interface of the spinner that every `<twig:SylamentSupport:LoadingIndicator>` tag draws, which [Loading indicator](../support/loading-indicator.md) explains.
A lazy-loaded table and a tab's lazy-loaded badge draw it too.
A class of yours that implements the interface and carries `#[AsAlias(LoadingIndicator::class)]` replaces the spinner everywhere.
[Defining Service Dependencies Automatically (Autowiring)](https://symfony.com/doc/current/service_container/autowiring.html) explains the attribute.
It takes effect when your application's `App\` service resource loads the class, as a default Symfony application does, and wins over the alias Sylament registers.

`LoadingIndicator::toHtml()` receives a `ComponentAttributeBag` that holds the attributes of the tag and the classes `sy`, `sy-loading-indicator` and, for a known `size`, `sy-size-<size>`.
`ComponentAttributeBag::toHtml()` prints them as HTML attributes, and `merge()` adds defaults that the tag's own attributes override.
Put the printed attributes on the root element, and your spinner keeps the size scale, the spin and the caller's classes.
The string `LoadingIndicator::toHtml()` returns prints as HTML, unescaped.
The example draws a ring in place of the default spinner, hidden from assistive technology.

<Example name="customization/components/ring-loading-indicator" no-preview />

## Deleting the selected records by key

`deleteSelectedRecordsByKey()` is the method of `DeleteBulkAction` that deletes the selected records when `fetchSelectedRecords(false)` is set.
[Delete bulk action](../actions/delete-bulk-action.md#deleting-without-fetching-the-records) explains that mode.
A subclass overrides it to run code around the delete, or to delete in another way.
It receives the unique keys of the selection as a list of strings, never an empty one.
It returns the number of rows it deleted.
The action reports that number as its successful count.
When it is lower than the number of selected records and not zero, the action sends a warning notification such as "Deleted 1 of 2".
When it is zero, the action sends a danger notification such as "Failed to delete 2 records".
An exception the method throws sends the danger notification too.
Both notifications stay until the user closes them.

The subclass takes services in its constructor, because the container builds it.
`parent::deleteSelectedRecordsByKey()` deletes the keys it receives.
The example logs the keys and the number of rows after the parent deletes them.
It sets `fetchSelectedRecords(false)` itself, so every use of the class reaches the override.

<Example name="customization/components/logged-delete-bulk-action" no-preview />

## Keying a table's session state

`getTableSessionKey()` is the method of a table's Live Component that names the session entry each piece of remembered state is stored under.
It receives the name of the piece: `sort`, `search`, `column_search`, `filters`, `per_page` or `columns`.
By default the key holds a hash of the component's class and that name, so two instances of one component share their remembered state, and two components of different classes never do.
An override returns the key of your own, and every component that returns the same key shares that state.
[Filters](../tables/filters.md#persisting-the-filters-in-the-session) and [Records](../tables/records.md#persisting-the-search-and-sort-in-the-session) explain what a table remembers.
The example stores the sort under `app.posts_table.sort`, so every subclass of the component remembers one sort.

<Example name="customization/components/shared-session-table" no-preview />
