---
title: Section
description: Group a schema's components in a card under a heading, with collapsing, actions and content around it.
---

`Section` is a schema component of the schemas package (`sylament/schemas`) that groups components in a card under a heading, drawn by the [Section](../support/section.md) Twig component.

Create one with `Section::make()` and its heading, and list the components inside it with `components()`.
The example draws a Shipping address section with two fields.

<Example name="schemas/section/simple" />

The heading is an `h2` at the root of a schema and one level deeper inside each headed section.
Without a heading, the card has no header unless a description, an icon, collapsing or header actions ask for one.

[Layout](layout.md) explains `columns()`, which sets the columns of the components inside a section.
[Field lifecycle](../forms/field-lifecycle.md#nesting-the-state-under-a-key) explains `statePath()`, which nests the state of the fields inside a section under a key.
[Saving relationships](../forms/saving-relationships.md#saving-a-related-record-through-a-group) explains `relationship()`, which saves those fields into a related record.
[Rendering a schema in a Live Component](../live-components/schemas.md#declaring-the-components-schemas) explains `rootHeadingLevel()`, which sets the level of a root heading.
[Component features](components.md) explains the names every schema component has, such as `hidden()`, `disabled()`, `record()` and `extraAttributes()`.

## Adding a description

`description()` draws a line of smaller text under the heading.
The example adds the line "Where the order is delivered." to the Shipping address section.

<Example name="schemas/section/description" />

`icon()` draws an icon before the heading, as [Icons](../styling/icons.md#naming-an-icon) explains.
`iconSize()` and `iconColor()` set its size and its color, as [Icons](../styling/icons.md#sizing-an-icon) and [Icons](../styling/icons.md#coloring-an-icon) explain.

## Collapsing the section

`collapsible()` adds a chevron button to the header of the section.
A click on the header or on the button hides or shows the content and the footer in the browser, with no request.
The example draws a Shipping address section that starts expanded, and a click on its header collapses it.

<Example name="schemas/section/collapsible" />

`collapsed()` starts the section collapsed and makes it collapsible.
A collapsed section's fields keep their values, so your code receives them, and the server validates them.
The example starts a Delivery notes section collapsed, and its `default()` only seeds the field for the preview.
Submit without expanding the section, and your code receives `'instructions' => 'Leave the parcel at the back door.'`.

<Example name="schemas/section/collapsed" submit />

`persistCollapsed()` on a collapsible section keeps the user's choice in the browser's local storage and restores it on the next visit, ahead of `collapsed()`.
The browser stores the choice under the section's id.
Give a section an `id()`, which [Component features](components.md#adding-attributes-to-a-component) explains, when it has no heading, or when its heading is translated or shared with another section.
The example makes a Shipping address section remember its state: collapse it and reload the page, and it comes back collapsed.

<Example name="schemas/section/persist-collapsed" />

## Adding actions to the header and the footer

`headerActions()` draws actions at the end of the header, and `footerActions()` draws them in the footer.
Both take actions of the actions package (`sylament/actions`), whose methods [Action features](../actions/actions.md) explains.
Each call adds to the actions of the earlier ones.
A click on a header action does not collapse a collapsible section, and a collapsed section hides its footer.
The example draws an Address book button at the end of the Shipping address header, which opens a page in a new tab.

<Example name="schemas/section/header-actions" />

`footerActionsAlignment()` places the footer's actions and takes a case of `Alignment`, `Alignment::Start` unless you set it.
`Alignment::Start` and `Alignment::Left` place them at the start, `Alignment::Center` in the middle, and `Alignment::End` and `Alignment::Right` at the end.
`Alignment::Between` and `Alignment::Justify` spread them across the footer.
The example draws a Save address button at the end of the footer, and a click on it shows a [Notification](../notifications/notification.md).

<Example name="schemas/section/footer-actions" />

The action only sends the notification that `successNotificationTitle()` sets, as [Action features](../actions/actions.md#sending-a-success-notification) explains, where an application saves the address first.

`afterHeader()` and `footer()` fill the end of the header and the footer with any components or actions instead.
`afterHeader()` replaces what `headerActions()` draws, and `footer()` replaces the actions of `footerActions()` and their alignment.
The example puts a note at the end of the header and a line in the footer.

<Example name="schemas/section/slots" />

## Making an aside section

`aside()` draws the header beside the content.
The header takes the first third of the width, and the content sits in a card of its own in the rest.
A narrow screen stacks them.
An aside section cannot collapse, so `aside()` overrides `collapsible()`, `collapsed()` and `persistCollapsed()`.
The example draws a Profile section with its header before its content.

<Example name="schemas/section/aside" />

`contentBefore()` puts the content of an aside section, or of a section with `contained(false)`, before its header on a wide screen.
The example draws the same Profile section with its content first.

<Example name="schemas/section/content-before" />

## Changing the section's look

`compact()`, `secondary()`, `divided()` and `contained()` change how the card is drawn.

`compact()` tightens the padding of the header, the content and the footer and rounds the corners less.
The example draws a compact Shipping address section.

<Example name="schemas/section/compact" />

`secondary()` draws the card on a gray background, and on an aside section the card of its content.
The example draws a secondary Shipping address section.

<Example name="schemas/section/secondary" />

`divided()` draws a line between the components of the section and pads each of them.
The example draws a Shipping address section with a line between its three fields.

<Example name="schemas/section/divided" />

`contained()` is on by default, and `contained(false)` draws the header, the content and the footer on the page with no card around them.
`secondary()` then has no effect.
The example draws the Shipping address section with no card.

<Example name="schemas/section/contained" />

## Adding a label above the section

`label()` draws a line of text above the card, outside it, apart from the heading inside the card.
`beforeLabel()` and `afterLabel()` fill the row of the label before and after its text, and draw only with a `label()`.
An action there draws as a small link.
`afterLabel()` places its content at the end of the row.
The example gives a section with no heading the label "Delivery", and a link to the delivery times at the end of its row.

<Example name="schemas/section/label" />

| Method | What it does |
| --- | --- |
| `hiddenLabel()` | Hides the label from the screen and keeps it in the page for screen readers |
| `translateLabel()` | Takes a string label as a translation key of the `messages` domain, as [Text](../support/text.md#translating-a-text) explains |

## Adding content above and below the section

`aboveContent()` and `belowContent()` fill a slot above and below the whole card, outside it, and draw an action as a small link.
A second call to a slot replaces its content.
`Schema::start()`, `Schema::center()`, `Schema::end()` and `Schema::between()` align a slot's content in its row, as [Field features](../forms/fields.md#adding-content-around-a-field) explains.
The example draws a line above the card and the note "Prices include VAT." at the end of the row below it.

<Example name="schemas/section/content-around" />
