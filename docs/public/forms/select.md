---
title: Select
description: A field for choosing one or several options from a list.
component: Sylament\Forms\Components\Select
---

`Select` is a form field for choosing one or several options from a list, and the forms package (`sylament/forms`) provides it.

Create one with `Select::make()` and the name of its state, the value the field holds.

`Select` shows the browser's `<select>` element, and `searchable()`, `multiple()` and `allowHtml()` switch it to Sylament's dropdown control.
The dropdown control is a list of its own that can search its options and show several chosen ones as chips.
`options()` takes an array of option values and their labels.
Your server accepts only those values when it validates the form.
The example shows a status field with the options "Draft", "In review" and "Published".

<Example name="forms/select/simple" />

## Taking the options from an enum

`options()` also takes the class name of a backed enum, and each case becomes an option whose value is the case's backing value.
[Enums](../support/enums.md#labeling-the-cases) explains how each case gets its label.
With an enum, `options()` calls `enum()`, so your code receives the case, as [Field features](fields.md#casting-the-value-to-an-enum) explains.
A select given `enum()` and no `options()` lists the cases too.
With `multiple()`, your code receives a list of cases.
The example shows an order status field whose options are the cases of an `OrderStatus` enum.
Choose "Shipped" and submit, and your code receives `OrderStatus::Shipped`.

<Example name="forms/select/enum" submit />

## Taking the options from a relationship

`relationship()` takes the options from an association of the form's Doctrine entity, as Doctrine's [Association Mapping](https://www.doctrine-project.org/projects/doctrine-orm/en/current/reference/association-mapping.html) defines it.
Its first argument names the association, and its second the property of the related entity that labels each option.
The example shows an author field that lists every author, ordered by name.

<Example name="forms/select/relationship" record="Post" />

The preview binds the form to a post.

A resource's create and edit pages write the chosen entity to the association when they save the record.
A to-many association needs `multiple()`.
The entity needs an adder and a remover for it, such as `addTag()` and `removeTag()`, as `make:entity` generates them.
[Saving relationships](saving-relationships.md) explains how a form saves the fields of a related record instead of choosing one.

> [!WARNING]
> `relationship()` replaces the closures of `getSearchResultsUsing()`, `getOptionLabelUsing()`, `getOptionLabelsUsing()`, `getSelectedRecordUsing()`, `createOptionUsing()`, `updateOptionUsing()` and `fillEditOptionActionFormUsing()` that are set before it.
> Call those methods after `relationship()`, or the field ignores them.

`modifyQueryUsing:` takes a closure that changes the Doctrine `QueryBuilder` of the options.
The author field lists only the authors whose email address ends in `@example.com`, so Katherine Johnson is missing.

<Example name="forms/select/relationship-query" record="Post" />

The preview binds the form to a post.

<UtilityInjection set="field" extras="Select::relationship" />

`getOptionLabelFromRecordUsing()` builds each option's label from the related entity in place of the label property.
The author field labels each author with a name and an email address, such as "Ada Lovelace (ada@example.com)".

<Example name="forms/select/option-label-from-record" record="Post" />

The preview binds the form to a post.

<UtilityInjection set="field" extras="Select::getOptionLabelFromRecordUsing" />

| Method | What it does |
| --- | --- |
| `relationship(ignoreRecord: true)` | Leaves the entity the form edits out of the options, for an association to the entity's own class |

## Selecting multiple options

`multiple()` lets the user choose several options, and the field's state becomes the list of their values.
The dropdown control shows the chosen options as chips, each with a button that removes it.
Its list has a search box without a call to `searchable()`.
Your server checks each value of the list against the options.
The example shows a tags field where you can choose several tags.
Choose two and submit, and your code receives their values as a list, such as `['php', 'twig']`.

<Example name="forms/select/multiple" submit />

`reorderable()` lets the user drag the chips into order, and the field's state keeps that order.
The skills field starts with three chips, which `default()` sets only for the preview, and you can drag them into a new order.
Submit it, and your code receives the values in the order of the chips, such as `['symfony', 'php', 'twig']`.

<Example name="forms/select/reorderable" submit />

`maxItemsMessage()` replaces the message the dropdown control shows when the user tries to choose more options than `maxItems()` allows, a limit that [Validation](validation.md#limiting-the-number-of-items) explains.
The tags field accepts two tags, and choosing a third shows "Choose at most two tags." in the list.

<Example name="forms/select/max-items-message" />

## Searching the options

`searchable()` adds a search box to the dropdown control, and typing in it narrows the list to the options whose labels match.
The example shows a country field whose list narrows as you type.

<Example name="forms/select/searchable" />

`searchPrompt()` replaces the "Start typing to search..." text of the search box, and `noSearchResultsMessage()` the message shown when the typed text matches no option.
`noOptionsMessage()` replaces the message shown when the list holds no option at all.
The country field's search box reads "Search countries", typing "xy" shows "No country matches your search.", and the empty assignee list shows its own message.

<Example name="forms/select/search-messages" />

`searchValues()` also matches what the user types against the option values, and `searchLabels(false)` stops matching it against the labels.
The currency field matches only the values, so typing "czk" offers Czech koruna by its value `CZK`, and typing "czech" offers nothing.

<Example name="forms/select/search-values" />

`optionsLimit()` sets how many options the dropdown control lists at once, 50 by default, and typing searches every option.
The country field lists its first five countries, and typing "slo" finds Slovakia.

<Example name="forms/select/options-limit" />

## Preloading and searching related records

`searchable()` on a `relationship()` select searches the related table in your database as the user types, and a `multiple()` select searches without the call.
A searching select lists no option until the user types, and `preload()` lists the first rows, as many as `optionsLimit()` allows, before the user types.
A single select without `searchable()` lists every row of the related table.
The example shows the post form's author and tags fields, both preloaded.
The author list opens with the four authors and the tags list with the five tags.

<Example name="forms/select/search-related" record="Post" />

The preview binds the form to a post.

`searchable()` given the properties of the related entity searches those in place of the label property.
Typing "grace@" in the author field finds Grace Hopper by email address.

<Example name="forms/select/search-properties" record="Post" />

The preview binds the form to a post.

| Method | What it does |
| --- | --- |
| `forceSearchCaseInsensitive()` | Lowercases the typed text and the column, so the search ignores case on every database; by default only PostgreSQL lowercases them |

## Changing the placeholder

`Select` shows "Select an option" while nothing is chosen: as the first, empty option of the browser's list, and on the dropdown control's button.
Choosing the empty option, or the clear button of the dropdown control, clears the field.

`placeholder()`, which [Field features](fields.md#adding-a-placeholder) explains, replaces the text.
The plan field reads "Choose a plan" until you choose an option.

<Example name="forms/select/placeholder" />

`selectablePlaceholder(false)` removes the empty option and the clear button, so the user cannot clear the field once an option is chosen.
The browser's list then shows its first option while the field holds no value, so give the field a `default()`.
The plan field starts on "Free" and offers no empty choice.

<Example name="forms/select/selectable-placeholder" />

## Grouping the options

`options()` groups options under a heading when you pass a nested array: each key of the outer array labels the group of options it holds.
The example shows a team field whose options are grouped under "Engineering" and "Operations".

<Example name="forms/select/grouped" />

## Disabling options

`disableOptionWhen()` disables each option for which its closure returns `true`.
Your server also refuses a disabled option when a request submits it.
The example shows a priority field whose "Urgent" option cannot be chosen.

<Example name="forms/select/disabled-options" />

<UtilityInjection set="field" extras="Select::disableOptionWhen" />

| Method | What it does |
| --- | --- |
| `disableOptionWhen(merge: true)` | Adds the closure beside those of earlier calls in place of replacing them |
| `disableOptionsWhenSelectedInSiblingRepeaterItems()` | Disables an option that another item of the repeater holds, as [Repeater](repeater.md#keeping-each-value-distinct-across-items) explains |
| `fixIndistinctState()` | Takes a value chosen in one item of a repeater away from the items that hold it, as [Repeater](repeater.md#keeping-each-value-distinct-across-items) explains |

## Creating options from the field

`createOptionForm()` adds a button beside the field that opens a modal holding the fields you pass, and the modal's submit button creates the option.
The field then selects the new option, and on a `multiple()` select the modal also offers "Create & create another".

With `relationship()`, the modal saves a new related entity at once, even if the user then leaves the main form unsaved.
The entity needs a constructor without required arguments, and each field of the modal needs a property of the entity to write to.
The example adds a button that creates an author with a name and an email address.
Create one, and the field selects the new author and lists it with the others.

<Example name="forms/select/create-option-form" record="Post" />

The preview binds the form to a post.

`createOptionModalHeading()` replaces the modal's heading, and `createOptionAction()` changes the action behind the button through the action's own methods, which [Action features](../actions/actions.md) explains.
The author modal reads "Add an author" and its submit button "Add author".

<Example name="forms/select/create-option-modal" record="Post" />

The preview binds the form to a post.

<UtilityInjection set="field" extras="Select::createOptionAction" />

| Method | What it does |
| --- | --- |
| `createOptionUsing()` | Saves the new option yourself, which a select without `relationship()` needs; the closure receives the modal's values as `$data` and returns the new value |

## Editing the selected option

`editOptionForm()` adds a button that edits the chosen option of a single select in a modal holding the fields you pass.
The button shows once an option is chosen.

With `relationship()`, the modal opens filled with the chosen entity's values, and saving it writes the changes to that entity.
The example adds a button that edits the chosen author.
Choose an author, use the button beside the field and save a new name, and the option shows the new name.

<Example name="forms/select/edit-option-form" record="Post" />

The preview binds the form to a post.

`manageOptionForm()` sets one form for both `createOptionForm()` and `editOptionForm()`, and `editOptionModalHeading()` replaces the heading of the edit modal.
`editOptionAction()` changes the action behind the edit button as `createOptionAction()` does for the create button, and `manageOptionActions()` changes both actions.
The author modals share one form, the edit modal reads "Edit the author", and both submit buttons read "Save author".

<Example name="forms/select/manage-option-form" record="Post" />

The preview binds the form to a post.

| Method | What it does |
| --- | --- |
| `updateOptionUsing()` | Saves the edited option yourself, which a select without `relationship()` needs; the closure receives the modal's values as `$data` |
| `fillEditOptionActionFormUsing()` | Returns the values that fill the modal, in place of the chosen entity |
| `getSelectedRecordUsing()` | Returns the object the chosen value stands for, which binds the modal's schema; `relationship()` sets it |

## Searching options on your server

`getSearchResultsUsing()` makes a `searchable()` select ask your server for the options that match what the user types.
Use it for a list too long to send to the browser.

The closure of `getSearchResultsUsing()` returns the options that match what the user types, keyed by value.
`getOptionLabelUsing()` returns the label of the stored value.
A select without `options()` accepts a submitted value only when `getOptionLabelUsing()` returns a label for it.
The example shows an author form whose editor field asks a directory service, such as the application's LDAP or HR system.
Typing "gr" offers Grace Hopper.

<Example name="forms/select/search-results" />

<UtilityInjection set="field" extras="Select::getSearchResultsUsing" />

<UtilityInjection set="field" extras="Select::getOptionLabelUsing" />

On a `multiple()` select, `getOptionLabelsUsing()` returns the labels of the stored values, keyed by value, instead of `getOptionLabelUsing()`.
The reviewers field searches the same directory, and the chips of the chosen reviewers show their names.

<Example name="forms/select/search-results-multiple" />

<UtilityInjection set="field" extras="Select::getOptionLabelsUsing" />

| Method | What it does |
| --- | --- |
| `searchingMessage()` | Replaces the message shown while your server searches |
| `searchDebounce()` | Sets the milliseconds the dropdown control waits after the last keystroke before asking your server, 1000 by default |

## Offering a boolean choice

`boolean()` sets the options to "Yes" and "No", and the field's state to `true`, `false`, or `null` while nothing is chosen.
Its `trueLabel`, `falseLabel` and `placeholder` arguments replace the three texts the user sees.
The example shows a "Featured" field with a "-" placeholder and the options "Yes" and "No".
Choose "Yes" and submit, and your code receives `true`.

<Example name="forms/select/boolean" submit />

## Allowing HTML in option labels

`allowHtml()` renders each option label as HTML in the dropdown control, the way a `Markup` renders in [Text](../support/text.md#writing-html-in-a-text).
The severity field shows the first word of each option in bold.

<Example name="forms/select/html-labels" />

> [!WARNING]
> `allowHtml()` renders every label as it is, so escape any text a user entered before it reaches a label.
> An unescaped label can run a script in your panel.

## Choosing the native or the JavaScript control

`native(false)` renders the dropdown control for any select, in place of the browser's `<select>` element.
The example shows a timezone field that opens Sylament's dropdown in place of the browser's list.

<Example name="forms/select/custom-control" />

A live select sends the chosen value to your server as soon as the user chooses it.
The dropdown control ignores the `onBlur` option of `live()`, which [Reactive fields](reactive-fields.md#sending-the-value-on-blur-or-after-a-debounce) explains.

`position()` opens the dropdown control always above the field (`'top'`) or always beneath it (`'bottom'`).
Without it, the dropdown opens beneath the field and flips when the screen has no room.
The timezone field opens its list above the field.

<Example name="forms/select/position" />

`wrapOptionLabels(false)` keeps each option label of the dropdown control on one line.
The shipping field shows each long label on one line, ending in an ellipsis where the dropdown is too narrow.

<Example name="forms/select/unwrapped-labels" />
