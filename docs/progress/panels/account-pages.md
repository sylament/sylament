---
description: 'What the account pages share: the users they read and write, the signed links their emails carry, the limits on their attempts, and the events they dispatch.'
ports:
  - vendor/filament/filament/src/Auth/Events/
owns:
  - packages/panels/src/Auth/AccountLimiter.php
  - packages/panels/src/Auth/AccountLinks.php
  - packages/panels/src/Auth/AccountUsers.php
  - packages/panels/src/Auth/Concerns/HasUserClass.php
  - packages/panels/src/Auth/Events/
  - packages/panels/src/DependencyInjection/Compiler/UserClassPass.php
---
# Account pages (panels)

Registration, password reset, email verification, the email change and the profile page work on one user class of the application, and this file holds what they share.
Three `@internal` services do the work: [`AccountUsers`](../../../packages/panels/src/Auth/AccountUsers.php) finds, writes and saves a user, [`AccountLinks`](../../../packages/panels/src/Auth/AccountLinks.php) signs and checks a link, and [`AccountLimiter`](../../../packages/panels/src/Auth/AccountLimiter.php) counts attempts.
The sign-in and the reader of the request's firewall, `CurrentUser`, are in [authentication.md](authentication.md).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Concerns\HasUserClass`](../../../packages/panels/src/Auth/Concerns/HasUserClass.php): `$userClass`, `getUserClass()` | `$userModel` and `getUserModel()` of [`Register`](../../../vendor/filament/filament/src/Auth/Pages/Register.php) | done | — | [diverges](#the-user-class-is-the-one-the-firewalls-entity-provider-loads) |
| [`UserClassPass`](../../../packages/panels/src/DependencyInjection/Compiler/UserClassPass.php) | no Filament counterpart: Laravel's guard names its provider's model at run time | done | — | [diverges](#the-user-class-is-the-one-the-firewalls-entity-provider-loads) |
| [`AccountUsers`](../../../packages/panels/src/Auth/AccountUsers.php): finding, reading, writing, hashing and saving a user | the Eloquent calls of Filament's account pages | done | — | [semantics](#the-pages-write-the-users-name-email-and-password) · [semantics](#each-service-exists-without-its-package-and-its-use-throws) |
| [`AccountUsers::transaction()`](../../../packages/panels/src/Auth/AccountUsers.php) | `CanUseDatabaseTransactions` on Filament's account pages | done | — | [diverges](#a-transaction-locks-the-users-row-and-reads-it-again) |
| [`AccountUsers::restoring()`](../../../packages/panels/src/Auth/AccountUsers.php) | `discardUnsavedRecordChanges()` of [`EditProfile`](../../../vendor/filament/filament/src/Auth/Pages/EditProfile.php) | done | — | [diverges](#a-refused-write-is-taken-back-before-the-session-is-written) |
| [`AccountLinks`](../../../packages/panels/src/Auth/AccountLinks.php): `sign()`, `isValid()`, `verify()` | Laravel's `URL::temporarySignedRoute()` and its `signed` middleware, and the password broker's tokens | done | — | [diverges](#a-link-holds-only-while-what-it-depends-on-is-unchanged) |
| [`AccountLinks::getFingerprint()`](../../../packages/panels/src/Auth/AccountLinks.php) | the `verificationSignature` of `FilamentManager::getBlockEmailChangeVerificationUrl()` | done | — | [diverges](#a-link-is-named-by-a-hash-of-its-signature) |
| [`AccountLimiter`](../../../packages/panels/src/Auth/AccountLimiter.php) | `WithRateLimiting` and the `RateLimiter` calls of Filament's account pages | done | — | [diverges](#an-attempt-counts-by-address-and-by-whom-it-is-about) · [semantics](#each-service-exists-without-its-package-and-its-use-throws) |
| [`Events\Registered`](../../../packages/panels/src/Auth/Events/Registered.php), [`Events\EmailChangeVerified`](../../../packages/panels/src/Auth/Events/EmailChangeVerified.php) | [`Auth/Events/`](../../../vendor/filament/filament/src/Auth/Events) | in progress | — | [detail](#nothing-dispatches-the-events) · [diverges](#an-event-holds-the-user-itself-and-is-final) |
| [`Events\Verified`](../../../packages/panels/src/Auth/Events/Verified.php), [`Events\PasswordReset`](../../../packages/panels/src/Auth/Events/PasswordReset.php), [`Events\PasswordResetLinkSent`](../../../packages/panels/src/Auth/Events/PasswordResetLinkSent.php) | Laravel's `Illuminate\Auth\Events`, which Filament's pages dispatch | in progress | — | [detail](#nothing-dispatches-the-events) · [diverges](#an-event-holds-the-user-itself-and-is-final) |

## Details

### Nothing dispatches the events

The classes exist, and each is dispatched by the page or controller whose work it announces, which is not ported: `Registered` by the registration page, `PasswordResetLinkSent` and `PasswordReset` by the two password reset pages, `Verified` by the email verification link, `EmailChangeVerified` by the email change link.

## Semantics

### The pages write the user's `name`, `email` and `password`

The pages and controllers read and write these three members on the user class by getter and setter or public property, through the port's `PropertyAccessor`, as Filament's fill the three attributes of an Eloquent user.
A user class therefore needs each member a page's form keeps, under exactly that name, and another column behind it is the entity's own affair: `getEmail()` may read any field.
`read()` answers a string or `null`, a `Stringable` as its text, and throws for any other value.
`find()` looks a user up by the criteria a page hands it, on the class's own repository, whichever manager maps the class.
A password is hashed by the hasher `security.yaml` configures for the user class, so a sign-in and a password upgrade read what the pages wrote.

### Each service exists without its package, and its use throws

`AccountUsers` takes the token storage, the hasher factory and Doctrine's registry null-on-invalid, and `AccountLimiter` the `limiter_builder` that `symfony/rate-limiter` registers, so a kernel without SecurityBundle, DoctrineBundle or the rate limiter, the docs site's among them, builds both.
Only the first use throws a `LogicException`, naming the package to install ([the guarded optionals](../../internals/dependencies.md#the-guarded-optionals-and-their-pins)).

## Divergences

### The user class is the one the firewall's entity provider loads

Filament asks the panel's guard for its provider's model.
Here `UserClassPass` maps each `entity` provider of `security.yaml` to the class it loads when the container compiles, into the `sylament_panels.user_classes` parameter, and `getUserClass()` answers the class of the provider the request's firewall names.
A page under a firewall whose provider is no entity provider (`memory`, `ldap`, a chain, a service of the application's own) sets `$userClass`, or `getUserClass()` throws a `LogicException` naming the firewall and that property.
The members are `$userClass` and `getUserClass()` for Filament's `$userModel` and `getUserModel()`, because the model vocabulary goes with Eloquent, and every guest page has them where Filament's registration page alone does.

### A transaction locks the user's row and reads it again

Filament wraps a page's work in a database transaction, over the user as the request loaded it.
`transaction()` first refreshes the user with `LockMode::PESSIMISTIC_WRITE`, so of two requests about one user the second reads what the first stored, runs the work, and flushes.
MySQL and PostgreSQL hold the row until the commit; SQLite has no row lock, so there the last write wins.
A throwable rolls back and closes the entity manager, as Doctrine's `wrapInTransaction()` does.

### A refused write is taken back before the session is written

Filament refreshes the user model after a save it refused, for the calls the same request still runs.
Here the hazard is the next request: SecurityBundle writes the token's user into the session as the request leaves it and compares it with the stored one on the next, so a changed identifier or password that was never stored signs the user out.
`restoring()` runs a page's work and, when it throws anything, refreshes the signed-in user from the database and rethrows.
A failed flush closes the entity manager, which then refreshes nothing, so the token is handed a copy of the user made before the work, a plain `clone`, on which the user class's own `__clone()` runs.
Work that ends without throwing keeps its writes, so a page that refuses a save throws inside the closure.
`AccountUsers::getUser()` answers only a user a Doctrine manager holds, and throws a `LogicException` for any other, where Filament's throws for a user that is no Eloquent model.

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
`AccountLimiter` counts by address and by subject, the email typed or the user's record key, in one-minute fixed windows of the application's `RateLimiterBuilder`, under the action's name and a `sha256` key, so no address or email is stored.
Each method answers the seconds to wait past the limit, else `null`, so the page decides whether it says so.
An IPv6 client counts by its /64, as Symfony's `#[RateLimit]` counts it, because one client commonly holds a whole /64.
A subject is transliterated to ASCII and lower-cased, as Filament's email is, because a database may match two spellings of one address.
Without `symfony/lock` a window is read and then written, so attempts that arrive together can pass the limit together.

### An event holds the user itself and is final

Laravel's `SerializesModels` queues an event's user as an identifier, and Filament's two events are open classes with a protected user.
Here the five are `final readonly` value objects with a public `$user`, any `UserInterface`, dispatched through the application's event dispatcher, and Filament's `getUser()` and `getPreviousEmail()` stay on the two events that have them.
