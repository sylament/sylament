---
title: Saving relationships
description: Save a form's fields into the records related to the one it edits.
---

Saving a relationship writes a form's fields into a record related to the one the form edits, and the schemas package (`sylament/schemas`) provides it.
A related record is one that an association of your entity holds, such as the SEO record of a post.
It belongs to that entity alone, so a record other entities share is not one.

A schema bound to a record with `record()` fills its fields from it when you pass the record to `fill()`.
`getData()` checks the constraints, writes the validated state onto the record and returns it, and your code flushes it.
[Rendering a schema in a Live Component](../live-components/schemas.md#binding-the-schema-to-a-record) shows `record()`, `fill()` and `getData()` in a Live Component of your own.

A field whose name holds a dot, such as `seo.title`, keeps its state under `seo`.
It reads and writes the `title` of the object that the record holds in `seo`.
The example reads and writes the title and the description of the SEO record of a post.

<Example name="forms/saving-relationships/dotted-path" no-preview />

When the record holds no object in `seo`, `getData()` constructs one from the declared type of the `seo` property and assigns it.
It refuses a class whose constructor requires arguments.
Doctrine stores the new object when the association cascades `persist`, and your code persists it otherwise.

To choose a related record in a field, use the `relationship()` of [Select](select.md#taking-the-options-from-a-relationship).
To save a list of related records, use the one of [Repeater](repeater.md#saving-the-items-to-a-relationship).

## Saving a related record through a group

`relationship()` on a layout component saves the fields inside it into the related record of a to-one association.
[Group](../schemas/group.md), [Section](../schemas/section.md), [Fieldset](../schemas/fieldset.md), [Grid](../schemas/grid.md) and [Flex](../schemas/flex.md) take it.
The association's name becomes the group's state path, so the fields nest under it.

The group fills its fields from the related record, and leaves them empty while the record holds none.
`getData()` writes the fields onto the related record that is there, and constructs one when there is none, as the dotted names do.
The example groups the title and the description of a post's SEO record, and your code receives the post with that record changed.

<Example name="forms/saving-relationships/relationship" no-preview />

A closure on a field inside the group receives the related record as `$record`, which is `null` while the record holds none.

Filling from a record and `getData()` throw an exception that names the group's class.
They throw it when the name maps no association or the schema names no record class.
They throw the same way for an association that holds a collection, which a `Repeater` saves.

The `condition:` argument turns the relationship off while the fields stay on screen, and `getData()` then removes the related record that is there.

> [!WARNING]
> A false `condition:` removes the related record when your code flushes, and the data it held is lost.

## Saving no related record when its fields are blank

`nullWhenBlank()` makes `getData()` write `null` to the group's property, instead of constructing a related record out of blank fields.
The group names the property with [`statePath()`](field-lifecycle.md#nesting-the-state-under-a-key), and the property must accept `null`, or `getData()` throws.
`getData()` throws too when the group also has `relationship()` or a save hook, since those decide what a blank group means themselves.

A group is blank when every field inside it is blank, and a `Checkbox` or a `Toggle` that is off counts as blank.
One filled field keeps the group, and `getData()` writes its fields as usual.
A field that requires a value only because its property rejects `null`, as [Validation](validation.md#requiring-a-value) explains, stops requiring one while the whole group is blank.
A field you mark `required()` still fails.

Writing `null` unlinks the related record, and its row stays unless the association removes orphans.
The example leaves the SEO group of a post blank, and your code receives the post with `null` in `seo`.

<Example name="forms/saving-relationships/null-when-blank" no-preview />

`nullWhenBlank()` also takes a closure that decides whether the group is blank: it returns `true` to write `null`.
The form asks the closure during validation, with the state as the browser sent it, and again in `getData()`, with the dehydrated state.
Test the value against `null` and against an empty string, since the browser sends an empty string for an empty field.
Keep fields that are hidden or left out of the dehydrated state outside the group.
The example writes `null` whenever the title is blank, whatever the description holds.

<Example name="forms/saving-relationships/null-when-blank-closure" no-preview />

<UtilityInjection set="layout" extras="Group::nullWhenBlank" />

## Saving a relationship yourself

`loadStateFromRelationshipsUsing()` and `saveRelationshipsUsing()` let a field read and write a state that no property of the record holds as it is.
`fill()` leaves a field empty when its property holds an entity or a collection, because the form's state holds only scalars and arrays.

`loadStateFromRelationshipsUsing()` supplies the state itself: the closure receives the record the form fills from as `$record` and returns the field's state.
`saveRelationshipsUsing()` replaces the write of `getData()`, which calls the closure with the `$record` and the field's validated `$state` instead of writing the property.
It runs only when the validated state holds the field.
A hook on a component that has no path in the record, such as one with no state path, makes `fill()` or `getData()` throw.
The exception names the component.
The post has no `seo_title` property, so the example fills the field from the title of its SEO record, and `getData()` writes it back there.

<Example name="forms/saving-relationships/hooks" no-preview />

<UtilityInjection set="field" extras="Field::loadStateFromRelationshipsUsing" />

<UtilityInjection set="field" extras="Field::saveRelationshipsUsing" />

## Loading the relationships again after you flush

`loadStateFromRelationships()` on a schema reads the state of every relationship-backed component from the bound record again.
It rereads each group with `relationship()`, each field with `loadStateFromRelationshipsUsing()` and the items of a `Repeater` with `relationship()`.
Every other field keeps its state.
State that exists only in the form, such as a field marked [`dehydrated(false)`](field-lifecycle.md#leaving-a-field-out-of-the-dehydrated-state) inside a group with `relationship()`, becomes what the record holds.
A schema bound to no record reads nothing.

Call it after your flush.
Without it, a `Repeater` keeps the temporary keys of the items the user added.
The next save then builds those items again instead of updating them.
A group with `relationship()` needs it only when its fields hold state the record does not.
The edit page of a resource calls it after its own save.
[Rendering a schema in a Live Component](../live-components/schemas.md) explains how to build a Live Component that holds a schema.
The example is one that flushes itself.
`getData()` maps the form onto the post, `flush()` stores it, and `loadStateFromRelationships()` reads the form back from the post.

<Example name="forms/saving-relationships/reload" no-preview />
