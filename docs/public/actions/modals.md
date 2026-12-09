---
title: Modals
description: Ask the user for confirmation or for values before an action runs.
---

A modal asks the user for a confirmation or for values before an action runs, and the actions package (`sylament/actions`) provides it.

An `Action` is a button that runs your code: create one with `Action::make()` and its name, and give the code to `action()` as a closure.

`requiresConfirmation()` opens the modal when the user clicks the button, and the closure runs only once the user confirms.
The example shows a red "Delete post" button whose modal asks before anything is deleted, and confirming it shows a "Post deleted" notification.

<Example name="actions/modals/confirm" />

The closure only sends the notification, where an application deletes the post before it.

## Labeling the button

`label()` sets the button's text, `icon()` an icon before it, and `color()` its color.
An action that destroys something takes the `danger` color, one of the names in [Colors](../styling/colors.md).

## Writing the modal's text

`modalHeading()` sets the modal's heading and `modalDescription()` the sentence beneath it.

`modalSubmitActionLabel()` names the button that confirms.

## Confirming the action

Canceling the modal closes it without running the closure.
Confirming it runs the closure on your server, which is the place to delete the post in an application.

The example's closure sends a notification, which needs `sylament/notifications`, a separate package that `sylament/actions` only suggests.

## Adding a form to the modal

`schema()` places form fields in the action's modal, which then opens when the user clicks the button.

Submitting the modal checks the fields' constraints, first in the browser for those it knows, such as a required field, then on your server.
The closure runs only when they pass.

The closure receives the fields' values as `$data`, an array keyed by field name.

The example shows an "Invite a member" button whose modal asks for an email address.
Submitting a valid address shows "Invitation sent to" followed by that address.

<Example name="actions/modals/form" />
