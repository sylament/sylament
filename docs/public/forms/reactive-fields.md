---
title: Reactive fields
description: Update a form as the user changes a field, so that other fields and your code respond.
---

A reactive field is a form field of `sylament/forms` that sends its value to your server as the user changes it.
`live()` makes a field reactive, and the schemas package (`sylament/schemas`) gives it to every form field of `sylament/forms`.

A field that is not live sends nothing when it changes: its value travels with the next request the form makes, such as a submit.
A live field sends it as the user changes it, and the form renders again with the new state.
A closure that reads the field through `$get` then sees the new value, as [Utility injection](../support/utility-injection.md#getting-another-fields-state) explains.
Only the field you read needs `live()`, because the form renders as a whole.

The example makes the country live and gives the city select the options of the chosen country.
Choosing Slovakia offers Bratislava and Košice, and choosing Czechia offers Prague and Brno.

<Example name="forms/reactive-fields/live" />

## Running code when a field changes

`afterStateUpdated()` registers a closure that runs on your server after the field's state changed.
Each call adds a closure, and the closures run in the order they were added.

A live field runs them on the request its change makes.
A field that is not live runs them on the next request that carries its new value.

The closure takes the names of a form field's closures and two of its own, which hold the field's state before the change.
`$old` is that state after the field's state casts, `null` when it was blank, and `$oldRaw` is the state as the form held it.

<UtilityInjection set="field" extras="Field::afterStateUpdated" />

The example empties the city select each time the country changes, with `$set`, which [Utility injection](../support/utility-injection.md#setting-another-fields-state) explains.
Choose a country and a city, then choose the other country, and the city select empties.
Submit, and your code receives `'city' => null` beside the new country.

<Example name="forms/reactive-fields/after-state-updated" submit />

The `$old` name gives the state before the change.
The example sends the title when the user leaves the field, with `live(onBlur: true)`, and fills a read-only field with the previous title.
Change the title and leave the field, then do it again, and the read-only field shows the first title.

<Example name="forms/reactive-fields/old" />

| Method | What it does |
| --- | --- |
| `clearAfterStateUpdatedHooks()` | Removes every closure `afterStateUpdated()` registered on the field so far; `afterStateUpdated(null)` does the same |

## Sending the value on blur or after a debounce

`live(onBlur: true)` sends the value on the input's `change` event instead of at each keystroke.
A text input fires that event when the user leaves it after editing it.
Every live change is a request to your server, so give this or a debounce to a field the user types in.

The example shows the length of the title under the field, and the count changes when you leave the field.

<Example name="forms/reactive-fields/on-blur" />

`debounce()` makes the field live and waits until the user has stopped typing for the milliseconds it is given, 500 when it is given none.
`live(debounce: 500)` is the same call.
A live field with neither sends its value after the default pause of [Live Components](https://symfony.com/bundles/ux-live-component/current/index.html), and `onBlur: true` drops the debounce.

The example shows the length of the title, and the count changes half a second after you stop typing.

<Example name="forms/reactive-fields/debounce" />

## Making every field of a section live

`live()` on a layout component, such as a [Section](../schemas/section.md), makes every field inside it live.
`live()` on a schema, the list of components a form renders, does the same for every field of the form.
A field inside needs no `live()` call of its own.
A Live Component of your own declares its schema as [Rendering a schema in a Live Component](../live-components/schemas.md#declaring-the-components-schemas) shows.

The section of the example makes both selects live, so choosing a country offers its cities with no `live()` call on the country select.

<Example name="forms/reactive-fields/section" />

| Method | What it does |
| --- | --- |
| `live(condition:)` | Turns the binding on or off, so `false` takes a field out of a live section; a closure that returns `true` or `false` runs each time the field renders |
