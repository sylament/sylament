---
description: 'Panel authentication on SecurityBundle: HasAuth, the login page and its routes, the user name and avatar contracts, the avatar providers and the CurrentUser reader the user menu and the login page share.'
ports:
  - vendor/filament/filament/src/Panel/Concerns/HasAuth.php
  - vendor/filament/filament/src/Panel/Concerns/HasAvatars.php
  - vendor/filament/filament/src/Models/Contracts/HasName.php
  - vendor/filament/filament/src/Models/Contracts/HasAvatar.php
  - vendor/filament/filament/src/AvatarProviders/
  - vendor/filament/filament/src/Auth/Pages/Login.php
  - vendor/filament/filament/src/Http/Middleware/Authenticate.php
  - vendor/filament/filament/src/Http/Middleware/AuthenticateSession.php
  - vendor/filament/filament/src/Http/Middleware/Concerns/CanDiscardForeignReferer.php
  - vendor/filament/filament/src/Models/Contracts/FilamentUser.php
  - vendor/filament/filament/src/Auth/Http/Controllers/LogoutController.php
  - vendor/filament/filament/src/Auth/Http/Responses/LoginResponse.php
  - vendor/filament/filament/src/Auth/Http/Responses/LogoutResponse.php
  - vendor/filament/filament/src/Auth/Http/Responses/Contracts/LoginResponse.php
  - vendor/filament/filament/src/Auth/Http/Responses/Contracts/LogoutResponse.php
  - vendor/filament/filament/src/Commands/MakeUserCommand.php
  - vendor/filament/filament/src/Widgets/AccountWidget.php
  - vendor/filament/filament/resources/views/widgets/account-widget.blade.php
owns:
  - packages/panels/src/Auth/CurrentUser.php
  - packages/panels/src/Auth/LoginController.php
  - packages/panels/src/Auth/Pages/Login.php
  - packages/panels/src/AvatarProviders/
  - packages/panels/src/Models/Contracts/
  - packages/panels/src/Panel/Concerns/HasAuth.php
  - packages/panels/src/Panel/Concerns/HasAvatars.php
  - packages/panels/templates/partials/Login/
---
# Authentication (panels)

A panel signs in through SecurityBundle, which the application configures: who may enter a panel is the application's `access_control`, and Sylament ships what sits around it.
This file holds `HasAuth` (`login()` with its route slug, URLs and password reveal, the methods that switch the [account pages](account-pages.md) on, and `strictAuthorization()`), the contracts a user class may implement for its name and avatar, the avatar providers, and [`CurrentUser`](../../../packages/panels/src/Auth/CurrentUser.php), the one reader of the signed-in user and of the request's firewall.

`symfony/security-bundle` is a `suggest` of `sylament/panels`: a panel that calls `login()` or switches an account page on, on a kernel without the bundle, throws a `LogicException` naming the package when the route loader reads the panel, and a panel that calls neither behaves as it did, so the docs site's kernel, which has no SecurityBundle, renders every panel page unchanged.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`login()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php), `getLoginRouteAction()`, `hasLogin()` | [`HasAuth`](../../../vendor/filament/filament/src/Panel/Concerns/HasAuth.php) | done | — | [semantics](#login-without-securitybundle-throws-where-the-panel-is-read) |
| [`loginRouteSlug()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php), `getLoginRouteSlug()` | the same | done | — | — |
| [`getLoginUrl()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php) | the same | done | — | — |
| [`getLogoutUrl()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php) | the same | done | — | [semantics](#the-logout-url-is-the-logout-path-of-the-requests-firewall) · [diverges](#the-logout-url-answers-null-for-a-panel-without-a-login) |
| [`revealablePasswords()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php), `arePasswordsRevealable()` | the same | done | — | — |
| [`Models\Contracts\HasName`](../../../packages/panels/src/Models/Contracts/HasName.php) | [`HasName`](../../../vendor/filament/filament/src/Models/Contracts/HasName.php) | done | — | [renamed](../renames.md#renames) · [diverges](#the-user-contracts-carry-the-toolkits-name-and-twigs-markup) |
| [`Models\Contracts\HasAvatar`](../../../packages/panels/src/Models/Contracts/HasAvatar.php) | [`HasAvatar`](../../../vendor/filament/filament/src/Models/Contracts/HasAvatar.php) | done | — | [renamed](../renames.md#renames) · [diverges](#the-user-contracts-carry-the-toolkits-name-and-twigs-markup) |
| [`AvatarProviders\Contracts\AvatarProvider`](../../../packages/panels/src/AvatarProviders/Contracts/AvatarProvider.php) | [`AvatarProvider`](../../../vendor/filament/filament/src/AvatarProviders/Contracts/AvatarProvider.php) | done | — | [diverges](#an-avatar-provider-takes-any-user-and-is-a-tagged-service) |
| [`AvatarProviders\UiAvatarsProvider`](../../../packages/panels/src/AvatarProviders/UiAvatarsProvider.php) | [`UiAvatarsProvider`](../../../vendor/filament/filament/src/AvatarProviders/UiAvatarsProvider.php) | done | — | [semantics](#the-default-avatar-is-a-request-to-ui-avatarscom) · [diverges](#an-avatar-provider-takes-any-user-and-is-a-tagged-service) |
| [`defaultAvatarProvider()`](../../../packages/panels/src/Panel/Concerns/HasAvatars.php), `getDefaultAvatarProvider()` | [`HasAvatars`](../../../vendor/filament/filament/src/Panel/Concerns/HasAvatars.php) | done | — | — |
| [`CurrentUser`](../../../packages/panels/src/Auth/CurrentUser.php) | `FilamentManager::getUserName()` and `getUserAvatarUrl()` | done | — | [diverges](#the-current-user-is-read-through-a-service-that-needs-no-securitybundle-to-exist) |
| [`CurrentUser::signIn()`](../../../packages/panels/src/Auth/CurrentUser.php) | `Filament::auth()->login()` in [`Register`](../../../vendor/filament/filament/src/Auth/Pages/Register.php) | done | — | [diverges](#a-page-signs-a-user-in-on-the-requests-firewall) |
| [`Auth\Pages\Login`](../../../packages/panels/src/Auth/Pages/Login.php): the form, `getEmailFormComponent()`, `getPasswordFormComponent()`, `getRememberFormComponent()`, the title and the heading | [`Login`](../../../vendor/filament/filament/src/Auth/Pages/Login.php) | done | — | [semantics](#the-login-form-posts-natively-to-form_login) · [semantics](#the-login-pages-strip-holds-the-live-user-menu-whose-actions-answer-to-the-panels-rule) · [diverges](#form_login-judges-the-credentials-where-the-login-page-authenticates) |
| `registerAction()` and the subheading that holds it, [`Subheading.html.twig`](../../../packages/panels/templates/partials/Login/Subheading.html.twig), and the password field's reset link, [`PasswordHint.html.twig`](../../../packages/panels/templates/partials/Login/PasswordHint.html.twig) | `registerAction()`, `getSubheading()` and the hint of `getPasswordFormComponent()` in [`Login`](../../../vendor/filament/filament/src/Auth/Pages/Login.php) | done | — | [semantics](#the-login-page-links-to-the-registration-and-the-password-reset-its-panel-offers) |
| The login render-hook positions `AUTH_LOGIN_FORM_BEFORE`, `AUTH_LOGIN_FORM_AFTER` | the `RenderHook` pair in `Login::content()` | done | — | [simple-page.md](simple-page.md#surface) |
| The routes `sylament.<panel>.auth.login` and `sylament.<panel>.auth.logout`, and [`LoginController`](../../../packages/panels/src/Auth/LoginController.php) | the `auth.login` and `auth.logout` routes of [`routes/web.php`](../../../vendor/filament/filament/routes/web.php) | done | — | [semantics](#the-login-and-logout-routes-are-mounted-for-a-login-panel) · [semantics](#a-user-the-panels-rule-refuses-signs-out-only-through-a-rule-that-admits-the-logout-path) · [routing.md](routing.md#surface) |
| `authGuard()`, `auth()`, `getAuthGuard()`, `authPasswordBroker()` | [`HasAuth`](../../../vendor/filament/filament/src/Panel/Concerns/HasAuth.php) | skipped | — | [diverges](#a-firewall-replaces-the-guard-and-the-panel-gate) |
| `authMiddleware()`, `getAuthMiddleware()` and the `Authenticate` and `AuthenticateSession` middleware, with `CanDiscardForeignReferer` | [`HasMiddleware`](../../../vendor/filament/filament/src/Panel/Concerns/HasMiddleware.php), [`Authenticate`](../../../vendor/filament/filament/src/Http/Middleware/Authenticate.php), [`AuthenticateSession`](../../../vendor/filament/filament/src/Http/Middleware/AuthenticateSession.php), [`CanDiscardForeignReferer`](../../../vendor/filament/filament/src/Http/Middleware/Concerns/CanDiscardForeignReferer.php) | skipped | — | [diverges](#a-firewall-authenticates-keeps-the-session-and-saves-the-target-path) |
| [`FilamentUser`](../../../vendor/filament/filament/src/Models/Contracts/FilamentUser.php) and `canAccessPanel()` | the same | skipped | — | [diverges](#who-may-enter-a-panel-is-an-access_control-rule-not-a-method-on-the-user) |
| [`LogoutController`](../../../vendor/filament/filament/src/Auth/Http/Controllers/LogoutController.php) | the same | skipped | — | [diverges](#a-firewall-authenticates-keeps-the-session-and-saves-the-target-path) |
| `LoginResponse` and `LogoutResponse`, their contracts and the response binding | [`Auth/Http/Responses/`](../../../vendor/filament/filament/src/Auth/Http/Responses) | skipped | — | [diverges](#where-a-sign-in-or-a-sign-out-lands-is-the-firewalls-configuration) |
| `make:filament-user` | [`MakeUserCommand`](../../../vendor/filament/filament/src/Commands/MakeUserCommand.php) | skipped | — | [diverges](#the-application-makes-its-own-users) |
| `AccountWidget` and its view | [`AccountWidget`](../../../vendor/filament/filament/src/Widgets/AccountWidget.php), [`account-widget.blade.php`](../../../vendor/filament/filament/resources/views/widgets/account-widget.blade.php) | skipped | — | [diverges](#the-application-makes-its-own-users) |
| [`strictAuthorization()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php), `isAuthorizationStrict()` | [`HasAuth`](../../../vendor/filament/filament/src/Panel/Concerns/HasAuth.php) | done | — | [semantics](resource.md#strict-authorization-throws-for-each-question-no-voter-answers) |
| [`registration()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php), `registrationRouteSlug()`, `getRegistrationRouteAction()`, `getRegistrationRouteSlug()`, `hasRegistration()`, `getRegistrationUrl()` | [`HasAuth`](../../../vendor/filament/filament/src/Panel/Concerns/HasAuth.php) | done | — | [semantics](account-pages.md#the-account-pages-are-mounted-for-a-panel-that-calls-their-methods) · [registration.md](registration.md) |
| [`passwordReset()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php), `requestPasswordResetRouteSlug()`, `resetPasswordRouteSlug()`, `passwordResetRoutePrefix()` and their getters, `hasPasswordReset()`, `getRequestPasswordResetUrl()`, `getResetPasswordUrl()` | the same | done | — | [semantics](account-pages.md#the-account-pages-are-mounted-for-a-panel-that-calls-their-methods) · [diverges](account-pages.md#a-links-path-names-nobody-and-the-panel-chooses-what-the-link-depends-on) · [password-reset.md](password-reset.md) |
| [`emailVerification()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php), `emailVerificationPromptRouteSlug()`, `emailVerificationRouteSlug()`, `emailVerificationRoutePrefix()` and their getters, `hasEmailVerification()`, `getEmailVerificationPromptUrl()`, `getEmailVerificationPromptRouteName()`, `getVerifyEmailUrl()` | the same | done | — | [semantics](account-pages.md#the-account-pages-are-mounted-for-a-panel-that-calls-their-methods) · [diverges](account-pages.md#a-links-path-names-nobody-and-the-panel-chooses-what-the-link-depends-on) · [email-verification.md](email-verification.md) |
| [`emailChangeVerification()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php), `emailChangeVerificationRouteSlug()`, `emailChangeVerificationRoutePrefix()` and their getters, `hasEmailChangeVerification()`, `getVerifyEmailChangeUrl()`, `getBlockEmailChangeVerificationUrl()` | the same | done | — | [semantics](account-pages.md#the-account-pages-are-mounted-for-a-panel-that-calls-their-methods) · [diverges](account-pages.md#a-links-path-names-nobody-and-the-panel-chooses-what-the-link-depends-on) · [edit-profile.md](edit-profile.md) |
| [`profile()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php), `getProfilePage()`, `hasProfile()`, `getProfileUrl()` | the same | done | — | [semantics](account-pages.md#the-account-pages-are-mounted-for-a-panel-that-calls-their-methods) · [edit-profile.md](edit-profile.md) |
| `passwordResetRequestRouteSlug()`, `passwordResetRouteSlug()`, `getResetPasswordRoutePrefix()` | the same | skipped | — | [deprecated for `requestPasswordResetRouteSlug()`, `resetPasswordRouteSlug()` and `getPasswordResetRoutePrefix()`](../README.md#statuses) |
| `multiFactorAuthentication()`, `requiresMultiFactorAuthentication()`, their route slug, prefix and middleware methods, and their getters | the same | todo | — | — |
| _rest not audited yet_ | — | — | — | — |

## Semantics

### The login form posts natively to form_login

The page renders its fields through the schema and wraps them in a plain `<form method="post">` whose action is the login route's path, so a `POST` is taken by `form_login` before routing reaches the page.
The fields carry `form_login`'s default names (`_username`, `_password`, `_remember_me`) and a hidden `_csrf_token` for the `authenticate` token id, drawn as the recipe's login template draws it, so an application needs no parameter options and a stateless CSRF configuration keeps working.
The token input, like the sign-out form's, carries `data-controller="csrf-protection"`, the attribute `framework.form.csrf_protection.field_attr` defaults to, so the double-submit controller of a stateless CSRF setup fills it.
The templates write that attribute themselves, so an application that changes `field_attr` sees the change on its Symfony forms' CSRF fields and not on these two inputs, which keep the default.
The remember box is drawn only when the request's firewall has `remember_me`, never as a box with no effect.
The page reads the last failure and username from the session through `CurrentUser` and shows the failure on the email field and the username in it; a refusal that is no bad credential (an invalid CSRF token, a throttled login) shows the exception's own message, translated in Symfony's `security` domain under the key the exception carries, as the recipe's login template does, which is the one place the panel names a catalogue other than its own and one key it does not write as a literal.
The page and its form add Sylament-only hooks, `sy-pa-login-form` and `sy-pa-login-submit`, and the user menu's sign-out form `sy-pa-user-menu-logout`, which have no `fi-` twin because Filament's login page is a Livewire form with neither.
The browser's `required` and `type=email` checks still run, and Sylament's server-side validation does not.

### The login page links to the registration and the password reset its panel offers

On a panel with a registration the subheading reads "or sign up for an account", the second half being `registerAction()`'s link, so an application changes the link by overriding that method.
A page that sets `$subheading` shows that text instead.
On a panel with a password reset the password field's hint is the "Forgot password?" link, so a page that overrides `getPasswordFormComponent()` changes or drops it with `hint()`.
The Tab key skips that link (`tabindex="-1"`), as in Filament, because it stands between the email and the password.
A panel without one of the two draws no link to it.

### The login page's strip holds the live user menu, whose actions answer to the panel's rule

The login page's strip holds the user menu as every simple page's does, so a user who reaches the page signed in finds [`SimpleUserMenu`](simple-page.md#the-simple-layouts-strip-holds-a-signed-in-users-live-menu-and-a-guests-ordinary-one) there, the live host on which the menu's items run their actions, Sign out among them.
A user reaches the page signed in when the firewall only remembers them or sends them to re-authenticate ([semantics](#the-login-and-logout-routes-are-mounted-for-a-login-panel)), and may be one the panel's own `access_control` rule refuses, while the page's own live requests answer to its `PUBLIC_ACCESS` rule.
The menu posts under its panel's home path whichever page draws it ([layout-templates.md](layout-templates.md#a-menu-action-runs-on-the-menus-own-live-root-under-its-panels-home-path-and-only-for-a-signed-in-user)), so its actions answer to the panel-wide rule, never to the login page's: a user that rule admits runs an item, and one it refuses meets its refusal, which the firewall's entry point answers for a remembered user by sending them to sign in again.
Its props carry that home path, which the live route's guard compares with the request's own, so a replay of them under the login page's path answers 404.
Filament's login page sends anyone signed in on from `mount()`, so it never draws their menu.
Pinned by a remembered user the panel refuses, a remembered user it admits and a signed-in user sent to re-authenticate, each finding the live menu in the strip under the panel's home path and meeting a 404 for its replay under the login page's path, the first sent to sign in again by its replay of an item, the others running the item.

### The login and logout routes are mounted for a login panel

A panel with `login()` mounts `sylament.<panel>.auth.login` at `<path><slug>` for `GET` and `POST`, answered by `LoginController`, which sends a visitor who is fully signed in on to the panel's URL, as Filament's `mount()` does, and otherwise renders the page: a user the firewall only remembers, or one it sent here to re-authenticate (`AuthenticationUtils::getReAuthenticationAttribute()`), gets the form, because redirecting them would loop with a rule that asks for `IS_AUTHENTICATED_FULLY`, which Laravel has no word for, and `sylament.<panel>.auth.logout` at `<path>/logout` for `POST` alone with no controller, because the firewall's logout listener answers it.
Both names are the ones an application's `form_login.login_path`, `check_path` and `logout.path` name.
The login page's action may be a page class or a controller given as a string or an array; a `Closure` is refused when the routes load, since a cached route cannot keep it.

### A user the panel's rule refuses signs out only through a rule that admits the logout path

A lazy firewall, the recipe's shape, runs the access listener inside its own lazy listener, `LazyFirewallContext`, which `Firewall` calls ahead of the logout listener, so `access_control` judges a `POST` to the logout path before the logout listener sees it.
The panel's own rule covers the logout path (`^/admin` covers `/admin/logout`), so a signed-in user that rule refuses gets its 403 for the sign-out too and stays signed in.
A rule above the panel's that admits the logout path to any signed-in user lets that user sign out, `{ path: ^/admin/logout$, roles: IS_AUTHENTICATED }`, which the fixture kernel's sign-in desk carries above its `ROLE_ADMIN` rule, pinned by a user it refuses signing out through the form a page drew for them.
The rule is anchored at both ends because the logout listener answers that one path, so the rule opens no other path of the panel, none below the logout path included.
A firewall that is not lazy runs its logout listener ahead of the access listener, so its logout path needs no such rule.
`LogoutAccessCheck` warns of a logout URL under a rule that can refuse a signed-in user ([panel-checks.md](panel-checks.md#a-logout-url-under-a-rule-a-signed-in-user-can-fail-keeps-a-refused-user-signed-in)).

### The logout URL is the logout path of the request's firewall

For a panel with a login, `getLogoutUrl()` answers the absolute logout URL of the request's firewall, which `CurrentUser` asks `LogoutUrlGenerator::getLogoutUrl()` for under that firewall's name, so the URL is the one the firewall's logout listener answers, also when its `logout.path` names another route than the panel's `auth.logout`, or a path.
With no request, or under a firewall without a `logout:`, it answers the panel's own `auth.logout` route, the one an application's `logout.path` names in the usual setup, and only that route takes the `$parameters`.
The firewall's URL carries its CSRF token in the query when the logout enables CSRF, as Symfony's `logout_url()` does; the user menu posts through the firewall's logout form instead, which keeps the token in a field.

### `login()` without SecurityBundle throws where the panel is read

The route loader learns whether the kernel runs SecurityBundle from `kernel.bundles` and throws a `LogicException` naming `symfony/security-bundle` for a panel whose `hasLogin()` is true, so a misconfiguration surfaces when the routes are built, not at the first request.

### The default avatar is a request to ui-avatars.com

`UiAvatarsProvider` builds Filament's URL: the user's initials and the panel's gray 950 as the background.
The browser fetches it, so ui-avatars.com sees the user's IP address and the page as `Referer`, and a strict Content Security Policy has to allow the host; a user class avoids it through `HasAvatar`, or an application through `defaultAvatarProvider()`.

## Divergences

### form_login judges the credentials where the login page authenticates

Filament's `authenticate()`, its rate limit, the `Timebox`, `throwFailureValidationException()`, `LoginResponse` and the multi-factor hooks are not ported: `form_login` authenticates, `login_throttling` limits attempts, the failure handler reports and `default_target_path` or the saved target path decides where the user lands.
The page therefore has no live action, and `Login::mount()` fills the username field instead of the form.

### The user contracts carry the toolkit's name and Twig's markup

`getFilamentName()` is `getSylamentName()` and `getFilamentAvatarUrl()` is `getSylamentAvatarUrl()` ([renames.md](../renames.md#renames)), and a name is `string|Markup` where Filament's is `string|Htmlable`.
`CurrentUser::getName()` reduces a `Markup` to its text, as Filament's `getUserName()` does for an `Htmlable`, and a user class implements neither contract: a user without `HasName` is named by its `getUserIdentifier()`, a user without `HasAvatar` takes the panel's default provider, where Filament reads an `avatar_url` attribute.
An avatar URL `HasAvatar` returns is used as it is, a relative path included, where Filament passes it through `url()`.

### An avatar provider takes any user and is a tagged service

`AvatarProvider::get()` takes an `object` where Filament's takes a `Model`, and `UiAvatarsProvider` accepts any `UserInterface`.
A provider is a container service that autoconfiguration tags (`SylamentPanelsBundle::AVATAR_PROVIDER_TAG`), and `CurrentUser` resolves the panel's `getDefaultAvatarProvider()` class from that tag's locator, where Filament calls `app()`; a class that is no tagged service throws a `LogicException`.
`UiAvatarsProvider` upper-cases each initial, which ui-avatars.com does itself, so an identifier such as `ada` asks for `A`.

### The logout URL answers null for a panel without a login

`getLogoutUrl()` returns `?string`, `null` when the panel has no `login()`, whose fallback route is mounted only for a panel with one, so a panel without a login answers as it does on a kernel without SecurityBundle; Filament's always answers, since it mounts a logout route for every panel.
The user menu's Sign out does not read it: it renders the logout form of the request's firewall, whose path and CSRF field the application's `logout:` configuration owns, so a panel without a login still shows Sign out when its firewall has a logout.

### The current user is read through a service that needs no SecurityBundle to exist

Filament reads the user through the `auth()` facade.
`CurrentUser` is a service that gets SecurityBundle's `Security`, `LogoutUrlGenerator` and `AuthenticationUtils` through a setter the bundle calls only when the kernel runs SecurityBundle, so a kernel without it still builds the service, every reader answers no user, no firewall, no logout form or URL and no remember-me, and `signIn()` throws a `LogicException` naming the package.

### A page signs a user in on the request's firewall

Filament signs a new user in on the panel's guard.
`CurrentUser::signIn()` calls SecurityBundle's `Security::login()` on the request's firewall, naming `form_login` when the firewall has it, so a firewall with other authenticators beside it still signs in, and answers what the authenticator does: `form_login`'s redirect to the saved target path or `default_target_path`.
A firewall without `form_login` and with several authenticators gets Symfony's own exception, which names them.
The firewall's `user_checker` runs first, and its `AuthenticationException` reaches the caller.
Its two readers of the request's firewall, `getFirewallName()` and `getFirewallProviderId()`, serve the [user class](account-pages.md#the-user-class-is-the-one-the-firewalls-entity-provider-loads) of the account pages.

### A firewall replaces the guard and the panel gate

`authGuard()`, `auth()`, `getAuthGuard()` and `authPasswordBroker()` are not ported: a Symfony firewall and its user provider are what a guard and a broker are, and the application configures them in `security.yaml`, where a panel's `access_control` rules decide who enters.

### A firewall authenticates, keeps the session and saves the target path

Filament's `Authenticate` middleware redirects a guest to the login page and `AuthenticateSession` signs a user out when the password hash changes; `CanDiscardForeignReferer` keeps a foreign referer from becoming the post-login target.
SecurityBundle does each: the entry point of the firewall sends a guest to the login route, the session carries the token and refreshes it against the user provider (a user class serializes its password hash's checksum to end other sessions when it changes), and `TargetPathTrait` saves a path of the application's own firewall only.
A panel therefore has no `authMiddleware()` or `getAuthMiddleware()`: its `access_control` rules are the gate, and they hold for its live requests too.
Filament's `LogoutController` is not ported either: the firewall's logout listener answers the `POST` to the `auth.logout` route, which has no controller.

### Who may enter a panel is an access_control rule, not a method on the user

Filament asks `FilamentUser::canAccessPanel()` on the user and answers a 403 otherwise.
Here an application states who enters a panel in `access_control` (a role, or any attribute a voter decides), and a user the rule refuses signs in and meets that rule's 403, as everywhere in Symfony; the docs show `access_denied_url`, an `error403` template carrying `logout_button()` and a `user_checker` for refusing at sign-in.

### Where a sign-in or a sign-out lands is the firewall's configuration

Filament's `LoginResponse` and `LogoutResponse` are bound contracts an application replaces.
`form_login` lands a user on the saved target path or `default_target_path`, and `logout.target` names the page after a sign-out; nothing in the panel decides it.

### The application makes its own users

`make:filament-user` and `AccountWidget` are not ported: SecurityBundle's `make:user` creates the user class, which implements `HasName` and `HasAvatar` when it wants a name and an avatar, and the user menu already shows the signed-in user's name and avatar and signs out.
