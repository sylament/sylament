---
title: Actions
description: Place a row of action buttons anywhere in a schema, aligned, stretched or under a label.
---

`Actions` is a schema component of the schemas package (`sylament/schemas`) that draws a row of action buttons anywhere in a schema.

Create one with `Actions::make()` and a list of actions and action groups of the actions package (`sylament/actions`).
[Action features](../actions/actions.md) explains the methods of an action, and [Action group](../actions/action-group.md) those of a group.
The example draws a Save draft button that shows a [Notification](../notifications/notification.md) when clicked, and a Preview button that opens a page in a new tab.

<Example name="schemas/actions/simple" />

The Save draft action only sends the notification that `successNotificationTitle()` sets, as [Action features](../actions/actions.md#sending-a-success-notification) explains, where an application saves the draft first.

The buttons sit side by side and wrap onto the next line when the row is full.
A row whose actions are all hidden draws nothing, its label included.

[Component features](components.md) explains the names every schema component has, such as `hidden()`, `extraAttributes()` and `id()`.

## Aligning the actions

`alignment()` places the actions within their row and takes a case of `Alignment`.
Without it the actions sit at the start.
`Alignment::Start` and `Alignment::Left` place them at the start, `Alignment::Center` in the middle, and `Alignment::End` and `Alignment::Right` at the end.
`Alignment::Between` and `Alignment::Justify` spread the actions across the width, the first at the start and the last at the end.
A row aligned to the end also reverses the order of its actions, so the first action sits at the very end.
The example aligns the actions to the end, and the preview shows Preview first and Save draft at the end of the row.

<Example name="schemas/actions/alignment" />

`alignStart()`, `alignCenter()`, `alignEnd()`, `alignBetween()`, `alignJustify()`, `alignLeft()` and `alignRight()` set the case of the same name.
The example spreads the row with `alignBetween()`, and the preview shows Save draft at the start and Preview at the end.

<Example name="schemas/actions/align-between" />

## Stretching the actions to the full width

`fullWidth()` lays the actions out in one row of equal columns, so each button fills its column.
The row then ignores `alignment()` and the `align*()` methods.
The example stretches the two actions, and the preview shows each button taking half of the width.

<Example name="schemas/actions/full-width" />

## Labeling the actions

`label()` draws a line of text above the row of actions.
The example draws the label "Publishing" above the Save draft and Preview buttons.

<Example name="schemas/actions/label" />

| Method | What it does |
| --- | --- |
| `translateLabel()` | Takes a string label as a translation key of the `messages` domain, as [Text](../support/text.md#translating-a-text) explains |
| `hiddenLabel()` | Hides the label from the screen and keeps it in the page for screen readers |
