---
title: Modal
description: Draw a modal dialog in any Twig template, and open and close it from the browser or from a Live Component.
---

`<twig:SylamentSupport:Modal>` is a [Twig component](https://symfony.com/bundles/ux-twig-component/current/index.html) of the support package (`sylament/support`) that draws a modal, a window over the page with the page dimmed behind it.
Write it in any Twig template of your application, a panel page's included; an action's modal, which [Modals](../actions/modals.md) explains, is drawn with this tag.

The tag's body is the modal's content, `heading` is its title, and `id` names the modal so that a browser event can open it.
The `sy:open-modal` event, dispatched on `window` with the modal's `id` in its `detail`, opens the modal.
The example draws an Archive [Button](button.md) whose `onclick` dispatches the event, and the modal it opens.

<Example name="support/modal/modal" />

An application whose Content Security Policy blocks inline handlers dispatches the same event from a script of its own.

## Opening and closing the modal

The `sy:close-modal` event, dispatched on `window` with the modal's `id` in its `detail`, closes the modal the way `sy:open-modal` opens it.
The example draws a Publish button that opens a modal, and a Done button in the modal that closes it.

<Example name="support/modal/close" />

The `dismiss` action closes the modal from a button inside it, with no `id` to match.
It is an action of the modal's Stimulus controller, `sylament--support--modal`, which [Controllers and events](../customization/javascript.md#controller-identifiers) lists.
Spread `stimulus_action('sylament--support--modal', 'dismiss')` into a button in the tag's body to bind it.
The example draws a Schedule button that opens a modal, and a Close button in the modal that closes it.

<Example name="support/modal/dismiss" />

A modal rendered with `open` dispatches `sy:modal-dismissed`, bubbling from the modal, when the browser closes it.
The browser closes it on Escape, a click away, the close button, `dismiss` or `sy:close-modal`.
Your code hears the event to learn that the modal closed in the browser, without the server asking.
A modal opened by `sy:open-modal` dispatches no `sy:modal-dismissed`.
The example is the template of a [Live Component](https://symfony.com/bundles/ux-live-component/current/index.html) whose `isOpen` property sets the modal's `open`.
Its Delete the draft button calls the component's `open` action, which sets `isOpen`, and the modal opens.
Its wrapper calls the `close` action on `sy:modal-dismissed`, so that the property follows the modal.

<Example name="support/modal/live-component" no-preview />

| Prop | What it does |
| --- | --- |
| `open` | Renders the modal already open, so that a Live Component opens it from the server by setting the property `open` reads |

## Adding a description and an icon

`description` adds a line of text under the heading, and `icon` draws an icon beside them, by the icon's name, as [Icons](../styling/icons.md#naming-an-icon) explains.
The example draws a Discard button that opens a modal with a warning icon in the primary color.

<Example name="support/modal/description-icon" />

`iconColor` sets the icon's color by a name, `'primary'` unless you set it, as [Colors](../styling/colors.md#what-a-color-can-be) explains.
The example draws a Delete button that opens a modal with a red trash icon.

<Example name="support/modal/icon-color" />

| Prop | What it does |
| --- | --- |
| `iconAlias` | Draws the icon that replaces this alias in place of the one in `icon`, as [Icons](../styling/icons.md#replacing-sylaments-icons) explains |

## Adding a footer

The `footer` slot holds the modal's footer, under the content, and you fill it with a `<twig:block name="footer">` in the tag's body.
The example draws an Invite button that opens a modal.
Its footer holds a Send the invitation button and a Cancel button that closes the modal.

<Example name="support/modal/footer" />

| Prop | What it does |
| --- | --- |
| `footerActions` | Draws each `Action` object of its list as a button in the footer, as [Modals](../actions/modals.md#adding-actions-to-the-footer) explains for an action's modal; a `footer` replaces them |
| `footerActionsAlignment` | Lays out the `footerActions` from the `'start'` of the footer, which is the default, or from its `'end'`, or across it at `'center'` |

## Setting the width

`width` sets the window's maximum width, from `'3xs'` through `'xs'`, `'sm'`, the default `'md'` and `'lg'` to `'7xl'`.
`'screen'` makes the window fill the viewport.
The example draws an Edit the invoice button that opens a modal wider than the default.

<Example name="support/modal/width" />

## Sliding the modal over

`slideOver` draws the modal as a panel that fills the viewport's height and slides in from an edge.
The example draws a Settings button that opens a panel at the end edge, the right edge in a left-to-right page.

<Example name="support/modal/slide-over" />

`slideOverPosition="start"` slides the panel in from the start edge, the left edge in a left-to-right page, and `'end'` is the default.
The example draws a Filters button that opens a panel at the start edge.

<Example name="support/modal/slide-over-position" />

## Aligning the header

`alignment="center"` centers the header, with the icon above the heading and the description, and `'start'` is the default, with the icon beside them.
The example draws a Pay button that opens a modal with a centered header.

<Example name="support/modal/alignment" />

## Keeping the header and footer in view

`stickyHeader` and `stickyFooter` keep the header at the top and the footer at the bottom of the window.
A line separates each from the content.
Content taller than the viewport scrolls between them.
The example draws a Read the terms button that opens a modal with thirty paragraphs, and an Accept button in its footer.

<Example name="support/modal/sticky" />

## Choosing how the user closes the modal

`closeButton`, `closeByClickingAway` and `closeByEscaping` let the user close a modal with its close button, a click away or Escape.
Each is on unless you turn it off.
Write the prop with a colon, as `:closeButton="false"`, because `closeButton="false"` without the colon passes the text `"false"`, which Twig reads as true.
`closeButton` draws the close button in the header, so a modal with no heading, description or icon has none.
The example draws a Cookies button that opens a modal with no close button, and an Understood button in its footer that closes it.

<Example name="support/modal/close-button" />

`closeByClickingAway` closes the modal on a click on the dimmed area outside the window, and `closeByEscaping` closes it on Escape.
A browser can still close the modal when the user presses Escape repeatedly.
The example draws a Delete the account button that opens a modal.
The modal ignores a click away and Escape, so the user closes it with Delete, Cancel or the close button in its header.

<Example name="support/modal/close-by" />

## Submitting a form in the modal

`submitHandler` makes the modal's window a form.
When the user submits it, the form calls the Live Component action `submitHandler` names, and the browser's own submit is prevented.
Use it in the template of a Live Component, because the action it names is the component's.
[Rendering a schema in a Live Component](../live-components/schemas.md) shows the component and its `submit` action, which the example's modal calls.
The template captures the schema before the modal's tag and prints it in the modal's body, as [Rendering a schema in a Live Component](../live-components/schemas.md#rendering-the-schema-in-the-template) explains.
The example draws a Contact us button that opens a modal holding a form, whose Send button submits it.

<Example name="support/modal/submit-handler" no-preview />

## Managing focus

`autofocus` is on by default, which leaves the browser to focus a control in the modal when it opens.
`:autofocus="false"` focuses the modal's window instead, so no control has focus until the user presses Tab.
The example draws a Rename button that opens a modal whose window takes focus.

<Example name="support/modal/autofocus" />

| Prop | What it does |
| --- | --- |
| `returnsFocus` | Gives focus back to the element that had it when the modal opened, once the modal closes, which is on unless you write `:returnsFocus="false"` |

## Stacking an overlaid modal

`overlaid` removes a modal's own dim, so that when a second modal opens over it, only the second dims the page.
Set it on the modal underneath.
The example draws a Team settings button that opens a modal with a Remove a member button, which opens a second modal over the first.

<Example name="support/modal/overlaid" />

The preview sets `overlaid` from the start, so the first modal opens without a dim.
An application sets it from the server, in a Live Component, while the second modal is open.

## Letting clicks through

`clickThrough` draws the modal with no dim, and the user keeps clicking the page behind it.
A click-through modal does not close on a click away, whatever `closeByClickingAway` says.
The example draws a Show the tips button that opens a floating modal, which the close button and Escape close.

<Example name="support/modal/click-through" />

## Adding attributes to the window

`extraWindowAttributes` adds attributes to the window, the modal's visible box, and `extraOverlayAttributes` adds them to the overlay, the dimmed layer behind it.
Each takes a map of attribute names to values, and a `class` or a `style` joins the ones the modal sets.
Every other attribute you write on the tag lands on the overlay, and a `data-controller` or `data-action` joins the modal's own instead of replacing them.
The example draws a Brand colors button that opens a modal with a teal border and a teal dim.

<Example name="support/modal/attributes" />
