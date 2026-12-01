---
title: Modals
description: Ask for confirmation before an action runs.
---

An `Action` is a button that runs your code.
Give the code to `action()` as a closure.

An action that changes or deletes something should ask first.
`requiresConfirmation()` opens a modal when the button is clicked, and the closure runs only once the reader confirms.
Click the button below: the modal opens over the page, and confirming it runs the closure on the server behind this site.

<Example name="actions/modals/confirm" />

## The button

`Action::make()` takes the action's name.
`label()` sets the button's text, `icon()` an icon before it, and `color()` its colour, `danger` for an action that destroys something.

## The modal's text

`modalHeading()` sets the modal's heading and `modalDescription()` the sentence beneath it.
`modalSubmitActionLabel()` names the button that confirms.

Cancelling closes the modal without running the closure.
Confirming runs the closure on your server.
This example's closure sends a "Post deleted" notification, which needs `sylament/notifications`, a separate package that `sylament/actions` only suggests, and the notification appears in the corner of the page.
The preview holds no posts, so nothing is deleted; in an application that closure is the place to delete the post.

A [page](../panels/pages.md) lists the actions of its header in `getHeaderActions()`.
