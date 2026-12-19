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
The port hashes, with `sha256`, a keyed encoding of what the server resolved of the called action and never what the client wrote into a frame's arguments or context: the host class; the called action's name, and, when its root action is a table action, the key the root's record mints in `Action::getContext()` (the table's `getRecordKey()`, which only a row or column action mints); and the signed-in user's identifier, else the main request's `getClientIp()`.
The root is the called action itself, or, for an action nested in another's modal, the action at the bottom of the parents [`prepareModalAction()`](can-open-modal.md#a-modals-actions-take-their-parents-table) chained, which the developer declared.
The mounted stack beneath the called action is no part of the key, because the client shapes it: a schema component's action resolves under any parent once its schema is cached, and has no parent of its own, so the action mounted over another action's modal, or nested under itself, is its own root and shares one bucket.
Two actions of one host that share a name therefore share one window, whichever modal opens them, one per row when their root is a row or column action.
A row or column action's limit is per record, as Filament's is: the host's `resolveTableAction()` binds a client's key only to a record or column action, and only to a row its table lists, so picking among them is that limit's meaning, not a way around it.
An action nested in a row or column action's modal counts per row too, as Filament's does, whose key holds the parent's frame: its key holds its root's row, minted through the root's table when the call is counted, which is before the action runs, so a delete in a row edit's modal is counted while its row still exists.
Its own `recordKey` is no part of the key, since it is [read off its record alone](action.md#getcontext-drops-the-record-model-gate) and names no row of a composite key, and neither is a record its own `record(fn (array $arguments) => …)` closure reads off the frame's arguments, nor one a modal between it and its root reads off its own, either of which would open a fresh bucket per record the client names.
Any other action is limited by its name alone, whatever record it holds: an action outside any table, and a table action that is no row or column action, such as a header or toolbar action, whose `getContext()` [mints no key](action.md#getcontext-drops-the-record-model-gate), with every action nested under it.
There the client still chooses the record, through the arguments a `record(fn (array $arguments) => …)` closure reads ([has-actions.md](has-actions.md#a-root-frames-record-key-is-compared-with-the-key-its-action-mints-and-binds-nothing)), so a record there would open a fresh bucket per record its arguments can name; a record action of a host without a table, and a header action reading its record off its arguments, therefore share one bucket across their records.
`getContext()` tells a record action by its name, as Filament's does, so a header or toolbar action that shares a record action's name and holds a record keys by it, as does every action nested under it, and one whose `record()` closure reads that record off its arguments opens a bucket per record a client names.
Behind a proxy, the application's `framework.trusted_proxies` decides which address `getClientIp()` answers; with no current request the key has no address.
Pinned by `CanBeRateLimitedTest.php` through live requests: two rows of each composite key flavor, for a row action, for a column's action and for an action nested in a row action's modal, two records a host without a table takes from an action's arguments, two records a table's header action takes from its own arguments, over a composite key and over one generated id, two rows an action nested under one row action takes from its own arguments and two an action two modals deep takes from the arguments of the modal between, each over a composite key and over one generated id and called under one row and then the other, one user on two addresses and two users on one, two guests on two addresses, a forged argument and context entry, and a schema component's action called at the root, over another action's modal and under itself.

### The storage and the lock are the application's builder configuration

Laravel's limiter increments a counter atomically in the application's cache; the port builds no limiter, pool or lock of its own.
`ActionRateLimiter` takes `RateLimiterBundle`'s `limiter_builder` service, whose storage is the pool `framework.rate_limiter.builder` names, by default `cache.rate_limiter` (a child of `cache.app`), and whose lock is the default lock factory when `symfony/lock` is installed (`lock_factory: auto`).
Without a lock, a fixed window reads its state and then writes it, so concurrent calls can overshoot the limit; installing `symfony/lock` closes that.

### A rate limit without the builder throws

`symfony/rate-limiter` is a `suggest` of actions, and FrameworkBundle registers `RateLimiterBundle` whenever the package is installed.
Without the package, or with `framework.rate_limiter: false`, `limiter_builder` does not exist, the bundle hands `ActionRateLimiter` `null` (`nullOnInvalid()`), and the first call of an action with a limit throws a `LogicException` naming the package and the setting ([the guarded optionals](../../internals/dependencies.md#the-guarded-optionals-and-their-pins)); an action without a limit never asks the limiter.
Filament's `TooManyRequestsException`, an `HttpException` of `danharrin/livewire-rate-limiting`, becomes Symfony's `RateLimitExceededException`.
