---
description: 'What the account pages share: the users they read and write, the signed links their emails carry, the limits on their attempts, the events they dispatch, their routes and packages, and where they land a user.'
ports:
  - vendor/filament/filament/src/Auth/Events/
owns:
  - packages/panels/src/Auth/AccountLimiter.php
  - packages/panels/src/Auth/AccountLinks.php
  - packages/panels/src/Auth/AccountUsers.php
  - packages/panels/src/Auth/Concerns/HasUserClass.php
  - packages/panels/src/Auth/Events/
  - packages/panels/src/Auth/GuestPageController.php
  - packages/panels/src/Auth/UserRow.php
  - packages/panels/src/DependencyInjection/Compiler/UserClassPass.php
  - packages/panels/src/EventListener/RestoreSignedInUserListener.php
---
# Account pages (panels)

Registration, password reset, email verification, the email change and the profile page work on one user class of the application, and this file holds what they share.
Three `@internal` services do the work: [`AccountUsers`](../../../packages/panels/src/Auth/AccountUsers.php) finds, writes and saves a user, [`AccountLinks`](../../../packages/panels/src/Auth/AccountLinks.php) signs and checks a link, and [`AccountLimiter`](../../../packages/panels/src/Auth/AccountLimiter.php) counts attempts.
The sign-in and the reader of the request's firewall, `CurrentUser`, are in [authentication.md](authentication.md), with the panel's methods that switch the pages on.
Each page has a file of its own: [registration.md](registration.md), [password-reset.md](password-reset.md), [email-verification.md](email-verification.md) and [edit-profile.md](edit-profile.md).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Concerns\HasUserClass`](../../../packages/panels/src/Auth/Concerns/HasUserClass.php): `$userClass`, `getUserClass()` | `$userModel` and `getUserModel()` of [`Register`](../../../vendor/filament/filament/src/Auth/Pages/Register.php) | done | — | [diverges](#the-user-class-is-the-one-the-firewalls-entity-provider-loads) |
| [`UserClassPass`](../../../packages/panels/src/DependencyInjection/Compiler/UserClassPass.php) | no Filament counterpart: Laravel's guard names its provider's model at run time | done | — | [diverges](#the-user-class-is-the-one-the-firewalls-entity-provider-loads) |
| [`AccountUsers`](../../../packages/panels/src/Auth/AccountUsers.php): finding, reading, writing, previewing, hashing and saving a user | the Eloquent calls of Filament's account pages | done | — | [semantics](#the-pages-write-the-users-name-email-and-password) · [semantics](#each-service-exists-without-its-package-and-its-use-throws) · [diverges](edit-profile.md#a-new-address-is-held-back-before-the-user-is-mapped) |
| [`AccountUsers::transaction()`](../../../packages/panels/src/Auth/AccountUsers.php) | `CanUseDatabaseTransactions` on Filament's account pages | done | — | [diverges](#a-transaction-locks-the-users-row-and-reads-it-again) · [diverges](#a-password-another-session-stored-ends-this-session-in-a-transaction-too) |
| [`RestoreSignedInUserListener`](../../../packages/panels/src/EventListener/RestoreSignedInUserListener.php) | `discardUnsavedRecordChanges()` of [`EditProfile`](../../../vendor/filament/filament/src/Auth/Pages/EditProfile.php) | done | — | [diverges](#a-refused-save-leaves-the-signed-in-user-as-stored-on-every-panel-request-that-writes) |
| [`UserRow`](../../../packages/panels/src/Auth/UserRow.php) | no Filament counterpart: Filament reads the whole model again | done | — | [diverges](#a-refused-save-leaves-the-signed-in-user-as-stored-on-every-panel-request-that-writes) · [diverges](#a-password-another-session-stored-ends-this-session-in-a-transaction-too) |
| [`AccountLinks`](../../../packages/panels/src/Auth/AccountLinks.php): `sign()`, `isValid()`, `verify()` | Laravel's `URL::temporarySignedRoute()` and its `signed` middleware, and the password broker's tokens | done | — | [diverges](#a-link-holds-only-while-what-it-depends-on-is-unchanged) |
| [`AccountLinks::getFingerprint()`](../../../packages/panels/src/Auth/AccountLinks.php) | the `verificationSignature` of `FilamentManager::getBlockEmailChangeVerificationUrl()` | done | — | [diverges](#a-link-is-named-by-a-hash-of-its-signature) |
| [`AccountLimiter`](../../../packages/panels/src/Auth/AccountLimiter.php) | `WithRateLimiting` and the `RateLimiter` calls of Filament's account pages | done | — | [diverges](#an-attempt-counts-by-address-and-by-whom-it-is-about) · [semantics](#each-service-exists-without-its-package-and-its-use-throws) |
| The routes of the account pages and links, and the packages they need | the `auth.` routes of [`routes/web.php`](../../../vendor/filament/filament/routes/web.php) | done | — | [semantics](#the-account-pages-are-mounted-for-a-panel-that-calls-their-methods) · [semantics](#an-account-page-without-its-package-throws-where-the-panel-is-read) · [diverges](#a-links-path-names-nobody-and-the-panel-chooses-what-the-link-depends-on) |
| [`GuestPageController`](../../../packages/panels/src/Auth/GuestPageController.php) | the signed-in half of `mount()` on [`Register`](../../../vendor/filament/filament/src/Auth/Pages/Register.php) and the two pages of [`PasswordReset/`](../../../vendor/filament/filament/src/Auth/Pages/PasswordReset) | done | — | [diverges](#a-controller-turns-a-signed-in-visitor-away-from-the-guest-pages) |
| [`Events\Registered`](../../../packages/panels/src/Auth/Events/Registered.php), [`Events\EmailChangeVerified`](../../../packages/panels/src/Auth/Events/EmailChangeVerified.php) | [`Auth/Events/`](../../../vendor/filament/filament/src/Auth/Events) | done | — | [diverges](#an-event-holds-the-user-itself-and-is-final) |
| [`Events\Verified`](../../../packages/panels/src/Auth/Events/Verified.php), [`Events\PasswordReset`](../../../packages/panels/src/Auth/Events/PasswordReset.php), [`Events\PasswordResetLinkSent`](../../../packages/panels/src/Auth/Events/PasswordResetLinkSent.php) | Laravel's `Illuminate\Auth\Events`, which Filament's pages dispatch | done | — | [diverges](#an-event-holds-the-user-itself-and-is-final) |

## Semantics

### The pages write the user's `name`, `email` and `password`

The pages and controllers read and write these three members on the user class by getter and setter or public property, through the port's `PropertyAccessor`, as Filament's fill the three attributes of an Eloquent user.
A user class therefore needs each member a page's form keeps, under exactly that name.
`email` is a mapped field of the class too, because the `unique()` of the two forms that take an address, the password reset pages and the link of an email change look a user up by it in a query; behind `name` and `password` another column is the entity's own affair, so `getPassword()` may read any field.
`read()` answers a string or `null`, a `Stringable` as its text, and throws for any other value.
`find()` looks a user up by the criteria a page hands it, on the class's own repository, whichever manager maps the class.
A password is hashed by the hasher `security.yaml` configures for the user class, or by the one a user names who implements Symfony's `PasswordHasherAwareInterface`, so a sign-in and a password upgrade read what the pages wrote.
A registration hashes the password before `makeUser()` builds the user, so it goes by the class alone.
`AccountUsers::getUser()` answers only a user a Doctrine manager holds, and throws a `LogicException` for any other, where Filament's throws for a user that is no Eloquent model.

### Each service exists without its package, and its use throws

`AccountUsers` takes the token storage, the hasher factory and Doctrine's registry null-on-invalid, and `AccountLimiter` the `limiter_builder` that `symfony/rate-limiter` registers, so a kernel without SecurityBundle, DoctrineBundle or the rate limiter, the docs site's among them, builds both.
Only the first use throws a `LogicException`, naming the package to install ([the guarded optionals](../../internals/dependencies.md#the-guarded-optionals-and-their-pins)).

### The account pages are mounted for a panel that calls their methods

A panel mounts nothing of an account page until it calls the page's method, and every route has Filament's name and its path below the panel's:

- `registration()` mounts `auth.register` at `/register`;
- `passwordReset()` mounts `auth.password-reset.request` at `/password-reset/request` and `auth.password-reset.reset` at `/password-reset/reset`;
- `emailVerification()` mounts `auth.email-verification.prompt` at `/email-verification/prompt` and `auth.email-verification.verify` at `/email-verification/verify`;
- `emailChangeVerification()` mounts `auth.email-change-verification.verify` at `/email-change-verification/verify` and `auth.email-change-verification.block-verification` at `/email-change-verification/verify/block`;
- `profile()` mounts `auth.profile` at the page's own slug, `/profile`.

Each answers `GET` alone, because a page's live requests go to the live route below the page's path, and a link is opened.
The slug and prefix methods move the paths, and an empty prefix leaves no empty segment behind.
An action names a page class or a controller, as [`login()`'s](authentication.md#the-login-and-logout-routes-are-mounted-for-a-login-panel) does, a `Closure` is refused when the routes load, and `profile()` takes a page class alone, as Filament's does.
The condition of `emailChangeVerification()` is read when the routes load, as in Filament, so a `Closure` there cannot answer per request.

### An account page without its package throws where the panel is read

The route loader throws a `LogicException` naming the panel's call and the package when it reads a panel that calls one of the five methods without SecurityBundle or the rate limiter, or one of the three that send emails (`passwordReset()`, `emailVerification()`, `emailChangeVerification()`) without the mailer, because a page that worked unlimited or never sent its email would read as a working one.
`framework.rate_limiter` and `framework.mailer` switched off count as missing, because the loader asks for the services themselves: the bundle hands it a closure of `limiter_builder` and of `mailer`, and `null` where the container has no such service.
The loader never calls those closures, because building a mailer reads its DSN from the environment, which a deployment that warms the router ahead of time may not have yet.
A panel that calls none of the five loads on a kernel without any of the packages.

## Divergences

### The user class is the one the firewall's entity provider loads

Filament asks the panel's guard for its provider's model.
Here `UserClassPass` maps each `entity` provider of `security.yaml` to the class it loads when the container compiles, into the `sylament_panels.user_classes` parameter, and `getUserClass()` answers the class of the provider the request's firewall names.
A page under a firewall whose provider is no entity provider (`memory`, `ldap`, a chain, a service of the application's own) sets `$userClass`, or `getUserClass()` throws a `LogicException` naming the firewall and that property.
The members are `$userClass` and `getUserClass()` for Filament's `$userModel` and `getUserModel()`, because the model vocabulary goes with Eloquent, and every guest page has them where Filament's registration page alone does.

### A transaction locks the user's row and reads it again

Filament wraps a page's work in a database transaction, over the user as the request loaded it.
`transaction()` first locks the user's row and refreshes the user, so of two requests about one user the second reads what the first stored, runs the work, and flushes.
Work that stores what is already on the user, as the profile page's save does, passes `shouldRefresh: false`, because the refresh would drop it.
MySQL and PostgreSQL hold the row until the commit; SQLite has no row lock, so there the last write wins.
The statement that reads the user takes the lock itself, because MySQL answers a plain read inside a transaction the application opened earlier as the row was at that transaction's first read.
On PostgreSQL the lock is a statement of its own: it refuses `FOR UPDATE` on an outer join, which Doctrine's read of a user with an inverse one-to-one holds, and its default isolation level answers the plain read that follows from the row as it is.

A `Halt` thrown by the work commits what was flushed before it unless it asks for a rollback, as Filament's pages and [an action's transaction](../actions/can-use-database-transactions.md#the-transaction-trio-resolves-a-doctrine-connection-instead-of-a-facade) have it, and a validation error rolls back.
Both leave the entity manager open, because the page still draws the user, whom a closed manager no longer holds.
Any other throwable rolls back and closes it, as Doctrine's `wrapInTransaction()` does.

### A password another session stored ends this session, in a transaction too

Laravel keeps a hash of the password in the session and compares it as a request starts, and [SecurityBundle compares the session's user](edit-profile.md#a-new-password-ends-every-other-session-and-keeps-this-one) with the stored one then.
The refresh of `transaction()` would undo that for a request already running when another session stores a new password: the user would take the new hash over, SecurityBundle would write it into this session, and the session would outlive the change meant to end it.
So once the row is locked, `transaction()` compares the stored password of the signed-in user with the one the request loaded, and when they differ it leaves the loaded one on the user and throws security-core's `AccessDeniedException`.
The work never runs, the request answers 403 with nothing stored, and the next request finds the old hash in the session and signs the user out.

The password is the mapped field whose value `getPassword()` answers, whatever its name.
A password this request stored itself is no other session's, whether it went through a flush or a statement of the application's own.
A user class whose `getPassword()` answers no mapped field as it is, such as one that builds the hash or reads it off another entity, is not compared.
A user who is not the signed-in one is not either, so the reset page still answers a link another submit used as [any other dead link](password-reset.md#a-link-that-opens-nothing-sends-the-visitor-to-ask-for-another).

### A refused save leaves the signed-in user as stored, on every panel request that writes

Filament refreshes the user model after a profile save it refused, for the calls the same request still runs.
Here the hazard is the next request: SecurityBundle writes the token's user into the session as the request leaves it and compares it with the stored one on the next, so an identifier or password that was changed and never stored signs the user out.
[A refused save leaves the record changed](../schemas/can-be-validated.md#a-refused-submit-leaves-the-record-mutated) wherever users reach their own record: on the profile page, an edit page, in a row action, a relation manager or a page of the application's own, and through the links of the account emails.

`RestoreSignedInUserListener` therefore covers every request to the panels' live route and the three link controllers, and no page or controller wraps its work.
Before UX hydrates the component, it keeps the value of each mapped field of the token's user.
While one user impersonates another through the firewall's `switch_user`, SecurityBundle keeps and compares both in the session, so the listener does the same for each user behind the `SwitchUserToken`, and a refused save of the impersonator's own record signs nobody out either.
Once the request has its response, and before SecurityBundle writes the session, it compares the fields with the kept values, and where some differ it reads those columns of the user's row, once.
A value the row holds was stored and stays.
Where the row holds the kept one, nothing was stored, and that one goes back through the class metadata.
An embeddable with such a field is built anew from all its fields, as a load builds it, because a readonly one refuses a write to them, so a field the request stored stays beside one that goes back.

The row decides first, and not the unit of work, whose record of what is stored is wrong once an outer transaction rolled a flush back and gone once a failed flush closed the manager; a closed manager still runs the query.
A row may spell a stored value another way, though: a database gives a decimal the digits of its column, and MySQL a JSON document an order of keys of its own.
So where the row holds neither the user's value nor the kept one, the user goes back to what the unit of work last read or flushed for that field, and to the kept one when it has no record.
A later flush, such as that of a listener which stamps the user once the response is sent, then finds no change there and leaves the row alone.

Two objects count as the same value when the field's type writes the same for both, as a flush compares them, because the row hands back another instance than the one that was stored.
A request that leaves the user as it was loaded runs no query.

Neither a `clone` nor `refresh()` would do.
A clone runs the user class's own `__clone()`, which in the form Doctrine documents drops the id.
A refresh would hand this session a password another session stored while the request ran, and the change would not end it, so a value that only the row holds is never taken over either.

The identifier is always put back, without reading the row, because Doctrine stores no new one: one left on the user could name another user in the session, and Doctrine empties the generated one of a user who was deleted, which the next request could not look up.

A page load is left out, because reading the token there would, under a lazy firewall, load a user whom nothing else on a public page asks for.
A user no entity manager holds is left alone, and so is an application's own live component that posts to UX's route instead of the panels' live route.

Its limits:

- whatever the request changed and has not flushed by the response counts as refused, so a listener that stamps the user, with a last-seen date for one, flushes before it;
- a stored value the row spells another way goes back on the user when a failed flush has closed the manager since; the row keeps it, because that manager flushes nothing more;
- a mutable object edited in place is out of reach, as it is for a flush, which compares it by identity;
- a readonly embeddable nested in one that a readonly property of the user holds, and replaced there, ends the request in an error, because neither the property nor its fields take a write;
- an application that refreshes the signed-in user itself takes over what another session stored, a new password included, where [`transaction()` refuses](#a-password-another-session-stored-ends-this-session-in-a-transaction-too).

### A link holds only while what it depends on is unchanged

Laravel keeps a hashed reset token in a table, and Filament's verification links carry the user's id and a hash of the email in their path.
Here every link is a URL signed by Symfony's `UriSigner`, which expires after 60 minutes, Laravel's default for both, and takes a version: a string folded into the signature and never shown in the URL.
The version is what has to stay true for the link to work, such as a user's record key or stored password hash, so a reset link dies with the password it was sent for, and nothing is stored or cleaned up.
A version of several parts is their JSON list, because joined parts would let two versions give one string (`1` and `2a@example.com`, `12` and `a@example.com`).
The signature covers the whole URL, so another host and an added query parameter are refused, and a link built under a forged `Host` header verifies when it is opened under that same host, which `framework.trusted_hosts` or a panel's `domain()` prevents.
`verify()` throws Symfony's `SignedUriException`: 404 for an unsigned or forged link, 403 for an expired one, where Laravel's `signed` middleware answers 403 for each.

### A link is named by a hash of its signature

Filament puts the signature of the email-change link into the link that blocks the change, which is mailed to the old address.
`getFingerprint()` answers the SHA-256 of a signed URL's signature instead, so the notice to the old address can name the link without holding what completes the change.

### An attempt counts by address and by whom it is about

Filament counts a page's calls by component class, method and address through `WithRateLimiting`, and a registration by the email too.
`AccountLimiter` counts by address (`hitAddress()`), by the email someone typed (`hitSubject()`) and by the stored user (`hitUser()`), in one-minute fixed windows of the application's `RateLimiterBuilder`, under the action's name and a `sha256` key, so no address or email is stored.
Each method answers the seconds to wait past the limit, else `null`, so the page decides whether it says so.
An IPv6 client counts by its /64, as Symfony's `#[RateLimit]` counts it, because one client commonly holds a whole /64.
A typed email is transliterated to ASCII and lower-cased, as Filament's is, because a database may match two spellings of one address.
It counts per user class, as Filament's registration counts it per guard and model, so two panels over two classes do not use up each other's attempts on one address.
A user counts by its class and its record key exactly as it is spelled, because the users of two panels may be two classes with the same keys, and two string keys may differ in case alone, so none of them uses up another's attempts.
The profile and registration forms are validated by the counted submit alone, as Filament's are: [the pass that validates a refused form again on every later request](../schemas/can-be-validated.md#sticky-re-validation-replaces-filaments-submit-only-model) would answer whether a guessed current password is right, or an address taken, outside every limit.
So the messages of a refused submit go with the next live request, where Filament's stay until the next submit.
Without `symfony/lock` a window is read and then written, so attempts that arrive together can pass the limit together.

### An event holds the user itself and is final

Laravel's `SerializesModels` queues an event's user as an identifier, and Filament's two events are open classes with a protected user.
Here the five are `final readonly` value objects with a public `$user`, any `UserInterface`, dispatched through the application's event dispatcher, and Filament's `getUser()` and `getPreviousEmail()` stay on the two events that have them.
The page or controller whose work an event announces dispatches it once that work is stored: `Registered` the registration page, `PasswordResetLinkSent` (once the mailer took the email) and `PasswordReset` the two password reset pages, `Verified` the verification link, and `EmailChangeVerified` the link that changes the address.

### A link's path names nobody, and the panel chooses what the link depends on

Filament's paths carry the user's id with a hash or the encrypted new email, and its reset link a token.
Here no path has a placeholder, and the query carries only what the page needs to know: the stored address in a reset link, the new address in the two links of an email change, and in the one that blocks it the address the user had, [which tells whether the change went through](edit-profile.md#the-block-link-says-whether-the-change-went-through).
The four getters on the panel sign each link ([diverges](#a-link-holds-only-while-what-it-depends-on-is-unchanged)) under a version that binds it to its user:

- `getResetPasswordUrl($user)` under the user identifier and the stored password hash, so any new password ends it, and without Filament's `$token`, since there is none;
- `getVerifyEmailUrl($user)` under the user's record key and `getEmailForVerification()`, for a user that implements [`MustVerifyEmail`](email-verification.md#the-contract-changes-the-user-and-saves-nothing);
- `getVerifyEmailChangeUrl($user, $newEmail)` under the record key and the current address, so it dies once the address changed, by itself or otherwise;
- `getBlockEmailChangeVerificationUrl($user, $newEmail, $verification)` under the record key alone, so it still answers when the change it would block went through, `$verification` being [the change link's fingerprint](#a-link-is-named-by-a-hash-of-its-signature).

The three links a signed-in user opens take the record key rather than the user identifier, because the identifier is often the address that changes.
`getEmailVerificationRouteSlug()` and `getEmailChangeVerificationRouteSlug()` keep the `$suffix` Filament appends its placeholders with, optional here, where only the block link has one.

### A controller turns a signed-in visitor away from the guest pages

Filament's three guest pages redirect a signed-in user from `mount()`, to the URL the session kept or the panel's.
Here `GuestPageController` answers their routes: a visitor who is fully signed in is sent to the panel's URL before a page is built, and a user the firewall only remembers gets the page, as on [the login page](authentication.md#the-login-and-logout-routes-are-mounted-for-a-login-panel).
A controller of the application's own given as the action decides for itself.

### Where an account page or link lands is a service behind a contract

Filament's response contracts extend Laravel's `Responsable` and are bound in the container.
Here `PasswordResetResponse`, `EmailVerificationResponse`, `EmailChangeVerificationResponse` and `BlockEmailChangeVerificationResponse` are interfaces of one method, `toResponse(Request $request): Response`, each aliased to a default service of the same name, and an application replaces one by aliasing the interface to its own service.
A password reset lands on the login page, else the panel; a verified address on the target path the firewall kept, which is read once, else the panel; the two links of an email change on the profile page, else the panel, where Filament's look for the kept URL first.
`EmailVerificationResponse` and the controller that answers it are registered only on a kernel with SecurityBundle, because the response reads the target path through `TargetPathTrait` of `symfony/security-http`, and the container cannot load a class whose trait is not installed.
`LoginResponse`, `LogoutResponse` and `RegistrationResponse` have no counterpart, because [the firewall decides them](authentication.md#where-a-sign-in-or-a-sign-out-lands-is-the-firewalls-configuration).
