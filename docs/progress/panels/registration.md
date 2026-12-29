---
description: 'The registration page a panel offers with `registration()`.'
ports:
  - vendor/filament/filament/src/Auth/Pages/Register.php
  - vendor/filament/filament/src/Auth/Http/Responses/RegistrationResponse.php
  - vendor/filament/filament/src/Auth/Http/Responses/Contracts/RegistrationResponse.php
owns:
  - packages/panels/src/Auth/Pages/Register.php
  - packages/panels/templates/partials/Register/
---
# Registration (panels)

The page behind a panel's `registration()`, on which a guest makes an account of the application's own user class and is signed in with it.
How it is mounted, what it works on and who reaches it is the [account pages'](account-pages.md) shared ground, and the panel's own methods are in [authentication.md](authentication.md#surface).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Auth\Pages\Register`](../../../packages/panels/src/Auth/Pages/Register.php): `form()`, `getNameFormComponent()`, `getEmailFormComponent()`, `getPasswordFormComponent()`, `getPasswordConfirmationFormComponent()`, the title and the heading | [`Register`](../../../vendor/filament/filament/src/Auth/Pages/Register.php), `defaultForm()` included | done | — | [semantics](#the-form-is-bound-to-the-user-class-from-the-page-load-on) · [semantics](#no-seam-of-the-page-is-handed-the-plain-password) · [diverges](#a-password-has-8-characters-to-4096-bytes) |
| `register()`, `mutateFormDataBeforeRegister()`, `handleRegistration()` and the hooks `beforeFill`, `afterFill`, `beforeValidate`, `afterValidate`, `beforeRegister`, `afterRegister` | the same | done | — | [semantics](#the-hooks-and-the-write-share-one-transaction) · [semantics](#a-user-whose-assigned-key-is-still-blank-after-persist-is-refused-before-the-flush) · [diverges](#a-registration-always-runs-in-a-transaction-and-a-hook-that-halts-it-rolls-it-back) · [diverges](#the-form-is-mapped-onto-a-user-that-makeuser-builds) |
| `makeUser()` | no Filament counterpart: `handleRegistration()` creates the model from the data | done | — | [diverges](#the-form-is-mapped-onto-a-user-that-makeuser-builds) |
| `getRateLimitedNotification()`, `isRegisterRateLimited()` | the same, over `WithRateLimiting` | done | — | [semantics](#two-attempts-a-minute-by-address-and-by-email) · [diverges](account-pages.md#an-attempt-counts-by-address-and-by-whom-it-is-about) |
| The verification email and the `Registered` event | `sendEmailVerificationNotification()` and `event(new Registered($user))` | done | — | [account-emails.md](account-emails.md#one-method-sends-every-verification-email) |
| `signIn()` | `Filament::auth()->login()` in `register()` | done | — | [diverges](#a-user-the-firewalls-checker-refuses-is-registered-and-sent-to-sign-in) · [diverges](authentication.md#a-page-signs-a-user-in-on-the-requests-firewall) |
| `getFormActions()`, `getRegisterFormAction()`, `hasFullWidthFormActions()` | the same | done | — | [form-actions.md](form-actions.md#surface) |
| `loginAction()` and the subheading that holds it, [`Subheading.html.twig`](../../../packages/panels/templates/partials/Register/Subheading.html.twig) | `loginAction()`, `getSubheading()` | done | — | [semantics](#the-sign-in-link-is-an-action-inside-the-subheading) |
| [`partials/Register/index.html.twig`](../../../packages/panels/templates/partials/Register/index.html.twig) and the render-hook positions `AUTH_REGISTER_FORM_BEFORE`, `AUTH_REGISTER_FORM_AFTER` | `content()`, `getFormContentComponent()` and their `RenderHook` pair | done | — | [diverges](form-actions.md#the-form-element-stays-in-twig-because-the-schemas-form-component-is-unported) · [simple-page.md](simple-page.md#surface) |
| `RegistrationResponse` and its contract | [`RegistrationResponse`](../../../vendor/filament/filament/src/Auth/Http/Responses/RegistrationResponse.php), [its contract](../../../vendor/filament/filament/src/Auth/Http/Responses/Contracts/RegistrationResponse.php) | skipped | — | [diverges](#where-a-registration-lands-is-the-firewalls-answer) |
| `$hasRegisteredUser` | the same | skipped | — | [diverges](#a-second-call-in-one-request-finds-no-registered-user-on-the-form) |

## Blocks

[`partials/Register/index.html.twig`](../../../packages/panels/templates/partials/Register/index.html.twig) fills the simple page's `simple_page_content` ([simple-page.md](simple-page.md#blocks)) and declares four blocks inside it.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `register_form` | [`partials/Register/index.html.twig`](../../../packages/panels/templates/partials/Register/index.html.twig) | the form, between its two render-hook positions | `<form class="sy-pa-form">` | no |
| `register_form_errors` | [`partials/Register/index.html.twig`](../../../packages/panels/templates/partials/Register/index.html.twig) | the refusals of the user that name no field | `<ul class="sy-pa-form-errors">` inside `{% if formErrors is not empty %}` | no |
| `register_form_schema` | [`partials/Register/index.html.twig`](../../../packages/panels/templates/partials/Register/index.html.twig) | the form's schema | `sy_render_schema('form')` inside `<form class="sy-pa-form">` | no |
| `register_form_actions` | [`partials/Register/index.html.twig`](../../../packages/panels/templates/partials/Register/index.html.twig) | the button row | `sy_render_schema('formActions')` inside `{% if formActions is not empty %}` | no |

## Semantics

### The form is bound to the user class from the page load on

`form()` binds the schema to `getUserClass()`, as a create page's form is bound to its record class, so a field the application adds is required where the user's own property takes no null, and a `relationship()` field finds its association.
A firewall whose users have no entity provider therefore fails when the page opens, and not at the first registration ([diverges](account-pages.md#the-user-class-is-the-one-the-firewalls-entity-provider-loads)).
A test mounts the page inside a request for its path, or on a page that sets `$userClass`, because the live tester mounts it outside any request, where no firewall answers.
A page that replaces the fields calls `parent::form($schema)->components([…])`, which keeps the state path and the binding that Filament sets in `defaultForm()`.

### No seam of the page is handed the plain password

The password field hashes its state as the form dehydrates, with the hasher `security.yaml` configures for the user class, so `mutateFormDataBeforeRegister()`, `makeUser()` and `handleRegistration()` see the hash alone, as in Filament.
What the visitor typed stays in the page's `$data`, where a hook can still read it.
A refused registration hands it back to the browser that sent it, in the page's props and in the two password inputs, as any form does with its state.

### The hooks and the write share one transaction

`register()` runs the hooks from `beforeValidate` to `afterRegister`, the validation, the mapping and the write in one transaction on the connection of the user class's manager, so a hook that throws leaves no half-registered user.
The transaction is the connection's own and not Doctrine's `wrapInTransaction()`, which would close the entity manager on every form the validation refuses.
Two registrations of one email that arrive together both pass the validation, and the database's unique key refuses the second with an exception, as in Filament.
The `Registered` event, the verification email and the sign-in follow the commit.

### A user whose assigned key is still blank after `persist()` is refused before the flush

The default `handleRegistration()` asks [`AssociationReader::hasBlankAssignedIdentifier()`](../schemas/association-reader.md#a-blank-assigned-identifier-is-read-after-persist-where-a-record-is-created) between `persist()` and `flush()`, as [the create page does](create-record.md#a-record-whose-assigned-key-is-still-blank-after-persist-is-refused-before-the-flush), then detaches the user and throws a `LogicException` naming the page and the class.
A half of a composite key that no field maps would otherwise be stored blank, a row no page can mint a key for.
The advice names `makeUser()`, `handleRegistration()` and a prePersist listener before a field, because a visitor writes every field the form has.
A generated key and a single scalar one are not asked about, as on the create page.

### Two attempts a minute, by address and by email

An attempt counts before the form is validated, first by the client's address and then, while the address is within its limit, by the email as it was typed.
Past either the page shows Filament's notification with the seconds to wait, which `getRateLimitedNotification()` builds and may answer `null` for.
It takes the seconds, where Filament's takes the exception of the rate-limiting package.

### The sign-in link is an action inside the subheading

On a panel with a login page the subheading reads "or sign in to your account", the second half being `loginAction()`'s link, so an application changes the link by overriding that method.
The two halves keep Filament's two catalogue keys, because the second is the action's own label.
A page that sets `$subheading` shows that text instead.

## Divergences

### The form is mapped onto a user that `makeUser()` builds

Filament's `handleRegistration(array $data)` creates the model from the data.
Here `makeUser(array $data)` answers the new user, the form is mapped onto it as a create page's is ([create-record.md](create-record.md)), and `handleRegistration(object $user)` stores it and answers it.
The default builds the user class with no arguments and refuses one whose constructor requires some, naming the method to override.
A key the mutator adds that no field maps is refused by name, because the mapping would drop it.
Both methods may answer any object, and one that is no `UserInterface` is refused before the commit.

### A registration always runs in a transaction, and a hook that halts it rolls it back

Filament runs `register()` in a transaction only on a panel with `databaseTransactions()`, or a page that switches it on, and the default is off, so a hook that throws after the write leaves the user stored there.
Here [the transaction](#the-hooks-and-the-write-share-one-transaction) is always opened, because a user left behind would hold their email without the `Registered` event, the verification email or the sign-in, and could not register again.
A hook that calls `halt()` rolls it back too, whatever the flag it passes, and the visitor stays on the page, where Filament catches no `Halt` in `register()` and the exception escapes.

### A password has 8 characters to 4,096 bytes

Filament asks for `Password::default()`, which an application configures globally.
The minimum here is that rule's own default, 8 characters, and the maximum is what Symfony's hashers accept, 4,096 bytes, past which they throw.
A live request may write a number in place of the text, whose digits pass both, so the field refuses any value that is no string.
An application changes the rule in `getPasswordFormComponent()`.

### A user the firewall's checker refuses is registered and sent to sign in

Laravel's guard signs in whoever it is handed.
Here `signIn()` signs in through the firewall, whose user checker may refuse the new user, as one awaiting approval.
The user then stays registered and signed out, and lands on the login page, else on the panel, whose firewall sends them to sign in; the refusal is left in the session where the login page reads a failed sign-in's, so the checker's message shows there.

### A second call in one request finds no registered user on the form

Filament binds the form to the registered user, and `$hasRegisteredUser` keeps a second call of `register()` in the same request from writing onto them.
Here the form is bound to the new user for the mapping alone, and a registration answers a redirect, which ends a batch of live actions.

### Where a registration lands is the firewall's answer

Filament's `RegistrationResponse` is a bound contract an application replaces.
A page signs a user in through the firewall ([diverges](authentication.md#a-page-signs-a-user-in-on-the-requests-firewall)), whose authenticator already answers where the user goes and takes the saved target path out of the session, so a contract beside it would decide the same thing a second time.
When the authenticator answers nothing, the user lands on the panel.
