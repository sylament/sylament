---
description: 'The multi-step layout component: a header stepper, one panel per `Step`, a footer with Back/Next and cancel/submit slots, and per-step validation'
ports:
  - vendor/filament/schemas/src/Components/Wizard.php
  - vendor/filament/schemas/resources/js/components/wizard.js
  - vendor/filament/schemas/resources/css/components/wizard.css
owns:
  - packages/schemas/assets/src/styles/components/wizard.css
  - packages/schemas/src/Components/Wizard.php
  - packages/schemas/templates/partials/Wizard/
---
# Wizard (schemas)

`Sylament\Schemas\Components\Wizard` extends the schemas base [`Component`](component.md) and takes [`Step`](step.md) children; the `sylament--schemas--wizard` controller ships in [schemas-bundle.md](schemas-bundle.md).

The switching itself is client state: the server renders the step `getStartStep()` picks (its `sy-active` panel, the header's `sy-active`/`sy-completed`/`disabled`/status text, the footer slots' `sy-hidden`), and the `sylament--schemas--wizard` Stimulus controller owns every switch after that.
Filament does the same with Alpine, from an `x-data` object plus `x-show`/`x-bind:class` expressions; here the initial state is real markup and the transitions are class toggles UX Live's mutation tracker replays across a morph, so a no-JS page still shows one step with every panel's inputs in the form.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make(array\|Closure $steps = [])`](../../../packages/schemas/src/Components/Wizard.php) | [`Wizard::make()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | — |
| [`steps(array\|Closure)`](../../../packages/schemas/src/Components/Wizard.php) | [`Wizard::steps()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | — |
| [`getSteps(): list<Step>`](../../../packages/schemas/src/Components/Wizard.php) | [`Wizard::getSteps()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | [diverges](#getsteps-is-public-where-filaments-is-protected) |
| [Key derivation (`wizard` / `{statePath}::wizard` / `slug(label)::…`, non-inheritable)](../../../packages/schemas/src/Components/Wizard.php) | [`Wizard::setUp()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | [semantics](#the-key-keeps-filaments-state-path-segment-which-section-drops) · [diverges](#a-wizard-keyed-like-an-earlier-wizard-of-its-schema-takes-a-numbered-key) · [semantics](section.md#a-translated-heading-keys-the-component-as-in-filament) · [diverges](section.md#the-locale-of-a-live-call-is-the-requests-so-a-url-locale-application-prefixes-its-live-route) |
| [`nextStep(int, ?string)` — `#[Exposed]`](../../../packages/schemas/src/Components/Wizard.php) | [`Wizard::nextStep()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | [diverges](#nextstep-fills-the-next-step-through-the-schema-tier-walker) · [semantics](#the-step-index-moves-to-the-next-step-only-after-validation-passes) |
| `nextStep()` refuses an unauthorized Next action | [`Wizard::nextStep()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | blocked | `CanBeAuthorized` | [detail](#nextstep-refuses-no-unauthorized-next-until-canbeauthorized-lands) |
| `nextStep()` skips validating a step whose schema is hidden | [`Wizard::nextStep()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | blocked | schemas' `CanBeHidden` | [detail](#nextstep-validates-every-steps-schema-until-a-schema-can-be-hidden) |
| [`previousStep(int)` — `#[Exposed]`](../../../packages/schemas/src/Components/Wizard.php) | [`Wizard::previousStep()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | [semantics](#previousstep-moves-the-server-index-and-announces-nothing) |
| [`goToStep(string)`](../../../packages/schemas/src/Components/Wizard.php) | [`Wizard::goToStep()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | — |
| [Browser events `sy:next-wizard-step` / `sy:go-to-wizard-step`](../../../packages/schemas/src/Components/Wizard.php) | [`Wizard::nextStep()`/`goToStep()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | [diverges](#a-wizard-step-event-moves-only-the-wizards-of-the-host-that-dispatched-it) |
| [`getNextAction()` / `nextAction()` / `getNextActionName()`](../../../packages/schemas/src/Components/Wizard.php) | [`Wizard::getNextAction()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | [diverges](#the-footer-actions-are-inert-triggers-clicked-through-their-wrapper) · [semantics](#the-default-back-and-next-labels-and-the-step-status-texts-come-from-the-catalogue) |
| [`getPreviousAction()` / `previousAction()` / `getPreviousActionName()`](../../../packages/schemas/src/Components/Wizard.php) | [`Wizard::getPreviousAction()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | [diverges](#the-footer-actions-are-inert-triggers-clicked-through-their-wrapper) · [semantics](#the-default-back-and-next-labels-and-the-step-status-texts-come-from-the-catalogue) |
| `livewireTarget('callSchemaComponentMethod')` on the next action | [`Wizard::getNextAction()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | skipped | — | [diverges](#the-footer-actions-are-inert-triggers-clicked-through-their-wrapper) |
| [`cancelAction()` / `getCancelAction()` / `submitAction()` / `getSubmitAction()`](../../../packages/schemas/src/Components/Wizard.php) | [`Wizard::cancelAction()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | [diverges](#the-footer-slots-take-an-action-a-markup-a-template-a-message-or-a-string-and-the-split-is-resolved-in-php) |
| [`startOnStep()` / `getStartStep()`](../../../packages/schemas/src/Components/Wizard.php) | [`Wizard::getStartStep()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | [diverges](#the-query-string-arm-reads-through-an-injected-requeststack-and-compares-the-absolute-step-key) · [diverges](#a-start-step-outside-the-steps-opens-the-first) |
| [`getStartStepKey(): ?string`](../../../packages/schemas/src/Components/Wizard.php) | — | done | — | [diverges](#getstartstepkey-is-sylament-only) |
| [`persistStepInQueryString()` / `getStepQueryStringKey()` / `isStepPersistedInQueryString()`](../../../packages/schemas/src/Components/Wizard.php) | [`Wizard::persistStepInQueryString()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | [diverges](#the-query-string-arm-reads-through-an-injected-requeststack-and-compares-the-absolute-step-key) · [diverges](#the-query-string-arm-resets-on-the-first-live-round-trip-and-is-left-that-way) · [semantics](#the-query-string-is-written-over-the-entry-with-turbos-history-state-kept) |
| [`skippable()` / `isSkippable()`](../../../packages/schemas/src/Components/Wizard.php) | [`Wizard::skippable()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | — |
| [`hiddenHeader()` / `isHeaderHidden()`](../../../packages/schemas/src/Components/Wizard.php) | [`Wizard::hiddenHeader()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | — |
| [`getCurrentStepIndex()` / `currentStepIndex()`](../../../packages/schemas/src/Components/Wizard.php) | [`Wizard::getCurrentStepIndex()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | — |
| [`CanBeContained` (`contained()`)](../../../packages/support/src/Components/Concerns/CanBeContained.php) | [`support/Concerns/CanBeContained.php`](../../../vendor/filament/support/src/Concerns/CanBeContained.php) | done | — | — |
| [`HasLabel` (the header's `aria-label`)](../../../packages/schemas/src/Components/Concerns/HasLabel.php) | [`Concerns/HasLabel.php`](../../../vendor/filament/schemas/src/Components/Concerns/HasLabel.php) | done | — | — |
| [Per-step validation on the way forward](../../../packages/schemas/src/Components/Wizard.php) | [`Wizard::nextStep()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | [can-be-validated.md](can-be-validated.md#a-components-child-schema-is-keyed-by-that-component-not-by-the-root) |
| [Rendering (`Wizard/index.html.twig`)](../../../packages/schemas/templates/partials/Wizard/index.html.twig) | [`Wizard::toEmbeddedHtml()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | [diverges](#the-server-renders-the-start-step-alpines-x-show-pairs-become-state-classes-and-css) |
| [Styling (`wizard.css`)](../../../packages/schemas/assets/src/styles/components/wizard.css) | [`components/wizard.css`](../../../vendor/filament/schemas/resources/css/components/wizard.css) | done | — | [diverges](#wizard-css-writes-the-x-show-pairs-as-real-rules) |
| Enter inside a non-last step advances instead of submitting | [`Wizard::getAlpineSubmitHandler()` + `Step::formWrapper()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | done | — | [diverges](#alpinesubmithandler-and-formwrapper-are-skipped-their-behavior-is-a-controller-keydown) |
| `alpineSubmitHandler()` / `getAlpineSubmitHandler()` | [`Wizard::alpineSubmitHandler()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | skipped | — | [diverges](#alpinesubmithandler-and-formwrapper-are-skipped-their-behavior-is-a-controller-keydown) |
| Extra Alpine attributes (`HasExtraAlpineAttributes`) | [`support/Concerns/HasExtraAlpineAttributes.php`](../../../vendor/filament/support/src/Concerns/HasExtraAlpineAttributes.php) | skipped | — | [diverges](#extra-alpine-attribute-passthrough-is-not-ported) · [diverges](../support/component-attribute-bag.md#extra-alpine-attributes-are-not-ported) |
| `wire:ignore.self` on the root | [`Wizard::toEmbeddedHtml()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | skipped | — | [diverges](#the-server-renders-the-start-step-alpines-x-show-pairs-become-state-classes-and-css) |
| The `x-ref="stepsData"` hidden input | [`Wizard::toEmbeddedHtml()`](../../../vendor/filament/schemas/src/Components/Wizard.php) | skipped | — | [diverges](#the-server-renders-the-start-step-alpines-x-show-pairs-become-state-classes-and-css) |

## Blocks

An application overrides a block by extending `@!SylamentSchemas/partials/Wizard/index.html.twig`; the step panels are each `Step`'s own partial, so they carry no block here.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `wizard_header` | [`partials/Wizard/index.html.twig`](../../../packages/schemas/templates/partials/Wizard/index.html.twig) | The step header, hidden by `hiddenHeader()` | The `.sy-sc-wizard-header` `<ol>`, inside the shown-header condition | no |
| `wizard_footer` | [`partials/Wizard/index.html.twig`](../../../packages/schemas/templates/partials/Wizard/index.html.twig) | The footer with the previous, cancel, next and submit slots | The `.sy-sc-wizard-footer` `<div>` | no |

## Details

### nextStep() refuses no unauthorized Next until CanBeAuthorized lands

Filament's `nextStep()` returns when `$nextAction->isDisabled() || (! $nextAction->isAuthorized())`, and the port asks `isDisabled()` alone, because `Action` has no `isAuthorized()` until `CanBeAuthorized` is ported ([actions/README.md](../actions/README.md)).
Porting it does not close the gap by itself: Filament's `isDisabled()` answers false for an unauthorized action that has `authorizationNotification()`, so that the action stays enabled and sends its notification ([semantics](../actions/can-be-authorized.md#an-unauthorized-action-is-hidden-unless-a-tooltip-or-a-notification-shows-its-message)), and only the explicit `isAuthorized()` check keeps such a Next from advancing.
When `CanBeAuthorized` lands, `nextStep()` adds Filament's `isAuthorized()` check beside its `isDisabled()` one.

### nextStep() validates every step's schema until a schema can be hidden

Filament's `nextStep()` skips validating the step it leaves when the step's child schema `isDirectlyHidden()`, as a submit of the whole form skips the fields of a hidden schema.
The port's `Schema` has no `hidden()`, because schemas' `CanBeHidden` is an unported row of the [README.md](README.md), so no step's schema can be hidden and `nextStep()` validates each one.
When it lands, `nextStep()` asks `isDirectlyHidden()` before it validates, as Filament does.

## Semantics

### The query string is written over the entry with Turbo's history state kept

The wizard controller writes the step into the URL with `history.replaceState(history.state, …)`, so the entry keeps the state Turbo Drive stamped on it ([spa-mode.md](../panels/spa-mode.md#tabs-and-the-wizard-keep-turbos-history-state-and-a-fragment-link-opts-out-of-drive)).
Filament's script writes `history.replaceState(null, …)` there; under Turbo Drive a `null` state leaves Back restoring the other page's body under this URL, because Drive reads its restoration index and identifier from `history.state`.

### The step index moves to the next step only after validation passes

`nextStep()` writes the current step's index before validation runs and the next step's only after validation passes, so a failing step leaves the server-side index on the step the user could not leave.
Filament does exactly this and it is deliberate on both sides: the index only feeds `goToStep()`'s backwards-or-skippable guard and `getCurrentStepIndex()`, both of which want the furthest step the user was let reach, while the *rendered* step comes from `getStartStep()` and the client's own state.
A `ValidationException` also aborts the whole action, so nothing downstream reads the index that request.

### previousStep() moves the server index and announces nothing

Filament's `previousStep()` ignores an index below 1 or past the last step and otherwise writes the index before it, with no `dispatch()`; the Alpine component moves the view itself and never calls it.
Ours is the same, kept for API parity: the Stimulus controller likewise walks back on its own, so the only thing a `previousStep()` round trip produces is the `callSchemaComponentMethod` result event.

### The key keeps Filament's state-path segment, which Section drops

`Wizard` and [`Step`](step.md) both build their key as Filament does — `{statePath}::wizard` / `slug(label)::{statePath}::wizard-step` — so a wizard in a `statePath('data')` form is keyed `data::wizard`.
`Section`'s key [drops that segment](section.md#the-heading-derived-key-omits-the-state-path-segment); the wizard does not follow it, because the segment is what keeps two same-labeled wizards at different state paths from colliding.

### The default Back and Next labels and the step status texts come from the catalogue

`getPreviousAction()` and `getNextAction()` label their actions with `components.wizard.actions.previous_step.label` and `components.wizard.actions.next_step.label`, handed over as messages the action's label getter translates, and a `previousAction()` or `nextAction()` closure still replaces either.
The header's `Completed` and `Not completed` status texts are the keys `components.wizard.header.step.statuses.completed` and `.upcoming`, rendered by the template and handed to the controller as [its two text values](schemas-bundle.md#template-protocol), so the text the controller writes on every step change is the text the server rendered.

## Divergences

### `getSteps()` is public where Filament's is protected

Filament's `getSteps()` is `array_values(array_filter($this->getChildSchema()->getComponents(), fn ($component) => $component instanceof Step))`, the one list its header, `nextStep()`, `previousStep()`, `goToStep()` and `getStartStep()` index into, so a non-`Step` child shifts no step's number there.
`Wizard::getSteps()` is that list, visible `Step` children re-indexed, and also the one `getStartStepKey()`, the header and the panels read; it is public where Filament's is protected.

### nextStep() fills the next step through the schema-tier walker

The next step's blank fill is `$nextStep->getChildSchema()?->fillStateWithNull()` rather than Filament's `$nextStep->fillStateWithNull()`: the component-tier walker here fills only the component's own path and does not recurse into its children, while the schema-tier one walks every descendant, which is what Filament's does.
A wizard whose Next action is not registered throws a `LogicException` where Filament would call a method on `null`.
The index, key, range and disabled-Next guards are Filament's, and its hidden-schema and authorization guards wait on their prerequisites ([detail](#nextstep-refuses-no-unauthorized-next-until-canbeauthorized-lands) · [detail](#nextstep-validates-every-steps-schema-until-a-schema-can-be-hidden)); Filament also takes both client arguments as `mixed` and returns on a non-integer index, where the port's `int` and `?string` types fail a wrong-typed argument on the type.

### A wizard keyed like an earlier wizard of its schema takes a numbered key

Filament keys two unlabeled, unkeyed wizards under one state path alike (`data::wizard`), so `getComponent()` resolves both to the first and its wizard JS advances both on one `next-wizard-step`.
Here the default key closure keeps that key for the first such wizard and gives each later one the first free `{key}-{n}` (`data::wizard-2`), so the `callSchemaComponentMethod()` request, the event's `key` and the rendered id each name the wizard that asked.
"Earlier" is read up the wizard's ancestors: at each level, the components before it in its container and everything under them, and each ancestor that is a wizard, so a wizard inside a keyless `Grid` beside one in the schema is numbered too, and two wizards that differ by a keyed layout or a repeater item between them already differ in key and are left alone.
The count runs over every earlier wizard, hidden ones included, so a wizard's key never shifts when another's visibility changes.
The `-{n}` suffix is Internal under [stability.md](../../internals/stability.md#rules-that-hold-across-tiers), since it follows where the wizard sits among the others, so an application that finds a wizard by its key (`getComponent()`, `callSchemaComponentMethod()`) or its `id` gives it `key()`.
It walks up the wizard's own ancestors rather than down from the root, because a slot filled by a closure (`belowContent(fn () => [...])`) builds fresh wizards on every walk, and a walk from the root would meet one of those, whose own key would walk again without end.
For the same reason it never searches an ancestor's other child schemas: a slot schema is rebuilt on every call, so the walk cannot tell which of them comes before the one it climbed from, and two same-keyed wizards in two child schemas of one component (a `Section`'s body and its `footer()`, a field's `aboveContent()` and `belowContent()`) still collide.
Each wizard's step keys are left as they are, so two wizards with same-labeled steps still share those steps' keys and ids.

### A wizard step event moves only the wizards of the host that dispatched it

Filament's wizard matches `next-wizard-step` and `go-to-wizard-step` on `$event.detail.key` alone at the window, so two live components on one page whose wizards share a key advance together, and a `goToStep()` in one moves both.
UX Live dispatches a browser event on the host's own element, so the controller's `onNextStepEvent` and `onGoToStepEvent` each first require the event's target to be its closest live root, then match the key.
The events' names are Filament's behind the `sy:` prefix; `sy:go-to-wizard-step` keeps Filament's `key` and `step` details, and `sy:next-wizard-step` carries only `key`, without Filament's `step` and `currentStep`, because the controller advances from its own step index.

### The footer actions are inert triggers, clicked through their wrapper

`getNextAction()`/`getPreviousAction()` are Filament's actions with `liveComponentClickHandlerEnabled(false)` — they render a `button` with no mount wiring of its own — and the click lives on the wrapping `<div>` as `click->sylament--schemas--wizard#requestNextStep` / `#goToPreviousStep`, the shape forms' CheckboxList bulk toggle already uses.
The wrapper is skipped when the action is `disabled()`, so a disabled Next is inert rather than merely styled.
Filament additionally sets `livewireTarget('callSchemaComponentMethod')` on the next action, which scopes Livewire's loading state to that one call; UX Live's loading states are attribute-driven and un-targeted, so the wrapper carries `data-loading="addClass(sy-disabled)"` — the counterpart of Filament's `wire:loading.attr="inert"` on the same element, styled by [`wizard.css`](#wizard-css-writes-the-x-show-pairs-as-real-rules) — and `livewireTarget()` is not set; [actions](../actions/action.md) does not port it either.

The two `modify…ActionUsing` properties are typed `Action|Closure|null` rather than `?Closure`, even though their setters take only a closure: `evaluate()` infers its return type by subtracting `Closure` from the property's union, so a bare `?Closure` would type the result `Closure` and `?? $action` would be dead code to PHPStan.
Widening the property to the closure's own result type is the [house convention](../../internals/php.md#evaluates-generic) for exactly this, and the setter signature still keeps an `Action` from ever being assigned.

### The footer slots take an Action, a Markup, a Template, a message or a string, and the split is resolved in PHP

Filament types `cancelAction()`/`submitAction()` as `string | Htmlable | null` and passes an `Action` through the `Htmlable` arm — its own docs hand the page's form actions straight in.
The `Htmlable` → `Markup` translation cannot carry that, since our `Action` is a `ViewComponent` and not a `Markup`, so the signature names all three, plus a Template, a message and a closure: `string|Markup|Template|TranslatableInterface|Action|Closure|null`.
Filament's getters return the raw property; ours evaluate it, so a closure may return any of the six, render a Template into the Markup it becomes through `HasTemplateRenderer::renderTemplate()`, and translate a message into the string it becomes, which the slot then escapes as it escapes any string.
Because Twig has no `instanceof` test, the split is done in `getExtraTemplateData()`: an `Action` becomes `cancelActionComponent`/`submitActionComponent` for `sy_render_component()`, and a `Markup` (as-is) or a plain string (escaped into a `Markup`) becomes `cancelActionHtml`/`submitActionHtml` for a raw print.
An `Action` handed to a slot is **rendered, not registered** on the Wizard — its click resolves wherever it was defined.

### The query-string arm reads through an injected RequestStack and compares the absolute step key

Filament calls Laravel's `request()` helper; there is no ambient request here, so a nullable `RequestStack` arrives through a `#[Required] setRequestStack()` setter (the `NavigationItem::setEvaluationServices()` shape) and a wizard built with `new` outside the container simply skips the read.
The comparison is `$step->getKey()` — the **absolute** key, which is what Filament's own wizard JS writes into the URL, so unlike `Tabs`' own arm it needs no correction.
The value is read off `query->all()` rather than `query->get()`, exactly as [`Tabs`](tabs.md#the-query-string-arm-compares-the-key-the-url-actually-carries) does: `InputBag::get()` throws on an array-shaped `?step[]=x`, and a hand-edited URL must not take the whole render down.
The server read is the only read: the controller adopts the server's `startStep` on connect and only writes the URL as the step changes.

### The query-string arm resets on the first live round trip, and is left that way

Filament's `wizard.js` reads the URL itself when it initializes, so the step the URL names survives a round trip there.
The port's controller never reads the URL: the server's read goes through `RequestStack::getMainRequest()`, which on a live round trip is the live route's request and carries no `step` key, so the server renders the declared start step.
When the user has not moved since the load, the controller has recorded no change of its own for the morph to keep, because its first paint matched the server's markup, so the first live round trip after a `?step=` load can show the declared start step again; a step the user picked since is a recorded change and survives.
It is recorded rather than fixed for the reason [`Tabs`](tabs.md#the-query-string-arm-resets-on-the-first-live-round-trip-and-is-left-that-way) gives: a bound host property, or a controller that re-asserts the step on `render:finished`, is the fix when a consumer wants it.

### A start step outside the steps opens the first

`getStartStep()` answers `1` for a `startOnStep()` position below 1 or past the last visible step, so the server renders the first step active and `getCurrentStepIndex()` is `0`.
Filament hands the number to `wizard.js`, whose `steps.at(startStep - 1)` reads `startOnStep(0)` as the last step and `startOnStep(9)` as no step at all, while the server marks none.
[`Tabs`](tabs.md)' `getDefaultTab()` in `tabs.js` already falls back to the first tab for a position that names none, and the wizard takes that reading.
The controller needs no change, because the value it adopts is always in range.

### getStartStepKey() is Sylament-only

Filament never needs the key of the initially active step, because Alpine computes the active state client-side from the step list.
The server renders it here (see the render divergence below), so `getStartStepKey()` answers "which step does the server render active" for the `Step` partial's `sy-active` class.
It returns `null` for a wizard with no steps.

### Wizard CSS writes the x-show pairs as real rules

`wizard.css` is vendor's rule set with the `fi-` → `sy-` prefix swap and four deltas, all consequences of the [server-rendered start step](#the-server-renders-the-start-step-alpines-x-show-pairs-become-state-classes-and-css).
Filament shows and hides the completed tick against the number/icon with a pair of `x-show` expressions in the markup; here both live in every header row and the stylesheet does the switching: `&:not(.sy-completed) .sy-sc-wizard-header-step-completed-icon { hidden }` and `&.sy-completed .sy-sc-wizard-header-step-icon, &.sy-completed .sy-sc-wizard-header-step-number { hidden }`.
The two screen-reader-only classes the markup emits get `@apply sr-only` inline (`.sy-sc-wizard-header-step-label-hidden`, `.sy-sc-wizard-header-step-status`) rather than a `sy-sr-only` utility, matching schemas' [`section.css`](styles.md#section-css-adds-the-sr-only-hidden-label-rule).
An inactive panel is `invisible absolute h-0 overflow-hidden p-0` where vendor's is `hidden`, the shape an [inactive tab panel](tab.md#an-inactive-panel-is-hidden-not-removed) takes.
The footer's `& > .sy-disabled { pointer-events-none opacity-70 }` styles the class the Next wrapper's `data-loading="addClass(sy-disabled)"` adds while a request runs ([the footer actions](#the-footer-actions-are-inert-triggers-clicked-through-their-wrapper)).
Two rules move without changing what they match: the upcoming-step label rule, nested in vendor under `:not(.fi-completed)` and then `:not(.fi-active)` (`wizard.css`'s `.fi-sc-wizard-header-step-text` rules), is written as a sibling `&:not(.sy-active):not(.sy-completed)` block, and the completed block sits after the not-completed one; both selectors keep their specificity, and a step is never both completed and active, so neither move changes a rendered label.

### The server renders the start step; Alpine's x-show pairs become state classes and CSS

Filament cloaks the whole wizard (`x-cloak` on the header, the footer and every panel) and paints nothing until Alpine evaluates `x-show`/`x-bind:class` against its `step` variable.
Here the server renders the real state — `sy-active` on the start step's `li` and panel, `sy-completed` on earlier ones, `aria-current="step"`, `disabled` on the header buttons that are not accessible, the status text, and `sy-hidden` on the footer slots that should not show — and the controller toggles those same classes afterwards.
Three consequences:

- the completed tick and the number/icon are **both** in every `li`, shown and hidden by `wizard.css` off the `li`'s `sy-completed` class, where Filament pairs an `x-show` on each; nothing is added or removed from the DOM;
- there is no `x-ref="stepsData"` hidden input carrying a JSON step list — every panel and header row already carries `data-step-key`, which is what the controller reads;
- `wire:ignore.self` has no twin and needs none: UX Live's `ExternalMutationTracker` records the controller's class changes and replays them onto the morphed-in markup, the mechanism support's Section controller already relies on.

A header button is `disabled` for the current step too, not only for later ones — `isStepAccessible()` is `skippable || index < current` on both sides, and Filament's `x-bind:disabled` reads it the same way.

### alpineSubmitHandler() and formWrapper() are skipped; their behavior is a controller keydown

`alpineSubmitHandler(string $handler)` takes a raw Alpine expression, which has no Stimulus twin, and `Step::formWrapper()` exists only to decide whether that handler gets a `<form>` to hang `x-on:submit.prevent` on — a nested `<form>` inside the host's form is invalid HTML regardless.
Both are **skipped**.
What they buy the user — Enter inside a step advancing rather than submitting the whole form — is kept as controller behavior instead: a `keydown` Enter from a text-like `<input>` inside the active step calls `requestNextStep()` unless the step is the last, where the enclosing form's implicit submission proceeds.
This is a **divergence in reach**, not only in mechanism: Filament wires the handler only in its page and modal wizards, so a Wizard inside a custom Filament form submits the whole form on Enter, while every Wizard here advances.

### Extra Alpine attribute passthrough is not ported

Filament composes `HasExtraAlpineAttributes`, letting a caller hang arbitrary `x-*` attributes on the wizard root.
There is no Alpine here and the wiring the wizard needs is the Stimulus controller, so the trait is **skipped** — the standing decision across this package.
`extraAttributes()` still passes anything a caller wants onto the same element.
