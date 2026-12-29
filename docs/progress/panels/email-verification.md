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
  - packages/panels/templates/partials/EmailVerificationPrompt/
---
# Email verification (panels)

A panel that asks its users to verify their email address reads the answer off the user, through one contract the user class implements, and holds a user without a verified address at the prompt.
How the prompt and the link are mounted is the [account pages'](account-pages.md) shared ground, and the panel's own methods are in [authentication.md](authentication.md#surface).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Models\Contracts\MustVerifyEmail`](../../../packages/panels/src/Models/Contracts/MustVerifyEmail.php) | Laravel's `Illuminate\Contracts\Auth\MustVerifyEmail` | done | — | [diverges](#the-contract-changes-the-user-and-saves-nothing) |
| [`Auth\Pages\EmailVerification\EmailVerificationPrompt`](../../../packages/panels/src/Auth/Pages/EmailVerification/EmailVerificationPrompt.php): `content()`, `getVerifiable()`, the title and the heading | [`EmailVerificationPrompt`](../../../vendor/filament/filament/src/Auth/Pages/EmailVerification/EmailVerificationPrompt.php) | done | — | [semantics](#the-prompt-names-the-address-and-holds-the-link-that-sends-another-email) |
| `mount()` | the same | done | — | [diverges](#a-guest-is-refused-the-prompt-and-the-gate-sends-a-verified-user-on-from-it) |
| `resendNotificationAction()`, `getRateLimitedNotification()`, and [`Resend.html.twig`](../../../packages/panels/templates/partials/EmailVerificationPrompt/Resend.html.twig), the line that holds the action | the same, over `WithRateLimiting` | done | — | [semantics](#the-prompt-names-the-address-and-holds-the-link-that-sends-another-email) · [diverges](account-pages.md#an-attempt-counts-by-address-and-by-whom-it-is-about) |
| `sendEmailVerificationNotification()` | the same | done | — | [account-emails.md](account-emails.md#one-method-sends-every-verification-email) |
| `getLayoutData()`'s `hasDatabaseNotifications` | the same | blocked | database notifications | [simple-page.md](simple-page.md#the-simple-layouts-strip-holds-a-signed-in-users-live-menu-and-a-guests-ordinary-one) |
| [`EmailVerificationController`](../../../packages/panels/src/Auth/Http/Controllers/EmailVerificationController.php) | [`EmailVerificationController`](../../../vendor/filament/filament/src/Auth/Http/Controllers/EmailVerificationController.php), [`EmailVerificationRequest`](../../../vendor/filament/filament/src/Auth/Http/Requests/EmailVerificationRequest.php) | done | — | [semantics](#a-link-verifies-the-address-it-was-signed-for-and-no-other) · [diverges](#a-refused-link-answers-404-403-or-429) |
| [`EmailVerificationResponse`](../../../packages/panels/src/Auth/Http/Responses/EmailVerificationResponse.php) and [its contract](../../../packages/panels/src/Auth/Http/Responses/Contracts/EmailVerificationResponse.php) | [`EmailVerificationResponse`](../../../vendor/filament/filament/src/Auth/Http/Responses/EmailVerificationResponse.php), [its contract](../../../vendor/filament/filament/src/Auth/Http/Responses/Contracts/EmailVerificationResponse.php) | done | — | [diverges](account-pages.md#where-an-account-page-or-link-lands-is-a-service-behind-a-contract) |
| The gate: [`RequireVerifiedEmailListener`](../../../packages/panels/src/EventListener/RequireVerifiedEmailListener.php) | Laravel's [`EnsureEmailIsVerified`](../../../vendor/laravel/framework/src/Illuminate/Auth/Middleware/EnsureEmailIsVerified.php), Filament's `verified` middleware | done | — | [semantics](#an-unverified-user-is-held-on-a-page-load-and-on-every-live-request-under-its-path) · [diverges](#the-gate-is-a-request-listener-and-takes-no-middleware-name) · [diverges](#a-guest-signs-in-first-and-a-user-class-without-the-contract-throws) |
| [`requiresEmailVerification()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php), `isEmailVerificationRequired()` and `emailVerification()`'s `$isRequired` | [`HasAuth`](../../../vendor/filament/filament/src/Panel/Concerns/HasAuth.php) | done | — | [diverges](#the-panels-setting-is-read-on-every-request) |
| `emailVerifiedMiddlewareName()`, `getEmailVerifiedMiddlewareName()` and `getEmailVerifiedMiddleware()` | [`HasAuth`](../../../vendor/filament/filament/src/Panel/Concerns/HasAuth.php) | skipped | — | [diverges](#the-gate-is-a-request-listener-and-takes-no-middleware-name) |

## Semantics

### An unverified user is held on a page load and on every live request under its path

[`RequireVerifiedEmailListener`](../../../packages/panels/src/EventListener/RequireVerifiedEmailListener.php) runs on `kernel.request` for a panel with `emailVerification()`, after the firewall and [`LivePagePathGuard`](live-route.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules) and before UX reads the props.
It asks the page through a static flag, `isEmailVerificationRequired($panel)`: a page and a resource answer the panel's setting, a resource page its resource's, and an override opens one of them, or asks on a panel that does not.
A verified user passes; an unverified one is redirected to the prompt, a live request through UX's redirect header.

A live request names a component and no page, so the listener matches the path it runs under as a page load on the request's host, as Livewire runs a page's middleware again on its updates.
So props a page handed out while its user was verified are refused once the user is not.
The page that answers the path there is the one that handed the props out, because [the guard refuses a live request whose props name another path or panel](live-route.md#a-live-request-runs-only-where-its-own-panel-answers-its-pages-path) before the listener runs.
Where no page answers it, the listener holds the user whatever the panel's setting, because the page that asks may be the one it cannot find.

The global search and the user menu post [under their panel's home path](global-search.md#the-field-posts-under-its-panels-home-path) whatever page draws them, so they ask the setting of the panel their props name, never the flag of the home page that answers: a dashboard that opens to everyone would otherwise open the search over every resource with it.
They are told by their class, as [the listeners that place them there](live-route.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules) tell them, so an application's own subclass under a name of its own asks the same.
A resource that alone asks, on a panel that does not, is therefore still found by the search, and its pages hold the user.

An application's own live component that keeps UX's route posts under no page's path, so the gate never sees its live requests, as [the path rules never do](live-route.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules): props a verified user was handed still run once the address is unverified again.
Naming the live route in its `#[AsLiveComponent(route:)]` puts it under its page's path, and so under the gate.

These stay open: the login, registration and password reset pages, the prompt, and every route that names no page, which are the links, the logout, the home route's redirect and [the panel's own routes](routing.md#a-routes-closure-builds-on-symfonys-routingconfigurator-and-mounts-before-the-pages).
A route of a new page a guest or an unverified user needs is added to the listener's list, because one mounted without its page would escape the gate and say nothing.
The profile page asks like any page.
A decorated page is asked as the class the panel lists, [as for its slug](page.md#a-decorated-page-swaps-the-behavior-and-keeps-the-originals-name-route-and-props).

On a page load, never on a live request, the listener keeps the URL as the firewall's target path, as Laravel's `Redirect::guest()` keeps the intended one, and the opened link [returns there](account-pages.md#where-an-account-page-or-link-lands-is-a-service-behind-a-contract).

### The prompt names the address and holds the link that sends another email

The page reads the signed-in user through `getVerifiable()` and names the address the link was sent to, `getEmailForVerification()`.
An override may answer any `MustVerifyEmail`, as in Filament, and "Resend it" throws for one that is no user, because the link is signed for a user.
Opening it sends nothing: the first email is sent by the page that registered the user or changed the address.
"Resend it" is `resendNotificationAction()`, printed inside the sentence before it, so an application changes the link by overriding that method.
The two keep Filament's two catalogue keys, and the period stays part of the action's label.

A click counts twice, first by the client's address and then by the user, two a minute each, and one past either limit shows Filament's notification with the seconds to wait.
`getRateLimitedNotification()` builds it and may answer `null` for none; it takes the seconds, where Filament's takes the exception of the rate-limiting package.

### A link verifies the address it was signed for, and no other

[The panel signs the link](account-pages.md#a-links-path-names-nobody-and-the-panel-chooses-what-the-link-depends-on) under the user's record key and address, and the controller checks it against the user who is signed in, so another user's link and one sent to an address since changed are refused.
It checks twice, as Filament's request does: against the user as the request loaded it, and again [once the row is locked and read again](account-pages.md#a-transaction-locks-the-users-row-and-reads-it-again), because another request may have stored a new address in between, which a link to the old one would otherwise mark verified.
`Verified` is dispatched after the commit, and only by the opening that marked the address; a later one lands the user all the same.

## Divergences

### A guest is refused the prompt, and the gate sends a verified user on from it

Filament's `mount()` redirects a guest and a verified user alike to the URL the session kept, else the panel's.
Here the page, its live requests and the link refuse a guest with security-core's `AccessDeniedException`, so the firewall's entry point sends them to sign in, on a panel no `access_control` rule covers too.
A page cannot answer a redirect as it loads, because [a controller renders it](routing.md#a-panel-page-is-rendered-by-a-controller-not-routed-to-directly), so `RequireVerifiedEmailListener` answers for a verified user, with [`EmailVerificationResponse`](account-pages.md#where-an-account-page-or-link-lands-is-a-service-behind-a-contract), which lands them where the opened link would.
A controller of the application's own given as the prompt decides for itself.
A user who verified the address elsewhere and then clicks "Resend it" is sent on the same way, where Filament sends nothing and announces an email.

### A refused link answers 404, 403 or 429

Laravel's `signed` middleware and Filament's request answer 403 to every link they refuse.
Here [the signer's own exceptions](account-pages.md#a-link-holds-only-while-what-it-depends-on-is-unchanged) answer: 404 for a link that is forged, unsigned or signed for another user or address, 403 for an expired one.
A user opens six links a minute, and the next answers 429 with `Retry-After`.
The attempt counts once the signature holds, as in Filament, so another site that points the browser at forged links uses up nothing.
Filament's one limiter counts a user's verification and email-change links together; here each kind counts on its own.

### The gate is a request listener and takes no middleware name

Filament puts Laravel's `verified` middleware on each route whose page asks for a verified address, and `emailVerifiedMiddlewareName()` names another one in its place.
[A route middleware has no counterpart](resource.md#route-middleware-is-the-applications-firewall-and-path-rules) here, so one listener asks every page, and neither the name nor its getters, the panel's, a page's or a resource's, are ported.
It is a service only on a kernel with SecurityBundle, since it reads the firewall's user and writes its target path.

### The panel's setting is read on every request

Filament reads `emailVerification()`'s `$isRequired` once, as it registers the routes; here the gate evaluates it on each request, so a closure may answer differently from one request to the next.
`requiresEmailVerification()` on a panel without `emailVerification()` asks nothing, because the panel has no prompt to send a user to, where Filament fails on the missing route.
[`sylament:check`](panel-checks.md#a-page-that-asks-for-a-verified-address-on-a-panel-that-verifies-none-is-not-gated) reports a panel without it one of whose pages asks for a verified address.

### A guest signs in first, and a user class without the contract throws

Laravel's middleware sends a guest to the prompt as well, and lets through a user whose class implements no `MustVerifyEmail`.
Here a page that asks for a verified address refuses a guest with security-core's `AccessDeniedException`, so the firewall's entry point sends them to sign in, on a panel no `access_control` rule covers too.
A user class without the contract throws a `LogicException` naming the interface, because a panel that asks and cannot be answered would read as one that checks.

### The contract changes the user and saves nothing

Laravel's `markEmailAsVerified()` writes the row and answers whether it did, and its `sendEmailVerificationNotification()` makes the user send its own email.
Here `markEmailAsVerified()` and `markEmailAsUnverified()` change the object and return nothing, because a Doctrine entity holds no entity manager: the panel saves the change.
The contract has no method that sends an email, because an entity reaches no mailer.
