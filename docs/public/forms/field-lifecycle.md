---
title: Field lifecycle
description: Step in where a field's state is filled, changed, validated and handed to your code.
---

The field lifecycle, which `sylament/schemas` provides, is the path a field's state takes from the form filling it to your code receiving it.
Every form field of `sylament/forms` has the methods that step in at each stage.

A field's state is the value its input holds in the form's Live Component.
The form fills the state, the user edits it, and your server validates it.
Then `getState()` dehydrates it, which turns what the form holds into the value your code receives.
`getState()` checks the constraints before it dehydrates, so your code receives the state only when it is valid.
A Live Component of your own calls `fill()` and `getState()` as [Rendering a schema in a Live Component](../live-components/schemas.md) shows.

The example fills a title with `default()`, which [Field features](fields.md#setting-a-default-value) explains, and leaves the toggle off.
Clear the title and submit, and the form shows a violation instead of a state.
Submit with a title, and your code receives `'title' => 'Quarterly report'` and `'is_published' => false`.

<Example name="forms/field-lifecycle/stages" submit />

While the user edits a field, [Reactive fields](reactive-fields.md) explains how a field responds to each change.

## Leaving a field out of the dehydrated state

`dehydrated()` decides whether a field's state is part of the dehydrated state.
`dehydrated(false)` leaves the field out of what `getState()` returns, while the user still sees it and your server still checks its constraints.
On a layout component such as a section, it leaves out every field inside.

The example leaves the terms checkbox out of the state.
Its `accepted()` constraint, which [Validation](validation.md#requiring-acceptance) explains, still requires the user to check it.
Check the box and submit `ada@example.com`, and your code receives `'email' => 'ada@example.com'` and no `terms` key.

<Example name="forms/field-lifecycle/dehydrated" submit />

| Method | What it does |
| --- | --- |
| `saved()` | Takes `false` to leave the field out of the dehydrated state unless `dehydrated()` is called on it; `disabled()` calls it, so a disabled field is left out, as [Field features](fields.md#disabling-a-field) explains |
| `validatedWhenNotDehydrated()` | Takes `false` to skip the constraints of a field that `dehydrated(false)` or `saved(false)` leaves out, which are checked otherwise |

## Formatting the state when the form is filled

`formatStateUsing()` changes the state a field takes when the form is filled: the closure receives `$state` and returns the state the field holds instead.
It formats a `default()` too, and it runs each time the form fills and never as the user types.

The formatted value is the field's state, so your code receives it unless the user changes the field.

The example gives the name a `default()` of `'ada lovelace'` and capitalizes each word, so the field shows `Ada Lovelace`.
Submit it unchanged, and your code receives `'name' => 'Ada Lovelace'`.

<Example name="forms/field-lifecycle/format-state" submit />

<UtilityInjection set="field" />

`afterStateHydrated()` runs a closure once the form has filled.
The closure writes the state itself with `$component->state()`, which passes the value through each of the field's [state casts](#casting-the-state).
`formatStateUsing()` is the shorter form for a closure that only returns the new state.
A field holds one closure of the two, so the later call replaces the earlier one.
On a `FileUpload`, `Repeater`, `TagsInput` or `KeyValue`, the field still prepares the value your closure returns.

A form that fills from a record or an array applies no `default()`, so `afterStateHydrated()` is where a field gets a value the record lacks.
The example writes `'EUR'` when `$state` is `null`, and a field filled without a currency shows `EUR`.

<Example name="forms/field-lifecycle/after-state-hydrated" />

The preview fills the form without a record, so `$state` is `null`.

## Changing the state your code receives

`dehydrateStateUsing()` changes a field's state on its way to your code.
The closure receives the state after the field's state casts, with an empty string as `null`, and returns the value `getState()` hands your code.
The field keeps showing what the user typed.

The example upper-cases a coupon code.
Submit `spring10`, and your code receives `'coupon' => 'SPRING10'` while the field still shows `spring10`.

<Example name="forms/field-lifecycle/dehydrate-state-using" submit />

<UtilityInjection set="field" extras="Field::dehydrateStateUsing" />

| Method | What it does |
| --- | --- |
| `mutateDehydratedStateUsing()` | Changes the value your code receives once every field's casts and `dehydrateStateUsing()` have run; the closure receives `$state` |

## Keeping a hidden field's state

`dehydratedWhenHidden()` keeps the state of a field that `hidden()` hides, which `getState()` leaves out and the constraints skip otherwise.
[Field features](fields.md#hiding-a-field) explains how `hidden()` hides a field.

The example keeps the gift message of an order that is not a gift, and `default()` seeds the message.
Submit with the toggle off, and your code receives `'is_gift' => false` and `'gift_message' => 'Happy birthday!'`; without `dehydratedWhenHidden()`, the state holds `is_gift` alone.

<Example name="forms/field-lifecycle/dehydrated-when-hidden" submit />

## Casting the state

A state cast converts a field's state between the form of its input and the form your code works with.
`stateCast()` adds a cast to a field, and a cast is a class that implements `StateCast`.
Its `set()` converts a value on its way into the form, and its `get()` converts it on its way out.

`set()` runs when the form fills and when your code writes the state, and `get()` runs when `getState()` reads it.
The browser writes what the user types as it is, so `set()` does not run for it, and the constraints check that typed value.

Each `stateCast()` call adds one cast, after the casts the field has of its own, such as a toggle's boolean cast.
On the way out the casts run in the order they were added, so your cast receives what the field's own casts returned.

The example stores a price in cents and shows it in euros.
`set()` turns the `default()` `1250` into `'12.50'` for the input, and `get()` turns the typed value back.
Submit `9.90`, and your code receives `'price' => 990`.

<Example name="forms/field-lifecycle/state-cast" submit />

## Nesting the state under a key

`statePath()` on a layout component, such as a [Section](../schemas/section.md) or a [Group](../schemas/group.md), nests the state of the fields inside it under a key.
The fields keep their own names, and `getState()` returns them as an array under the key.
A form fills from an array of the same shape.

Use `relationship()` to save such a group into a related record instead of an array, as [Saving relationships](saving-relationships.md#saving-a-related-record-through-a-group) explains.

The example nests the author's name and email under `author`.
Submit with the name `Ada`, and your code receives `'author' => ['name' => 'Ada', 'email' => null]` beside `'title' => null`.

<Example name="forms/field-lifecycle/state-path" submit />

`default()` on the layout component seeds the whole array when the form fills without a record.
A field inside keeps the value the array gives its name, and a field whose name the array lacks takes its own default.
The example shows the name field filled with `Ada` from the section's default, and the email field with its own, `ada@example.com`.

<Example name="forms/field-lifecycle/state-path-default" />

## Running code before the state is dehydrated

`beforeStateDehydrated()` runs a closure for work your code would otherwise do before it saves.
`getState()` runs it after the constraints pass and before the state is dehydrated.
A field that `hidden()` hides runs none, unless `dehydratedWhenHidden()` keeps it.

The closure changes the state with `$component->state()`.
Pass `shouldUpdateValidatedStateAfter: true`, so that the state your code receives holds the change.

The example gives a blank reference an order number when the form is submitted.
Submit it blank, and your code receives a number drawn at random, such as `'reference' => 'ORD-4821'`.

<Example name="forms/field-lifecycle/before-state-dehydrated" submit />

<UtilityInjection set="field" />

## Changing the state your server validates

`mutateStateForValidationUsing()` changes the value the constraints check and leaves the state as it is.
The closure receives `$state`, the value the form holds before its state casts, and returns the value to check.
The input and your code keep the original value.
The constraints that [Validation](validation.md) lists check the returned value.

The example checks an IBAN without its spaces, so `regex()`, which [Validation](validation.md#matching-a-regex) explains, matches the 24 characters the closure returns.
Submit `SK31 1200 0000 1987 4263 7541`, and your code receives it with its spaces.

<Example name="forms/field-lifecycle/mutate-state-for-validation" submit />

<UtilityInjection set="field" extras="Field::mutateStateForValidationUsing" />
