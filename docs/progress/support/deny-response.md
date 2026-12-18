---
description: The authorization denial that groups bulk denials by a key and carries the message a user reads, and the helper that builds every authorization decision.
ports:
  - vendor/filament/support/src/Authorization/DenyResponse.php
owns:
  - packages/support/src/Authorization/
---
# DenyResponse (support)

`Sylament\Support\Authorization\DenyResponse` ports `Filament\Support\Authorization\DenyResponse`.
An authorization closure returns one to deny with a message a user may read; a bulk action's per-record authorization groups its denials by the key and counts each group.
The `@internal` `AccessDecisions` beside it builds the decision actions' and tables' `CanBeAuthorized` answer, from a bool, a closure's answer or the checker, so the two traits narrow and ask alike.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`DenyResponse`](../../../packages/support/src/Authorization/DenyResponse.php), a denied decision | [`Authorization/DenyResponse.php`](../../../vendor/filament/support/src/Authorization/DenyResponse.php) | done | — | [diverges](#a-denial-is-symfonys-accessdecision-not-laravels-response) |
| [`make()`, `key()`, `getKey()`](../../../packages/support/src/Authorization/DenyResponse.php) | [`Authorization/DenyResponse.php`](../../../vendor/filament/support/src/Authorization/DenyResponse.php) | done | — | — |
| [`getMessageUsing()`, `message()`](../../../packages/support/src/Authorization/DenyResponse.php) | [`Authorization/DenyResponse.php`](../../../vendor/filament/support/src/Authorization/DenyResponse.php) | done | — | [diverges](#the-action-evaluates-a-message-closure-not-the-denial) |
| [`AccessDecisions` — the decision from a bool, a closure's answer or one ability asked of the checker (Sylament-only, `@internal`)](../../../packages/support/src/Authorization/AccessDecisions.php) | — | done | — | [diverges](../actions/can-be-authorized.md#a-closure-answers-a-bool-null-or-a-decision-and-anything-else-throws) · [semantics](../actions/can-be-authorized.md#every-ability-is-asked-with-a-fresh-decision) · [diverges](../tables/has-columns.md#a-columns-authorize-asks-the-voters-and-narrows-a-closures-answer) |

## Divergences

### A denial is Symfony's `AccessDecision`, not Laravel's `Response`

Filament's `DenyResponse` extends Laravel's `Illuminate\Auth\Access\Response`, the answer of a gate or policy.
Sylament's extends `Symfony\Component\Security\Core\Authorization\AccessDecision`, the decision `AuthorizationCheckerInterface::isGranted()` fills with the votes, so a denial a closure returns and one the voters reached are one type, and `isGranted` is `false` from construction.
Its message is human text a user reads, typed `string|TranslatableInterface|Closure` because a value object reaches no translator; `AccessDecision::getMessage()`, which joins the voters' reasons, is developer text no shipped code reads.
A case pins the members of `AccessDecision` the port relies on (`isGranted` with no default, `votes`, `strategy`, `getMessage()`, no constructor), so a Symfony minor that changes them fails there.

### The action evaluates a message closure, not the denial

Filament's `message($count, $total)` calls its closure through the container with `count`, `failureCount`, `isAll`, `total` and `totalCount`.
A value object reaches no `Invoker`, so Sylament's `message()` keeps Filament's signature and answers only the static message, `null` when only a closure was given, and the `@internal` `getMessageClosure()` hands the closure to the action reading the denial, which evaluates it with those five injections and falls back to the static message.
