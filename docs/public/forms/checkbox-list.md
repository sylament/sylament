---
title: Checkbox list
description: A field for choosing several options from a list of checkboxes.
component: Sylament\Forms\Components\CheckboxList
---

`CheckboxList` is a form field for choosing several options from a list of checkboxes, and the forms package (`sylament/forms`) provides it.

Create one with `CheckboxList::make()` and the name of its state, the list of option values the user checked.
`options()` takes an array of option values and their labels, as [Select](select.md) explains.
Your server accepts only those values when it validates the form.
With nothing checked, your code receives an empty list.
The example shows a channels field with the options "Email", "SMS" and "Push notification".
Check "Email" and "Push notification" and submit, and your code receives `'channels' => ['email', 'push']`.

<Example name="forms/checkbox-list/simple" submit />

`options()` also takes the class name of a backed enum, and your code then receives a list of cases, as [Select](select.md#taking-the-options-from-an-enum) explains.
`disableOptionWhen()` disables options, as [Select](select.md#disabling-options) explains.
`relationship()` takes the options from a to-many association, and `getOptionLabelFromRecordUsing()` builds their labels, as [Select](select.md#taking-the-options-from-a-relationship) explains.
The options come in the order the database returns them, so set an order in the `modifyQueryUsing:` closure.
`allowHtml()` renders the option labels as HTML, as [Select](select.md#allowing-html-in-option-labels) explains.

`descriptions()` shows a line under the label of each option, as [Radio](radio.md#describing-the-options) explains.
`columns()` and `gridDirection()` lay the options out in a grid, as [Radio](radio.md#placing-the-options-inline-or-in-columns) explains.

## Searching the options

`searchable()` adds a search box above the options.
Typing in it hides the options whose label or description does not contain the text, ignoring case.
The example shows a topics field with six options.
Type "sec", and only "Security" remains.

<Example name="forms/checkbox-list/searchable" />

The filter runs in the browser over the options the page already holds, so typing sends no request to your server.
An option the search hides stays checked.

`searchPrompt()` replaces the "Start typing to search..." text of the search box, and `noSearchResultsMessage()` the message shown when the typed text matches no option.
The search box of the topics field reads "Search topics", and typing "xyz" shows "No topic matches your search."

<Example name="forms/checkbox-list/search-messages" />

| Method | What it does |
| --- | --- |
| `searchDebounce()` | Waits this many milliseconds after the last keystroke before filtering; the default is 0 |
| `disableOptionsWhenSelectedInSiblingRepeaterItems()` | Disables an option that another item of the repeater holds, as [Repeater](repeater.md#keeping-each-value-distinct-across-items) explains |
| `fixIndistinctState()` | Takes a value checked in one item of a repeater away from the items that hold it, as [Repeater](repeater.md#keeping-each-value-distinct-across-items) explains |

## Toggling all options in bulk

`bulkToggleable()` adds a link above the options that checks every option.
Once every option is checked, the link reads "Deselect all" and unchecks them.
The example shows the topics field with the link.
Click "Select all" and submit, and your code receives `['php', 'symfony', 'twig', 'doctrine', 'testing', 'security']`.

<Example name="forms/checkbox-list/bulk-toggle" submit />

An option disabled with `disableOptionWhen()` keeps its state, and counts as checked when the link decides its label.
While a search hides options, the link acts on the options it shows.

`selectAllAction()` and `deselectAllAction()` change the two links through the action's own methods, which [Action features](../actions/actions.md) explains.
The example shows the topics field with a link that reads "Select all topics", and "Clear all topics" once every topic is checked.

<Example name="forms/checkbox-list/bulk-actions" />

<UtilityInjection set="field" extras="CheckboxList::selectAllAction" />

<UtilityInjection set="field" extras="CheckboxList::deselectAllAction" />

## Describing the options from their records

`getOptionDescriptionFromRecordUsing()` builds the description of each option from the related entity of a `relationship()` field.
A closure that returns `null` leaves its option without a description.
The example shows a tags field with a description under each tag's name.
The option "php" reads "The language, its releases and its features." beneath its name.

<Example name="forms/checkbox-list/option-description-from-record" record="Post" />

The preview binds the form to a post.

<UtilityInjection set="field" extras="CheckboxList::getOptionDescriptionFromRecordUsing" />
