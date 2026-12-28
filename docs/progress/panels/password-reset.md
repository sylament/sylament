---
description: 'The two password reset pages a panel offers with `passwordReset()`: the one asking for a reset link and the one the link opens.'
ports:
  - vendor/filament/filament/src/Auth/Pages/PasswordReset/
  - vendor/filament/filament/src/Auth/Http/Responses/PasswordResetResponse.php
  - vendor/filament/filament/src/Auth/Http/Responses/Contracts/PasswordResetResponse.php
owns:
  - packages/panels/src/Auth/Pages/PasswordReset/
  - packages/panels/src/Auth/Http/Responses/PasswordResetResponse.php
  - packages/panels/src/Auth/Http/Responses/Contracts/PasswordResetResponse.php
---
# Password reset (panels)

The pages behind a panel's `passwordReset()`: a guest asks for a link on the first, and sets a new password on the second, which the link opens.
How they are mounted, what they work on and who reaches them is the [account pages'](account-pages.md) shared ground, and the panel's own methods are in [authentication.md](authentication.md#surface).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Auth\Pages\PasswordReset\RequestPasswordReset`](../../../packages/panels/src/Auth/Pages/PasswordReset/RequestPasswordReset.php) | [`RequestPasswordReset`](../../../vendor/filament/filament/src/Auth/Pages/PasswordReset/RequestPasswordReset.php) | in progress | — | [detail](#the-password-reset-pages-show-only-their-titles) |
| [`Auth\Pages\PasswordReset\ResetPassword`](../../../packages/panels/src/Auth/Pages/PasswordReset/ResetPassword.php) | [`ResetPassword`](../../../vendor/filament/filament/src/Auth/Pages/PasswordReset/ResetPassword.php) | in progress | — | [detail](#the-password-reset-pages-show-only-their-titles) |
| [`PasswordResetResponse`](../../../packages/panels/src/Auth/Http/Responses/PasswordResetResponse.php) and [its contract](../../../packages/panels/src/Auth/Http/Responses/Contracts/PasswordResetResponse.php) | [`PasswordResetResponse`](../../../vendor/filament/filament/src/Auth/Http/Responses/PasswordResetResponse.php), [its contract](../../../vendor/filament/filament/src/Auth/Http/Responses/Contracts/PasswordResetResponse.php) | in progress | — | [detail](#the-password-reset-pages-show-only-their-titles) · [diverges](account-pages.md#where-an-account-page-or-link-lands-is-a-service-behind-a-contract) |
| _rest not audited yet_ | — | — | — | — |

## Details

### The password reset pages show only their titles

Both pages are mounted and answered as guest pages and know their user class, and neither has a form: no link is sent, the second page reads none, and nothing calls `PasswordResetResponse`.
