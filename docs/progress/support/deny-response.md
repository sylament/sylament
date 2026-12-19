---
description: The authorization denial that groups bulk denials by a key and carries the message a user reads, and the helpers that build, read and refuse on every authorization decision.
ports:
  - vendor/filament/support/src/Authorization/DenyResponse.php
owns:
  - packages/support/src/Authorization/
---
# DenyResponse (support)

`Sylament\Support\Authorization\DenyResponse` ports `Filament\Support\Authorization\DenyResponse`.
An authorization closure returns one to deny with a message a user may read; a bulk action's per-record authorization groups its denials by the key and counts each group.
The `@internal` `AccessDecisions` beside it builds the decision actions' and tables' `CanBeAuthorized` answer, from a bool, a closure's answer or the checker, so the two traits narrow and ask alike; it also reads whether a decision was an abstention and builds the refusal a page, a resource or a manager throws, and the `@internal` `AllowedByDefault` is the answer granted to a question no voter had an opinion on.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`DenyResponse`](../../../packages/support/src/Authorization/DenyResponse.php), a denied decision | [`Authorization/DenyResponse.php`](../../../vendor/filament/support/src/Authorization/DenyResponse.php) | done | — | [diverges](#a-denial-is-symfonys-accessdecision-not-laravels-response) |
| [`make()`, `key()`, `getKey()`](../../../packages/support/src/Authorization/DenyResponse.php) | [`Authorization/DenyResponse.php`](../../../vendor/filament/support/src/Authorization/DenyResponse.php) | done | — | — |
| [`getMessageUsing()`, `message()`](../../../packages/support/src/Authorization/DenyResponse.php) | [`Authorization/DenyResponse.php`](../../../vendor/filament/support/src/Authorization/DenyResponse.php) | done | — | [diverges](#the-action-evaluates-a-message-closure-not-the-denial) |
| [`AccessDecisions` — the decision from a bool, a closure's answer or one ability asked of the checker (Sylament-only, `@internal`)](../../../packages/support/src/Authorization/AccessDecisions.php) | — | done | — | [diverges](../actions/can-be-authorized.md#a-closure-answers-a-bool-null-or-a-decision-and-anything-else-throws) · [semantics](../actions/can-be-authorized.md#every-ability-is-asked-with-a-fresh-decision) · [diverges](../tables/has-columns.md#a-columns-authorize-asks-the-voters-and-narrows-a-closures-answer) |
| [`AccessDecisions::abstained()` — whether no voter had an opinion on a decision (Sylament-only, `@internal`)](../../../packages/support/src/Authorization/AccessDecisions.php) | — | done | — | [semantics](#an-abstention-is-read-off-the-votes-of-a-decision-symfonys-manager-filled) |
| [`AccessDecisions::denial()` — the refusal a page, a resource or a manager throws (Sylament-only, `@internal`)](../../../packages/support/src/Authorization/AccessDecisions.php) | — | done | — | [semantics](#a-refusal-wraps-security-cores-accessdeniedexception-and-carries-no-voters-reason) |
| [`AllowedByDefault` — a question no voter had an opinion on, allowed (Sylament-only, `@internal`)](../../../packages/support/src/Authorization/AllowedByDefault.php) | — | done | — | [semantics](#a-default-allowance-holds-symfonys-decision-untouched) |

## Semantics

### An abstention is read off the votes of a decision Symfony's manager filled

`AccessDecisions::abstained()` answers whether no voter had an opinion: the decision's `strategy` is one of the four Symfony ships (`affirmative`, `consensus`, `priority`, `unanimous`), each of which records every vote up to the one it stops on, and its every vote is `VoterInterface::ACCESS_ABSTAIN`, or it has none.
It reads a granted decision the same way, so an application's `allow_if_all_abstain` still counts as an abstention.
`AccessDecisionManager::decide()` sets the `strategy` before it collects a vote, so a decision no manager filled (a decorated checker that ignored the decision it was handed) has none, and a decision of a custom strategy has another name; both read as answered and stand as the checker answered them, failing closed.
A voter that asks the checker inside its own `vote()` adds the inner question's votes to the outer decision (the checker hands the inner call the decision on top of its stack), so a non-abstaining inner vote reads as answered too.

### A default allowance holds Symfony's decision untouched

`AllowedByDefault` is the granted `AccessDecision` a caller answers when it allows an abstention by default; its `decision` is the one Symfony's manager filled, never changed, or `null` when no checker was wired.
The profiler's security panel therefore shows Symfony's own answer to the question (denied, unless the application allows abstentions), and whether an answer was a default allowance is an `instanceof` test.

### A refusal wraps security-core's `AccessDeniedException` and carries no voter's reason

`AccessDecisions::denial()` builds an `AccessDeniedHttpException` whose previous is an `AccessDeniedException` holding the decision, the ability and the subject.
The firewall's exception listener walks the previous chain to the `AccessDeniedException`, so a guest meets the firewall's entry point and a signed-in user its denial handling (`access_denied_handler`, `access_denied_url`, else 403); a kernel without SecurityBundle answers the outer exception's 403, and `PageController` unwraps it from a Twig `RuntimeError`, which it does only for an `HttpExceptionInterface`.
Both exceptions carry Symfony's own "Access Denied." message, never `AccessDecision::getMessage()`, which joins the voters' reasons and which the firewall would copy into its 403.
With debug on, Symfony's debug error page dumps the exception, the decision and its voters' reasons included, as it dumps any exception; with debug off, the error page shows the status alone.

## Divergences

### A denial is Symfony's `AccessDecision`, not Laravel's `Response`

Filament's `DenyResponse` extends Laravel's `Illuminate\Auth\Access\Response`, the answer of a gate or policy.
Sylament's extends `Symfony\Component\Security\Core\Authorization\AccessDecision`, the decision `AuthorizationCheckerInterface::isGranted()` fills with the votes, so a denial a closure returns and one the voters reached are one type, and `isGranted` is `false` from construction.
Its message is human text a user reads, typed `string|TranslatableInterface|Closure` because a value object reaches no translator; `AccessDecision::getMessage()`, which joins the voters' reasons, is developer text no shipped code reads.
A case pins the members of `AccessDecision` the port relies on (`isGranted` with no default, `votes`, `strategy`, `getMessage()`, no constructor), so a Symfony minor that changes them fails there.

### The action evaluates a message closure, not the denial

Filament's `message($count, $total)` calls its closure through the container with `count`, `failureCount`, `isAll`, `total` and `totalCount`.
A value object reaches no `Invoker`, so Sylament's `message()` keeps Filament's signature and answers only the static message, `null` when only a closure was given, and the `@internal` `getMessageClosure()` hands the closure to the action reading the denial, which evaluates it with those five injections and falls back to the static message.
