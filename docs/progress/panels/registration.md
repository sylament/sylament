---
description: 'The registration page a panel offers with `registration()`.'
ports:
  - vendor/filament/filament/src/Auth/Pages/Register.php
  - vendor/filament/filament/src/Auth/Http/Responses/RegistrationResponse.php
  - vendor/filament/filament/src/Auth/Http/Responses/Contracts/RegistrationResponse.php
owns:
  - packages/panels/src/Auth/Pages/Register.php
---
# Registration (panels)

The page behind a panel's `registration()`, on which a guest makes an account of the application's own user class.
How it is mounted, what it works on and who reaches it is the [account pages'](account-pages.md) shared ground, and the panel's own methods are in [authentication.md](authentication.md#surface).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Auth\Pages\Register`](../../../packages/panels/src/Auth/Pages/Register.php) | [`Register`](../../../vendor/filament/filament/src/Auth/Pages/Register.php) | in progress | — | [detail](#the-registration-page-shows-only-its-title) |
| `RegistrationResponse` and its contract | [`RegistrationResponse`](../../../vendor/filament/filament/src/Auth/Http/Responses/RegistrationResponse.php), [its contract](../../../vendor/filament/filament/src/Auth/Http/Responses/Contracts/RegistrationResponse.php) | skipped | — | [diverges](#where-a-registration-lands-is-the-firewalls-answer) |
| _rest not audited yet_ | — | — | — | — |

## Details

### The registration page shows only its title

The page is mounted and answered as a guest page and knows its user class, and it has no form, so it registers nobody.

## Divergences

### Where a registration lands is the firewall's answer

Filament's `RegistrationResponse` is a bound contract an application replaces.
A page signs a user in through the firewall ([diverges](authentication.md#a-page-signs-a-user-in-on-the-requests-firewall)), whose authenticator already answers where the user goes and takes the saved target path out of the session, so a contract beside it would decide the same thing a second time.
