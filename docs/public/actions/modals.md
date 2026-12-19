---
title: Modals
description: Open a modal from an action to ask the user for a confirmation or for values before the action's code runs.
---

A modal is a window an action opens to ask the user for a confirmation or for values, and `sylament/actions` provides it.
A modal opens before the action's code runs.
Create an action with `Action::make()` and its name, as [Action features](actions.md#running-code-when-the-action-is-clicked) explains.
An action draws its modal with `<twig:SylamentSupport:Modal>`, which [Modal](../support/modal.md) explains, and sets its heading, form, buttons and look.
A host draws the modal where its template renders `<twig:SylamentActions:Modals />`, as [Rendering actions in a Live Component](../live-components/actions.md#rendering-an-action-in-the-template) explains.

An action opens a modal when it asks for a confirmation, holds a form, or has a heading, a description or content of its own.
Without a modal, a click runs the action at once, and `modal()` opens one, as [Choosing whether the modal opens](#choosing-whether-the-modal-opens) explains.

`requiresConfirmation()` opens a modal that asks before the action runs.
Its heading is the action's label, and its description reads "Are you sure you would like to do this?".
The modal draws a warning icon in the action's color, as [Colors](../styling/colors.md#coloring-a-component) explains, or in `primary` when the action has none.
It also centers the header and the buttons.
It is narrower than a modal with a form: its width is `md` where the others are `4xl`.
Confirm runs the action, and Cancel closes the modal without running it.
The example shows a Publish button whose modal asks first, and confirming it shows a "Post published" notification, which `successNotificationTitle()` sends as [Action features](actions.md#sending-a-success-notification) explains.

<Example name="actions/modals/confirm" />

> [!WARNING]
> An action with `url()`, which [Action features](actions.md#opening-a-url) explains, follows its URL at once, so `requiresConfirmation()` never shows.
> The action refuses the pair when it renders.
> With `modal()` added, it opens the modal and runs `action()` in place of the URL.

## Writing the heading and the description

`modalHeading()` sets the modal's heading, and `modalDescription()` sets the line under it.
Without a heading, the modal shows the action's label.
A heading or a description alone opens a modal on an action that would otherwise run at once.
The example shows a Publish button whose modal reads "Publish the post" with a line under it, and Submit shows a "Post published" notification.

<Example name="actions/modals/heading" />

A closure computes the heading from the record the action works on.
The example draws a Publish link on each post, and its modal reads `Publish "<title>"?` with the title of the post.

<Example name="actions/modals/heading-closure" record="Post" />

<UtilityInjection set="action" />

The preview binds the table to the blog's posts.

## Adding a form to the modal

`schema()` puts the fields of a form in the action's modal, which then opens when the user clicks the button, and [Forms](../forms/index.md) explains the fields.
Submit checks the fields' constraints first in the browser, for those it knows, such as a required field, and then on your server.
The action's code runs only when they pass.
A failed check on your server keeps the modal open and shows each message under its field.
A violation of a record's constraints that names none of the form's fields shows as a list above the form.

A closure of the action receives the fields' values as `$data`, an array keyed by field name.
The example shows an Invite member button whose modal asks for an email address.
Submit it empty and the browser asks for a value, and submit a valid address and a notification names that address.

<Example name="actions/modals/form" />

<UtilityInjection set="action" />

| Method | What it does |
| --- | --- |
| `formWrapper()` | Takes `false` to draw the window as a `<div>` in place of a `<form>`. The browser then checks no constraint before Submit, and your server validates as before. |

## Filling the form

`fillForm()` fills the modal's form with the values you give, keyed by field name, when the user clicks the button.
Without it, the form fills with each field's `default()`, which [Field features](../forms/fields.md#setting-a-default-value) explains.
`fillForm()` replaces that fill, so a field it leaves out stays empty and its `default()` does not apply.
The example draws a Rename link on each post, and its modal opens with the post's title in the field.
Submit sends a notification and writes nothing.

<Example name="actions/modals/fill-form" record="Post" />

<UtilityInjection set="action" extras="Action::fillForm" />

The preview binds the table to the blog's posts.

| Method | What it does |
| --- | --- |
| `mountUsing()` | Takes a closure that runs on a click, before the modal opens, and fills the form itself with `$schema->fill()`. `fillForm()` sets the same closure, so the last call wins. |

## Changing the submit and cancel buttons

`modalSubmitActionLabel()` sets the text of the button that submits the modal, "Submit" by default and "Confirm" on a confirmation.
`modalCancelActionLabel()` sets the text of the button that closes it, "Cancel" by default.
The example shows an Invite member button whose modal has a Send the invitation button and a Not now button.

<Example name="actions/modals/buttons" />

`modalSubmitAction(false)` removes the Submit button, and `modalCancelAction(false)` removes the Cancel button.
Each also takes a closure that receives the default button as `$action` and returns it configured.
Name the parameter `$action`, because a parameter of another name typed `Action` receives the action the modal belongs to.
The example removes Submit and relabels Cancel, so the footer of the Release notes modal holds only a Close button.

<Example name="actions/modals/close-only" />

<UtilityInjection set="action" extras="Action::modalCancelAction" />

## Mutating the form data

`mutateDataUsing()` changes the form's values before your code reads them.
It runs after the form validates and before `before()`, `action()` and `after()`, and only for an action that has a form.
Its closure receives the validated values as `$data`, and the array it returns is what `$data` holds from then on.
The array must be keyed by field name, or the action throws a `TypeError`.
On [Create action](create-action.md), [Edit action](edit-action.md) and [Replicate action](replicate-action.md), the default write throws a `LogicException`.
It does so for a key the closure adds that no field of the form maps.
`mutateRecordDataUsing()` changes the values a form is filled with instead, as [Action features](actions.md#mutating-the-record-data-before-the-form-is-filled) explains.
The example adds a `role` the form does not hold, and the notification names it with the email address.

<Example name="actions/modals/mutate-data" />

<UtilityInjection set="action" extras="Action::mutateDataUsing" />

## Splitting the form into steps

`steps()` splits the modal's form into the steps of a wizard, which [Wizard](../schemas/wizard.md) explains, and makes the action a wizard.
The wizard's buttons replace the modal's footer.
The first step shows the modal's Cancel button, the last step shows its Submit button, and Next and Back move between the steps.
`modalSubmitActionLabel()` and `modalCancelActionLabel()` label those two buttons.
Next validates the current step on your server, and Submit validates every step and hands your code every step's fields in one `$data`.
The example splits an account form into the steps Account and Contact.
Click Next with the name empty, and the Account step stays open and shows its message.
Submit on the Contact step shows a notification with the name.

<Example name="actions/modals/steps" />

`startOnStep()` opens the wizard on the step at a position, counting from 1.
The example opens the modal on the Contact step.

<Example name="actions/modals/steps-start" />

`skippableSteps()` lets the user open any step from the header, and Next then validates nothing.
The example lets the user open the Contact step from the header before filling in the name.

<Example name="actions/modals/steps-skippable" />

`modifyWizardUsing()` takes a closure that receives the wizard as `$wizard` and returns it configured, or returns nothing to keep the wizard it changed.
Name the parameter `$wizard`, and call it together with `steps()`, because the wizard draws only steps.
The example hides the header of the steps, so the user moves with Back and Next only.

<Example name="actions/modals/steps-modify" />

<UtilityInjection set="action" extras="Action::modifyWizardUsing" />

## Adding an icon to the modal

`modalIcon()` draws an icon in the header, beside the heading and the description, or above them when the header is centered.
A modal that asks for a confirmation draws a warning icon without it.
It takes an icon name as [Icons](../styling/icons.md#naming-an-icon) explains.
The example shows an Archive button whose modal draws an information icon beside the heading.

<Example name="actions/modals/icon" />

`modalIconColor()` colors the icon with a color name, as [Colors](../styling/colors.md#what-a-color-can-be) explains.
Without it the icon takes the action's `color()`, or `primary` when the action has none.
The example draws the modal's warning icon in amber.

<Example name="actions/modals/icon-color" />

## Setting the width

`modalWidth()` sets the window's maximum width with a name from `'3xs'` through `'7xl'`, or `'screen'` to fill the viewport.
The names are those of the `width` prop of [Modal](../support/modal.md#setting-the-width).
The default is `'4xl'`, and `'md'` on a confirmation.
The example shows an Invite member button whose modal is narrower than the default.

<Example name="actions/modals/width" />

## Sliding the modal over

`slideOver()` draws the modal as a panel that fills the viewport's height and slides in from an edge.
It keeps the header and the footer in view, as [Keeping the header and footer in view](#keeping-the-header-and-footer-in-view) explains.
The example shows an Invite member button whose modal slides in from the end edge, the right edge in a left-to-right page.

<Example name="actions/modals/slide-over" />

`slideOverPosition()` takes `SlideOverPosition::Start`, the left edge in a left-to-right page, or `SlideOverPosition::End`, the default.
The example slides the panel in from the start edge.

<Example name="actions/modals/slide-over-position" />

## Adding content to the modal

`modalContent()` adds content above the modal's form, and `modalContentFooter()` adds content below the form and above the buttons.
Each takes a `Markup`, which [Text](../support/text.md#writing-html-in-a-text) explains, and prints it as HTML, so build one only from HTML you wrote.
Either one opens a modal on an action that would otherwise run at once.
The example shows an Invite member modal with a sentence above the field and a sentence below it.

<Example name="actions/modals/content" />

Each also takes the result of `template()`, which renders a Twig template of your application, as [Text](../support/text.md#rendering-a-template-as-a-text) explains.
Nothing translates the content, so translate inside the template with `|trans`.
The example renders the content of an Archive modal from `templates/post/archive_notice.html.twig`, giving it 30 as `days`.

<Example name="actions/modals/content-template" no-preview />

The template is an ordinary Twig template of your application:

```twig
{# templates/post/archive_notice.html.twig #}
An archived post stays readable for <strong>{{ days }}</strong> days.
```

## Adding actions to the footer

`extraModalFooterActions()` adds actions to the modal's footer, after Submit and before Cancel, and a centered footer reverses that order.
Each footer action gets the record and the table of the action unless it has its own record.
`makeModalSubmitAction()` on the action builds a footer button that submits the modal under a name of its own.
The `arguments` you pass reach the closures as `$arguments`, as [Action features](actions.md#passing-arguments-to-the-action) explains.
The button validates the form on your server as Submit does, and the modal closes after it.
Any other footer action mounts on top of the open modal and runs its closure while the modal stays open.
A footer action with a modal of its own hides the first modal, which opens again afterwards.
A footer action that cancels its parents prevents that, as [Canceling the parent actions](#canceling-the-parent-actions) explains.
The example adds a Save draft button beside Submit.
Submit shows a "Post published" notification, and the new button shows "Saved as a draft".

<Example name="actions/modals/footer-actions" />

<UtilityInjection set="action" />

## Choosing whether the modal opens

`modal()` opens a modal whatever else the action sets, and `modal(false)` never opens one, even with `requiresConfirmation()`.
A modal with nothing else set shows the action's label as its heading, with Submit and Cancel buttons.
The example shows an Archive button whose modal opens with only `modal()`, and Submit shows a "Post archived" notification.

<Example name="actions/modals/modal" />

`modalHidden()` skips the modal an action would open, so a click runs the action at once.
`modal()` wins over it.
The example draws an Archive link on each post that asks for a confirmation.
On a post whose status is `draft`, a click shows the notification at once.

<Example name="actions/modals/hide-modal" record="Post" />

<UtilityInjection set="action" />

The preview binds the table to the blog's posts.

## Disabling the form's fields

`disabledSchema()` disables every field of the modal's form, the steps of a wizard included, and Submit still validates.
The action then receives no data: `$data` is empty.
The example draws a Review link on each post, and its modal shows the post's title and status in fields the user cannot change.

<Example name="actions/modals/disabled-schema" record="Post" />

The preview binds the table to the blog's posts.

## Running code around the form

A modal's form has four hooks, which run only for an action that has a form.
`$data` is still empty in each of them.
`halt()` or `cancel()`, which [Action features](actions.md#halting-or-canceling-the-action) explains, keeps the modal from opening when a hook that runs on a click calls it.
`before()` and `after()`, which [Action features](actions.md#running-code-before-and-after-the-action) explains, run around the action's code.

| Method | What it does |
| --- | --- |
| `beforeFormFilled()` | Runs when the user clicks, before `fillForm()` or `mountUsing()` fills the form |
| `afterFormFilled()` | Runs when the user clicks, after the form is filled and before the modal opens |
| `beforeFormValidated()` | Runs on submit, before your server validates the form |
| `afterFormValidated()` | Runs on submit, after the form validates and before `mutateDataUsing()` |

## Canceling the parent actions

`cancelParentActions()` closes the modals of the actions beneath a footer action when its code has run, and without it they stay open or open again.
It takes `true` to close all of them, or the name of an action.
A name closes every modal down to the action of that name, which closes too.
`cancelParentActionsOnClose()` does the same when the user dismisses the footer action's own modal, with Cancel, its close button, Escape or a click away.
A footer `DeleteAction` runs without `cancelParentActions()`, deletes the record and leaves the modals beneath it open.
The example adds a Schedule button to the footer of the Publish modal, which opens a modal that asks for a confirmation.
Confirming it, or closing it, closes the Publish modal too.

<Example name="actions/modals/nested" />

## Overlaying the parent modal

`overlayParentActions()` keeps the parent's modal open beneath the modal of the action it is set on.
Without it, the parent's modal closes while the child's is open and opens again afterwards.
The example adds a Schedule button to the footer of the Publish modal, and its modal opens over the Publish modal, which stays in view.

<Example name="actions/modals/overlay" />

## Registering actions for the modal's content

`registerModalActions()` registers actions that the modal can mount by name without drawing them in its footer.
Your template draws one inside the modal's content with `sy_render_component()`, which [Custom schema components](../schemas/custom-components.md#rendering-the-child-components) explains.
`getModalAction()` returns the action of a name, from the footer or the registered ones, or `null`.
The example registers a Report action and gives the modal's content a template that draws it.

<Example name="actions/modals/register-actions" no-preview />

The template draws the registered Report action of the action the closure passes it:

```twig
{# templates/post/review.html.twig #}
{{ sy_render_component(action.getModalAction('report')) }}
```

## Replacing the footer actions

`modalFooterActions()` replaces the whole footer with the actions you pass, Submit, Cancel and the extra actions included.
The modal draws only those that are visible.
The footer then has no Submit button unless you add one, as `makeModalSubmitAction()` does.
`close()` makes a button that closes the modal, as [Action features](actions.md#closing-the-modal-or-the-notification) explains.
The example replaces the footer with a Publish now button, which submits the modal, and a Remind me later button, which closes it.

<Example name="actions/modals/footer-replace" />

## Aligning the footer actions

`modalFooterActionsAlignment()` takes `Alignment::Start`, `Alignment::Center` or `Alignment::End`.
`Alignment::Start` puts the buttons at the start of the footer, and `Alignment::End` at its end, with Submit last.
`Alignment::Center` spreads them across it and reverses the default row's order, so that Cancel comes first.
A confirmation centers its buttons by default.
The example puts the buttons of the Invite member modal at the end of the footer.

<Example name="actions/modals/footer-alignment" />

## Aligning the header

`modalAlignment()` takes `Alignment::Start` or `Alignment::Center`.
`Alignment::Center` centers the header, with the icon above the heading and the description, and `Alignment::Start` puts the icon beside them.
A confirmation, and a modal of width `'xs'` or `'sm'`, center the header by default, and the others start it.
The example shows an Archive modal with a centered header and the icon above the text.

<Example name="actions/modals/header-alignment" />

## Keeping the header and footer in view

`stickyModalHeader()` keeps the header at the top of the window, and `stickyModalFooter()` keeps the footer at the bottom of it.
Content taller than the viewport scrolls between them.
A line separates each from the content.
Both are off by default, and a slide-over turns them on, where `stickyModalHeader(false)` and `stickyModalFooter(false)` turn them off.
The example shows a Write notes button whose modal holds a textarea of 30 rows.
The header and the footer stay in view as the window scrolls.

<Example name="actions/modals/sticky" />

## Choosing how the user closes the modal

Any way of closing the modal, with Cancel, the close button, Escape or a click away, closes it without running the action.
`modalCloseButton(false)` removes the close button from the header.
The example shows an Invite member modal with no close button, so the user closes it with Cancel, Escape or a click away.

<Example name="actions/modals/close-button" />

`closeModalByClickingAway(false)` keeps the modal open on a click on the dimmed area, and `closeModalByEscaping(false)` keeps it open on Escape.
A browser can still close the modal when the user presses Escape repeatedly.
The example shows an Invite member modal that ignores both, so the user closes it with Cancel or the close button.

<Example name="actions/modals/close-by" />

## Managing focus

`modalAutofocus()` is on by default, which leaves the browser to focus a control in the modal when it opens.
`modalAutofocus(false)` focuses the modal's window instead, so no control has focus until the user presses Tab.
When the modal closes, focus returns to the element that had it when the modal opened.
The example shows an Invite member modal whose window takes the focus.

<Example name="actions/modals/autofocus" />

## Letting clicks through

`modalClickThrough()` draws the modal with no dim, and the user keeps clicking the page behind it.
A click-through modal does not close on a click away, whatever `closeModalByClickingAway()` says, and the close button and Escape still close it.
The example shows a Show tips button that opens a floating modal.

<Example name="actions/modals/click-through" />

## Adding attributes to the modal

`extraModalWindowAttributes()` adds attributes to the window, the modal's visible box, which is a `<form>` by default.
`extraModalOverlayAttributes()` adds them to the overlay, the dimmed layer behind it.
Each takes a map of attribute names to values, and a `class` or a `style` joins the ones the modal sets.
A second call replaces the first, unless it passes `merge: true`.
The example shows an Archive modal with a teal border and a teal dim.

<Example name="actions/modals/attributes" />
