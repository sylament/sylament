---
title: Authentication
description: "Sign users in to a panel through Symfony's firewall: the login page, the access rules, live requests, a firewall per panel and single sign-on."
---

Authentication in a panel belongs to your application: a firewall of SecurityBundle signs users in, and the `access_control` rules of `config/packages/security.yaml` decide who enters.
The panels package, `sylament/panels`, provides the login page that `login()` turns on.
[Security](https://symfony.com/doc/current/security.html) in Symfony's documentation explains firewalls and access rules.
The example turns on the login page of the admin panel, which a guest opens at `/admin/login`.

<Example name="panels/authentication/login-panel-provider" no-preview />

> [!WARNING]
> A firewall alone gates nothing, and Sylament restricts no path.
> Until an `access_control` rule covers the panel, anyone who reaches your application can open `/admin` and run every action of its panel.

## Configuring the firewall

`login()` mounts a login page at `/admin/login` that signs users in through Symfony's [form login](https://symfony.com/doc/current/security.html#form-login).
`login()` needs SecurityBundle: without `symfony/security-bundle`, the panel's routes fail to load with a `LogicException` that names the package.
`login_throttling`, which limits the sign-in attempts, needs `symfony/rate-limiter`.

```console
composer require symfony/security-bundle symfony/rate-limiter
```

The panel names two routes after its ID: `sylament.admin.auth.login` for the login page and `sylament.admin.auth.logout` for the sign-out.
The firewall's `login_path`, `check_path` and `logout.path` name them.
One firewall, `main`, holds the login page, the sign-out and the rest of the application, as Symfony's documentation sets up an application.
Symfony applies `access_control` only to a request that a firewall covers.
Leave `main` without a `pattern`.
Under one that matches only the panel's path, such as `^/admin`, a rule on `^/_components` never applies, and your own Live Components stay open.

`enable_csrf` on `form_login` and `logout` needs `framework.csrf_protection` enabled.
The login page needs it enabled even without `enable_csrf`, because its template calls `csrf_token()`.
It is enabled by default when SecurityBundle is in your application's `require`.

The login page posts its form natively, so `form_login` reads the fields under its default names and judges the credentials.
The page shows the last error and the last username that Symfony kept.
`default_target_path` sends a user who opened the login page directly to the panel's home, the route `sylament.admin.home`.

```yaml
# config/packages/security.yaml
security:
    password_hashers:
        Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface: auto
    providers:
        app_user_provider:
            entity:
                class: App\Entity\User
                property: email
    firewalls:
        dev:
            pattern: ^/(_profiler|_wdt|assets|build)/
            security: false
        main:
            lazy: true
            provider: app_user_provider
            form_login:
                login_path: sylament.admin.auth.login
                check_path: sylament.admin.auth.login
                default_target_path: sylament.admin.home
                enable_csrf: true
            login_throttling: ~
            logout:
                path: sylament.admin.auth.logout
                target: sylament.admin.auth.login
                enable_csrf: true
```

The `dev` firewall turns security off for every path it matches.
On a panel at the root of the site, that includes the create and edit pages of an `assets` or `build` resource.
It also includes the live requests of that resource's list, and of a page at `/assets` or `/build`.
Give such a panel a `path()`, or the resource or page another `$slug`.

The `main` firewall restricts no path until an `access_control` rule covers the panel.
Without `login_throttling`, a password can be guessed as often as anyone likes, and [`sylament:check`](../getting-started/installation.md#checking-the-setup) warns about it.
`remember_me` is optional and needs nothing from the panel.
The login page draws its "remember me" box only when the firewall has it.

`make:user` of MakerBundle makes the user class and the provider.
The `access_control` rule that gates the panel decides who may enter, by a role, a voter or an `allow_if` expression.
The user class therefore implements nothing of Sylament's to sign in.
A panel that calls `emailVerification()` asks for `Sylament\Panels\Models\Contracts\MustVerifyEmail` on it, as [Account pages](account-pages.md#verifying-an-email-address) explains.

## Ordering the access rules

The rules under `access_control` apply in order, and the first one that matches a request decides.
The panel needs three, in this order.

```yaml
# config/packages/security.yaml
security:
    access_control:
        - { path: '^/admin/(login|register|password-reset)(?:/|$)', roles: PUBLIC_ACCESS }
        - { path: ^/admin/logout$, roles: IS_AUTHENTICATED }
        - { path: ^/admin, roles: ROLE_ADMIN }
```

The first rule opens the guest pages to guests: the login page, and the registration and password reset pages of [Account pages](account-pages.md).
The login page links to registration and password reset when the panel offers them, so a panel that offers either needs this rule.
Leave `register` or `password-reset` out of the pattern when the panel does not offer that page.
The rule otherwise opens a page of your own at that path.
A panel that renames one of these paths needs the new path in the pattern.

The pattern matches each of these paths and what is under it, because a page's own live requests post under its path, such as `/admin/register/_live/…`.
It stops there, because a rule written `^/admin/login` also opens `/admin/logins`.
That path belongs to a page or resource of the panel whose path only starts with the same letters.

The second rule lets every signed-in user sign out.
A lazy firewall runs `access_control` before its logout listener.
A user the third rule refuses would otherwise meet a 403 on the sign-out and stay signed in.
The rule ends in `$` because the logout listener answers that one path, and the rule then opens nothing below it.
A firewall that is not lazy runs its logout listener first and needs no such rule.

The third rule gates the panel, and `sylament:check` warns when a panel has none.

## Covering the live requests of a page

A page's live requests, its saves and its actions, are `POST` requests under the page's path.
For the page at `/admin/settings`, the URL is `/admin/settings/_live/<component>/<action>`: the path, the segment `_live`, then the component and the action.
A rule that holds for the page's path therefore holds for its live requests.
A rule on `^/admin/settings(?:/|$)` covers both, and when that rule is `PUBLIC_ACCESS`, a guest also runs the page's actions.
List it ahead of the panel's rule, because the first match decides.
It also covers every page below that path: on a resource's list at `/admin/posts`, that takes in its create and edit pages.
The pattern `^/admin/posts(?:/_live/|$)` covers the list and its live requests alone.

Only a rule shaped as a prefix of the path holds.
A rule that ends in `$`, such as `^/admin/settings$`, matches the page and not its live requests.
So does a rule keyed on `route`, `attributes` or `methods`.
The live requests of every page share one route, `sylament_live`, and their method is `POST`.
`sylament:check` reports such a rule as an error for each page whose live requests it does not cover.

A rule applies only where a firewall has security on, and the first firewall whose `pattern` matches the path decides.
The `dev` firewall of SecurityBundle's recipe turns security off under `/assets/`.
On a panel at the root of your site, a resource with the slug `assets` therefore has open create and edit pages, and its list has open live requests.
Give the resource another `$slug`, or narrow the pattern of that firewall.
`sylament:check` reports each page and each page's live requests that such a firewall answers.

A rule keyed on `host` covers the page and its live requests alike on that host.
On any other host the rule does not apply.
A panel without `domain()` answers on every host that your application accepts, a forged `Host` header included.
Serve the panel on `domain()`, or follow the rule with one that has no `host`.
A panel served on [`domain()`](panel.md#serving-the-panel-on-a-domain) refuses its live request on a host that is not one of its domains with a 404.
A live request whose component belongs to another panel than the one that answers its path is refused with a 404 too.

The live route is one route for every panel, with `<page path>/_live/<component>/<action>` as its path.
A panel at `path('')`, which every panel without `path()` is, makes every path of the application a page path.
A route of your own shaped `/…/_live/<x>` is then answered by the live route when it loads after `config/routes/sylament_panels.yaml`.

Two components post under the panel's home path, `/admin`, whichever page draws them: global search and the user menu.
The rule for the whole panel therefore governs both, and a rule on the path of one page or resource reaches neither.
A guest who types in the search of a public page meets the firewall's answer.
A user the panel's rule refuses sees the user menu on a public page of the panel.
That user meets a 403 when a menu item runs an action.
For a user the rule admits, voters decide which resources search lists, as [Authorization](authorization.md#authorizing-the-records-of-a-resource) explains.
A rule on a resource's own path does not hide its records from search, so a voter must deny them too.

## Opening your own Live Components to the panel's rules

A Live Component of your own keeps UX's route, `/_components/<component>/<action>`, where only a rule on `^/_components` covers it.
Mark a component that you use inside panel pages with `route: SylamentPanelsBundle::LIVE_ROUTE`.
It then posts under its page's path and falls under the access rules of that path.
A component on UX's route is also outside the gate of `emailVerification()`, and the mark brings it in.
The mark does not bring the page's own gate, such as `canAccess()` or a resource's voters.
Put `#[IsGranted]` on the component's class when the page has such a gate.
The example marks a note component for the panel's live route.

<Example name="panels/authentication/panel-live-component" no-preview />

A component you also render outside panel pages keeps UX's route, because the panel's route admits only the paths of a panel.
It stays yours to guard.
Put a rule on `^/_components`, which covers only such components, or `#[IsGranted]` on the class.
On an action, the attribute guards that action alone, not the re-render or the other actions.

An application whose live route prefix carries the locale, `/{_locale}/_components`, needs the rule on `^/[^/]+/_components` instead, because `^/_components` matches none of its live URLs.
[Translations](../customization/translations.md#translating-sylament-into-another-locale) shows that prefix.

```yaml
# config/packages/security.yaml
security:
    access_control:
        - { path: ^/[^/]+/_components, roles: ROLE_ADMIN }
```

## Answering the user a rule refuses

A user the panel's rule refuses signs in all the same and meets that rule's 403, as everywhere in Symfony.
`access_denied_url` renders a page of yours in place of the 403 that a signed-in user meets.

```yaml
# config/packages/security.yaml
security:
    access_denied_url: /no-permission
```

An `error403` template shows the user why and offers a Sign out.
A file at `templates/bundles/TwigBundle/Exception/error403.html.twig` replaces Symfony's error page for the status, as [How to Customize Error Pages](https://symfony.com/doc/current/controller/error_pages.html) explains.
`logout_button()` of SecurityBundle draws the sign-out form of the firewall that answers the request.
Its CSRF input is filled by the `csrf-protection` Stimulus controller, so the template extends a layout that loads your application's importmap.
`logout_button()` can throw under a firewall that has no `logout:`.
When your application has several firewalls, pass it the name of one that has it, as in `logout_button('Sign out', 'main')`.

```twig
{# templates/bundles/TwigBundle/Exception/error403.html.twig #}
{% extends 'base.html.twig' %}

{% block body %}
    <h1>Access refused</h1>

    {% if app.user %}
        {{ logout_button('Sign out') }}
    {% endif %}
{% endblock %}
```

A `user_checker` of the firewall refuses a user at sign-in instead.
Its `checkPostAuth()` throws a `CustomUserMessageAccountStatusException`, whose message the login page shows as the sign-in's error, as [How to Create and Enable Custom User Checkers](https://symfony.com/doc/current/security/user_checkers.html) explains.
By default, Symfony replaces the message of any other `AccountStatusException` with the one for wrong credentials.
The checker does not run again while the session lasts, unless the firewall sets `user_checker_on_refresh: true`.

## Changing the login page

`login()` also takes a login page of your own, a subclass of `Sylament\Panels\Auth\Pages\Login`.
Mark the class with a bare `#[AsLiveComponent]` and register it as a service, as Symfony's default `services.yaml` does for the classes under `src/`.
The example labels the email field "Work email".

<Example name="panels/authentication/work-email-login" no-preview />

The panel provider hands the class to `login()`.

<Example name="panels/authentication/work-email-login-panel-provider" no-preview />

`getEmailFormComponent()`, `getPasswordFormComponent()` and `getRememberFormComponent()` return the three fields, and `form()` puts them in the schema.
`registerAction()` returns the link to the registration page, which the login page draws when the panel has `registration()`.
`getSubmitLabel()` returns the text of the submit button.

The form posts to `form_login`, so each field keeps its name: `_username`, `_password` or `_remember_me`.
Under another name, `form_login` does not read what the user types, so the sign-in fails or the user is not remembered.

The login page runs no validation on your server, so a rule you add to a field is checked by the browser alone.
A field you add in `form()` takes no part in the sign-in until code of your firewall reads and checks it.
[Render hooks](../customization/render-hooks.md#panel-positions) add content before or after the form.

`login()` also takes a controller of your application, which then draws the form and redirects a signed-in user itself.

The panel has these methods for its login.

| Method | What it does |
| --- | --- |
| `loginRouteSlug()` | Sets the login page's path below the panel's, `login` by default; the rule that opens it to guests must match the new path. |
| `revealablePasswords()` | With `false`, removes the button that shows a typed password from the login and account pages. |
| `getLoginUrl()` | Returns the login page's URL, or `null` for a panel without `login()`. |
| `getLogoutUrl()` | Returns the URL a sign-out form posts to, the request's firewall's when it has one, or `null` for a panel without `login()`. |

## Giving a panel a firewall of its own

A panel that signs in apart from the rest of the application has a firewall of its own, listed before `main`.
It has its own `form_login`, `login_throttling` and `logout`.
`pattern` selects the panel's requests, and `context: main` shares the session's token with `main`.
Without the shared context, the panel's pages see the user, and the application's own live components see an anonymous visitor.
UX serves those components under `/_components`, which falls under `main`.
The other way is to [mark those components for the panel's live route](#opening-your-own-live-components-to-the-panels-rules).

With the shared context, a user who signed in through `main` is also signed in to the panel.
The `user_checker` of the panel's firewall did not check that sign-in.
The panel's `access_control` rules stay necessary, and they decide who enters.
In the example, `main` has no sign-in of its own; keep yours when it has one.

```yaml
# config/packages/security.yaml
security:
    firewalls:
        admin:
            pattern: ^/admin
            context: main
            lazy: true
            provider: app_user_provider
            form_login:
                login_path: sylament.admin.auth.login
                check_path: sylament.admin.auth.login
                default_target_path: sylament.admin.home
                enable_csrf: true
            login_throttling: ~
            logout:
                path: sylament.admin.auth.logout
                target: sylament.admin.auth.login
                enable_csrf: true
        main:
            lazy: true
            provider: app_user_provider
```

## Signing in through single sign-on

A panel that signs in through single sign-on calls no `login()`.
List its firewall before `main`.
Its firewall lists a `custom_authenticators:` entry, whose authenticator implements `AuthenticationEntryPointInterface` and sends a guest to the identity provider from `start()`, as [Custom Authenticators](https://symfony.com/doc/current/security/custom_authenticator.html) explains.
The firewall keeps a `logout:` with a `path` of your application.
That path needs a route, which `security.route_loader.logout` adds and SecurityBundle's recipe imports.
Without a route, the sign-out answers 404.
The user menu's Sign out posts that firewall's logout form, and a firewall with no `logout:` hides it.

```yaml
# config/packages/security.yaml
security:
    firewalls:
        staff:
            pattern: ^/staff
            lazy: true
            custom_authenticators:
                - App\Security\SsoAuthenticator
            logout:
                path: /staff/logout
                enable_csrf: true
```

The panel needs `access_control` rules of its own, the sign-out rule first, for the reasons that [Ordering the access rules](#ordering-the-access-rules) gives.

```yaml
# config/packages/security.yaml
security:
    access_control:
        - { path: ^/staff/logout$, roles: IS_AUTHENTICATED }
        - { path: ^/staff, roles: ROLE_STAFF }
```

Without the second rule the panel is open to guests, and `sylament:check` warns about it.

The firewall's logout ends the application's session, and a link that goes straight to the identity provider does not.
The token stays stored, so the user is still signed in to `/staff` on their return.
A listener of the firewall's `LogoutEvent` sends the user on to the identity provider once the session has ended, as [Logging Out](https://symfony.com/doc/current/security.html#logging-out) explains.
The example redirects the default Sign out to the identity provider's sign-out, on the dispatcher of the `staff` firewall.

<Example name="panels/authentication/sso-logout-listener" no-preview />

[User menu](user-menu.md#changing-the-profile-item-and-sign-out) shows how to replace Sign out with an item of your own.
