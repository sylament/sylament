---
description: The trait that builds and sends an action's success, failure, unauthorized and rate-limited notifications through the optional notifications package.
ports:
  - vendor/filament/actions/src/Concerns/CanNotify.php
owns:
  - packages/actions/src/Concerns/CanNotify.php
---
# CanNotify (actions)

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`successNotificationTitle()` / `getSuccessNotificationTitle()` / `successNotification()` / `sendSuccessNotification()`](../../../packages/actions/src/Concerns/CanNotify.php) | [`Concerns/CanNotify.php`](../../../vendor/filament/actions/src/Concerns/CanNotify.php) | done | — | [semantics](#the-override-receives-the-built-notification-and-a-title-decides-the-send) · [diverges](#the-notification-arm-is-a-guarded-soft-integration-not-a-require) · [semantics](#the-titles-are-translated-in-their-getters) |
| [`failureNotificationTitle()` / `getFailureNotificationTitle()` / `failureNotification()` / `sendFailureNotification()`](../../../packages/actions/src/Concerns/CanNotify.php) | [`Concerns/CanNotify.php`](../../../vendor/filament/actions/src/Concerns/CanNotify.php) | done | — | [semantics](#the-override-receives-the-built-notification-and-a-title-decides-the-send) · [diverges](#the-notification-arm-is-a-guarded-soft-integration-not-a-require) · [diverges](#the-warning-arm-also-needs-the-selected-records-access-flag) · [semantics](#the-titles-are-translated-in-their-getters) |
| [`failureNotificationBody()` and the custom-body arm of `getFailureNotificationBody()`](../../../packages/actions/src/Concerns/CanNotify.php) | [`Concerns/CanNotify.php`](../../../vendor/filament/actions/src/Concerns/CanNotify.php) | done | — | [semantics](#a-custom-failure-body-is-html-as-a-notifications-body-is) |
| [`getFailureNotificationNamedInjections()`'s four counting injections](../../../packages/actions/src/Concerns/CanNotify.php) | [`Concerns/CanNotify.php`](../../../vendor/filament/actions/src/Concerns/CanNotify.php) | done | — | [semantics](#the-failure-title-body-and-override-receive-nine-injections) |
| [`getFailureNotificationNamedInjections()`'s five message injections](../../../packages/actions/src/Concerns/CanNotify.php) | [`Concerns/CanNotify.php`](../../../vendor/filament/actions/src/Concerns/CanNotify.php) | done | — | [semantics](#the-failure-title-body-and-override-receive-nine-injections) · [diverges](#a-reported-failure-message-is-escaped-in-a-paragraph-of-its-own) |
| [`missingBulkAuthorizationFailureNotificationMessage()` / `missingBulkProcessingFailureNotificationMessage()` and the message list of `getFailureNotificationBody()`](../../../packages/actions/src/Concerns/CanNotify.php) | [`Concerns/CanNotify.php`](../../../vendor/filament/actions/src/Concerns/CanNotify.php) | done | — | [diverges](#a-reported-failure-message-is-escaped-in-a-paragraph-of-its-own) · [semantics](bulk-action.md#a-keyed-failure-is-listed-by-its-message-and-a-key-with-none-is-counted-and-not-shown) |
| [`unauthorizedNotification()` / `unauthorizedNotificationTitle()` / `getUnauthorizedNotificationTitle()` / `sendUnauthorizedNotification()`](../../../packages/actions/src/Concerns/CanNotify.php) | [`Concerns/CanNotify.php`](../../../vendor/filament/actions/src/Concerns/CanNotify.php) | done | — | [semantics](#the-unauthorized-notification-is-titled-by-the-denials-message) · [diverges](#the-notification-arm-is-a-guarded-soft-integration-not-a-require) |
| [`rateLimitedNotification()` / `rateLimitedNotificationTitle()` / `getRateLimitedNotificationTitle()` / `sendRateLimitedNotification()`](../../../packages/actions/src/Concerns/CanNotify.php) | [`Concerns/CanNotify.php`](../../../vendor/filament/actions/src/Concerns/CanNotify.php) | done | — | [semantics](#the-rate-limited-notification-counts-the-wait-from-the-exceptions-retry-after) · [diverges](#the-notification-arm-is-a-guarded-soft-integration-not-a-require) · [diverges](can-be-rate-limited.md#a-rate-limit-without-the-builder-throws) |
| `successNotificationMessage()` / `failureNotificationMessage()` (deprecated) | [`Concerns/CanNotify.php`](../../../vendor/filament/actions/src/Concerns/CanNotify.php) | skipped | — | [diverges](#the-deprecated-notificationmessage-aliases-are-not-ported) |

## Semantics

### The override receives the built notification, and a title decides the send

`sendSuccessNotification()` and `sendFailureNotification()` run Filament's order: return early when the disable flag is set; build `Notification::make()->success()`, or the failure status with `->persistent()`, and title it; evaluate the `successNotification()` or `failureNotification()` override with that notification injected as `notification`; and `send()` only when the result carries a title.
A `null` return from the override keeps the built notification, and any other return replaces it.
The failure override also receives the failure injections beside `notification`, so a `failureNotification()` closure reads the same counts its title closure does ([below](#the-failure-title-body-and-override-receive-nine-injections)).
Because the title is read after the override runs, an override may title an untitled notification into a send, and a closure returning `$notification->title(null)` suppresses it.
`successNotification(null)` and `failureNotification(null)` are the other way to say *not this one*: they set the disable flag and skip the build outright.
The flash-to-browser step is the notifications package's: [`LiveDeliverySubscriber`](../../../packages/notifications/src/Delivery/LiveDeliverySubscriber.php) turns each flashed entry into a `sy:notification` browser event on a live request, so nothing here dispatches.

### The titles are translated in their getters

`successNotificationTitle()` and `failureNotificationTitle()` take `string|TranslatableInterface|Closure|null`, and each getter translates the evaluated value, so the string `sendSuccessNotification()` and `sendFailureNotification()` hand to the notification, and test with `blank()`, is already the text the sender's request would show.
The notification is stored as that string, so the persistent failure toast keeps the locale of the request that sent it.
A closure given the counting injections may return a message built from them, which is how the bulk actions' failure titles carry their counts.

### The unauthorized notification is titled by the denial's message

The [host](has-actions.md#an-unauthorized-action-is-refused-on-every-live-request) calls `sendUnauthorizedNotification()` with `getAuthorizationResponseWithMessage()`'s denial when it refuses to mount an action with `authorizationNotification()`.
It builds a `danger()`, `persistent()` notification titled by `unauthorizedNotificationTitle()`, evaluated with the denial injected as `response`, else by the denial's [user message](can-be-authorized.md#a-voters-denial-carries-no-message-a-user-reads), never a voter's reason; the `unauthorizedNotification()` override receives `notification` and `response`, `unauthorizedNotification(null)` sends nothing, and an untitled result is not sent, as the other arms behave.
A message rendered as `Markup` is handed to the notification as its string, since `Notification::title()` takes no `Markup`, and the toast sanitizes its title as HTML.
Pinned through a live mount by a user the fixture voter denies: the default notification, a title override reading its denial's key with a body added by the notification override, and a switched-off notification, none mounting the action.

### The rate-limited notification counts the wait from the exception's retry-after

The [host](can-be-rate-limited.md#a-rate-limit-counts-a-minutes-calls-after-the-availability-check-and-before-the-schema) calls `sendRateLimitedNotification()` with Symfony's `RateLimitExceededException` when a call is past its action's limit.
`seconds` counts the whole seconds from the clock to the exception's `getRetryAfter()`, which the fixed window rounds up to a whole second, so a one-minute window can answer 61, and `minutes` rounds them up to whole minutes, as Filament's `TooManyRequestsException` does.
It builds a `danger()` notification titled by `rateLimitedNotificationTitle()`, else by `notifications.throttled.title`, with the body `notifications.throttled.body`, and hands the override `exception`, `minutes`, `notification` and `seconds`; the title closure gets the same injections save `notification`, and `rateLimitedNotification(null)` sends nothing.
As in Filament, it is sent with no title check, since the catalogue's title always fills the notification it builds.
The body's English counts in a plural (`1 second`, `60 seconds`), where Filament's `en` reads `:seconds seconds` whatever the count.

### The failure title, body and override receive nine injections

[`getFailureNotificationNamedInjections()`](../../../packages/actions/src/Concerns/CanNotify.php) returns Filament's nine: the counts `failureCount`, `isAll`, `successCount` and `totalCount`, and the messages `authorizationFailureMessages`, `missingAuthorizationFailureMessageCount`, `processingFailureMessages`, `failureMessages` (the authorization messages, then the processing ones) and `missingProcessingFailureMessageCount`.
`getFailureNotificationTitle()`, `getFailureNotificationBody()` and the `failureNotification()` override all receive them.
The two authorization injections read two properties [`InteractsWithSelectedRecords`](../../../packages/actions/src/Concerns/InteractsWithSelectedRecords.php) declares and [per-record authorization](bulk-action.md#per-record-authorization-leaves-a-denied-record-out-of-records) fills, so they are empty and zero for an action that does not authorize its records one by one.
Each call evaluates the keyed messages' closures again, as Filament's does.

### A custom failure body is HTML, as a notification's body is

`failureNotificationBody()` takes `string|Markup|Template|TranslatableInterface|Closure|null`, evaluated with the nine injections, rendered and translated, and is the body when it has text, whatever messages were reported.
As in Filament, it reaches the toast as HTML, as a string handed to `Notification::body()` does: [`getFailureNotificationBody()`](../../../packages/actions/src/Concerns/CanNotify.php) returns it as one `Markup`, and the toast sanitizes it as it does every body ([notification.md](../notifications/notification.md#the-default-sanitizer-is-stricter-than-the-one-filament-tunes)).
The `authorizationFailureMessages`, `processingFailureMessages` and `failureMessages` injections hand the messages as the reports left them, a string unescaped, so a custom body that joins them escapes each string itself (or joins `Markup` it builds), because only the [default list](#a-reported-failure-message-is-escaped-in-a-paragraph-of-its-own) escapes; a denial's message that names a record would otherwise reach the toast as markup.

## Divergences

### The notification arm is a guarded soft integration, not a `require`

Filament's `filament/actions` **requires** `filament/notifications`, so its `CanNotify` imports `Notification` and calls it unconditionally.
The port cannot copy that edge: `sylament/notifications` requires `sylament/actions` (a notification carries `Action`s in its body), so a `require` back would be a composer cycle.
So the send arm takes the shape the repo reserves for exactly this case, the one [`HasActions`' table branch](has-actions.md#the-table-branch-reaches-tables-through-a-guarded-soft-reference) uses:

- **the guard** — `class_exists(Notification::class)` in front of every use, in the same early return as the disable flag.
  `Notification::class` on an imported name is a compile-time string and autoloads nothing, so in an install without the package the symbol is never resolved and every send method is a chainable no-op.
  The object arms *type* their properties and setter parameters `Notification|Closure|null`, which is inert for the same reason: PHP resolves a property or parameter type lazily, only when a value meets it, and a caller with a `Notification` to pass has the package.
- **the declaration** — `sylament/notifications` is a composer `suggest` on `sylament/actions`, the strongest declaration an optional integration gets.
- **the pin** — a soft reference fails *silently* when it rots (a renamed or moved `Notification` leaves `class_exists()` false and every toast quietly disappears), so it is pinned by a test on a kernel that boots both bundles.

The guard's known limit, stated because it is loud rather than silent: it tests for the *package*, and sending also needs the *bundle* booted, since [`Notification::send()`](../notifications/notification.md) throws unless the instance came from the container.
An application that installs `sylament/notifications` but never registers `SylamentNotificationsBundle` therefore gets a `LogicException` naming that exact fix on the first successful action, instead of a missing toast.
That is the intended trade — a fallback that swallowed it would leave a user with a silently notification-less panel and no signal at all — and no guard can detect an unregistered bundle from inside a trait.

The second limit is the same shape one layer down: with the package installed *and* the bundle registered, `send()` still writes to the flash bag, and `RequestStack::getSession()` throws `SessionNotFoundException` on a request that carries none.
So a successful action on a session-less request — a console command, a stateless API route, an application that never enabled `framework.session` — fails there rather than silently dropping the toast.
Same trade, same reason: a panel application needs a session anyway, and the throw names the missing piece.

### The warning arm also needs the selected-records access flag

Filament's failure notification is `warning()` whenever `successfulSelectedRecordsCount` is non-zero and `danger()` otherwise, chained through `->when()`.
The port sends `warning()` only when `canAccessSelectedRecords()` is also true, written as an `if`/`else` because the port's `Notification` has no `when()`.
The two differ only for an action that does not access selected records yet reports a successful count, such as an ordinary action calling `reportBulkProcessingSuccessfulRecordsCount()`: Filament warns, and the port keeps the failure a `danger()` toast, so a partial-failure status appears only where there is a selection to be partial about.

### A reported failure message is escaped, in a paragraph of its own

Filament builds the message list as `"<p>{$message}</p>"` over the strings a developer or a closure reported, so a message with markup in it reaches the toast as markup.
The port reads each message as human text, as every label is: a string, a translated message and a closure's string are HTML-escaped, a `Markup` (a rendered `Template` included) is kept, and each is wrapped in a `<p>` the port builds.
[`getFailureNotificationBody()`](../../../packages/actions/src/Concerns/CanNotify.php) therefore returns the list as one `Markup`, or `null` when no message has text, and the failure notification takes its string as the body, which the toast sanitizes as it does every body ([notification.md](../notifications/notification.md#the-default-sanitizer-is-stricter-than-the-one-filament-tunes)).
The two `missingBulk*FailureNotificationMessage()` setters add one message each to the list, escaped as the others: a string, a message or a closure, evaluated with `count`, `failureCount`, `isAll`, `total` and `totalCount` for the failures that carried no message, and shown only when that count is not zero.

### The deprecated `*NotificationMessage()` aliases are not ported

Filament's `successNotificationMessage()` and `failureNotificationMessage()` are `@deprecated` one-line forwards to `successNotificationTitle()` and `failureNotificationTitle()`, which the port carries.
The aliases are left out under the policy [can-dispatch-event.md](can-dispatch-event.md#the-deprecated-emit-aliases-are-not-ported) states for every deprecated alias.
