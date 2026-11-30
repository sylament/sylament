---
title: Modals
description: Ask for confirmation before an action runs.
---

An `Action` is a button that runs your code.
Give the code to `action()` as a closure.

An action that changes or deletes something should ask first.
`requiresConfirmation()` opens a modal when the button is clicked, and the closure runs only once the reader confirms.
The preview shows that modal open.
Clicking the button opens the modal through your server, so in the preview you can dismiss the modal but not open it again.

<Example name="actions/modals/confirm" open />

## The button

`Action::make()` takes the action's name.
`label()` sets the button's text, `icon()` an icon before it, and `color()` its colour, `danger` for an action that destroys something.

## The modal's text

`modalHeading()` sets the modal's heading and `modalDescription()` the sentence beneath it.
`modalSubmitActionLabel()` names the button that confirms.

Cancelling closes the modal without running the closure.
Confirming runs the closure on your server.
In a running application this example's closure sends a "Post deleted" notification, which needs `sylament/notifications`, a separate package that `sylament/actions` only suggests, and the place for deleting the post is there; in the preview confirming does nothing.

A [page](../panels/pages.md) lists the actions of its header in `getHeaderActions()`.
