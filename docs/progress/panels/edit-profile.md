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
  - packages/panels/src/Auth/PendingEmailChanges.php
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
| A new email address held until its link is opened: [`sendEmailChangeVerification()`](../../../packages/panels/src/Auth/Pages/EditProfile.php), `getEmailChangeVerificationSentNotification()` | the same two and the email arm of `handleRecordUpdate()` | done | — | [semantics](#a-new-address-waits-for-its-link-and-the-old-one-can-block-it) · [diverges](#a-new-address-is-held-back-before-the-user-is-mapped) |
| `getEmailChangeVerificationRecipientWithNewEmail()` | the same | skipped | — | [account-emails.md](account-emails.md#an-application-changes-an-email-through-its-template-or-a-messageevent-listener) |
| [`PendingEmailChanges`](../../../packages/panels/src/Auth/PendingEmailChanges.php) | the cache item of `sendEmailChangeVerification()`, [`CanConsumeEmailChangeVerification`](../../../vendor/filament/filament/src/Auth/Http/Requests/Concerns/CanConsumeEmailChangeVerification.php) | done | — | [semantics](#a-pending-change-lives-in-the-applications-cache) |
| The limit on saves and [`getRateLimitedNotification()`](../../../packages/panels/src/Auth/Pages/EditProfile.php) | the two limits at the top of `save()` | done | — | [diverges](#the-notice-past-the-limit-says-the-wait-once) · [account-pages.md](account-pages.md#an-attempt-counts-by-address-and-by-whom-it-is-about) |
| [`getSavedNotification()`](../../../packages/panels/src/Auth/Pages/EditProfile.php), `getSavedNotificationTitle()` | the same two | done | — | [create-record.md](create-record.md#the-notification-title-hook-may-return-a-translatable-message) |
| [`getFormActions()`](../../../packages/panels/src/Auth/Pages/EditProfile.php), `getSaveFormAction()`, `getCancelFormAction()`, and the row's inherited `getFormActionsAlignment()` and `hasFullWidthFormActions()` | the same five | done | — | [diverges](#cancel-links-to-the-panel) · [form-actions.md](form-actions.md#one-method-name-drives-both-the-form-element-and-the-submit-action) |
| `keyBindings(['mod+s'])` on the save action | `getSaveFormAction()` | blocked | `HasKeyBindings` | [actions README](../actions/README.md) |
| `backAction()` | the same, `@deprecated` | skipped | — | [deprecated for `getCancelFormAction()`](../README.md#statuses) |
| `content()` and `getFormContentComponent()` | the same two | skipped | — | [form-actions.md](form-actions.md#the-form-element-stays-in-twig-because-the-schemas-form-component-is-unported) |
| The inline labels of the page in the panel's layout | `inlineLabel()` in `defaultForm()` | skipped | — | [form-actions.md](form-actions.md#inlinelabels-is-not-ported-because-nothing-reads-it) |
| The fields' `validationAttribute()` | the same | skipped | — | [can-be-validated.md](../forms/can-be-validated.md#validationattribute-is-not-ported) |
| The password field's `showAllValidationMessages()` | the same | skipped | — | [field.md](../forms/field.md#error-display-shows-every-message-for-the-path) |
| `getRelativeRouteName()` and `registerRoutes()` | the same two | skipped | — | [account-pages.md](account-pages.md#the-account-pages-are-mounted-for-a-panel-that-calls-their-methods) |
| `isTenantSubscriptionRequired()` | the same | blocked | panel tenancy | — |
| Database transactions around `save()` | `CanUseDatabaseTransactions` | todo | — | [diverges](#a-save-runs-the-edit-pages-steps) |
| `getMultiFactorAuthenticationContentComponent()` | the same | blocked | multi-factor authentication | — |
| The user menu's profile item linking to the page | `getUserProfileMenuItem()` of [`HasUserMenu`](../../../vendor/filament/filament/src/Panel/Concerns/HasUserMenu.php) | done | — | [diverges](#the-user-menus-item-keeps-the-users-name) |
| [`EmailChangeVerificationController`](../../../packages/panels/src/Auth/Http/Controllers/EmailChangeVerificationController.php) | [`EmailChangeVerificationController`](../../../vendor/filament/filament/src/Auth/Http/Controllers/EmailChangeVerificationController.php), [`EmailChangeVerificationRequest`](../../../vendor/filament/filament/src/Auth/Http/Requests/EmailChangeVerificationRequest.php), [`CanConsumeEmailChangeVerification`](../../../vendor/filament/filament/src/Auth/Http/Requests/Concerns/CanConsumeEmailChangeVerification.php) | done | — | [semantics](#the-change-link-completes-a-change-that-is-pending-and-whose-address-is-free) · [diverges](#completing-and-blocking-a-change-take-turns-on-the-users-row) · [diverges](#each-link-counts-its-own-openings) |
| [`BlockEmailChangeVerificationController`](../../../packages/panels/src/Auth/Http/Controllers/BlockEmailChangeVerificationController.php) | [`BlockEmailChangeVerificationController`](../../../vendor/filament/filament/src/Auth/Http/Controllers/BlockEmailChangeVerificationController.php), [`BlockEmailChangeVerificationRequest`](../../../vendor/filament/filament/src/Auth/Http/Requests/BlockEmailChangeVerificationRequest.php) | done | — | [diverges](#the-block-link-says-whether-the-change-went-through) · [diverges](#completing-and-blocking-a-change-take-turns-on-the-users-row) · [diverges](#each-link-counts-its-own-openings) |
| [`EmailChangeVerificationResponse`](../../../packages/panels/src/Auth/Http/Responses/EmailChangeVerificationResponse.php), [`BlockEmailChangeVerificationResponse`](../../../packages/panels/src/Auth/Http/Responses/BlockEmailChangeVerificationResponse.php) and their [contracts](../../../packages/panels/src/Auth/Http/Responses/Contracts) | [`EmailChangeVerificationResponse`](../../../vendor/filament/filament/src/Auth/Http/Responses/EmailChangeVerificationResponse.php), [`BlockEmailChangeVerificationResponse`](../../../vendor/filament/filament/src/Auth/Http/Responses/BlockEmailChangeVerificationResponse.php) | done | — | [diverges](account-pages.md#where-an-account-page-or-link-lands-is-a-service-behind-a-contract) |

## Blocks

The page in the panel's layout draws the blocks of [`partials/Page/form.html.twig`](form-actions.md#blocks) instead.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `edit_profile_form_errors` | [`partials/EditProfile/index.html.twig`](../../../packages/panels/templates/partials/EditProfile/index.html.twig) | the record-level error list | `<ul class="sy-pa-form-errors">` inside `{% if formErrors is not empty %}` | no |
| `edit_profile_form_schema` | [`partials/EditProfile/index.html.twig`](../../../packages/panels/templates/partials/EditProfile/index.html.twig) | the form's schema | `sy_render_schema('form')` inside `<form class="sy-pa-form">` | no |
| `edit_profile_form_actions` | [`partials/EditProfile/index.html.twig`](../../../packages/panels/templates/partials/EditProfile/index.html.twig) | the button row | `sy_render_schema('formActions')` inside `{% if formActions is not empty %}` | no |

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

On a panel without `emailChangeVerification()` the save writes the new address, and for a user that implements [`MustVerifyEmail`](email-verification.md#the-contract-changes-the-user-and-saves-nothing) marks it unverified and [emails its link](account-emails.md); when [the page asks for a verified address](email-verification.md#an-unverified-user-is-held-on-a-page-load-and-on-every-live-request-under-its-path), by its panel's setting or its own `isEmailVerificationRequired()`, the save lands on the prompt.
The address counts as new when `getEmailForVerification()` answers another one after the mapping than before it.
A link for the old address, opened while the save runs, verifies a user this request read as unverified, and the flush, which sees no change to the mark, would leave the new address verified.
So the save marks it once more after the write, on the user read again, as Filament clears the column with a second query.
That mark runs in [the transaction of the write](#a-save-runs-the-edit-pages-steps), so a write the database refuses leaves neither.

### A new address waits for its link, and the old one can block it

On a panel with `emailChangeVerification()` a save stores the other fields of the form and keeps the address.
It [emails](account-emails.md) the new address the link that completes the change, and the stored one a notice with the link that blocks it; the form shows the stored address again, and a notification names the new one.
The block link carries [a hash of the change link's signature](account-pages.md#a-link-is-named-by-a-hash-of-its-signature), so neither email holds what the other's link needs.
A user who had no address is sent the change link alone.
An address a form of the application's own lets a user clear is not cleared there, because no one could confirm it, and the form shows the stored one again.

### A pending change lives in the application's cache

`PendingEmailChanges` keeps an item in the `cache.app` pool, under the change link's fingerprint and for as long as that link lives, and the change link works only while it is there.
A lost item, after `cache:pool:clear` for one, ends the change, and the user asks again.
A cache that fails to remove an item throws, because the notice would otherwise say that a change which can still go through was blocked.
An application on several servers has to share the pool between them, which the default filesystem adapter does not: a change link opened on another server than the save ran on finds nothing pending, and a block there says it blocked a change whose link still works on the first.

### The change link completes a change that is pending and whose address is free

It writes the address, marks it verified for a user that implements [`MustVerifyEmail`](email-verification.md#the-contract-changes-the-user-and-saves-nothing), and dispatches `EmailChangeVerified` with the previous address once the row is stored, or nothing for a user who had none, as Filament does.
Opening it ends the pending change whatever comes of it, so a change that failed is asked for again, and a used link stays dead even when the user goes back to the old address.
Filament's three notifications say what happened: `verified`; `unavailable` when the change is not pending or another account has the address; and `rejected` when the database's unique key refuses the write, because another account took the address since the look-up.
The look-up reads the user class's mapped field `email`, as the form's `unique()` does, and leaves the user out, because a database that ignores case finds them when only the case changes.
The link is bound to the address the user had, so once it was used, or the address changed another way, it is refused like a forged one or another user's.

## Divergences

### An override of `form()` starts from its parent's schema

Filament's `defaultForm()` sets the state path, the record and the operation, and `form()` the components alone.
Here `form()` does both, as on [the edit page](edit-record.md), so an override writes `parent::form($schema)->components([…])`.

### A save runs the edit page's steps

`save()` is [the edit page's ladder](edit-record.md#the-save-ladder-runs-filaments-hooks-in-filaments-order) after the limits: `beforeValidate`, `afterValidate` and `beforeSave` around the validation, then `mutateFormDataBeforeSave()`, where Filament's profile page runs the mutator ahead of `beforeSave`.
A path the mutator adds that no field maps is refused by name ([why](create-record.md#a-value-a-mutate-hook-adds-that-no-field-maps-is-refused-where-filaments-fill-keeps-or-drops-it)), and `handleRecordUpdate(object $user)` takes the mapped user in place of the user and an array.
No transaction spans the whole save, because [page-level transactions are not ported](custom-pages.md#halts-rollback-flag-is-carried-and-ignored).
`handleRecordUpdate()` alone runs in [one that locks the user's row](account-pages.md#a-transaction-locks-the-users-row-and-reads-it-again), where the flag of a `Halt` it throws decides, and which stores nothing once [another session stored a password](account-pages.md#a-password-another-session-stored-ends-this-session-in-a-transaction-too): the save of a session that password ended would undo it, or move the account to an address of its own.

### A new address is held back before the user is mapped

Filament's `handleRecordUpdate()` takes the new address out of the data it is handed, so an override that never calls its parent writes the address at once.
Here `save()` takes it out before the form is mapped onto the user, so an override of `handleRecordUpdate()` sees the stored address and cannot skip the two emails, which are queued after the write and before `afterSave`.

The user class judges the whole user with the new address on it, whichever form typed it, as it judges one written at once: a domain it refuses is a message at the field, and no email is sent.
`validateSchemaRecord()` writes the address through the class's own setter for that validation alone and then puts back every property the setter changed, mapped or not, so `handleRecordUpdate()` and the flush see the address exactly as it is stored.
A property the setter is the first to write is uninitialized again: Doctrine loads a user without running the constructor, so a list of recorded events that only the constructor sets starts that way.
An object the setter edits in place, such as a collection, keeps the edit, and so does a readonly or hooked property it is the first to write, which PHP lets nothing unset.
The emails and their links carry the address as the user class holds it, in lower case for one whose setter lowers it, so the address a user confirms is the one that will be stored.
A save that keeps the address is judged alike, and sends nothing: a stored address the class has since come to refuse is a message at the field, as on an edit page, until the user asks for one it allows.
The change link writes the address without asking the class again.

### The block link says whether the change went through

Filament's block link says `failed` whenever nothing is pending any more, a second click on it included.
Here it reads the address: a user who has the new one is told the change could not be blocked, and any other that it was, however often the link is opened.
The two addresses are compared without their case, because a user class may store one in lower case, and a completed change would then read as blocked.
A user who still has the address the link was made for, spelled as it was then, is told the change was blocked before that comparison, because a change may be one of case alone; the link carries that address as `previousEmail`.
Both notifications stay until they are closed, as in Filament.

### Completing and blocking a change take turns on the user's row

Filament takes a cache lock on the pending item and locks the user's row for the write alone.
Here each link does all its work in [a transaction that locks the user's row and reads it again](account-pages.md#a-transaction-locks-the-users-row-and-reads-it-again), so of a change and a block that arrive together one finishes first and the other sees its result.
The change link's signature is checked before that transaction and once more inside it, against the address read again, so of two change links opened together only one goes through.
SQLite has no row lock, so there a block can say it blocked a change that goes through at the same moment.

### Each link counts its own openings

Filament's `filament:auth` limiter counts the openings of its three account links together, six a minute for one user.
Here each link has six of its own, so a user who has used up the change link can still block the change.
Past them it answers 429 with a `Retry-After` header, and the signature is checked first, so a forged link uses up none.
A forged link answers 404 and an expired one 403 ([why](account-pages.md#a-link-holds-only-while-what-it-depends-on-is-unchanged)), and a guest is sent to sign in, on a panel without an access rule too.

### The notice past the limit says the wait once

Filament's title and body for this page both name the seconds to wait.
Here the title is `Too many requests` and the body names the wait, as on Filament's other account pages, and both messages take `seconds`, so a Filament locale's title still formats.

### Cancel links to the panel

Filament's button goes back in the browser's history, and to the panel's URL when there is none.
Here it is a link to that URL, for [the reason the record pages link to their index](form-actions.md#the-cancel-action-links-to-the-index-where-filament-goes-back-in-history).

### The user menu's item keeps the user's name

Filament labels the item with the page's `getLabel()`, `Profile`, once the panel has a profile page, and with the user's name otherwise.
Here the item is the user's name either way, and with a profile page it is a link there, so the menu still says who is signed in.
