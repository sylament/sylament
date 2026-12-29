---
title: Account pages
description: "Let users register, reset a password, verify an email address and edit their profile on a panel's own pages."
---

Account pages are the pages of a panel on which people register, reset a password, verify an email address and edit their profile.
The panels package (`sylament/panels`) provides them, and they work on the user class and the firewall of your application.
A panel has none of them until it calls their methods, beside the `login()` that [Authentication](authentication.md) explains.
`registration()` lets anyone create an account, so read [Registering users](#registering-users) before you call it.
The example is a customers' panel that calls all five methods beside `login()`.

<Example name="panels/account-pages/panel-provider" no-preview />

## Installing what the account pages need

`registration()`, `passwordReset()`, `emailVerification()`, `emailChangeVerification()` and `profile()` add account pages, and the links their emails carry, to a panel.
Those pages need SecurityBundle and more of your application than the login page does.

The pages limit attempts through `symfony/rate-limiter`, so each of the five methods needs it.
`passwordReset()`, `emailVerification()` and `emailChangeVerification()` send emails, so they need `symfony/mailer` too.
Without a package a method needs, the panel's routes fail to load with a `LogicException` that names it.
`symfony/lock` keeps attempts that arrive together from passing a limit together.

```console
composer require symfony/mailer symfony/rate-limiter symfony/lock
```

Give the mailer a sender, because the account emails set none.

```yaml
# config/packages/mailer.yaml
framework:
    mailer:
        dsn: '%env(MAILER_DSN)%'
        headers:
            From: 'Acme <noreply@example.com>'
```

The emails go out after the response, where PHP can end a response early with `fastcgi_finish_request()`, as PHP-FPM can.
Elsewhere the visitor waits for the mail server, and the wait can show whether an address has an account.
There, route `Symfony\Component\Mailer\Messenger\SendEmailMessage` through [Messenger](https://symfony.com/doc/current/messenger.html) to an asynchronous transport.

An emailed link is built on the host of the request that asks for it.
Name the hosts your application answers in `framework.trusted_hosts`, or serve the panel on `domain()`, as [Panel](panel.md#serving-the-panel-on-a-domain) explains.

> [!WARNING]
> Without either, a request with a forged `Host` header puts an attacker's address into a genuine password reset email.
> A user who opens that link hands the attacker the account.

```yaml
# config/packages/framework.yaml
framework:
    trusted_hosts: ['^app\.example\.com$']
```

Symfony answers a request to any other host with a 400, so list the host you develop on too.

Registration and password reset are for guests, so a `PUBLIC_ACCESS` rule opens their paths ahead of the rule that gates the panel.
[Authentication](authentication.md#ordering-the-access-rules) shows that rule and why its pattern ends where it does.
The other account pages and every link a signed-in user opens answer to the panel's own rule.

The account pages leave sign-in to the firewall, so limit it with `login_throttling`, as [Authentication](authentication.md#configuring-the-firewall) explains.

`sylament:check` reports a missing `trusted_hosts` or lock, and a user class the pages cannot work on, as [Installation](../getting-started/installation.md#checking-the-setup) lists.

## Preparing the user class

The user class of your application is what the account pages read and write, through three members: `name`, `email` and `password`.
Give each a getter and a setter of that name, or make it a public property.

`email` must be a mapped field of that name, because the pages look a user up by it in a query.
Give its column a unique key.
The forms refuse an address that is taken, and only the key refuses the second of two registrations that arrive together.

The example is a user class with the three members, whose setter stores every address in lower case.

<Example name="panels/account-pages/user-class" no-preview />

A setter that changes the address, as this one does, needs Symfony's [`#[UniqueEntity]`](https://symfony.com/doc/current/reference/constraints/UniqueEntity.html) on the class.
The forms' own `unique()`, which [Validation](../forms/validation.md#checking-the-database) explains, compares the address as it was typed.
On a database that tells case apart, `Ada@Example.com` then passes while `ada@example.com` is taken.
The unique key refuses it with an error in place of a message at the field.
An email field that lower-cases the value it checks serves too, as [Field lifecycle](../forms/field-lifecycle.md#changing-the-state-your-server-validates) explains.

On such a database the sign-in refuses `Ada@Example.com` too, because the `entity` provider looks the address up as it was typed.
Leave out the provider's `property`, and lower-case the address in a repository that implements `UserLoaderInterface`, as [User Providers](https://symfony.com/doc/current/security/user_providers.html#using-a-custom-query-to-load-the-user) explains.

The pages work on the class that the `entity` provider of the request's firewall loads.
Under another provider, such as `ldap` or a chain, a page for guests throws a `LogicException` that names `$userClass`.
Set that property on your own subclass of each page you hand to `registration()` and `passwordReset()`.
`getUserClass()` returns the class, and an override computes it.
The pages for signed-in users work on the signed-in user, who must be a Doctrine entity.

A new password is hashed with the hasher that `security.yaml` configures for the user, so a sign-in reads what the pages wrote.
A user that implements `PasswordHasherAwareInterface` names [a hasher of its own](https://symfony.com/doc/current/security/passwords.html#named-password-hashers), which the reset page and the profile page honor.

A registration hashes the password before the user exists, so it goes by the user class alone.
A sign-in checks it with the hasher of the user, which can be another one in two cases.
The user names its own hasher, or `makeUser()` returns a subclass with a hasher of its own.
Hash the password in your own `getPasswordFormComponent()` for either, or set `$userClass` to that subclass.
With the subclass set, the form looks for a taken address among that subclass's users alone.
[Building the registered user](#building-the-registered-user) explains both methods.

A new password ends the user's other sessions, because Symfony compares the user in a session with the stored one.
A user class that implements `EquatableInterface` takes that comparison over, as [Security](https://symfony.com/doc/current/security.html#comparing-users-manually-with-equatableinterface) explains.
Compare the password in its `isEqualTo()`, or a password reset leaves an intruder signed in.
The session's user holds a `crc32c` hash of the password there when the class has the `__serialize()` that `make:user` writes.
A `__serialize()` that leaves the password out keeps the other sessions signed in too, because Symfony then has nothing to compare.

## Registering users

`registration()` adds a page at `/register`, below the panel's path, where a guest creates an account and is signed in with it.
The page asks for a name, an email address and a password of at least 8 characters, typed twice.
The login page links to it.

> [!WARNING]
> `registration()` lets anyone create an account, and the rule that gates the panel still decides whether that user enters.
> A rule on `ROLE_USER` or `IS_AUTHENTICATED` opens the panel to everyone who registers.
> The same rule on another path of your application opens that path to them too.
> Inside a panel, a resource allows whatever no voter refuses, as [Authorization](authorization.md#authorizing-the-records-of-a-resource) explains.

A registration proves nothing about the address, so a visitor can type somebody else's.
The example lets customers register for a panel of their own, and `emailVerification()` holds each of them until they open the emailed link.

<Example name="panels/account-pages/registration-panel-provider" no-preview />

A submit runs these steps in order:

1. It counts the attempt, as [Limiting the attempts](#limiting-the-attempts) explains.
2. It validates the form, hashes the password, maps the fields onto a new user and stores the user, all in one transaction.
3. It dispatches the `Registered` event.
4. It emails the verification link, on a panel with `emailVerification()`.
5. It signs the user in on the firewall, which sends them where a sign-in on its login page lands.

A `user_checker` of the firewall can refuse the new user, such as one who awaits approval.
That user stays registered and signed out, and the login page shows the checker's message.

The page tells whether an address has an account: a submit with a taken one shows "This value is already taken."
The limits keep that answer to two submits a minute for each client.

A visitor who is fully signed in already is sent on to the panel.
`registration()` also takes a page of your own, which the next section writes, or a controller of your application.
A controller does none of these steps for you, the count of the attempts included.

## Building the registered user

A subclass of `Sylament\Panels\Auth\Pages\Register` changes the registration form and the user it makes.
Mark it with `#[AsLiveComponent]` and hand it to the panel, as in `registration(RegisterEmployee::class)`.

`form()` lists the fields, and an override calls `parent::form($schema)` and replaces the components.
Each field is written onto the property of the user that its name gives.

The visitor chooses the value of every field the form has, a hidden one included.
Give the form no field for a role or a verified mark, and set such a value in `makeUser()` or `handleRegistration()`.

The example asks for a job title beside the page's own four fields, and the new user is stored with it.

<Example name="panels/account-pages/register-employee" no-preview />

To change one of the four fields, override its method and change what the parent's returns.
The field then keeps its rules, such as `unique()` on the address.

A password field that you write anew must keep `string()`.
A live request can send a number in place of the text, and its digits pass a rule on the length.
The field must also hash what it hands on, through `dehydrateStateUsing()`, or the page stores the password as it was typed.

The example refuses a weak password with Symfony's [`PasswordStrength`](https://symfony.com/doc/current/reference/constraints/PasswordStrength.html) constraint, and the field shows its message.

<Example name="panels/account-pages/register-strong-password" no-preview />

The pages of `passwordReset()` and `profile()` have a password field of their own, so a stricter rule belongs on all three.

Markup around the form needs no subclass.
[Render hooks](../customization/render-hooks.md#positions-of-a-page) lists the positions around the form of each guest page.
[Templates](../customization/templates.md#rendering-a-simple-page-from-a-template-of-your-own) lists the blocks inside it.

A hook is a method that the page calls by its name at one step, as [Create record](create-record.md#running-code-before-and-after-creating) explains.
The hooks of a submit run inside the transaction, so `halt()` in any of them stores nothing and leaves the visitor on the page.
Do work that must wait for the stored user in a listener of `Registered`, as [Listening to account events](#listening-to-account-events) explains.

| Hook | When it runs |
| --- | --- |
| `beforeFill()` | When the page loads, before the form is filled |
| `afterFill()` | When the page loads, after the form is filled |
| `beforeValidate()` | On a submit within the limits, before the form is validated |
| `afterValidate()` | After the form passes validation, before `mutateFormDataBeforeRegister()` |
| `beforeRegister()` | After `mutateFormDataBeforeRegister()`, before `makeUser()` |
| `afterRegister()` | After `handleRegistration()`, before the transaction commits |

| Method | What it does |
| --- | --- |
| `mutateFormDataBeforeRegister()` | Receives the validated data, its password hashed, and returns the data to map onto the user; a key that no field maps is refused with a `LogicException` |
| `makeUser()` | Receives that data and returns the new user, which the form is then mapped onto; override it for a user class whose constructor takes arguments, and know that a field's value replaces what it sets |
| `handleRegistration()` | Receives the mapped user, stores it and returns it; an override calls the parent, which alone writes, after it sets what no visitor may choose. The parent refuses a user whose composite key you assign, and which still has a blank part, with a `LogicException` |
| `signIn()` | Signs the new user in through the firewall's `form_login`, else through its only authenticator, and returns the response to answer; a firewall with several others needs an override that names one. An override that returns `null` without a sign-in leaves the user signed out and redirects to the panel |
| `getNameFormComponent()`, `getEmailFormComponent()`, `getPasswordFormComponent()`, `getPasswordConfirmationFormComponent()` | Return the four fields; the password field compares itself with the confirmation, so keep both |
| `register()` | Runs a submit, as [Registering users](#registering-users) lists its steps; an override carries `#[LiveAction]` and calls the parent, which holds the limits too |
| `getRegisterFormAction()` | Returns the button that submits the form |
| `loginAction()` | Returns the link to the login page, which the page draws under its heading on a panel that has one |

## Resetting a password

`passwordReset()` adds two pages: one at `/password-reset/request` that emails a link, and one at `/password-reset/reset` that the link opens.
The login page links to the first as "Forgot password?", and the user sets a new password on the second.

The first page says "We have emailed your password reset link." for every valid address, whether or not it has an account.
It looks the account up and sends the email after the response, so the time of the answer tells nothing either.
That holds only where PHP can end a response early, as [Installing what the account pages need](#installing-what-the-account-pages-need) explains.

The link goes to the address that the account has stored, whatever spelling the visitor typed.
An account without a password gets a link too, so a user who signs in another way can set one.
So does an account that the panel's rule refuses.

A link works for an hour, and only until the user's password, identifier or address changes, so a link that was used is dead.
A newer link does not end an older one.
Every link that no longer works opens the first page again, with "This password reset link is invalid or has expired."

The new password ends the user's other sessions, unless the user class compares otherwise, as [Preparing the user class](#preparing-the-user-class) explains.
It ends their remember-me cookies too, unless the firewall's `signature_properties` leaves the password out.
The page signs nobody in and verifies no address, and the user lands on the login page.

A visitor who is fully signed in is sent to the panel in place of either page.

`getCredentialsFromFormData()` returns the criteria an account is found by, each a mapped field of the user class and its value.
Override it on both pages, because the second looks the account up again when it loads and when it is submitted.
There it receives the address of the link, and on a submit the form's data too, with the password as it was typed.
On the first page it receives the address as it was typed.
A database that tells case apart then finds no account for another spelling, so lower-case it there when your setter does.

The example sends no link to a deactivated account and stores no password for one, on a user class that maps `isActive`.
Hand both classes to the panel, as in `passwordReset(RequestActivePasswordReset::class, ResetActivePassword::class)`.

<Example name="panels/account-pages/reset-active-accounts" no-preview />

The password field of the second page hands the password on as it was typed, and the page hashes it as it stores it.
An override of `getPasswordFormComponent()` there keeps `string()` and must not hash, or no sign-in matches the password.

| Method | What it does |
| --- | --- |
| `form()` | Lists the fields of either page; an override calls `parent::form($schema)` and replaces the components |
| `RequestPasswordReset::getEmailFormComponent()` | Returns the field for the address |
| `getRequestFormAction()` | Returns the button that asks for the link |
| `loginAction()` | Returns the link back to the login page, which the first page draws under its heading |
| `getSentNotification()` | Returns the notification that every valid address gets, or `null` for none; it runs before the account is looked up |
| `ResetPassword::getEmailFormComponent()` | Returns a disabled field that shows the address; the page takes the address from the link and never from this field |
| `getPasswordFormComponent()`, `getPasswordConfirmationFormComponent()` | Return the two password fields of the second page |
| `getResetPasswordFormAction()` | Returns the button that stores the password |
| `request()`, `resetPassword()` | Run the submit of the first page and of the second; an override carries `#[LiveAction]` and calls the parent, which holds the limits and the check of the link |

## Verifying an email address

`emailVerification()` holds a signed-in user whose address is not verified at a prompt, until they open the link that was emailed to it.
It adds the prompt at `/email-verification/prompt` and the route of the link.

The user class implements `Sylament\Panels\Models\Contracts\MustVerifyEmail`, whose four methods name the address and read and write its mark.
The two that write change the object alone, and the panel saves it.
On a panel that asks, a user of a class without the contract meets a `LogicException`.

The example is a user class that keeps the mark in a column, and yours has `name` and `password` beside it.

<Example name="panels/account-pages/verifiable-user" no-preview />

A user stored before the column existed is unverified, meets the prompt and asks for a link there.

The registration page sends the first link, and the profile page sends one to a changed address.
The prompt names the address and sends another link on "Resend it", and opening it sends nothing.
An address that your own code writes, or a resource's edit page, keeps its mark.
Call `markEmailAsUnverified()` where you write one.

The panel asks after the firewall and its access rules, on each page and on every live request under that page's path.
A user who opens the link lands on the page they first asked for.
A page that asks sends a guest to sign in, also on a panel that no access rule covers.

The gate covers the pages of the panel and nothing beside them, so guard these yourself:

- a route that you add with `routes()`, which [Panel](panel.md#adding-routes-of-your-own-to-the-panel) explains, and every path outside the panel;
- a Live Component of your own that keeps UX's route, until you mark it for the panel's, as [Authentication](authentication.md#opening-your-own-live-components-to-the-panels-rules) explains;
- the record titles of a resource that alone asks for verification, because global search asks the panel's setting and never the resource's.

The pages of such a resource hold the user while the search still lists its records.
Leave it out of the search, as [Global search](global-search.md#leaving-a-resource-out-of-global-search) explains.

The link works for an hour, for the signed-in user it was made for, and until that user's address changes.
A guest who opens it signs in first.
A forged link, or one for another user or address, answers 404, and an expired one 403.
The seventh link a user opens in a minute answers 429.

The prompt and the link lie under the panel's path, so a user whom the panel's rule refuses cannot verify their address.

`emailVerification(isRequired: false)` adds the prompt and the link and holds nobody, save on a page that asks by itself, as the next section explains.
A subclass of `EmailVerificationPrompt` handed to `emailVerification()` changes the prompt.

| Method | What it does |
| --- | --- |
| `requiresEmailVerification()` | Sets what `isRequired:` sets, `true` by default; a closure is asked on every request, so it can answer for each user. On a panel without `emailVerification()` it holds nobody, which `sylament:check` reports |
| `resendNotificationAction()` | Returns the prompt's "Resend it" action; relabel what the parent returns, because an `action()` of your own drops its limits |
| `getVerifiable()` | Returns the signed-in user, whose address the prompt names and whose link it sends |
| `sendEmailVerificationNotification()` | Emails the link to the user it receives, while the panel verifies addresses and that one is not verified |

## Opening a page to an unverified user

`isEmailVerificationRequired()` is a static method of a page and of a resource, and it answers whether an unverified user is held there.
It returns the panel's setting by default.
Return `false` to open the page, or `true` to ask on a panel that calls `emailVerification(isRequired: false)`.
On a panel without `emailVerification()`, `true` holds nobody, and `sylament:check` reports the page.

The method on a resource answers for all its pages.
A resource nested under it, which [Nested resources](nested-resources.md) explains, asks its own method alone, so override it on both.
The live requests of a page follow its answer, save global search and the user menu, which ask the panel's setting.

`false` opens the page to an unverified user and changes no other check.
The panel's rule and the page's `canAccess()`, which [Pages](pages.md#restricting-who-opens-the-page) explains, still decide.
On a panel without an access rule, a page you open this way is open to guests too.
The profile page is an exception, because it refuses a guest itself.

A user who mistyped their address at registration cannot reach the profile page to correct it.
The example opens that page to them, handed to the panel with `profile(OpenProfile::class)`.

<Example name="panels/account-pages/open-profile" no-preview />

## Verifying a change of email address

`emailChangeVerification()` keeps a user's stored address until they open a link that was emailed to the new one.
The profile page saves the other fields of the form at once and shows the stored address again.
The example adds it to a panel with a profile page, which is the only page that asks for a change.

<Example name="panels/account-pages/email-change-panel-provider" no-preview />

A save with a new address sends two emails.
The new address gets a link that completes the change, and the stored one gets a notice.
The notice names the new address and holds a link that blocks the change.
Neither email holds what the other's link needs.
A user who had no address gets the first email alone.

Only the profile page waits for the link.
A form of your own that maps `email`, such as a resource's edit page over your users, writes the address at once.

The user class judges the new address before any email goes out, so its constraints on `email` hold with or without `emailChangeVerification()`.
A refused address shows its message at the field.

The change link works for an hour, once, for the signed-in user who asked, and while their stored address stays the same.
It ends sooner when the change was blocked, or when the application's cache lost it, and the user then asks again.
When another account took the address since, the user keeps their own and reads that the address is no longer available.
A change that goes through marks the address verified, on a user class that implements `MustVerifyEmail`.

The block link works for an hour, however often it is opened, for the same user.
Once the change went through, it says that the change could not be blocked.
Both links answer a guest, a forged link and an expired one as the link of [Verifying an email address](#verifying-an-email-address) does.

Without `emailChangeVerification()`, the save writes the new address at once.
It marks that address unverified on a class that implements `MustVerifyEmail`, and a panel with `emailVerification()` emails its link.

## Editing the profile

`profile()` adds a page at `/profile` on which signed-in users change their name, their email address and their password.
The user's name in the user menu links to it, as [User menu](user-menu.md#changing-the-profile-item-and-sign-out) explains.
A guest who opens it is sent to sign in.

The page is a centered card by default, without the sidebar.
`isSimple: false` draws it in the panel's own layout.
The example does that, so the page shows the panel's sidebar and topbar around the form.

<Example name="panels/account-pages/profile-panel-provider" no-preview />

The page asks for the current password once the user types a new password or another address, and your server checks it on the save.
That check is `currentPassword()`, which [Text input](../forms/text-input.md#checking-the-current-password) explains.
A save of the name alone asks for nothing.

The stored password never reaches the browser, and a blank password field keeps it.
A new one ends the user's other sessions, under the same condition as a password reset, and keeps this one.

A save with an address that another account has shows "This value is already taken."
The page therefore tells a signed-in user that the account exists, and the limits keep that answer to five saves a minute.

| Method | What it does |
| --- | --- |
| `simpleProfilePage()` | Sets what `isSimple:` sets, `true` by default |

## Adding fields to the profile

A subclass of `Sylament\Panels\Auth\Pages\EditProfile` adds fields to the profile page and changes what a save does.
Hand it to the panel, as in `profile(EmployeeProfile::class)`; `profile()` takes a page class and no controller.

An override of `form()` calls `parent::form($schema)`, which binds the form to the signed-in user, and replaces the components.
Keep `getCurrentPasswordFormComponent()` in the list.
Without it, whoever finds a session open sets a new password or moves the account to their own address.
The field asks only when `password` or `email` changes.
For another field that signs the user in or recovers the account, override the method and return the parent's field with `visible(true)`.

The user chooses the value of every field of the form, a hidden one included.
Give the form no field for a role or a verified mark.

The example adds a job title, which a user changes without typing their password.

<Example name="panels/account-pages/employee-profile" no-preview />

An override of `getPasswordFormComponent()` changes what the parent's returns.
A field written anew must keep `password()`, or the page fills it with the stored hash and sends that to the browser.
It must also keep `string()` and hash what it hands on, as the registration page's does.

The hooks run in the order of the table, and `halt()` in a hook of a save stops the save there.
`halt()` in `afterSave()` comes after the write, so the user stays changed.
It stops the verification email for a new address, while the two emails of `emailChangeVerification()` still go out.

| Hook | When it runs |
| --- | --- |
| `beforeFill()` | When the page loads, before the form is filled from the user |
| `afterFill()` | When the page loads, after the form is filled |
| `beforeValidate()` | On a save within the limits, before the form is validated |
| `afterValidate()` | After the form passes validation |
| `beforeSave()` | After `afterValidate()`, before `mutateFormDataBeforeSave()` |
| `afterSave()` | After the user is stored, before the notification and the redirect |

| Method | What it does |
| --- | --- |
| `fillForm()` | Fills the form from the user and runs `beforeFill()` and `afterFill()`, so an override that fills it otherwise runs neither |
| `mutateFormDataBeforeFill()` | Receives the user's values, without the password, and returns those that fill the form |
| `mutateFormDataBeforeSave()` | Receives the validated data, a new password in it hashed, and returns the data to map onto the user; a key that no field maps is refused with a `LogicException` |
| `handleRecordUpdate()` | Receives the changed user, stores it and returns it; an override sets more on the user and calls the parent. To refuse a save, call `halt()` before that call, because what the parent stored stays, and an override that only returns still stores the changes. With `emailChangeVerification()`, the user still holds the stored address here |
| `getUser()` | Returns the signed-in user, whom the page reads and writes; the page edits whomever an override returns |
| `getRedirectUrl()` | Returns the URL a save sends the user to, or `null` to stay, the default; a user whose new address must be verified goes to the prompt instead |
| `getSavedNotification()`, `getSavedNotificationTitle()` | Return the notification of a save and its title, "Saved"; `null` from either sends none |
| `sendEmailChangeVerification()` | Records the change and sends its two emails; without a call to the parent, the change never happens |
| `getEmailChangeVerificationSentNotification()` | Receives the new address and returns the notification that names it, or `null` for none; escape the address in a text of your own, because a notification renders HTML |
| `getLabel()` | Returns the page's title, "Profile" by default |
| `getNameFormComponent()`, `getEmailFormComponent()`, `getPasswordFormComponent()`, `getPasswordConfirmationFormComponent()`, `getCurrentPasswordFormComponent()` | Return the five fields; a form without the email field asks for the current password on every save |
| `save()` | Runs a save; an override carries `#[LiveAction]` and calls the parent, which holds the limits, the check of the current password and the hold on a new address |
| `getSaveFormAction()`, `getCancelFormAction()` | Return the buttons under the form, as [Create record](create-record.md#changing-the-forms-buttons) explains for the row |

## Limiting the attempts

Every account page and every link that a signed-in user opens counts its attempts in windows of one minute, and no setting turns that off.
An attempt counts before the form is validated, so a refused form counts too, while a link counts once its signature holds.

| Page or link | Attempts a minute | Counted by |
| --- | --- | --- |
| Registration page | 2 | the client's address |
| Registration page | 2 | the typed email address, for each user class |
| Page that asks for a reset link | 2 | the client's address |
| Password reset email | 1 | the account |
| Page that sets the new password | 2 | the client's address |
| Page that sets the new password | 2 | the link's email address, for each user class |
| "Resend it" on the verification prompt | 2 | the client's address |
| "Resend it" on the verification prompt | 2 | the signed-in user |
| Save of the profile page | 5 | the client's address |
| Save of the profile page | 5 | the signed-in user |
| Link that verifies an address | 6 | the signed-in user |
| Link that completes an email change | 6 | the signed-in user |
| Link that blocks an email change | 6 | the signed-in user |

Where a page has two rows, the second counts only while the first is within its limit.
All panels share the count of a client's address, and two spellings of one email address that differ in case or accents count as one.
An IPv6 client counts by its `/64` network.

Past a limit, a page shows a notification with the seconds to wait, and a link answers 429 with a `Retry-After` header.
The limit of the password reset email is silent: the page says the same and sends nothing.

`getRateLimitedNotification()` returns the notification of the page, on each of the five page classes.
It receives the seconds to wait, and `null` shows none.
The example is a registration page that names a support address in it.

<Example name="panels/account-pages/rate-limited-notification" no-preview />

On several servers, share the [`cache.app`](https://symfony.com/doc/current/cache.html) pool between them.
Its store holds the attempt counts, and each email change that waits for its link.
A server that never saw a change answers its block link with "blocked", while the change still works.

Point `LOCK_DSN` at a store the servers share too, such as Redis or the database, because a `flock` store locks on one machine.
Symfony's [Lock](https://symfony.com/doc/current/lock.html#available-stores) documentation lists the stores.

Behind a proxy, set [`framework.trusted_proxies`](https://symfony.com/doc/current/deployment/proxies.html), or every visitor shares the proxy's address and its limits.
Name only your own proxies there, because a client that Symfony trusts as one can send a new address with each attempt.

| Method | What it does |
| --- | --- |
| `isRegisterRateLimited()` | Counts a registration by the typed email address and returns whether it is past the limit; an override without a call to the parent removes that limit |
| `isResetPasswordRateLimited()` | Does the same on the page that sets the new password, for the link's address |

## Changing the account emails

The account emails are four classes in `Sylament\Panels\Auth\Notifications`, each a `TemplatedEmail` of Symfony's [Mailer](https://symfony.com/doc/current/mailer.html).
Each draws the template of its name in `@SylamentPanels/partials/Email/`.

| Class | When it is sent |
| --- | --- |
| `ResetPassword` | To the account's stored address, when someone asks for a reset link |
| `VerifyEmail` | To an address that is not verified, after a registration, a change on the profile page or "Resend it" |
| `VerifyEmailChange` | To the new address of a change that waits for its link; it extends `VerifyEmail`, and its template extends that one's |
| `NoticeOfEmailChangeRequest` | To the stored address, when a change waits for its link |

An override in your application's `templates/bundles/SylamentPanelsBundle/partials/Email/` changes one email, or all four through `index.html.twig`.
[Templates](../customization/templates.md#overriding-an-account-email) lists the blocks.
The example adds a line under the button of the reset email, in `ResetPassword.html.twig` of that folder.

<Example name="panels/account-pages/reset-email" no-preview />

| Variable | What it holds |
| --- | --- |
| `url` | The signed link; whoever holds the link of a reset email can set the password |
| `brandName` | The panel's brand name as text, or `null` |
| `expiresInMinutes` | The minutes the link works for, in the reset email alone |
| `newEmail` | The address the account moves to, in the notice alone |
| `actionLabel` | The text of the button, which a template sets at its top level with `{% set %}` |
| `dir` | `ltr` or `rtl`, the direction of the email's locale |

A listener of the mailer's `MessageEvent` reaches an email by its class, for what is no part of the template.
The example gives the reset email an address for replies.

<Example name="panels/account-pages/reset-email-listener" no-preview />

Each email is written in the locale of the request that asked for it.
A text alone changes in the `sylament-panels` catalogue, under the keys that start with `auth.notifications`, as [Translations](../customization/translations.md#changing-a-text) explains.
An email that the mailer refuses is logged without its link, and the user reads no error.

## Choosing where a user lands

Four contracts in `Sylament\Panels\Auth\Http\Responses\Contracts` decide where a password reset or an opened link sends the user.
Each declares `toResponse(Request $request): Response`.

| Contract | Where it lands by default |
| --- | --- |
| `PasswordResetResponse` | After a new password was stored: the login page, or the panel when it has none |
| `EmailVerificationResponse` | After the verification link, and for a verified user who opens the prompt: the page the user first asked for, else the panel |
| `EmailChangeVerificationResponse` | After the link that completes an email change: the profile page, or the panel when it has none |
| `BlockEmailChangeVerificationResponse` | After the link that blocks an email change: the profile page, or the panel when it has none |

A service of yours that implements a contract and carries [`#[AsAlias]`](https://symfony.com/doc/current/service_container/autowiring.html) replaces the default, on every panel.
It replaces the whole default, the return to the page that the user first asked for included.
The example sends each user who verified their address to a page of the application.

<Example name="panels/account-pages/verification-response" no-preview />

A registration lands where the firewall sends a sign-in: the page the visitor first asked for, else its `default_target_path`.

## Listening to account events

The events in `Sylament\Panels\Auth\Events` tell your application what the account pages did.
Each holds the user in its public `$user` property, and a listener receives it as [Events and Event Listeners](https://symfony.com/doc/current/event_dispatcher.html) explains.
The example logs each new account.

<Example name="panels/account-pages/registered-listener" no-preview />

`Registered` is dispatched before the verification email and the sign-in.
A listener that throws leaves the user stored, signed out and without that email.

A listener that changes the user flushes the change itself.
The panel puts back what changed on the signed-in user and was not stored by the end of the request.

| Event | When it is dispatched |
| --- | --- |
| `Registered` | After a registration was stored |
| `PasswordResetLinkSent` | After the mailer took a reset email, once the response has left |
| `PasswordReset` | After a new password was stored through a reset link; revoke there what a password does not end, such as API tokens |
| `Verified` | After a verification link marked the address, and not when the link is opened again |
| `EmailChangeVerified` | After a link moved the account to its new address, for a user who had one before; `getPreviousEmail()` returns the old one |

## Changing the URLs of the account pages

The slug and prefix methods of the panel move the account pages, and each URL starts with the panel's path.
The example serves registration at `/customers/sign-up` and the two password reset pages under `/customers/forgotten-password`.

<Example name="panels/account-pages/slugs-panel-provider" no-preview />

The `PUBLIC_ACCESS` rule for the guest pages names their paths, so change it together with the slugs, or guests cannot open them.
Take the old path out of it, because the rule otherwise opens a page of your own at that path.

`$slug` on your subclass of `EditProfile` moves the profile page.
[Panel](panel.md#linking-to-the-panels-routes) lists the route names, which no slug changes.

| Method | What it does |
| --- | --- |
| `registrationRouteSlug()` | Sets the slug of the registration page, `register` by default |
| `passwordResetRoutePrefix()` | Sets the prefix of both password reset pages, `password-reset` by default |
| `requestPasswordResetRouteSlug()`, `resetPasswordRouteSlug()` | Set the slug of each page under that prefix, `request` and `reset` by default |
| `emailVerificationRoutePrefix()` | Sets the prefix of the prompt and the verification link, `email-verification` by default |
| `emailVerificationPromptRouteSlug()`, `emailVerificationRouteSlug()` | Set the slug of the prompt and of the link under that prefix, `prompt` and `verify` by default |
| `emailChangeVerificationRoutePrefix()`, `emailChangeVerificationRouteSlug()` | Set the prefix and the slug of the link that completes an email change, `email-change-verification` and `verify` by default; the link that blocks it adds `/block` |
| `getRegistrationUrl()`, `getRequestPasswordResetUrl()`, `getEmailVerificationPromptUrl()`, `getProfileUrl()` | Return the URL of the page, or `null` on a panel without it |
| `getResetPasswordUrl()` | Returns a signed reset link for the user it receives, which works for an hour, for an email of your own such as an invitation; send it to that user's stored address alone and log it nowhere, because it sets their password |
| `getVerifyEmailUrl()` | Returns a signed verification link for the user it receives, which works for an hour; email it to the address it verifies alone, because opening it is the only proof of that address |
| `getVerifyEmailChangeUrl()`, `getBlockEmailChangeVerificationUrl()` | Return the two links of an email change, which `sendEmailChangeVerification()` emails; a link that you build yourself completes or blocks no change, because the profile page records only the change link that it emails; change the two emails as [Changing the account emails](#changing-the-account-emails) explains |
