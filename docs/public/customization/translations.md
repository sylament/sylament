---
title: Translations
description: "Change a text Sylament shows, translate Sylament into another locale, or reword a validation message, through your application's own catalogues."
---

Each text Sylament ships, such as a button label, is a message in a translation catalogue.
A message has a key in one of Sylament's domains.
A catalogue file in your application's `translations/` folder replaces a message by its key, through Symfony's [Translations](https://symfony.com/doc/current/translation.html) component.
The example changes the Save button of the [Edit record](../panels/edit-record.md) page, which `sylament/panels` provides, to "Save changes".

```yaml
# translations/sylament-panels+intl-icu.en.yaml
resources.pages.edit_record.form.actions.save.label: 'Save changes'
```

## Changing a text

A file named `translations/<domain>+intl-icu.<locale>.yaml` changes the texts of one domain in one locale.
The domain is the one whose catalogue holds the text, which can be a lower package's, as [Domains of Sylament's texts](#domains-of-sylaments-texts) lists.
The locale is the one the file changes, so a file for `en` changes the English text.

Symfony reads the folder `framework.translator.default_path` names, `translations/` in the project directory by default, after the translations of every bundle.
Your file wins key by key, and a key it leaves out keeps the shipped text.
A key can be a nested map, as the shipped files nest it, or one dotted key.
Quote a key YAML reads as another type, such as `'true'`, because an unquoted one fails the whole file.

A setter on the component that shows a text, such as `label()`, changes the text of that component alone, while the catalogue changes it everywhere.
A reference row names the setter that changes its text for one component, where one exists.

The `+intl-icu` suffix makes the translator format the file's messages as ICU MessageFormat, which the shipped messages are.
A message keeps the arguments of the shipped one under their names, such as `{label}`.
Write its value in single quotes, because ICU text that starts with `{` is read as a YAML map.
Copy a key and its arguments from the shipped file, `vendor/sylament/<package>/translations/<domain>+intl-icu.en.yaml`.

> [!WARNING]
> A file without the suffix does not fail, and its messages are not formatted as ICU.
> The translator prints each argument as its value inside braces, so `Create {label}` reads `Create {Post}`, and a plural as written.
> `sylament:check` reports such a file, as [Installation](../getting-started/installation.md#checking-the-setup) explains.

The example turns the label of a create action, "New post", into "Add post", and keeps `{label}`.

```yaml
# translations/sylament-actions+intl-icu.en.yaml
create:
    single:
        label: 'Add {label}'
```

## Finding a key

Symfony's `debug:translation` command lists every key of a domain with its text.
The example lists the keys of the panels domain.

```console
php bin/console debug:translation en --domain=sylament-panels
```

Run it for `en`, because for another locale it lists only the keys that locale's files define.
It cuts a text at about 40 characters, so open the shipped file for a long one.
A key can show as unused, because the command looks for its use in your own `src/` and `templates/`.

## Translating Sylament into another locale

Sylament ships English only, so a translation into another locale is a file `translations/<domain>+intl-icu.<locale>.yaml` for each domain, which holds the keys you translate.
A key the file leaves out falls back, key by key, to the English text, as long as `en` is among the translator's `fallbacks`.

> [!WARNING]
> When `fallbacks` is empty, Symfony falls back only to the default locale, and Sylament ships English only.
> An application whose default locale is not `en` then shows the raw key, such as `resources.pages.edit_record.title`, for every text you have not translated.

The example makes Slovak the default locale and falls back to English.

```yaml
# config/packages/translation.yaml
framework:
    default_locale: 'sk'
    translator:
        fallbacks: ['en']
```

A plural message selects its arm by the plural categories of the file's locale, such as Slovak's `few` for two to four.
It keeps an `other` arm.
The message formatter refuses an argument that selects a plural and that an arm prints untyped, so a translation prints it as `{total, number}`.
The example translates the count line of a pagination bar, which reads "Showing 1 result" or a range of the total.

```yaml
# translations/sylament+intl-icu.sk.yaml
components:
    pagination:
        overview: '{total, plural, one {Zobrazuje sa 1 výsledok} other {Zobrazuje sa {first, number} až {last, number} z {total, number} výsledkov}}'
```

The panel sets the `lang` and `dir` attributes of its document from the locale of the request, so no key sets the text direction.

[Live Components](https://symfony.com/bundles/ux-live-component/current/index.html) keep the locale of a live request only when the route carries `{_locale}`.
A live request, such as an action's call or a re-render, otherwise runs in the default locale unless your own code sets one.

A panel that sets its locale in `bootUsing()` already covers the live requests of its pages and relation managers, as [Panel](../panels/panel.md#running-code-when-the-panel-boots) shows.

An application that reads the locale from the URL adds it to the route prefix.
The example keeps the locale on every live request of an application with the locale in its URL.

```yaml
# config/routes/ux_live_component.yaml
live_component:
    resource: '@LiveComponentBundle/config/routes.php'
    prefix: /{_locale}/_components
```

## Overriding a validation message

Sylament's validation messages are Symfony validator messages, which Symfony translates in the `validators` domain, with the English text of the message as its id.
Sylament ships 29 ids in English only, and none of them is a message Symfony's own catalogue translates.
A locale other than English shows them in English until you map them.
A message Symfony's validator already translates, such as "This value should not be blank.", needs no entry.

[Validation](../forms/validation.md#changing-the-messages) explains `validationMessages()`, which changes the message of one field.

A flat file `translations/validators.<locale>.yaml` changes one: its key is the id, written exactly, and its value is the new text.
The file takes no `+intl-icu` suffix, because `{{ param }}` is a validator placeholder and not an ICU argument.
A text keeps the placeholders of its id.
The example rewords the message `same()` and `confirmed()` show, and `{{ other }}` still holds the label of the other field.

```yaml
# translations/validators.en.yaml
'This value must match {{ other }}.': 'Type the same as {{ other }}.'
```

| Message id | What shows it |
| --- | --- |
| `At least one item must be selected.` | [`distinct()`](../forms/repeater.md#keeping-each-value-distinct-across-items) on a required `Checkbox` or `Toggle` of a repeater, when no item is ticked. |
| `One or more of the given values is not allowed.` | [`notIn()`](../forms/validation.md#restricting-the-allowed-values) on a field with several values, when one of them is in the list. |
| `Only one item may be selected.` | `distinct()` on a `Checkbox` or `Toggle` of a repeater, when another item is ticked. |
| `The file is too small ({{ size }} {{ suffix }}). Minimum size is {{ limit }} {{ suffix }}.` | [`minSize()`](../forms/file-upload.md#limiting-the-file-size) on a `FileUpload`, when a file is smaller. `{{ suffix }}` holds `KiB`. |
| `The selected value does not exist.` | [`exists()`](../forms/validation.md#checking-the-database), when no record holds the value. |
| `The submitted file path is not authorized.` | [`preventFilePathTampering()`](../forms/file-upload.md#preventing-file-path-tampering), when a submitted path is not one the record holds. Only the catalogue changes it. |
| `This value cannot be combined with {{ others }}.` | [`prohibits()`](../forms/validation.md#prohibiting-a-value), when the field and a field it prohibits are filled. `{{ others }}` holds the labels of the filled fields. |
| `This value has a format that is not allowed.` | [`notRegex()`](../forms/validation.md#matching-a-regex), when the value matches the pattern. |
| `This value is already taken.` | `unique()`, when another record holds the value. |
| `This value is already used by another item.` | `distinct()` on a field of a repeater, when another item holds the value. |
| `This value is not allowed.` | `notIn()`, when the value is in the list. |
| `This value is not an active URL.` | [`activeUrl()`](../forms/validation.md#validating-the-format), when the host has no DNS record. |
| `This value is prohibited.` | `prohibited()`, `prohibitedIf()` and `prohibitedUnless()`, when the field is filled while it is prohibited. |
| `This value may only contain ASCII characters.` | `ascii()`, when the value holds another character. |
| `This value may only contain letters and numbers.` | `alphaNum()`, when the value holds another character. |
| `This value may only contain letters, numbers, dashes and underscores.` | `alphaDash()`, when the value holds another character. |
| `This value may only contain letters.` | `alpha()`, when the value holds another character. |
| `This value must be after {{ boundary }}.` | [`after()`](../forms/validation.md#validating-dates), when the date is not later than `{{ boundary }}`. |
| `This value must be before {{ boundary }}.` | `before()`, when the date is not earlier than `{{ boundary }}`. |
| `This value must be on or after {{ boundary }}.` | `afterOrEqual()`, when the date is earlier than `{{ boundary }}`. |
| `This value must be on or before {{ boundary }}.` | `beforeOrEqual()`, when the date is later than `{{ boundary }}`. |
| `This value must differ from {{ other }}.` | `different()`, when the value equals that of the other field, whose label `{{ other }}` holds. |
| `This value must end with one of: {{ values }}.` | `endsWith()`, when the value ends with none of the texts, which `{{ values }}` lists. |
| `This value must match {{ other }}.` | [`same()` and `confirmed()`](../forms/validation.md#comparing-with-another-field), when the value differs from that of the other field. |
| `This value must not end with any of: {{ values }}.` | `doesntEndWith()`, when the value ends with one of the texts, which `{{ values }}` lists. |
| `This value must not start with any of: {{ values }}.` | `doesntStartWith()`, when the value starts with one of the texts. |
| `This value must start with one of: {{ values }}.` | `startsWith()`, when the value starts with none of the texts. |
| `This value cannot be changed.` | The record check of a bound schema, when a value would change the record's identifier. Only the catalogue changes it. |
| `The value is invalid.` | An editable table cell whose write fails with no message of its own. Only the catalogue changes it. |

## Domains of Sylament's texts

A message domain is the name by which Symfony's translator groups catalogues, and each Sylament package that draws a text owns one.
The domain names the file you write, `translations/<domain>+intl-icu.<locale>.yaml`.

The `validators` domain holds the validation messages that [Overriding a validation message](#overriding-a-validation-message) lists.
The `messages` domain is your application's own, and a field's `translateLabel()` reads a string label from it, as [Field features](../forms/fields.md#labeling-a-field) shows.
A package can read the domain of a package it builds on.
The `sylament/tables` package reads the copy feedback of its columns from `sylament`, and its ternary filter reads the texts of `sylament-forms`.

| Domain | What it holds |
| --- | --- |
| `sylament` | `sylament/support`: the texts of its tags, such as the pagination, the tabs, the sections, the breadcrumbs and the theme switcher, and the copy feedback. |
| `sylament-schemas` | `sylament/schemas`: the buttons and the step statuses of a wizard, and the menu of the tabs that do not fit. |
| `sylament-actions` | `sylament/actions`: the texts of its actions, such as the labels, modal headings, buttons and notification titles of the prebuilt actions, and the bulk actions button. |
| `sylament-forms` | `sylament/forms`: the texts of its fields, such as the select, the file upload, the repeater, the key-value, the tags input and the toggle buttons. |
| `sylament-tables` | `sylament/tables`: the texts of a table, such as its empty state, search, filters, selection, grouping, summaries and column manager. |
| `sylament-infolists` | `sylament/infolists`: the texts of an infolist's entries. |
| `sylament-notifications` | `sylament/notifications`: the accessible name of a notification's close button. |
| `sylament-panels` | `sylament/panels`: the texts of a panel, such as global search, the sidebar and the topbar, the unsaved-changes alert, the dashboard's title, and the resource pages' buttons, titles and notifications. |

## Texts of the support package

The `sylament` domain holds the texts of `sylament/support`'s tags, in `translations/sylament+intl-icu.en.yaml` of that package.
Its keys group by what draws them: `components.<tag>.<part>` for a tag, `components.copyable` for the copy feedback and `layout.actions.theme_switcher` for the theme switcher.
`php bin/console debug:translation en --domain=sylament` lists every key with its text.

| Key | Where it shows |
| --- | --- |
| `components.pagination.overview` | The count line of a pagination bar that knows its total, in a plural of one result and a range of the total. |

## Texts of the forms package

The `sylament-forms` domain holds the texts of `sylament/forms`' fields, in `translations/sylament-forms+intl-icu.en.yaml` of that package.
Its keys group by field, as `components.<field>.<part>`, and a field that shares another's texts reads that field's keys, as `CheckboxList` reads `components.select`.
`php bin/console debug:translation en --domain=sylament-forms` lists every key with its text.

| Key | Where it shows |
| --- | --- |
| `components.select.no_search_results_message` | The message of a searchable `Select` or `CheckboxList` when a search matches no option, "No options match your search."; [`noSearchResultsMessage()`](../forms/select.md#searching-the-options) sets another. |
| `components.select.placeholder` | The empty option of a `Select`, "Select an option"; [`placeholder()`](../forms/select.md#changing-the-placeholder) sets another. |
| `components.select.search_prompt` | The prompt of a searchable `Select` or `CheckboxList` before the user types, "Start typing to search..."; `searchPrompt()` sets another. |

## Texts of the schemas package

The `sylament-schemas` domain holds the texts of `sylament/schemas`, in `translations/sylament-schemas+intl-icu.en.yaml` of that package.
Its keys group by the component that draws them, as `components.<component>.<part>`, such as the [Wizard](../schemas/wizard.md).
`php bin/console debug:translation en --domain=sylament-schemas` lists every key with its text.

| Key | Where it shows |
| --- | --- |
| `components.wizard.actions.next_step.label` | The Next button of a wizard, "Next"; [`nextAction()`](../schemas/wizard.md#changing-the-next-and-previous-actions) changes the button. |
| `components.wizard.actions.previous_step.label` | The Back button of a wizard, "Back"; `previousAction()` changes the button. |

## Texts of the actions package

The `sylament-actions` domain holds the texts of `sylament/actions`, in `translations/sylament-actions+intl-icu.en.yaml` of that package.
They belong to its prebuilt actions, every action's modal, an action group's trigger and a table's bulk actions button.
A prebuilt action's keys group under its name and `single` for one record or `multiple` for a bulk action, as `create.single.…`.
The parts differ per action, so copy a key from `php bin/console debug:translation en --domain=sylament-actions` instead of building it.

| Key | Where it shows |
| --- | --- |
| `create.single.label` | The trigger of `CreateAction`, "New {label}", with `{label}` the record label; [`label()`](../actions/actions.md#labeling-an-action) sets another for one action. |
| `delete.single.label` | The trigger of `DeleteAction`, "Delete"; `label()` sets another. |
| `edit.single.label` | The trigger of `EditAction`, "Edit"; `label()` sets another. |
| `modal.actions.cancel.label` | The cancel button of every action modal, "Cancel"; [`modalCancelActionLabel()`](../actions/modals.md#changing-the-submit-and-cancel-buttons) sets another. |
| `modal.actions.confirm.label` | The submit button of a modal that asks for confirmation, "Confirm", while `modalSubmitActionLabel()` sets none. |
| `modal.actions.submit.label` | The submit button of any other modal, "Submit", while `modalSubmitActionLabel()` sets none. |

## Texts of the tables package

The `sylament-tables` domain holds the texts of `sylament/tables`, in `translations/sylament-tables+intl-icu.en.yaml` of that package.
Its keys start with `table.` and the area that draws them, such as `table.filters` and `table.summary`.
`php bin/console debug:translation en --domain=sylament-tables` lists every key with its text.

| Key | Where it shows |
| --- | --- |
| `table.empty.heading` | The heading of an empty table, "No {model}", with `{model}` the plural record label; [`emptyStateHeading()`](../tables/table.md#describing-an-empty-table) sets another. |
| `table.fields.search.placeholder` | The placeholder of the search box, "Search"; [`searchPlaceholder()`](../tables/records.md#setting-the-search-placeholder) sets another. |
| `table.filters.heading` | The heading of the filters panel and of the filters modal, "Filters". Only the catalogue changes it. |

## Texts of the notifications package

The `sylament-notifications` domain holds the one text of `sylament/notifications`, in `translations/sylament-notifications+intl-icu.en.yaml` of that package.

| Key | Where it shows |
| --- | --- |
| `notification.actions.close.label` | The accessible name of a toast's close button, "Close notification", translated in the request that displays the toast. |

## Texts of the panels package

The `sylament-panels` domain holds the texts of `sylament/panels`, in `translations/sylament-panels+intl-icu.en.yaml` of that package.
Its keys start with the area that draws them, such as `auth` for the login and account pages, `layout`, `global_search`, `pages` and `resources.pages.<page>`.
`php bin/console debug:translation en --domain=sylament-panels` lists every key with its text.
[Create record](../panels/create-record.md) and Edit record explain how a page changes its own buttons, notification and title.

| Key | Where it shows |
| --- | --- |
| `pages.dashboard.title` | The title of the dashboard, "Dashboard", and its sidebar label unless `$navigationLabel` or `$title` sets one; [`$title`](../panels/pages.md#changing-the-dashboard) sets the title. |
| `resources.pages.create_record.breadcrumb` | The crumb of the create page, "Create"; [`$breadcrumb`](../panels/resources.md#labeling-the-breadcrumbs) sets another. |
| `resources.pages.create_record.form.actions.cancel.label` | The Cancel button of the create form, "Cancel", which opens the list; [`getCancelFormAction()`](../panels/create-record.md#changing-the-forms-buttons) changes it. |
| `resources.pages.create_record.form.actions.create.label` | The submit button of the create form, "Create"; `getCreateFormAction()` changes it. |
| `resources.pages.create_record.notifications.created.title` | The title of the notification after a create, "Created"; [`getCreatedNotificationTitle()`](../panels/create-record.md#changing-the-notification) returns it. |
| `resources.pages.create_record.title` | The title of the create page, "Create {label}", with `{label}` the record label in title case; [`$title`](../panels/create-record.md#titling-the-page) sets another. |
| `resources.pages.edit_record.breadcrumb` | The crumb of the edit page, "Edit"; `$breadcrumb` sets another. |
| `resources.pages.edit_record.form.actions.save.label` | The submit button of the edit form, "Save"; [`getSaveFormAction()`](../panels/edit-record.md#changing-the-forms-buttons) changes it. |
| `resources.pages.edit_record.notifications.saved.title` | The title of the notification after a save, "Saved"; [`getSavedNotificationTitle()`](../panels/edit-record.md#changing-the-notification) returns it. |
| `resources.pages.edit_record.title` | The title of the edit page, "Edit {label}", with `{label}` the record's title, or the record label when the resource sets no `$recordTitleAttribute`; [`$title`](../panels/edit-record.md#titling-the-page) sets another. |
| `resources.pages.list_records.breadcrumb` | The crumb of the list page, "List"; `$breadcrumb` sets another. |

## Texts of the infolists package

The `sylament-infolists` domain holds the texts of `sylament/infolists`, in `translations/sylament-infolists+intl-icu.en.yaml` of that package.
Its keys group by entry, as `components.entries.<entry>.<part>`.
`php bin/console debug:translation en --domain=sylament-infolists` lists every key with its text.

| Key | Where it shows |
| --- | --- |
| `components.entries.icon.true` | The screen-reader text of a boolean icon entry's check, "Yes". |
| `components.entries.icon.false` | The screen-reader text of a boolean icon entry's cross, "No". |
