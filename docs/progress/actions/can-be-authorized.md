---
description: The action trait that answers Filament's authorization API through the application's Symfony voters, and the actions-tier tooltip that shows a denial's message.
ports:
  - vendor/filament/actions/src/Concerns/CanBeAuthorized.php
  - vendor/filament/actions/src/Concerns/HasTooltip.php
owns:
  - packages/actions/src/Concerns/CanBeAuthorized.php
  - packages/actions/src/Concerns/HasTooltip.php
---
# CanBeAuthorized (actions)

[`Sylament\Actions\Concerns\CanBeAuthorized`](../../../packages/actions/src/Concerns/CanBeAuthorized.php) ports Filament's trait onto `Action`: an action asks the application's voters through Symfony's `AuthorizationCheckerInterface::isGranted()`, and every answer is Symfony's `AccessDecision`, support's [`DenyResponse`](../support/deny-response.md) included.
The actions tier's [`HasTooltip`](../../../packages/actions/src/Concerns/HasTooltip.php) composes support's and shows a denial's message in place of the action's own tooltip.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`authorize()` / `authorizeAny()`](../../../packages/actions/src/Concerns/CanBeAuthorized.php) | [`Concerns/CanBeAuthorized.php`](../../../vendor/filament/actions/src/Concerns/CanBeAuthorized.php) | done | — | [semantics](#every-ability-is-asked-with-a-fresh-decision) · [diverges](#the-voters-subject-is-the-record-else-its-class-and-explicit-arguments-replace-it) · [diverges](#an-ability-that-is-an-object-goes-to-the-voters-as-the-attribute) |
| [`isAuthorized()` / `getAuthorizationResponse()`](../../../packages/actions/src/Concerns/CanBeAuthorized.php) | [`Concerns/CanBeAuthorized.php`](../../../vendor/filament/actions/src/Concerns/CanBeAuthorized.php) | done | — | [diverges](#a-closure-answers-a-bool-null-or-a-decision-and-anything-else-throws) · [diverges](#a-voters-denial-carries-no-message-a-user-reads) · [diverges](#a-voters-re-authentication-request-is-dropped) · [detail](action.md#canbehidden-omits-the-tables-visibility-cache) · [semantics](#an-action-asks-the-voters-several-times-per-render) |
| [The host's default answer for an action with no `authorize()` call](../../../packages/actions/src/Concerns/CanBeAuthorized.php) | [`Concerns/CanBeAuthorized.php`](../../../vendor/filament/actions/src/Concerns/CanBeAuthorized.php) | done | — | [semantics](#an-action-with-no-authorize-call-takes-its-hosts-default-answer) |
| [`setAuthorizationChecker()`](../../../packages/actions/src/Concerns/CanBeAuthorized.php) | — | done | — | [diverges](#an-ability-without-securitybundle-throws) |
| [`getAuthorizationResponseWithMessage()` / `authorizationMessage()` / `getAuthorizationMessage()`](../../../packages/actions/src/Concerns/CanBeAuthorized.php) | [`Concerns/CanBeAuthorized.php`](../../../vendor/filament/actions/src/Concerns/CanBeAuthorized.php) | done | — | [diverges](#the-actions-message-replaces-a-denials-its-closure-included) |
| [`getDenialMessage()`](../../../packages/actions/src/Concerns/CanBeAuthorized.php) | [`Authorization/DenyResponse.php`](../../../vendor/filament/support/src/Authorization/DenyResponse.php) (`message()`) | done | — | [diverges](../support/deny-response.md#the-action-evaluates-a-message-closure-not-the-denial) · [semantics](#a-denials-message-closure-is-evaluated-with-the-counts) |
| [`authorizationTooltip()` / `authorizationNotification()` / `hasAuthorizationTooltip()` / `hasAuthorizationNotification()` / `isAuthorizedOrNotHiddenWhenUnauthorized()`](../../../packages/actions/src/Concerns/CanBeAuthorized.php) | [`Concerns/CanBeAuthorized.php`](../../../vendor/filament/actions/src/Concerns/CanBeAuthorized.php) | done | — | [semantics](#an-unauthorized-action-is-hidden-unless-a-tooltip-or-a-notification-shows-its-message) |
| [`getTooltip()`](../../../packages/actions/src/Concerns/HasTooltip.php) (actions tier) | [`Concerns/HasTooltip.php`](../../../vendor/filament/actions/src/Concerns/HasTooltip.php) | done | — | [semantics](#an-unauthorized-action-is-hidden-unless-a-tooltip-or-a-notification-shows-its-message) |
| [`authorizeIndividualRecords()` / `shouldAuthorizeIndividualRecords()` / `getIndividualRecordAuthorizationResponse()`](../../../packages/actions/src/Concerns/CanBeAuthorized.php) | [`Concerns/CanBeAuthorized.php`](../../../vendor/filament/actions/src/Concerns/CanBeAuthorized.php) | done | — | [semantics](#a-record-is-asked-by-its-ability-its-closure-or-its-hosts-resolver) · [diverges](#a-per-record-closure-is-evaluated-not-called-with-the-record) · [bulk-action.md](bulk-action.md#per-record-authorization-leaves-a-denied-record-out-of-records) |
| [`hasAuthorization()`](../../../packages/actions/src/Concerns/CanBeAuthorized.php) | [`Concerns/CanBeAuthorized.php`](../../../vendor/filament/actions/src/Concerns/CanBeAuthorized.php) | done | — | [semantics](#hasauthorization-has-no-reader) |

## Semantics

### An action with no `authorize()` call takes its host's default answer

`getAuthorizationResponse()` asks its host's [`getDefaultActionAuthorizationResponse($this)`](interacts-with-actions.md#the-panel-level-default-hooks-are-on-the-contract) when no `authorize()` call stored an answer, as Filament's does, and allows when the host answers `null` or the action has no host.
The host's answer is read as a closure's is ([diverges](#a-closure-answers-a-bool-null-or-a-decision-and-anything-else-throws)), so a decision no checker filled throws rather than reading as allowed.
An action with its own `authorize()`, even `authorize(true)`, never asks its host.
Pinned through a live render of a host denying every action with a `DenyResponse`: an action with a tooltip shows the host's message, one without is left out, and one answering `authorize(true)` stays enabled.

### Every ability is asked with a fresh decision

`authorize()` and `authorizeAny()` ask `isGranted($ability, $subject, $decision)` once per ability, each with a `new AccessDecision()`, because `AuthorizationChecker::isGranted()` called inside a voter otherwise fills the decision on top of its stack.
The decision's `isGranted` is set from what `isGranted()` returns, so a checker of the application's own that fills no decision still decides.
`authorize()` with several abilities answers the first denied decision, else the last granted one, and `authorizeAny()` the first granted, else the first denied; each is the decision the voters filled, so its votes reach the profiler.
A `BackedEnum` ability is asked as its value and any other `UnitEnum` as its name, inside a list too.
Pinned through a live render signed in as a user the fixture voter grants and one it denies: one ability granted on the record and denied, one no voter supports, any of two abilities against both of them, and a checker that fills no decision.

### An unauthorized action is hidden unless a tooltip or a notification shows its message

[`CanBeHidden::isHidden()`](../../../packages/actions/src/Concerns/CanBeHidden.php) ends with Filament's `! isAuthorizedOrNotHiddenWhenUnauthorized()`, so a denied action with neither `authorizationTooltip()` nor `authorizationNotification()` is hidden, and so is one with either when neither `authorizationMessage()` nor a `DenyResponse` gives it a message.
[`ActionGroup`](../../../packages/actions/src/ActionGroup.php) overrides `isHidden()` and composes no `CanBeAuthorized`, so a group is hidden only when each of its actions is ([action-group.md](action-group.md)).
[`CanBeDisabled::isDisabled()`](../../../packages/actions/src/Concerns/CanBeDisabled.php) adds Filament's three branches past `isHidden()`: an action with a notification stays enabled, so its click mounts it and its host can send the notification; one with a tooltip alone is disabled when denied; any other is enabled, because `isHidden()` has already hidden it when denied.
So only an explicit `isAuthorized()` check keeps an enabled action with a notification from running, which the [host](has-actions.md#an-unauthorized-action-is-refused-on-every-live-request) asks on every live request.
[`CanOpenUrl::getUrl()`](../../../packages/actions/src/Concerns/CanOpenUrl.php) answers `null` for a denied action with a tooltip or a notification, so it renders a button, never a link the browser follows.
The actions tier's [`getTooltip()`](../../../packages/actions/src/Concerns/HasTooltip.php) answers the denial's message, from `getAuthorizationResponseWithMessage()`, in place of the action's own tooltip whenever the action has `authorizationTooltip()`, and support's tooltip otherwise.
Pinned through a live render signed in as a user the fixture voter denies: a plain denied action left out, a tooltip's disabled trigger titled with its message, a notification's enabled trigger, a bare tooltip's action left out, and two denied links rendered as buttons.

### A denial's message closure is evaluated with the counts

`getDenialMessage()` evaluates a `DenyResponse`'s message closure through the action's `evaluate()`, with Filament's five injections, `count` and `failureCount`, `isAll`, `total` and `totalCount`, beside the action's own.
A closure answering `null` falls back as Filament's `message()` does: to the static message, then, for a count or a total above one, to the message for one.
It answers human text, rendered and translated as every human text is; any other answer throws a `LogicException` naming the action.
A plain `AccessDecision` has no message, so it answers `null`.
Pinned through a live render of a tooltip whose denial's message closure prints its count and total.

### A record is asked by its ability, its closure or its host's resolver

`getIndividualRecordAuthorizationResponse()` answers for one selected record, as Filament's does, and [`getIndividuallyAuthorizedSelectedRecords()`](bulk-action.md#per-record-authorization-leaves-a-denied-record-out-of-records) asks it once per record.
A string or enum ability is asked of the voters about the record, with a fresh decision and the enum read as `authorize()` reads it ([semantics](#every-ability-is-asked-with-a-fresh-decision)).
A closure answers for the record, and `authorizeIndividualRecords()` called with `true` hands the record to the host's [`getDefaultActionIndividualRecordAuthorizationResponseResolver($this)`](interacts-with-actions.md#the-panel-level-default-hooks-are-on-the-contract), which answers the same way; with neither, it throws Filament's `LogicException` ("No function was passed to [authorizeIndividualRecords()].").
Either closure's answer is read as `authorize()` reads a closure's ([diverges](#a-closure-answers-a-bool-null-or-a-decision-and-anything-else-throws)), the refusal naming "a record of the action".
`shouldAuthorizeIndividualRecords()` answers whether an ability, a closure or `true` was given, so `false` and `null` leave the selection unfiltered.
Pinned through live calls of a signed-in user: a host's resolver that refuses one record leaves it out of `$records`, a host without one throws, a closure answering a number throws, and an ability the fixture voter denies for one record keeps that record from [`DeleteBulkAction`](delete-action.md#a-denied-record-is-left-out-of-the-delete-and-counted-in-the-failure-body).

### `hasAuthorization()` has no reader

`hasAuthorization()` answers whether any of the five authorization settings was given, as Filament's does.
Filament reads it only in the guards of its `toHtml()` fast paths, which the port [does not have](action.md#the-view-switch-renders-through-twig-templates-not-tohtml-fast-paths), so nothing in the port reads it.

### An action asks the voters several times per render

`isHidden()`, `isDisabled()`, `getUrl()` and `getTooltip()` each ask `isAuthorized()`, and the port has no per-render cache of the answer, where Filament caches it per table render pass ([action.md](action.md#canbehidden-omits-the-tables-visibility-cache)).
Measured on the demo's actions showcase page signed in as its admin, through the profiler's security panel: one page load makes 68 access decisions, 58 for `publish` over eight actions (three in a schema, one row action on five rows), about seven per action, and 10 for `update` over two editable columns on five rows, one per cell.
Each decision is one call into the voters, so a voter that queries a database runs its query about seven times per action and row.

## Divergences

### The voters' subject is the record, else its class, and explicit arguments replace it

Filament hands Laravel's `Gate` the record, else the model class, prepended to the `$arguments` of `authorize()`.
A Symfony voter votes on one subject, so the port asks about the action's record, else its record class as a string (`App\Entity\Post`, which a voter's `supports()` tests with `is_a($subject, Post::class, true)`), and `authorize('publish', $arguments)` passes explicit arguments in place of the record, as given.
An array stays one array subject, so a Filament-style `[$post]` reaches a voter as an array, which a voter expecting a `Post` abstains on, and a decision where every voter abstains is a denial by Symfony's default strategy.
A class-string subject reaches Symfony's voter selection as type `string`, so a voter that narrows `supportsType()` to `Post` abstains on `Post::class`.
Pinned through a live render: the record class asked for an action with no record, and explicit arguments asked in place of a record and alone.

### A closure answers a bool, null or a decision, and anything else throws

Filament casts any answer that is not a `Response` with `(bool)`, so a closure answering an int or an object is allowed.
The port reads `true`, `false`, `null` (denied, as Filament's cast reads it) and an `AccessDecision` whose `isGranted` is set, a `DenyResponse` included; any other answer, such as an int like `VoterInterface::ACCESS_DENIED`, a `Vote` or an `AccessDecision` no checker filled, throws a `LogicException` naming the action at the first evaluation, never read as allowed.
`authorize()` given a number, which is never an ability or a decision, throws at the call.
Pinned through a live render: a closure answering an int, a `Vote` and an undecided `AccessDecision` throws, and one answering `null` leaves its action out.

### An ability that is an object goes to the voters as the attribute

Filament stores an `authorize()` argument that is neither a string nor an array as the answer, so an object passes its `(bool)` cast as allowed.
The port hands any object that is neither a closure nor a decision to `isGranted()` as the attribute, with the subject above, as `#[IsGranted(new Expression(…))]` does, so an `Expression` reaches SecurityBundle's expression voter and an object no voter supports is denied; a list may mix such objects with strings and enums.
Pinned through a live render of an action asking a fixture attribute object that only a voter of its own answers, granting it to one user and denying it to another.

### A per-record closure is evaluated, not called with the record

Filament calls an `authorizeIndividualRecords()` closure, or its host's resolver, with the record as its one argument, so any parameter name receives it.
The port evaluates either through the action's `evaluate()`, with the record injected as `record` and by its class, so a parameter receives it when named `$record` or typed with the record's own class, not a parent or an interface, and the action's other injections (`$action`, `$table`) reach the closure as well.
Pinned through a live call whose host resolver takes the record under another name, typed with its class.

### A voter's denial carries no message a user reads

A Laravel policy may deny with a message; a Symfony voter returns a vote, whose reasons are developer text (`RoleVoter`'s "The user doesn't have ROLE_ADMIN.", an expression's source).
So a string ability's denial is a plain `AccessDecision`, for which `getDenialMessage()` answers `null`: a tooltip or a notification on such an action needs `authorizationMessage()`, else the action is hidden.
No shipped code reads `AccessDecision::getMessage()`, which joins the votes' reasons, and PHPStan's `disallowedMethodCalls` refuses a call to it outside `tests/`; no message travels through `Vote::$extraData`.
Pinned through a live render of denied actions with a tooltip and with a notification, which shows the action's message and neither the voter's reason nor "Access Denied".

### A voter's re-authentication request is dropped

A voter's `requestReAuthentication()` asks the firewall to start a fresh sign-in, which the firewall does only for an `AccessDeniedException`.
An action's denial throws none, so the request has no effect on an action.

### The action's message replaces a denial's, its closure included

Filament's `getAuthorizationResponseWithMessage()` overwrites a denial's static message with a filled `authorizationMessage()`, and a `DenyResponse`'s message closure, which `message()` asks first, still wins whenever it answers.
The port never changes a decision: for a denial it returns a new `DenyResponse` carrying the action's message, the denial's key, votes and strategy, so the action's message always wins.
A denial with neither that message nor a `DenyResponse` message throws Filament's `LogicException` ("An authorization was denied without a message.").
Pinned through a live render: a `DenyResponse`'s message titles its tooltip, and the action's own message titles it in its place.

### An ability without SecurityBundle throws

Filament's `Gate` always exists.
The checker reaches an action through `setAuthorizationChecker()`, a nullable `#[Required]` setter that receives `null` in a kernel without SecurityBundle, such as the docs site's.
There `true`, `false`, a decision and a closure still answer, and a string, an enum or an object ability throws a `LogicException` naming `symfony/security-bundle` at its first evaluation, the first render or live call, never allowing or denying in silence.
`authorizeIndividualRecords()` with an ability throws the same when it asks about its first record.
Pinned on the root suite's kernel by an action whose checker was taken away, through a live render, and on the docs kernel by [`KernelTest`](../../../tests/Website/KernelTest.php).
