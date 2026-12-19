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
The port hashes, with `sha256`, a keyed encoding of what the server resolved of the called action and never what the client wrote into a frame's arguments or context: the host class; the called action's name, and, when its root is the record or column action the host's `resolveTableAction()` bound a row to, that row's key; and the signed-in user's identifier, else the main request's `getClientIp()`.
The root is the called action itself, or, for an action nested in another's modal, the action at the bottom of the parents [`prepareModalAction()`](can-open-modal.md#a-modals-actions-take-their-parents-table) chained, which the developer declared.
The mounted stack beneath the called action is no part of the key, because the client shapes it: a schema component's action resolves under any parent once its schema is cached, and has no parent of its own, so the action mounted over another action's modal, a field's action in a row action's modal included, or nested under itself, is its own root and shares one bucket.
Two actions of one host that share a name therefore share one window, whichever modal opens them, one per row when their root is a row or column action.
A row or column action's limit is per record, as Filament's is: the host's `resolveTableAction()` binds a client's key only to a record or column action, and only to a row its table lists, so picking among them is that limit's meaning, not a way around it.
The row's key is the one its table mints for it, never the spelling the client sent, so two spellings that name one row, a decimal's `1.5` and `1.50`, count as that one row.
The host [keeps the key of the row it binds](has-actions.md#a-client-supplied-record-key-is-type-checked-before-the-lookup), as the table mints it, with the action it binds it to, and hands it to the limiter for that action and each action nested under it, so the bucket is that row even where the action's own `record(fn (array $arguments) => …)` closure reads another, as a grouped record action's may, whose row is bound to its group.
An action nested in a row or column action's modal counts per row too, as Filament's does, whose key holds the parent's frame: its key holds its root's bound row, minted when the root's frame resolves, before the action runs, so a delete in a row edit's modal is counted while its row still exists.
No action's context or record is part of the key: not a nested action's own `recordKey`, which is [read off its record alone](action.md#getcontext-drops-the-record-model-gate) and names no row of a composite key, nor a record its own `record(fn (array $arguments) => …)` closure reads off the frame's arguments, nor one a modal between it and its root reads off its own, any of which would open a fresh bucket per record the client names.
Any other action is limited by its name alone, whatever record it holds: an action outside any table, and a table action that is no row or column action, such as a header or toolbar action, one sharing a record action's name included, with every action nested under it.
There the client still chooses the record, through the arguments a `record(fn (array $arguments) => …)` closure reads ([has-actions.md](has-actions.md#a-root-frames-record-key-is-compared-with-the-key-its-action-mints-and-binds-nothing)), so a record there would open a fresh bucket per record its arguments can name; a record action of a host without a table, and a header or toolbar action reading its record off its arguments, therefore share one bucket across their records.
Behind a proxy, the application's `framework.trusted_proxies` decides which address `getClientIp()` answers; with no current request the key has no address.
Pinned by `CanBeRateLimitedTest.php` through live requests: two rows of each composite key flavor, for a row action, for a column's action and for an action nested in a row action's modal, two spellings of one decimal-keyed row's key for a row action, a grouped row action naming either record through its own arguments, called under one row and then the other, two records a host without a table takes from an action's arguments, two records a table's header action, and a toolbar action sharing a row action's name, take from their own arguments, over a composite key and over one generated id, two rows an action nested under one row action takes from its own arguments and two an action two modals deep takes from the arguments of the modal between, each over a composite key and over one generated id and called under one row and then the other, a field's action in a row action's modal open on two rows, one user on two addresses and two users on one, two guests on two addresses, a forged argument and context entry, and a schema component's action called at the root, over another action's modal and under itself.

### The storage and the lock are the application's builder configuration

Laravel's limiter increments a counter atomically in the application's cache; the port builds no limiter, pool or lock of its own.
`ActionRateLimiter` takes `RateLimiterBundle`'s `limiter_builder` service, whose storage is the pool `framework.rate_limiter.builder` names, by default `cache.rate_limiter` (a child of `cache.app`), and whose lock is the default lock factory when `symfony/lock` is installed (`lock_factory: auto`).
Without a lock, a fixed window reads its state and then writes it, so concurrent calls can overshoot the limit; installing `symfony/lock` closes that.

### A rate limit without the builder throws

`symfony/rate-limiter` is a `suggest` of actions, and FrameworkBundle registers `RateLimiterBundle` whenever the package is installed.
Without the package, or with `framework.rate_limiter: false`, `limiter_builder` does not exist, the bundle hands `ActionRateLimiter` `null` (`nullOnInvalid()`), and the first call of an action with a limit throws a `LogicException` naming the package and the setting ([the guarded optionals](../../internals/dependencies.md#the-guarded-optionals-and-their-pins)); an action without a limit never asks the limiter.
Filament's `TooManyRequestsException`, an `HttpException` of `danharrin/livewire-rate-limiting`, becomes Symfony's `RateLimitExceededException`.
