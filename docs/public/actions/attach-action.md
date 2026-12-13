---
title: Attach action
description: Let the user add existing records to a many-to-many relationship from a modal that holds a record select.
---

`AttachAction` is a prebuilt action of the actions package (`sylament/actions`) that lets the user add existing records to a many-to-many relationship.
It reads "Attach" in a gray button with no icon.
Its modal's heading reads "Attach" and the record's label in title case, such as "Attach Tag", as [Table](../tables/table.md#labeling-the-records) explains.
The modal, `lg` wide, holds a select of the records the owner does not have yet, which the user finds by typing.
The modal's footer holds the buttons "Attach", "Attach & attach another" and "Cancel".
Attaching adds the picked records to the relationship and sends an "Attached" [Notification](../notifications/notification.md).

Create one with `AttachAction::make()`, and list it in a table's `headerActions()`, as [Table actions](../tables/actions.md#adding-actions-to-the-header) explains.
The table must list a relationship, as [Records](../tables/records.md#listing-a-relationships-records) explains, and the owner of that relationship is the record the picked records join.
`recordTitleAttribute()` names the property that titles each record in the select, as [Action features](actions.md#naming-each-record-by-its-title) explains.
When the select orders or titles its options by the property, it must be a mapped field of the record's class.
A name it does not map, such as `tags.name` or a getter, throws a `LogicException` when the select reads its options.
Its name is `attach`, unless you pass another to `make()`.
The example gives a table of tags an Attach button, and the select titles each tag by its `name`.
Click Attach, type "doc" in the select, pick doctrine and click Attach, and the table lists doctrine while an "Attached" notification appears.

<Example name="actions/attach-action/simple" relationship="Post.tags" />

The preview lists the tags of the first post, and an attached tag stays until the page reloads.

Without `recordTitleAttribute()`, a search matches every record, and every option reads the record label, such as "tag", unless a `recordTitle()` titles it.

Attaching adds each picked record to the association on the side Doctrine persists.
The write goes through that class's adder, such as `addTag()` on a post, and flushes once.
That class needs the adder and its remover, because the association is written through them.
When the owner holds the inverse side, it is the picked record's class.
The options are looked up again when the user submits.
A record the owner has already, or one the options leave out, is then refused as an invalid choice.
`using()` replaces the write, as [Action features](actions.md#using-your-own-code-in-place-of-the-default) explains.

On a table that lists no relationship, the action throws a `LogicException`.

[Action features](actions.md) explains the names every action has, such as its label, its look and its notifications.

## Preloading the record select

`preloadRecordSelect()` lists the select's options as the modal opens, in the order of the records' titles, in place of waiting for the user to type.
The select's `optionsLimit()`, which you set through `recordSelect()`, caps the list at 50 records by default, as [Select](../forms/select.md#searching-the-options) explains.
A preloaded select accepts only the options it lists, so a record past the limit is refused.
The example lists doctrine, testing and twig, the tags the first post does not have, as the modal opens.

<Example name="actions/attach-action/preload" relationship="Post.tags" />

The preview lists the tags of the first post.

## Attaching multiple records

`multiple()` lets the user pick several records in the select, and attaching adds them all in one write.
The user sees one "Attached" notification for the whole pick.
The example lets the user search for doctrine and testing, pick both and click Attach, and the table lists both tags.

<Example name="actions/attach-action/multiple" relationship="Post.tags" />

The preview lists the tags of the first post, and the attached tags stay until the page reloads.

## Modifying the options query

`recordSelectOptionsQuery()` narrows the query that finds the records the select offers.
The query lists the records the owner does not have yet, under the alias `record`.
The same query looks the picked records up again when the user submits, so the select refuses a record it leaves out.
The example leaves twig out of the options.
Type "t" in the select, and it offers doctrine and testing but not twig.

<Example name="actions/attach-action/options-query" relationship="Post.tags" />

<UtilityInjection set="action" extras="AttachAction::recordSelectOptionsQuery" />

The preview lists the tags of the first post.

## Searching other columns

`recordSelectSearchColumns()` names the properties of the records that the search matches, and a record matches when any of them contains the typed text.
Without it, the search matches the title only.
Each name must be a mapped property of the record's class, and a name it does not map throws a `LogicException` when the user searches.
The example searches the name and the description of each tag.
Type "templates" in the select, and it offers twig, whose description reads "Templates, filters and components."

<Example name="actions/attach-action/search-columns" relationship="Post.tags" />

The preview lists the tags of the first post.

| Method | What it does |
| --- | --- |
| `forceSearchCaseInsensitive()` | Lowercases the typed text and the column, so the search ignores case on every database; by default only PostgreSQL lowercases them |

## Customizing the record select

`recordSelect()` changes the select of the modal, a [Select](../forms/select.md) named `recordId`.
Its closure returns the select, a select of your own that is also named `recordId`, or nothing to keep the one it changed.
The example sets the select's placeholder, so it reads "Choose a tag" in place of "Select an option" until the user picks a tag.

<Example name="actions/attach-action/record-select" relationship="Post.tags" />

<UtilityInjection set="action" extras="AttachAction::recordSelect" />

The preview lists the tags of the first post.

## Attaching another record

`attachAnother()` shows or hides the "Attach & attach another" button of the modal.
The button attaches the picked records and sends the "Attached" notification.
It keeps the modal open and empties the select, so the user can pick the next record.
The example removes it, so the modal holds only Attach and Cancel.

<Example name="actions/attach-action/attach-another" relationship="Post.tags" />

The preview lists the tags of the first post.
