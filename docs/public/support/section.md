---
title: Section
description: Draw a section with a heading, a description and collapsible content in any Twig template.
---

`<twig:SylamentSupport:Section>` is a [Twig component](https://symfony.com/bundles/ux-twig-component/current/index.html) of the support package (`sylament/support`) that draws a section: a card with a header and a body.
Write it in any Twig template of your application, a panel page's included.
The schemas package's [Section](../schemas/section.md) component draws the same section for you.

`heading` sets the header's title, and the tag's body is the section's content.
Fill the `heading` slot with `<twig:block name="heading">` in the tag's body to give the title markup, where the prop takes plain text.
The example draws a Billing section with one line of content.

<Example name="support/section/section" />

## Adding a description

`description` draws a line of smaller text under the heading.
Fill the `description` slot with `<twig:block name="description">` in the tag's body to give the line markup, where the prop takes plain text.
The example draws a Billing section that says where its invoices go.

<Example name="support/section/description" />

## Adding an icon

`icon` draws an icon before the heading, by the icon's name, as [Icons](../styling/icons.md#naming-an-icon) explains.
The example draws an Invoices section with a document icon.

<Example name="support/section/icon" />

`iconSize` sets the icon's size, from `'xs'` to `'2xl'`, and `'lg'` unless you set it.
The example draws the same icon small.

<Example name="support/section/icon-size" />

`iconColor` colors the icon by a name, `'gray'` unless you set it, as [Colors](../styling/colors.md#what-a-color-can-be) explains.
The example draws an amber warning icon, the color named `warning`.

<Example name="support/section/icon-color" />

## Collapsing the section

`collapsible` adds a chevron button to the header.
A click on the header or on the button hides or shows the section's content and footer.
The example draws a Shipping section that starts expanded.

<Example name="support/section/collapsible" />

`collapsed` draws a collapsible section collapsed until the user expands it.
The example draws a Delivery notes section that starts collapsed.

<Example name="support/section/collapsed" />

`persistCollapsed` makes a collapsible section keep the user's choice in the browser's local storage and restore it on the next visit, ahead of `collapsed`.
The browser stores the choice under the section's `collapseId`, or its `id` attribute without one, so give each persistent section its own.
The example draws a Saved filters section that comes back as the user left it when the page reloads.

<Example name="support/section/persist-collapsed" />

`collapseId` names a collapsible section, and a section with no `collapseId` is named by its own `id` attribute.
Dispatching an event on `window` with that name as its `detail.id` collapses or expands the section from anywhere on the page:

- `sy:collapse-section` collapses it.
- `sy:expand-section` and `sy:open-section` expand it.
- `sy:toggle-section` flips its state.

A persistent section stores the state an event sets, as it does for a click.
The example draws an Order notes section beside two [Button](button.md) tags whose click handlers dispatch the first two events.

<Example name="support/section/collapse-events" />

An application whose Content Security Policy blocks inline handlers dispatches the same events from a script of its own.

| Prop | What it does |
| --- | --- |
| `collapseLabel` | Sets the accessible name of the chevron button while the section is expanded, the translated "Collapse section" unless you set it |
| `expandLabel` | Sets the accessible name of the chevron button while the section is collapsed, the translated "Expand section" unless you set it |

## Adding a footer

`footer` draws a footer under the content, set off by a line, for actions that apply to the whole section.
Fill it with `<twig:block name="footer">` in the tag's body to give it markup, as `heading` and `description` take theirs; a `footer` prop takes plain text.
A collapsed section hides its footer with its content.
The example draws a Billing section with a Save button in its footer.

<Example name="support/section/footer" />

## Adding content after the header

`afterHeader` draws content at the end of the header, beside the heading and the description, for actions that apply to the section.
Fill it with `<twig:block name="afterHeader">` in the tag's body, as the footer.
A click inside it does not collapse a collapsible section.
The example draws an Orders section with an Export button in its header.

<Example name="support/section/after-header" />

## Placing the header beside the content

`aside` draws the header and the content next to each other.
The header takes a third of the width, and the content sits in its own card in the rest.
A narrow screen stacks them.
The example draws a Profile section with its header beside its content.

<Example name="support/section/aside" />

`contentBefore` puts the content of an `aside` section before its header on a wide screen.
The example draws the same Profile section with its content first.

<Example name="support/section/content-before" />

## Changing the section's look

`compact`, `contained`, `divided` and `secondary` change how the section is drawn, and `hasContentEl` how its content is wrapped.

`compact` tightens the padding of the header, the content and the footer and rounds the corners less.
The example draws a compact Billing section.

<Example name="support/section/compact" />

`:contained="false"` draws the header, the content and the footer on the page itself, with no card around them.
The example draws a Billing section with no card.

<Example name="support/section/contained" />

`divided` puts a line between the content's elements and pads each of them, so the content must be several elements, not bare text.
The example draws an Invoices section with a line between its three invoices.

<Example name="support/section/divided" />

`secondary` draws the card on a gray background.
The example draws a secondary Billing section.

<Example name="support/section/secondary" />

`:hasContentEl="false"` draws the content without its padded wrapper, which suits content that brings its own spacing, and drops `divided`.
The example draws a Billing section whose text touches the edges of the card.

<Example name="support/section/content-element" />

## Setting the heading level

`headingTag` sets the HTML tag of the heading, `'h2'` unless you set it.
Set it so the section fits the heading outline of the page it sits in.
The example draws the heading as an `h3`, which looks the same as an `h2`.

<Example name="support/section/heading-tag" />

## Wiring the section's ids

`headingId`, `descriptionId`, `contentId` and `labelledById` set the `id` and ARIA attributes that tie the parts of the section together for assistive technology.
The example names the section by its heading, describes it by its description and lets its chevron button name the content it controls.

<Example name="support/section/ids" no-preview />

| Prop | What it does |
| --- | --- |
| `headingId` | Sets the `id` of the heading |
| `descriptionId` | Sets the `id` of the description and the section's `aria-describedby`, so assistive technology reads the description with the section |
| `labelledById` | Sets the section's `aria-labelledby`, so assistive technology names the section by the element with this id, usually the heading's `headingId` |
| `contentId` | Sets the `id` of the content, which the collapse button names in its `aria-controls` |
