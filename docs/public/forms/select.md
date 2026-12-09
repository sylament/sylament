---
title: Select
description: A field for choosing one or several options from a list.
component: Sylament\Forms\Components\Select
---

`Select` is a form field for choosing one or several options from a list, and the forms package (`sylament/forms`) provides it.

Create one with `Select::make()` and the name of its state, the value the field holds.

Pass `options()` an array of values and their labels.
Your server accepts only those values when the form is validated.

`Select` renders the browser's `<select>` element, or Sylament's dropdown control once `searchable()`, `multiple()` or `allowHtml()` asks for it.
The dropdown control is Sylament's own list, which can search its options and show several chosen ones as chips.

The example shows a status field with three options.

<Example name="forms/select/simple" />

## Taking the options from an enum

`options()` also accepts the class name of a backed enum, and each case becomes an option whose value is the case's backing value.

An option's label comes from the case's `getLabel()` method when the enum implements `Sylament\Support\Contracts\HasLabel`, and is the case name otherwise.

The field's state is then the enum case, as `enum()` makes it on any field.

The example shows a status field whose options are the cases of a `PostStatus` enum, labeled by its `getLabel()` method.
Choose "In review" and submit, and your code receives `PostStatus::InReview`.

<Example name="forms/select/enum" submit />

## Selecting multiple options

`multiple()` lets the user choose several options, and the field's state becomes the list of their values.

The chosen options show as chips, each with a button that removes it, and the list has a search box without a call to `searchable()`.

Your server checks each value of the list against the options.

The example shows a tags field where you can choose several tags.
Choose two and submit, and your code receives their values as a list, such as `['bug', 'docs']`.

<Example name="forms/select/multiple" submit />

`reorderable()` lets the user drag the chips into order, and the field's state keeps that order.

The skills field starts with three chips, which `default()` sets only for the preview, and you can drag them into a new order.
Submit it, and your code receives the values in the order of the chips, such as `['symfony', 'php', 'twig']`.

<Example name="forms/select/reorderable" submit />

`maxItemsMessage()` replaces the message the dropdown control shows when the user chooses more options than `maxItems()` allows, a limit that [Validation](validation.md#limiting-the-number-of-items) explains.
The tags field accepts two tags, and a third choice shows "Choose at most two tags." in the list.

<Example name="forms/select/max-items-message" />

## Searching the options

`searchable()` adds a search box to the field's list, and typing filters the options by their labels in the browser.

A searchable select replaces the browser's own `<select>` element with Sylament's dropdown control.

The example shows a country field whose list narrows as you type.

<Example name="forms/select/searchable" />

`searchPrompt()` replaces the "Start typing to search..." text of the search box, and `noSearchResultsMessage()` the message shown when the typed text matches no option.

`noOptionsMessage()` replaces the message shown when the list holds no option at all.

The country field's search box reads "Search countries", typing "xy" shows "No country matches your search.", and the empty assignee list shows its own message.

<Example name="forms/select/search-messages" />

`searchValues()` also matches what the user types against the option values, and `searchLabels(false)` stops matching it against the labels.
Typing "czk" in the currency field offers Czech koruna by its value, `CZK`.

<Example name="forms/select/search-values" />

`optionsLimit()` sets how many options the dropdown control lists at once, 50 by default, and typing searches every option.
The country field lists its first five countries, and typing "slo" finds Slovakia.

<Example name="forms/select/options-limit" />

## Taking the options from a relationship

`relationship()` takes the options from an association of the form's Doctrine entity, as Doctrine's [Association Mapping](https://www.doctrine-project.org/projects/doctrine-orm/en/current/reference/association-mapping.html) defines it.
Its first argument names the association, and its second the property of the related entity that labels each option.

The create and edit pages of a resource, which [Forms](index.md#where-a-form-lives) describes, save the chosen entity to the association when they save the record.

A to-many association needs `multiple()`, and the entity needs an adder and a remover for it, such as `addTag()` and `removeTag()`, as `make:entity` generates them.

The example shows an author field that lists every author, ordered by name.

<Example name="forms/select/relationship" record="Post" />

The preview binds the form to a post.

> [!WARNING]
> `relationship()` replaces the closures of `getSearchResultsUsing()`, `getOptionLabelUsing()`, `getOptionLabelsUsing()`, `getSelectedRecordUsing()`, `createOptionUsing()`, `updateOptionUsing()` and `fillEditOptionActionFormUsing()` that are set before it.
> Call those methods after `relationship()`, or the field ignores them.

`relationship()`'s `modifyQueryUsing` closure receives the Doctrine `QueryBuilder` of the options as `$query`, whose root alias is `record`, and returns it changed.
The author field lists only the authors whose email address ends in `@example.com`, so Katherine Johnson is missing.

<Example name="forms/select/relationship-query" record="Post" />

`getOptionLabelFromRecordUsing()` builds each option's label from the related entity, which its closure receives as `$record`, in place of the label property.
The author field labels each author with a name and an email address, such as "Ada Lovelace (ada@example.com)".

<Example name="forms/select/option-label-from-record" record="Post" />

| Method | What it does |
| --- | --- |
| `relationship(ignoreRecord: true)` | Leaves the edited entity out of the options of an association to its own class. |
| `getSelectedRecordUsing()` | Returns the entity that the stored value stands for. |

## Searching related entities

`searchable()` makes a `relationship()` select search the label property in your database as the user types, and a `multiple()` select searches without the call.

A searching select lists no option until the user types, unless `preload()` lists the first 50.
A single select without `searchable()` lists every row of the related table.

The example shows the form of a post resource, which searches four authors and five tags, both preloaded.

<Example name="forms/select/search-related" />

`searchable()` given a list of properties searches those of the related entity in place of the label property.
Typing "grace@" in the author field finds Grace Hopper by email address.

<Example name="forms/select/search-properties" record="Post" />

The preview binds the form to a post.

| Method | What it does |
| --- | --- |
| `forceSearchCaseInsensitive()` | Makes the database search ignore case. |

## Creating and editing options from the field

With `relationship()`, `createOptionForm()` adds a button beside the field that opens a modal holding the fields you pass.
Submitting the modal saves a new related entity, even if the user then leaves the main form unsaved.

The related entity must have a constructor without required arguments, and each modal field must match one of its writable properties.

A select without `relationship()`, or whose entity takes constructor arguments, saves the option through `createOptionUsing()`.

The example adds a button that creates an author with a name and an email address.
Create one, and the field selects the new author and lists it with the others.

<Example name="forms/select/create-option-form" record="Post" />

The preview binds the form to a post.

`editOptionForm()` adds a button that edits the chosen related entity of a single select in a modal, which opens filled with that entity's values.
Choose an author, and the edit button beside the field opens that author's name and email address; saving a new name renames the option.

<Example name="forms/select/edit-option-form" record="Post" />

| Method | What it does |
| --- | --- |
| `manageOptionForm()` | Sets one form for both `createOptionForm()` and `editOptionForm()`. |
| `createOptionUsing()` | Saves the new option yourself: the closure receives the modal's values as `$data` and returns the new option's value. |
| `updateOptionUsing()` | Saves the edited option yourself: the closure receives the modal's values as `$data`. |
| `fillEditOptionActionFormUsing()` | Returns the values that fill the edit modal. |
| `createOptionModalHeading()` | Replaces the heading of the modal that creates an option. |
| `editOptionModalHeading()` | Replaces the heading of the modal that edits an option. |
| `createOptionAction()` | Changes the action behind the create button, received as `$action`. |
| `editOptionAction()` | Changes the action behind the edit button, received as `$action`. |
| `manageOptionActions()` | Changes both option actions, received as `$action`. |
| `refreshSelectedOptionLabel()` | Makes the dropdown control show the chosen option's current label after your code changed it, as the option modals do once they save. |

## Changing the placeholder

`Select` shows "Select an option" while nothing is chosen: as the first, empty option of the browser's list, and on the dropdown control's button.
Choosing the empty option, or the clear button of the dropdown control, clears the field.

`placeholder()`, which [Field features](fields.md#adding-a-placeholder) explains for every field, replaces the text.
The plan field reads "Choose a plan" until you choose an option.

<Example name="forms/select/placeholder" />

`selectablePlaceholder(false)` removes the empty option and the clear button, so the user cannot clear the field once an option is chosen.

A native select then shows its first option while the field holds no value, so give the field a `default()`.
The plan field starts on "Free" and offers no empty choice.

<Example name="forms/select/selectable-placeholder" />

## Grouping the options

`options()` groups options under a heading when you pass a nested array: each key of the outer array labels the group of options it holds.
The example shows a team field whose options are grouped under "Engineering" and "Operations".

<Example name="forms/select/grouped" />

## Disabling options

`disableOptionWhen()` disables each option for which its closure returns `true`.
The closure receives the option's value as `$value` and its label as `$label`.

Your server refuses a disabled option when a request submits it.

The example shows a priority field whose "Urgent" option cannot be chosen.

<Example name="forms/select/disabled-options" />

| Method | What it does |
| --- | --- |
| `disableOptionsWhenSelectedInSiblingRepeaterItems()` | Inside a repeater, disables an option that another item already holds, in place of any `disableOptionWhen()`. |
| `fixIndistinctState()` | Inside a repeater, takes a value chosen in one item away from every other item that holds it. |

## Offering a yes-or-no choice

`boolean()` sets the options to "Yes" and "No", and the field's state to `true`, `false`, or `null` while nothing is chosen.

Its `trueLabel`, `falseLabel` and `placeholder` arguments replace the three labels the user sees.

The example shows a "Featured" field with a "-" placeholder and the options "Yes" and "No".
Choose "Yes" and submit, and your code receives `true`.

<Example name="forms/select/boolean" submit />

## Searching options on your server

`getSearchResultsUsing()` makes a `searchable()` select ask your server for the options that match what the user types.
Use it for a list too long to send to the browser.

Its closure receives the typed text as `$search` and returns the matching options, keyed by value.

`getOptionLabelUsing()` returns the label of the stored value, received as `$value`, which the field shows and your server uses to accept a submitted value.

On a `multiple()` select, `getOptionLabelsUsing()` returns the labels of the stored values, received as `$values`.

Each search waits for one second after the last keystroke, which `searchDebounce()` changes in milliseconds.

The example shows an author resource whose editor field asks a directory service, such as the application's LDAP or HR system.
Typing "gr" offers Grace Hopper.

<Example name="forms/select/search-results" />

| Method | What it does |
| --- | --- |
| `searchingMessage()` | Replaces the message shown while your server searches. |

## Using the dropdown control

`native(false)` renders the dropdown control for any select, in place of the browser's `<select>` element.
The example shows a timezone field that opens Sylament's dropdown in place of the browser's list.

<Example name="forms/select/custom-control" />

`allowHtml()` renders the option labels as HTML in the dropdown control.
The severity field shows the first word of each option in bold.

<Example name="forms/select/html-labels" />

> [!WARNING]
> `allowHtml()` renders every label as it is, so escape any text a user entered before it reaches a label.
> An unescaped label can run a script in your panel.

`position()` opens the dropdown control always above the field (`'top'`) or always beneath it (`'bottom'`).
Without it, the dropdown opens beneath the field and flips when the screen has no room.
The timezone field opens its list above the field.

<Example name="forms/select/position" />

`wrapOptionLabels(false)` keeps each option label of the dropdown control on one line.
The shipping field shows each long label on one line, ending in an ellipsis where the dropdown is too narrow.

<Example name="forms/select/unwrapped-labels" />

| Method | What it does |
| --- | --- |
| `transformOptionsForJsUsing()` | Replaces how the options become the dropdown control's list. The closure receives them as `$options` and returns one entry per option, with its `label`, `value` and `isDisabled`. |
