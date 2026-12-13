---
title: Associate action
description: Let the user point existing records at the owner of a one-to-many relationship.
---

`AssociateAction` is a prebuilt action of the actions package (`sylament/actions`) that lets the user point existing records at the owner of a one-to-many relationship.
It reads "Associate" in the gray color, with no icon.
Its modal's heading reads "Associate" and the record's label in title case, such as "Associate Post", as [Table](../tables/table.md#labeling-the-records) explains.
The modal is `lg` wide.
The modal holds a select of the records that the owner does not hold, those of other owners included.
Its buttons read "Associate", "Associate & associate another" and "Cancel".
Picking a record and clicking Associate points the record at the owner and sends an "Associated" [Notification](../notifications/notification.md).

Create one with `AssociateAction::make()`, and list it in the `headerActions()` of a table that lists a relationship's records, as [Table actions](../tables/actions.md#adding-actions-to-the-header) and [Records](../tables/records.md#listing-a-relationships-records) explain.
Name the property that holds each record's text with `recordTitleAttribute()`, as [Action features](actions.md#naming-each-record-by-its-title) explains, so the select lists and searches the records by it.
When the select orders or titles its options by the property, it must be a mapped field of the record's class.
A name it does not map, such as `author.name` or a getter, throws a `LogicException` when the select reads its options.
Without a title, every option reads the record label, such as "post", and a search matches every record.
Its name is `associate`, unless you pass another to `make()`.
The example gives an author's posts an Associate button, whose select finds the posts by their titles.
Click Associate, type "twig", pick "Twig templates in depth" and click Associate, and the post joins the table while an "Associated" notification appears.

<Example name="actions/associate-action/simple" relationship="Author.posts" />

The preview lists the posts of the first author, and an associated post stays until the page reloads.

Associating writes the owner onto the property that the association is mapped by on the picked record, which is `author` on a post.
The action then flushes the record with Doctrine, once for each picked record.
Call `databaseTransaction()` to make the picks one write, as [Action features](actions.md#running-the-action-in-a-database-transaction) explains.
A record of another owner moves to this owner, and the other owner no longer holds it.
`using()` replaces the write, as [Action features](actions.md#using-your-own-code-in-place-of-the-default) explains, and runs once for each picked record.

The action needs a table that lists a relationship's records.
Without one, it throws a `LogicException` when it reads the records the select offers or writes the picked ones.
It also throws a `LogicException` when the property the association is mapped by is part of the record's identifier.
It is the action of a one-to-many relationship, and [Attach action](attach-action.md) is the action of a many-to-many.

[Action features](actions.md) explains the names every action has, such as its label, its look and its notifications.

## Preloading the record select

`preloadRecordSelect()` makes the select list its records as the modal opens, in the order of their titles.
Without it, the select lists nothing until the user types, and it searches the records as the user types.
The preloaded list holds the first records that the select's `optionsLimit()` allows, 50 by default, as [Select](../forms/select.md#searching-the-options) explains.
The select refuses a pick past them.
The example lists the nine posts of the other authors as soon as the modal opens, starting with "Doctrine queries that stay fast".

<Example name="actions/associate-action/preload" relationship="Author.posts" />

The preview lists the posts of the first author, and an associated post stays until the page reloads.

## Associating multiple records

`multiple()` lets the user pick several records in the select.
One click on Associate points every picked record at the owner and sends one "Associated" notification.
The example lets the user type "twig", pick both Twig posts, "Twig templates in depth" and "Writing reusable Twig components", and associate them together.

<Example name="actions/associate-action/multiple" relationship="Author.posts" />

The preview lists the posts of the first author, and the associated posts stay until the page reloads.

## Modifying the options query

`recordSelectOptionsQuery()` changes the query that finds the records the select offers.
Its closure receives the query, which already leaves out the records the owner holds, under the alias `record`, and returns the query to use.
The query also finds the picked records.
The select refuses a record the query leaves out with "The value you selected is not a valid choice."
The example offers only draft posts.
Type "ing", and the select offers "Shipping a Symfony application" and "Writing reusable Twig components".
It leaves out "Mapping entities with Doctrine" and "Testing a Symfony application", which are not drafts.

<Example name="actions/associate-action/options-query" relationship="Author.posts" />

<UtilityInjection set="action" extras="AssociateAction::recordSelectOptionsQuery" />

The preview lists the posts of the first author, and an associated post stays until the page reloads.

## Searching other columns

`recordSelectSearchColumns()` names the properties of the record that the search matches, in place of the title attribute.
A record matches when the typed text is part of any of them.
A property the record does not map throws a `LogicException` when the user searches.
The example searches the title and the status.
Type "draft", and the select offers the three draft posts, "Relations between entities", "Shipping a Symfony application" and "Writing reusable Twig components".

<Example name="actions/associate-action/search-columns" relationship="Author.posts" />

The preview lists the posts of the first author, and an associated post stays until the page reloads.

| Method | What it does |
| --- | --- |
| `forceSearchCaseInsensitive()` | Lowercases the typed text and the column, so the search ignores case on every database; by default only PostgreSQL lowercases them |

## Customizing the record select

`recordSelect()` takes a closure that receives the modal's select and returns the select to show, or nothing to keep it.
The select is a `Select` field, as [Select](../forms/select.md) explains.
The action reads its value under the name `recordId`, so a select of your own must keep that name.
The example changes the select's placeholder, as [Field features](../forms/fields.md#adding-a-placeholder) explains, so the empty select reads "Choose a post".

<Example name="actions/associate-action/record-select" relationship="Author.posts" />

<UtilityInjection set="action" extras="AssociateAction::recordSelect" />

The preview lists the posts of the first author, and an associated post stays until the page reloads.

## Associating another record

`associateAnother()` shows or hides the "Associate & associate another" button of the modal.
The button associates the picked records and sends the "Associated" notification.
It keeps the modal open and empties the select, which no longer offers what the button associated, so the user can pick the next record.
`associateAnother(false)` removes it.
The example removes it, so the modal holds only Associate and Cancel.

<Example name="actions/associate-action/without-associate-another" relationship="Author.posts" />

The preview lists the posts of the first author, and an associated post stays until the page reloads.
