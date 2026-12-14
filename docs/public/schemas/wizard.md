---
title: Wizard
description: Split a form into steps the user completes in order, each validated before the next.
---

`Wizard` is a schema component that splits a form into steps the user completes in order, and the schemas package (`sylament/schemas`) provides it.

Create one with `Wizard::make()` and the list of its steps, which `steps()` sets as well.
Make each step with `Step::make()` and the label its header shows, and pass the step's components to `components()`.
`columns()` sets the columns of a step's components, as [Layout](layout.md) explains, and `statePath()` nests their state under a key, as [Field lifecycle](../forms/field-lifecycle.md#nesting-the-state-under-a-key) explains.
[Component features](components.md) explains the names every schema component has, such as `hidden()`, `disabled()` and `extraAttributes()`.

The header lists the steps, and the user moves between them in the browser.
Back and the header's buttons for earlier steps move without a request.
The last step has no button until `submitAction()` gives it one.

Next sends the current step to your server, which validates only that step's components, and the wizard opens the next step when they pass.
A failed validation keeps the step open and shows its messages.
Enter in a text input of any step but the last asks for the next step as Next does.
The example splits an order into the steps Account, Address and Review, and requires the name with `required()`, which [Validation](../forms/validation.md#requiring-a-value) explains.
Click Next with the name empty, and the Account step stays open and shows its message.
Fill the name and click Next, and the Address step opens.

<Example name="schemas/wizard/simple" />

## Adding a submit button to the last step

`submitAction()` sets what the footer shows on the last step, where Next is hidden.
`cancelAction()` sets what it shows on the first step, where Back is hidden.
A wizard draws neither until you call them.

Pass the result of `template()` to draw your own markup, as [Text](../support/text.md#rendering-a-template-as-a-text) explains, because a plain string shows as text and never as a button.
The example draws a Place order button on the last step and a Back to cart link on the first.

<Example name="schemas/wizard/submit-action" no-preview />

The Place order template draws a button that submits the form holding the wizard, as [Button](../support/button.md#submitting-a-form) explains:

```twig
{# templates/checkout/place_order.html.twig #}
<twig:SylamentSupport:Button type="submit">
    Place order
</twig:SylamentSupport:Button>
```

The Back to cart template draws a link:

```twig
{# templates/checkout/back_to_cart.html.twig #}
<twig:SylamentSupport:Button tag="a" color="gray" :href="path('cart')">
    Back to cart
</twig:SylamentSupport:Button>
```

## Describing a step

`description()` on a step shows a line of text under the step's label in the header.
The example describes each step in one line, and the header shows it under the step's label.

<Example name="schemas/wizard/description" />

## Labeling the steps

`Step::make()` takes the label the header shows for the step.
`hiddenLabel()` on a step hides the label from the user and keeps it for screen readers.
The example hides the label of the Account step, so its header shows the step's number and its description.

<Example name="schemas/wizard/hidden-label" />

| Method | What it does |
| --- | --- |
| `label()` | Names the wizard's list of steps for screen readers |
| `translateLabel()` | Translates the label of a step or the wizard as a key of the `messages` domain, as [Text](../support/text.md#translating-a-text) explains |

## Adding an icon to a step

`icon()` on a step replaces the number its header circle shows with an icon.
`completedIcon()` replaces the check mark the circle shows once the step is completed, which is the icon `components.wizard.completed-step` that [Icons](../styling/icons.md#aliases-of-the-schemas-package) lists.
The example gives each step an icon and replaces the check mark of the Account step with a circled check.
Click Next, and the Account circle shows the circled check.

<Example name="schemas/wizard/icon" />

## Running code around a step's validation

`beforeValidation()` and `afterValidation()` on a step register closures that run on your server when the user clicks Next.
The first runs before the step's components are validated, and the second after they pass.
A failed validation keeps the user on the step and skips `afterValidation()`.
Neither closure runs on the last step, which has no Next.

Throw `Halt`, from `Sylament\Support\Exceptions`, in either closure to keep the user on the step, with no message of its own, as [Action features](../actions/actions.md#halting-or-canceling-the-action) explains.
The example is a Live Component, as [Rendering a schema in a Live Component](../live-components/schemas.md) explains, that takes a `CourierNetwork` service in its constructor.
It halts the Address step when the service knows no courier for the city, so the user stays on that step.

<Example name="schemas/wizard/validation-hooks" no-preview />

<UtilityInjection set="layout" />

## Starting on another step

`startOnStep()` opens the wizard on the step at a position, counting from 1.
It counts the visible steps only, so a step that `hidden()` hides takes no number, as [Component features](components.md#hiding-a-component) explains.
A position outside the steps opens the first.

The steps before it show as completed, and the user can return to them, though Next never validated their components.
The example opens the wizard on the Address step, with the Account step completed.

<Example name="schemas/wizard/start-on-step" />

| Method | What it does |
| --- | --- |
| `persistStepInQueryString()` | Writes the active step's key to the query string under `step`, or the name you pass. A page loaded with that value opens on that step, and the first Live Component round trip before the user changes step can show the step set by `startOnStep()` again. |

## Letting the user skip steps

`skippable()` lets the user open any step from the header, and Next then validates nothing and runs neither `beforeValidation()` nor `afterValidation()`.
`getState()` still validates every step, as [Rendering a schema in a Live Component](../live-components/schemas.md#getting-the-state) explains.
The example makes the wizard skippable, so clicking Review in the header opens that step while the name is empty.

<Example name="schemas/wizard/skippable" />

## Changing the next and previous actions

`nextAction()` and `previousAction()` configure the Next and Back buttons.
Each takes a closure that receives the default `Action` and returns it configured, or returns nothing to keep it.
The example sets an action's `label()` and `icon()` on both buttons, as [Action features](../actions/actions.md#labeling-an-action) and [Icons](../styling/icons.md#naming-an-icon) explain.
Next reads Continue with an arrow after it, and Back reads Go back with an arrow before it.

<Example name="schemas/wizard/actions" />

<UtilityInjection set="layout" extras="Wizard::nextAction" />

<UtilityInjection set="layout" extras="Wizard::previousAction" />

## Hiding the step header

`hiddenHeader()` hides the header, so the labels, descriptions and icons of the steps show nowhere, and the user moves with Back and Next only.
Each step then takes its label as its name for screen readers.
The example hides the header, and the user sees the current step's fields and the buttons.

<Example name="schemas/wizard/hidden-header" />

## Showing the wizard without a container

`contained()` sets whether the wizard sits in one card, which it does by default.
`contained(false)` draws the header in a card of its own, and the step's components and the buttons straight on the page.
The example draws the wizard without a container.

<Example name="schemas/wizard/contained" />
