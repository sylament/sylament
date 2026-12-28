---
description: 'The profile page a panel offers with `profile()`, and the two links of `emailChangeVerification()` that confirm or block a new email address.'
ports:
  - vendor/filament/filament/src/Auth/Pages/EditProfile.php
  - vendor/filament/filament/resources/views/auth/
  - vendor/filament/filament/src/Auth/Http/Controllers/EmailChangeVerificationController.php
  - vendor/filament/filament/src/Auth/Http/Controllers/BlockEmailChangeVerificationController.php
  - vendor/filament/filament/src/Auth/Http/Requests/EmailChangeVerificationRequest.php
  - vendor/filament/filament/src/Auth/Http/Requests/BlockEmailChangeVerificationRequest.php
  - vendor/filament/filament/src/Auth/Http/Requests/Concerns/CanConsumeEmailChangeVerification.php
  - vendor/filament/filament/src/Auth/Http/Responses/EmailChangeVerificationResponse.php
  - vendor/filament/filament/src/Auth/Http/Responses/BlockEmailChangeVerificationResponse.php
  - vendor/filament/filament/src/Auth/Http/Responses/Contracts/EmailChangeVerificationResponse.php
  - vendor/filament/filament/src/Auth/Http/Responses/Contracts/BlockEmailChangeVerificationResponse.php
owns:
  - packages/panels/src/Auth/Pages/EditProfile.php
  - packages/panels/src/Auth/Http/Controllers/EmailChangeVerificationController.php
  - packages/panels/src/Auth/Http/Controllers/BlockEmailChangeVerificationController.php
  - packages/panels/src/Auth/Http/Responses/EmailChangeVerificationResponse.php
  - packages/panels/src/Auth/Http/Responses/BlockEmailChangeVerificationResponse.php
  - packages/panels/src/Auth/Http/Responses/Contracts/EmailChangeVerificationResponse.php
  - packages/panels/src/Auth/Http/Responses/Contracts/BlockEmailChangeVerificationResponse.php
---
# The profile page (panels)

The page behind a panel's `profile()`, on which signed-in users edit their own account, and the two links of `emailChangeVerification()`: one completes a change of the email address, the other, sent to the old address, blocks it.
How they are mounted and what they work on is the [account pages'](account-pages.md) shared ground, and the panel's own methods are in [authentication.md](authentication.md#surface).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Auth\Pages\EditProfile`](../../../packages/panels/src/Auth/Pages/EditProfile.php) and its view | [`EditProfile`](../../../vendor/filament/filament/src/Auth/Pages/EditProfile.php), [`edit-profile.blade.php`](../../../vendor/filament/filament/resources/views/auth/pages/edit-profile.blade.php) | in progress | — | [detail](#the-profile-page-shows-only-its-title) |
| [`simpleProfilePage()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php), `isProfilePageSimple()`, and `profile()`'s `$isSimple` | [`HasAuth`](../../../vendor/filament/filament/src/Panel/Concerns/HasAuth.php) | in progress | — | [detail](#the-profile-page-shows-only-its-title) |
| [`EmailChangeVerificationController`](../../../packages/panels/src/Auth/Http/Controllers/EmailChangeVerificationController.php) | [`EmailChangeVerificationController`](../../../vendor/filament/filament/src/Auth/Http/Controllers/EmailChangeVerificationController.php), [`EmailChangeVerificationRequest`](../../../vendor/filament/filament/src/Auth/Http/Requests/EmailChangeVerificationRequest.php), [`CanConsumeEmailChangeVerification`](../../../vendor/filament/filament/src/Auth/Http/Requests/Concerns/CanConsumeEmailChangeVerification.php) | in progress | — | [detail](#the-email-change-links-change-nothing) |
| [`BlockEmailChangeVerificationController`](../../../packages/panels/src/Auth/Http/Controllers/BlockEmailChangeVerificationController.php) | [`BlockEmailChangeVerificationController`](../../../vendor/filament/filament/src/Auth/Http/Controllers/BlockEmailChangeVerificationController.php), [`BlockEmailChangeVerificationRequest`](../../../vendor/filament/filament/src/Auth/Http/Requests/BlockEmailChangeVerificationRequest.php) | in progress | — | [detail](#the-email-change-links-change-nothing) |
| [`EmailChangeVerificationResponse`](../../../packages/panels/src/Auth/Http/Responses/EmailChangeVerificationResponse.php), [`BlockEmailChangeVerificationResponse`](../../../packages/panels/src/Auth/Http/Responses/BlockEmailChangeVerificationResponse.php) and their [contracts](../../../packages/panels/src/Auth/Http/Responses/Contracts) | [`EmailChangeVerificationResponse`](../../../vendor/filament/filament/src/Auth/Http/Responses/EmailChangeVerificationResponse.php), [`BlockEmailChangeVerificationResponse`](../../../vendor/filament/filament/src/Auth/Http/Responses/BlockEmailChangeVerificationResponse.php) | in progress | — | [detail](#the-email-change-links-change-nothing) · [diverges](account-pages.md#where-an-account-page-or-link-lands-is-a-service-behind-a-contract) |
| _rest not audited yet_ | — | — | — | — |

## Details

### The profile page shows only its title

The page is mounted at its slug, `/profile`, under `auth.profile`, stays out of the navigation and of discovery, and has no form, so it saves nothing.
It always draws the panel's own layout, because it does not read `isProfilePageSimple()`.

### The email change links change nothing

Both routes are mounted and each controller answers its response, which redirects, without reading the link: neither checks its signature, and neither changes or blocks anything.
