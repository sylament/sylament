---
description: 'Email verification: the contract a user class implements so a panel can ask for a verified address, the gate that holds a user without one, the prompt and the link that verifies it.'
ports:
  - vendor/filament/filament/src/Auth/Pages/EmailVerification/
  - vendor/filament/filament/src/Auth/Http/Controllers/EmailVerificationController.php
  - vendor/filament/filament/src/Auth/Http/Requests/EmailVerificationRequest.php
  - vendor/filament/filament/src/Auth/Http/Responses/EmailVerificationResponse.php
  - vendor/filament/filament/src/Auth/Http/Responses/Contracts/EmailVerificationResponse.php
owns:
  - packages/panels/src/Models/Contracts/MustVerifyEmail.php
  - packages/panels/src/EventListener/RequireVerifiedEmailListener.php
  - packages/panels/src/Auth/Pages/EmailVerification/
  - packages/panels/src/Auth/Http/Controllers/EmailVerificationController.php
  - packages/panels/src/Auth/Http/Responses/EmailVerificationResponse.php
  - packages/panels/src/Auth/Http/Responses/Contracts/EmailVerificationResponse.php
---
# Email verification (panels)

A panel that asks its users to verify their email address reads the answer off the user, through one contract the user class implements, and holds a user without a verified address at the prompt.
How the prompt and the link are mounted is the [account pages'](account-pages.md) shared ground, and the panel's own methods are in [authentication.md](authentication.md#surface).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Models\Contracts\MustVerifyEmail`](../../../packages/panels/src/Models/Contracts/MustVerifyEmail.php) | Laravel's `Illuminate\Contracts\Auth\MustVerifyEmail` | done | — | [diverges](#the-contract-changes-the-user-and-saves-nothing) |
| [`Auth\Pages\EmailVerification\EmailVerificationPrompt`](../../../packages/panels/src/Auth/Pages/EmailVerification/EmailVerificationPrompt.php) | [`EmailVerificationPrompt`](../../../vendor/filament/filament/src/Auth/Pages/EmailVerification/EmailVerificationPrompt.php) | in progress | — | [detail](#the-prompt-shows-only-its-title-and-the-link-verifies-nothing) |
| [`EmailVerificationController`](../../../packages/panels/src/Auth/Http/Controllers/EmailVerificationController.php) | [`EmailVerificationController`](../../../vendor/filament/filament/src/Auth/Http/Controllers/EmailVerificationController.php), [`EmailVerificationRequest`](../../../vendor/filament/filament/src/Auth/Http/Requests/EmailVerificationRequest.php) | in progress | — | [detail](#the-prompt-shows-only-its-title-and-the-link-verifies-nothing) |
| [`EmailVerificationResponse`](../../../packages/panels/src/Auth/Http/Responses/EmailVerificationResponse.php) and [its contract](../../../packages/panels/src/Auth/Http/Responses/Contracts/EmailVerificationResponse.php) | [`EmailVerificationResponse`](../../../vendor/filament/filament/src/Auth/Http/Responses/EmailVerificationResponse.php), [its contract](../../../vendor/filament/filament/src/Auth/Http/Responses/Contracts/EmailVerificationResponse.php) | in progress | — | [detail](#the-prompt-shows-only-its-title-and-the-link-verifies-nothing) · [diverges](account-pages.md#where-an-account-page-or-link-lands-is-a-service-behind-a-contract) |
| The gate: [`RequireVerifiedEmailListener`](../../../packages/panels/src/EventListener/RequireVerifiedEmailListener.php) | Laravel's [`EnsureEmailIsVerified`](../../../vendor/laravel/framework/src/Illuminate/Auth/Middleware/EnsureEmailIsVerified.php), Filament's `verified` middleware | done | — | [semantics](#an-unverified-user-is-held-on-a-page-load-and-on-every-live-request-under-its-path) · [diverges](#the-gate-is-a-request-listener-and-takes-no-middleware-name) · [diverges](#a-guest-signs-in-first-and-a-user-class-without-the-contract-throws) |
| [`requiresEmailVerification()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php), `isEmailVerificationRequired()` and `emailVerification()`'s `$isRequired` | [`HasAuth`](../../../vendor/filament/filament/src/Panel/Concerns/HasAuth.php) | done | — | [diverges](#the-panels-setting-is-read-on-every-request) |
| `emailVerifiedMiddlewareName()`, `getEmailVerifiedMiddlewareName()` and `getEmailVerifiedMiddleware()` | [`HasAuth`](../../../vendor/filament/filament/src/Panel/Concerns/HasAuth.php) | skipped | — | [diverges](#the-gate-is-a-request-listener-and-takes-no-middleware-name) |
| _rest not audited yet_ | — | — | — | — |

## Details

### The prompt shows only its title, and the link verifies nothing

Both are mounted, the prompt as a page and the link as a controller that answers its response, which redirects.
The prompt neither names the address nor sends another link, and the controller reads no signature and marks nothing.

## Semantics

### An unverified user is held on a page load and on every live request under its path

[`RequireVerifiedEmailListener`](../../../packages/panels/src/EventListener/RequireVerifiedEmailListener.php) runs on `kernel.request` for a panel with `emailVerification()`, after the firewall and [`LivePagePathGuard`](routing.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules) and before UX reads the props.
It asks the page through a static flag, `isEmailVerificationRequired($panel)`: a page and a resource answer the panel's setting, a resource page its resource's, and an override opens one of them, or asks on a panel that does not.
A verified user passes; an unverified one is redirected to the prompt, a live request through UX's redirect header.

A live request names a component and no page, so the listener matches the path it runs under as a page load on the request's host, as Livewire runs a page's middleware again on its updates.
So props a page handed out while its user was verified are refused once the user is not.
A path no page answers, as on a host its panel is not served on, asks the panels it lies under, so a failed match holds the user rather than letting them through.
The global search and the user menu post [under their panel's home path](global-search.md#the-field-posts-under-its-panels-home-path) whatever page draws them, so they ask the panel's setting, never the home page's flag: a dashboard that opens to everyone would otherwise open the search over every resource with it.
A resource that alone asks, on a panel that does not, is therefore still found by the search, and its pages hold the user.

These stay open: the login, registration and password reset pages, the prompt, and every route that names no page, which are the links, the logout, the home route's redirect and [the panel's own routes](routing.md#a-routes-closure-builds-on-symfonys-routingconfigurator-and-mounts-before-the-pages).
A route of a new page a guest or an unverified user needs is added to the listener's list, because one mounted without its page would escape the gate and say nothing.
The profile page asks like any page.
A decorated page is asked as the class the panel lists, [as for its slug](page.md#a-decorated-page-swaps-the-behavior-and-keeps-the-originals-name-route-and-props).

On a page load, never on a live request, the listener keeps the URL as the firewall's target path, as Laravel's `Redirect::guest()` keeps the intended one, and the opened link [returns there](account-pages.md#where-an-account-page-or-link-lands-is-a-service-behind-a-contract).

## Divergences

### The gate is a request listener and takes no middleware name

Filament puts Laravel's `verified` middleware on each route whose page asks for a verified address, and `emailVerifiedMiddlewareName()` names another one in its place.
[A route middleware has no counterpart](resource.md#route-middleware-is-the-applications-firewall-and-path-rules) here, so one listener asks every page, and neither the name nor its getters, the panel's, a page's or a resource's, are ported.
It is a service only on a kernel with SecurityBundle, since it reads the firewall's user and writes its target path.

### The panel's setting is read on every request

Filament reads `emailVerification()`'s `$isRequired` once, as it registers the routes; here the gate evaluates it on each request, so a closure may answer differently from one request to the next.
`requiresEmailVerification()` on a panel without `emailVerification()` asks nothing, because the panel has no prompt to send a user to, where Filament fails on the missing route.

### A guest signs in first, and a user class without the contract throws

Laravel's middleware sends a guest to the prompt as well, and lets through a user whose class implements no `MustVerifyEmail`.
Here a page that asks for a verified address refuses a guest with security-core's `AccessDeniedException`, so the firewall's entry point sends them to sign in, on a panel no `access_control` rule covers too.
A user class without the contract throws a `LogicException` naming the interface, because a panel that asks and cannot be answered would read as one that checks.

### The contract changes the user and saves nothing

Laravel's `markEmailAsVerified()` writes the row and answers whether it did, and its `sendEmailVerificationNotification()` makes the user send its own email.
Here `markEmailAsVerified()` and `markEmailAsUnverified()` change the object and return nothing, because a Doctrine entity holds no entity manager: the panel saves the change.
The contract has no method that sends an email, because an entity reaches no mailer.
