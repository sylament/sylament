---
description: The action trait that limits how often an action runs, and the host's limiter that counts its calls through Symfony's RateLimiterBuilder.
ports:
  - vendor/filament/actions/src/Concerns/CanBeRateLimited.php
owns:
  - packages/actions/src/Concerns/CanBeRateLimited.php
  - packages/actions/src/RateLimiting/
---
# CanBeRateLimited (actions)

[`Sylament\Actions\Concerns\CanBeRateLimited`](../../../packages/actions/src/Concerns/CanBeRateLimited.php) ports Filament's trait onto `Action`, and the `@internal` [`ActionRateLimiter`](../../../packages/actions/src/RateLimiting/ActionRateLimiter.php) stands where Filament's host composes `DanHarrin\LivewireRateLimiting\WithRateLimiting`: the [host](has-actions.md) counts a call through it, and it counts through the application's `RateLimiterBuilder`.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`rateLimit()` / `getRateLimit()`](../../../packages/actions/src/Concerns/CanBeRateLimited.php) | [`Concerns/CanBeRateLimited.php`](../../../vendor/filament/actions/src/Concerns/CanBeRateLimited.php) | done | — | [semantics](#a-rate-limit-counts-a-minutes-calls-after-the-availability-check-and-before-the-schema) |
| [`ActionRateLimiter::hit()`](../../../packages/actions/src/RateLimiting/ActionRateLimiter.php) | — | done | — | [diverges](#the-key-holds-what-the-server-resolved-and-names-the-user-before-the-address) · [diverges](#the-storage-and-the-lock-are-the-applications-builder-configuration) · [diverges](#a-rate-limit-without-the-builder-throws) |

## Semantics

### A rate limit counts a minute's calls after the availability check and before the schema

`rateLimit()` takes Filament's number of calls a minute, or a closure answering it, and `getRateLimit()` evaluates it.
The host's `callMountedAction()` applies it in Filament's place: after it merges the call's arguments, checks the root frame's record key and finds every mounted action [available](has-actions.md#an-unauthorized-action-is-refused-on-every-live-request), and before the schema or the body runs.
It calls `RateLimiterBuilder::fixedWindow('sylament_action', $maxAttempts, '1 minute')->create($key)->consume()->ensureAccepted()`, Filament's 60-second decay on Symfony's builder.
Past the limit, `RateLimitExceededException` sends the action's [rate-limited notification](can-notify.md#the-rate-limited-notification-counts-the-wait-from-the-exceptions-retry-after), the call's merged arguments are restored, and the call answers `null` with the action still mounted, as Filament's does: a modal stays open for a later try, and a modal-less action is unmounted by `mountAction()`, as a halted one is.
`null` and `0` mean no limit, as Filament's truthiness check reads them, and the limiter is never asked; a negative limit reaches Symfony's `FixedWindowLimiter`, whose constructor throws an `InvalidArgumentException`.
A closure whose answer changes applies at once, because `consume()` reconfigures a stored window to the current limit (`Window::configure()`).
The limiter reaches the host through the `@internal` `#[Required]` `setActionRateLimiter()`, so a host built with `new` throws a `LogicException` at the first call of an action with a limit.

## Divergences

### The key holds what the server resolved, and names the user before the address

Filament's `WithRateLimiting` keys a call by `sha1()` of the host class, the `json_encode()`d mounted stack without its data, and `request()->ip()`, so an extra argument a client forges onto a frame, or a frame it mounts beneath the action, opens a fresh bucket, and every user behind one address shares one.
The port hashes, with `sha256`, a keyed encoding of what the server resolved of the called action and never what the client wrote into a frame's arguments or context: the host class; the called action's name, and for a table action the key its record mints in `Action::getContext()` (the table's `getRecordKey()`); and the signed-in user's identifier, else the main request's `getClientIp()`.
The stack beneath the called action is no part of the key, because the client shapes it: a schema component's action resolves under any parent once its schema is cached, so the action mounted over another action's modal, or nested under itself, would open a fresh bucket per stack.
Two actions of one host that share a name therefore share one window, whichever modal opens them.
A row or column action's limit is per record, as Filament's is: the host's `resolveTableAction()` binds a client's key only to a record or column action, and only to a row its table lists, so picking among them is that limit's meaning, not a way around it.
Any other action is limited by its name alone, whatever record it holds, because outside a table the client still chooses the record, through the arguments a `record(fn (array $arguments) => …)` closure reads ([has-actions.md](has-actions.md#a-root-frames-record-key-is-compared-with-the-key-its-action-mints-and-binds-nothing)), so a record there would open a fresh bucket per record its arguments can name; a record action of a host without a table therefore shares one bucket across its records.
An action nested in a table action's modal takes its parent's table ([semantics](can-open-modal.md#a-modals-actions-take-their-parents-table)), so it is a table action, and its key holds the key of the record it holds.
That is the row its parent was bound to, so it counts per row, as Filament's does, whose key holds the parent's frame; for a nested action that declares a `record()` closure of its own, it is the record that closure answers, which the frame's arguments may name.
Behind a proxy, the application's `framework.trusted_proxies` decides which address `getClientIp()` answers; with no current request the key has no address.
Pinned by `CanBeRateLimitedTest.php` through live requests: two rows of each composite key flavor, two records a host without a table takes from an action's arguments, one user on two addresses and two users on one, two guests on two addresses, a forged argument and context entry, a schema component's action called at the root, over another action's modal and under itself, and an action nested in a row action's modal under two rows.

### The storage and the lock are the application's builder configuration

Laravel's limiter increments a counter atomically in the application's cache; the port builds no limiter, pool or lock of its own.
`ActionRateLimiter` takes `RateLimiterBundle`'s `limiter_builder` service, whose storage is the pool `framework.rate_limiter.builder` names, by default `cache.rate_limiter` (a child of `cache.app`), and whose lock is the default lock factory when `symfony/lock` is installed (`lock_factory: auto`).
Without a lock, a fixed window reads its state and then writes it, so concurrent calls can overshoot the limit; installing `symfony/lock` closes that.

### A rate limit without the builder throws

`symfony/rate-limiter` is a `suggest` of actions, and FrameworkBundle registers `RateLimiterBundle` whenever the package is installed.
Without the package, or with `framework.rate_limiter: false`, `limiter_builder` does not exist, the bundle hands `ActionRateLimiter` `null` (`nullOnInvalid()`), and the first call of an action with a limit throws a `LogicException` naming the package and the setting ([the guarded optionals](../../internals/dependencies.md#the-guarded-optionals-and-their-pins)); an action without a limit never asks the limiter.
Filament's `TooManyRequestsException`, an `HttpException` of `danharrin/livewire-rate-limiting`, becomes Symfony's `RateLimitExceededException`.
