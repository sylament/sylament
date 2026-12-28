---
description: 'Email verification: the contract a user class implements so a panel can ask for a verified address, the prompt and the link that verifies it.'
ports:
  - vendor/filament/filament/src/Auth/Pages/EmailVerification/
  - vendor/filament/filament/src/Auth/Http/Controllers/EmailVerificationController.php
  - vendor/filament/filament/src/Auth/Http/Requests/EmailVerificationRequest.php
  - vendor/filament/filament/src/Auth/Http/Responses/EmailVerificationResponse.php
  - vendor/filament/filament/src/Auth/Http/Responses/Contracts/EmailVerificationResponse.php
owns:
  - packages/panels/src/Models/Contracts/MustVerifyEmail.php
  - packages/panels/src/Auth/Pages/EmailVerification/
  - packages/panels/src/Auth/Http/Controllers/EmailVerificationController.php
  - packages/panels/src/Auth/Http/Responses/EmailVerificationResponse.php
  - packages/panels/src/Auth/Http/Responses/Contracts/EmailVerificationResponse.php
---
# Email verification (panels)

A panel that asks its users to verify their email address reads the answer off the user, through one contract the user class implements.
How the prompt and the link are mounted is the [account pages'](account-pages.md) shared ground, and the panel's own methods are in [authentication.md](authentication.md#surface).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Models\Contracts\MustVerifyEmail`](../../../packages/panels/src/Models/Contracts/MustVerifyEmail.php) | Laravel's `Illuminate\Contracts\Auth\MustVerifyEmail` | done | — | [diverges](#the-contract-changes-the-user-and-saves-nothing) |
| [`Auth\Pages\EmailVerification\EmailVerificationPrompt`](../../../packages/panels/src/Auth/Pages/EmailVerification/EmailVerificationPrompt.php) | [`EmailVerificationPrompt`](../../../vendor/filament/filament/src/Auth/Pages/EmailVerification/EmailVerificationPrompt.php) | in progress | — | [detail](#the-prompt-shows-only-its-title-and-the-link-verifies-nothing) |
| [`EmailVerificationController`](../../../packages/panels/src/Auth/Http/Controllers/EmailVerificationController.php) | [`EmailVerificationController`](../../../vendor/filament/filament/src/Auth/Http/Controllers/EmailVerificationController.php), [`EmailVerificationRequest`](../../../vendor/filament/filament/src/Auth/Http/Requests/EmailVerificationRequest.php) | in progress | — | [detail](#the-prompt-shows-only-its-title-and-the-link-verifies-nothing) |
| [`EmailVerificationResponse`](../../../packages/panels/src/Auth/Http/Responses/EmailVerificationResponse.php) and [its contract](../../../packages/panels/src/Auth/Http/Responses/Contracts/EmailVerificationResponse.php) | [`EmailVerificationResponse`](../../../vendor/filament/filament/src/Auth/Http/Responses/EmailVerificationResponse.php), [its contract](../../../vendor/filament/filament/src/Auth/Http/Responses/Contracts/EmailVerificationResponse.php) | in progress | — | [detail](#the-prompt-shows-only-its-title-and-the-link-verifies-nothing) · [diverges](account-pages.md#where-an-account-page-or-link-lands-is-a-service-behind-a-contract) |
| [`requiresEmailVerification()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php), `isEmailVerificationRequired()`, `emailVerification()`'s `$isRequired`, and the gate Filament builds on them: `emailVerifiedMiddlewareName()`, `getEmailVerifiedMiddlewareName()`, `getEmailVerifiedMiddleware()` | [`HasAuth`](../../../vendor/filament/filament/src/Panel/Concerns/HasAuth.php) | in progress | — | [detail](#nothing-holds-an-unverified-user-back) |
| _rest not audited yet_ | — | — | — | — |

## Details

### The prompt shows only its title, and the link verifies nothing

Both are mounted, the prompt as a page and the link as a controller that answers its response, which redirects.
The prompt neither names the address nor sends another link, and the controller reads no signature and marks nothing.

### Nothing holds an unverified user back

The panel keeps the setting and `isEmailVerificationRequired()` answers it, and no page asks it.

## Divergences

### The contract changes the user and saves nothing

Laravel's `markEmailAsVerified()` writes the row and answers whether it did, and its `sendEmailVerificationNotification()` makes the user send its own email.
Here `markEmailAsVerified()` and `markEmailAsUnverified()` change the object and return nothing, because a Doctrine entity holds no entity manager: the panel saves the change.
The contract has no method that sends an email, because an entity reaches no mailer.
