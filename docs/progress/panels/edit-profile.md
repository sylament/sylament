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
  - packages/panels/templates/partials/EditProfile/
---
# The profile page (panels)

The page behind a panel's `profile()`, on which signed-in users edit their own account, and the two links of `emailChangeVerification()`: one completes a change of the email address, the other, sent to the old address, blocks it.
How they are mounted and what they work on is the [account pages'](account-pages.md) shared ground, and the panel's own methods are in [authentication.md](authentication.md#surface).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Auth\Pages\EditProfile`](../../../packages/panels/src/Auth/Pages/EditProfile.php): `isSimple()`, `getLayout()`, `getTemplate()`, `hasLogo()`, `getLayoutData()`, and [its simple template](../../../packages/panels/templates/partials/EditProfile/index.html.twig) | [`EditProfile`](../../../vendor/filament/filament/src/Auth/Pages/EditProfile.php), [`edit-profile.blade.php`](../../../vendor/filament/filament/resources/views/auth/pages/edit-profile.blade.php) | done | — | [semantics](#the-page-sits-in-the-simple-layout-or-in-the-panels) |
| [`simpleProfilePage()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php), `isProfilePageSimple()`, and `profile()`'s `$isSimple` | [`HasAuth`](../../../vendor/filament/filament/src/Panel/Concerns/HasAuth.php) | done | — | [semantics](#the-page-sits-in-the-simple-layout-or-in-the-panels) |
| [`getLabel()`](../../../packages/panels/src/Auth/Pages/EditProfile.php) and the title it gives | the same | done | — | [semantics](#the-page-sits-in-the-simple-layout-or-in-the-panels) |
| [`getUser()`](../../../packages/panels/src/Auth/Pages/EditProfile.php), `mount()`, `fillForm()`, `mutateFormDataBeforeFill()` | the same | done | — | [semantics](#the-page-edits-the-signed-in-user-whom-a-doctrine-manager-holds) |
| [`form()`](../../../packages/panels/src/Auth/Pages/EditProfile.php) and `schemas()` | `form()` + `defaultForm()` | done | — | [diverges](#an-override-of-form-starts-from-its-parents-schema) |
| The five fields' methods: `getNameFormComponent()`, `getEmailFormComponent()`, `getPasswordFormComponent()`, `getPasswordConfirmationFormComponent()`, `getCurrentPasswordFormComponent()` | the same | done | — | [semantics](#the-current-password-is-asked-for-once-the-email-or-the-password-changes) · [semantics](#a-new-password-is-8-characters-to-4096-bytes-and-is-hashed-before-a-hook-sees-it) |
| [`save()`](../../../packages/panels/src/Auth/Pages/EditProfile.php) with its hooks, `mutateFormDataBeforeSave()`, `handleRecordUpdate()` and `getRedirectUrl()` | the same | done | — | [diverges](#a-save-runs-the-edit-pages-steps) · [semantics](#a-new-password-ends-every-other-session-and-keeps-this-one) · [account-pages.md](account-pages.md#a-refused-save-leaves-the-signed-in-user-as-stored-on-every-panel-request-that-writes) |
| A new email address written at once, on a panel without `emailChangeVerification()` | the email arm of `handleRecordUpdate()` and `save()` | done | — | [semantics](#a-new-address-written-at-once-is-unverified-and-stays-so) |
| A new email address held until both ends agree: `sendEmailChangeVerification()`, `getEmailChangeVerificationSentNotification()` | the same two and `getEmailChangeVerificationRecipientWithNewEmail()` | in progress | — | [detail](#the-email-change-links-change-nothing) |
| The limit on saves and [`getRateLimitedNotification()`](../../../packages/panels/src/Auth/Pages/EditProfile.php) | the two limits at the top of `save()` | done | — | [diverges](#the-notice-past-the-limit-says-the-wait-once) · [account-pages.md](account-pages.md#an-attempt-counts-by-address-and-by-whom-it-is-about) |
| [`getSavedNotification()`](../../../packages/panels/src/Auth/Pages/EditProfile.php), `getSavedNotificationTitle()` | the same two | done | — | [create-record.md](create-record.md#the-notification-title-hook-may-return-a-translatable-message) |
| [`getFormActions()`](../../../packages/panels/src/Auth/Pages/EditProfile.php), `getSaveFormAction()`, `getCancelFormAction()` | the same three | done | — | [diverges](#cancel-links-to-the-panel) · [form-actions.md](form-actions.md#one-method-name-drives-both-the-form-element-and-the-submit-action) |
| `backAction()` | the same, `@deprecated` | skipped | — | [deprecated for `getCancelFormAction()`](../README.md#statuses) |
| `content()` and `getFormContentComponent()` | the same two | skipped | — | [form-actions.md](form-actions.md#the-form-element-stays-in-twig-because-the-schemas-form-component-is-unported) |
| The inline labels of the page in the panel's layout | `inlineLabel()` in `defaultForm()` | skipped | — | [form-actions.md](form-actions.md#inlinelabels-is-not-ported-because-nothing-reads-it) |
| The fields' `validationAttribute()` | the same | skipped | — | [can-be-validated.md](../forms/can-be-validated.md#validationattribute-is-not-ported) |
| Database transactions around `save()` | `CanUseDatabaseTransactions` | todo | — | [diverges](#a-save-runs-the-edit-pages-steps) |
| `getMultiFactorAuthenticationContentComponent()` | the same | blocked | multi-factor authentication | — |
| The user menu's profile item linking to the page | `getUserProfileMenuItem()` of [`HasUserMenu`](../../../vendor/filament/filament/src/Panel/Concerns/HasUserMenu.php) | done | — | [diverges](#the-user-menus-item-keeps-the-users-name) |
| [`EmailChangeVerificationController`](../../../packages/panels/src/Auth/Http/Controllers/EmailChangeVerificationController.php) | [`EmailChangeVerificationController`](../../../vendor/filament/filament/src/Auth/Http/Controllers/EmailChangeVerificationController.php), [`EmailChangeVerificationRequest`](../../../vendor/filament/filament/src/Auth/Http/Requests/EmailChangeVerificationRequest.php), [`CanConsumeEmailChangeVerification`](../../../vendor/filament/filament/src/Auth/Http/Requests/Concerns/CanConsumeEmailChangeVerification.php) | in progress | — | [detail](#the-email-change-links-change-nothing) |
| [`BlockEmailChangeVerificationController`](../../../packages/panels/src/Auth/Http/Controllers/BlockEmailChangeVerificationController.php) | [`BlockEmailChangeVerificationController`](../../../vendor/filament/filament/src/Auth/Http/Controllers/BlockEmailChangeVerificationController.php), [`BlockEmailChangeVerificationRequest`](../../../vendor/filament/filament/src/Auth/Http/Requests/BlockEmailChangeVerificationRequest.php) | in progress | — | [detail](#the-email-change-links-change-nothing) |
| [`EmailChangeVerificationResponse`](../../../packages/panels/src/Auth/Http/Responses/EmailChangeVerificationResponse.php), [`BlockEmailChangeVerificationResponse`](../../../packages/panels/src/Auth/Http/Responses/BlockEmailChangeVerificationResponse.php) and their [contracts](../../../packages/panels/src/Auth/Http/Responses/Contracts) | [`EmailChangeVerificationResponse`](../../../vendor/filament/filament/src/Auth/Http/Responses/EmailChangeVerificationResponse.php), [`BlockEmailChangeVerificationResponse`](../../../vendor/filament/filament/src/Auth/Http/Responses/BlockEmailChangeVerificationResponse.php) | in progress | — | [detail](#the-email-change-links-change-nothing) · [diverges](account-pages.md#where-an-account-page-or-link-lands-is-a-service-behind-a-contract) |
| _rest not audited yet_ | — | — | — | — |

## Blocks

The page in the panel's layout draws the blocks of [`partials/Page/form.html.twig`](form-actions.md#blocks) instead.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `edit_profile_form_errors` | [`partials/EditProfile/index.html.twig`](../../../packages/panels/templates/partials/EditProfile/index.html.twig) | the record-level error list | `<ul class="sy-pa-form-errors">` inside `{% if formErrors is not empty %}` | no |
| `edit_profile_form_schema` | [`partials/EditProfile/index.html.twig`](../../../packages/panels/templates/partials/EditProfile/index.html.twig) | the form's schema | `sy_render_schema('form')` inside `<form class="sy-pa-form">` | no |
| `edit_profile_form_actions` | [`partials/EditProfile/index.html.twig`](../../../packages/panels/templates/partials/EditProfile/index.html.twig) | the button row | `sy_render_schema('formActions')` inside `{% if formActions is not empty %}` | no |

## Details

### The email change links change nothing

Both routes are mounted and each controller answers its response, which redirects, without reading the link: neither checks its signature, and neither changes or blocks anything.
The page sends neither link, and writes a new address at once on a panel with `emailChangeVerification()` too.

## Semantics

### The page sits in the simple layout, or in the panel's

`isSimple()` answers the panel's setting, true unless `profile(isSimple: false)` or `simpleProfilePage(false)` says otherwise, and the layout and the template follow it.
A simple profile is the centered card of a [simple page](simple-page.md) without its logo, drawn by `partials/EditProfile/index.html.twig`, and in the panel's layout it is an ordinary page with the form of [`partials/Page/form.html.twig`](form-actions.md).
Filament's one view picks its page component by the same flag; a Twig template names its parent as a literal here, so there are two.
A subclass that declares a `$template` or a `$layout` of its own keeps it in either case.
`isSimple()` is an instance method where Filament's is static, because a static one would have to reach the current panel through a service.
`getLabel()` is static as Filament's, so it answers a message, which `getTitle()` translates.
The page is no [`SimplePage`](simple-page.md), since it is one only by its panel's setting, so it stays out of the navigation and of discovery through its own statics.

### The page edits the signed-in user, whom a Doctrine manager holds

`getUser()` answers the token's user, the record the form is filled from and mapped onto, and throws a `LogicException` for one no manager holds ([the shared rule](account-pages.md#the-pages-write-the-users-name-email-and-password)), where Filament's throws for a user that is no Eloquent model.
A guest who reaches the page through a panel without an access rule is refused with security-core's `AccessDeniedException`, which the firewall answers by sending them to sign in.
The stored password hash never reaches the page's props, because [a password field never shows what its record stores](../forms/text-input.md#a-password-field-never-shows-what-its-record-stores).

### The current password is asked for once the email or the password changes

The field shows, and is required and checked, while a new password is typed or the typed address differs from the stored one, so a save of the name alone asks for nothing.
What hides the field also leaves it out of the validation, so the server's own comparison decides, not what the browser drew.
After a save that was refused once the form was mapped onto the user, the comparison still reads the stored address, so the field stays on the page the refusal draws.
A list posted where the address or the current password belongs reads as a blank field, since the uniqueness query and the password check would throw for one.
A save that went through empties the three password fields, the current one included, where Filament leaves that one in the page's data.

### A new password is 8 characters to 4,096 bytes, and is hashed before a hook sees it

The minimum is Laravel's `Password::default()`, and the maximum is what Symfony's hashers accept, counted in bytes as they count it; an application changes either by overriding `getPasswordFormComponent()`.
The field hashes the password as the form is read, so `mutateFormDataBeforeSave()` is handed the hash, while the page's `$data` holds what was typed until the save went through.
A field left blank keeps the stored password.

### A new password ends every other session and keeps this one

SecurityBundle compares the user in a session with the stored one on each request, and this session is written from the user the save changed, so only the others end, and nothing is put into the session as Filament's `password_hash_` key is.
A user class that is an `EquatableInterface` decides that comparison itself.
The remember-me cookie signs the password too, so on this device as well it stops signing the user in once the session ends.

### A new address written at once is unverified, and stays so

On a panel without `emailChangeVerification()` the save writes the new address, and for a user that implements [`MustVerifyEmail`](email-verification.md#the-contract-changes-the-user-and-saves-nothing) marks it unverified and [emails its link](account-emails.md); when the panel requires verification, the save lands on the prompt.
The address counts as new when `getEmailForVerification()` answers another one after the mapping than before it.
A link for the old address, opened while the save runs, verifies a user this request read as unverified, and the flush, which sees no change to the mark, would leave the new address verified.
So the save marks it once more in [a transaction that reads the row again](account-pages.md#a-transaction-locks-the-users-row-and-reads-it-again), as Filament clears the column with a second query.

## Divergences

### An override of `form()` starts from its parent's schema

Filament's `defaultForm()` sets the state path, the record and the operation, and `form()` the components alone.
Here `form()` does both, as on [the edit page](edit-record.md), so an override writes `parent::form($schema)->components([…])`.

### A save runs the edit page's steps

`save()` is [the edit page's ladder](edit-record.md#the-save-ladder-runs-filaments-hooks-in-filaments-order) after the limits: `beforeValidate`, `afterValidate` and `beforeSave` around the validation, then `mutateFormDataBeforeSave()`, where Filament's profile page runs the mutator ahead of `beforeSave`.
A path the mutator adds that no field maps is refused by name ([why](create-record.md#a-value-a-mutate-hook-adds-that-no-field-maps-is-refused-where-filaments-fill-keeps-or-drops-it)), and `handleRecordUpdate(object $user)` takes the mapped user in place of the user and an array.
No transaction spans the save, because [page-level transactions are not ported](custom-pages.md#halts-rollback-flag-is-carried-and-ignored).

### The notice past the limit says the wait once

Filament's title and body for this page both name the seconds to wait.
Here the title is `Too many requests` and the body names the wait, as on Filament's other account pages, and both messages take `seconds`, so a Filament locale's title still formats.

### Cancel links to the panel

Filament's button goes back in the browser's history, and to the panel's URL when there is none.
Here it is a link to that URL, for [the reason the record pages link to their index](form-actions.md#the-cancel-action-links-to-the-index-where-filament-goes-back-in-history).

### The user menu's item keeps the user's name

Filament labels the item with the page's `getLabel()`, `Profile`, once the panel has a profile page, and with the user's name otherwise.
Here the item is the user's name either way, and with a profile page it is a link there, so the menu still says who is signed in.
