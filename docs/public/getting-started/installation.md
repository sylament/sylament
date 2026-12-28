---
title: Installation
description: Add Sylament to a Symfony application, with a panel or without one, check its setup and install the makers.
---

Install Sylament with a panel, a complete admin area, or without one, to place its forms, tables and actions in your own pages.
To build a first form in a new application, follow the [Quickstart](quickstart.md).

## Requirements

Sylament requires a Symfony application with:

- PHP 8.5+ with the `intl` extension
- Symfony 8.2+ with TwigBundle
- Doctrine ORM 3.8+ with DoctrineBundle
- [AssetMapper](https://symfony.com/doc/current/frontend/asset_mapper.html) and [StimulusBundle](https://symfony.com/bundles/StimulusBundle), with StimulusBundle's recipe applied

Symfony Flex 2.12+ registers Sylament's bundles in `config/bundles.php`.
On `composer require` and `composer update`, it also adds the JavaScript libraries of Sylament's packages to `importmap.php`, and their Stimulus controllers to `assets/controllers.json`.
It applies the recipes of the Symfony UX packages Sylament installs, such as UX LiveComponent's, which creates `config/routes/ux_live_component.yaml`.
An application without Flex does all of this itself, as [Installing Sylament without Symfony Flex](#installing-sylament-without-symfony-flex) explains.

StimulusBundle's recipe creates `assets/stimulus_bootstrap.js` and the `@symfony/stimulus-bundle` entry of `importmap.php`, which `sylament:install` needs.

In a new application, `composer require webapp` installs and configures DoctrineBundle, TwigBundle, AssetMapper and StimulusBundle, and MakerBundle for development.
To create one, see [Installing & Setting up the Symfony Framework](https://symfony.com/doc/current/setup.html).

Tests of your Live Components and panel pages need Symfony's test tools, which the actions package's [Testing](../actions/testing.md) page sets up.

## Installing Sylament with a panel

A panel is installed with the panels package (`sylament/panels`), which brings every other Sylament package with it.
Run these commands in your application's directory:

```console
composer require sylament/panels

php bin/console sylament:install --panels
```

`sylament:install --panels` then sets up the panel in seven steps:

1. It checks StimulusBundle's setup, and stops before it writes anything when `assets/stimulus_bootstrap.js` or the `@symfony/stimulus-bundle` entry of `importmap.php` is missing.
2. It adds to `importmap.php` and `assets/controllers.json` what Sylament's packages and UX LiveComponent declare and the files lack, as Flex does.
   [Loading Sylament's JavaScript](#loading-sylaments-javascript) explains the entries.
3. It creates `assets/sylament.js`, which imports `assets/stimulus_bootstrap.js`, and declares it in `importmap.php` as the `sylament` entrypoint, which a panel's pages load, as [Panel](../panels/panel.md#setting-the-importmap-entrypoints) explains.
4. It creates `config/routes/sylament_panels.yaml`, which imports the routes of every panel.
5. It asks "What is the panel's ID?" and offers `admin`, the ID the next steps use; the ID is also the panel's path.
6. It creates `src/Panels/AdminPanelProvider.php`, the panel provider, which is the class that configures the panel.
7. It runs the checks of `sylament:check`, which [Checking the setup](#checking-the-setup) explains.
   It exits with a failure when one reports an error, and keeps the files it wrote.

The ID starts with a letter, followed by letters, digits, dashes and underscores, and the command asks again after any other answer.
With `--no-interaction`, the command takes `admin` without asking.

The routes file holds one import:

```yaml
# config/routes/sylament_panels.yaml
sylament_panels:
    resource: sylament_panels.route_loader
    type: service
```

The panel provider gives the panel the ID and path `admin`, as [Panel](../panels/panel.md#setting-the-id-and-the-path) explains.
It makes the panel the default one when no other panel is, which [Panel](../panels/panel.md#choosing-the-default-panel) explains.
It sets the primary color to Plum and lists the dashboard page.
It discovers resources in `src/Sylament/Resources/` and pages in `src/Sylament/Pages/`, as [Resources](../panels/resources.md#adding-the-resource-to-a-panel) and [Pages](../panels/pages.md#adding-the-page-to-a-panel) explain.
The example is the provider the command writes for the ID `admin`.

<Example name="getting-started/installation/panel-provider" no-preview />

### Opening the panel

Serve the application and open `/admin`: the panel answers with its dashboard, a page titled "Dashboard", which [Pages](../panels/pages.md#changing-the-dashboard) explains.
The dashboard needs no database.

The first render of a panel page downloads the icons it draws from Iconify, through Symfony UX Icons.
`php bin/console ux:icons:lock` stores the icons Sylament uses in `assets/icons/`, for a server without network access.

To serve the application another way, see [Configuring a Web Server](https://symfony.com/doc/current/setup/web_server_configuration.html).

PHP's built-in web server is enough to try the panel at `http://127.0.0.1:8765/admin`:

```console
php -S 127.0.0.1:8765 -t public
```

### Restricting access to the panel

> [!WARNING]
> Sylament restricts no path.
> Until your security configuration does, anyone who reaches your application can open `/admin` and run every action of its panel.

Sylament installs no security configuration and adds no gate of its own.
A firewall signs users in, and the `access_control` rules of `config/packages/security.yaml` decide who enters.
[Security](https://symfony.com/doc/current/security.html) in Symfony's documentation explains both.
Every save and action of a page is a request under that page's path, so the rules that guard a page guard its actions too.

#### Signing in through the panel's login page

`login()` mounts a login page at `/admin/login` that signs users in through Symfony's [form login](https://symfony.com/doc/current/security.html#form-login).
The example turns the login page on for the admin panel.

<Example name="getting-started/installation/login-panel-provider" no-preview />

`login()` needs SecurityBundle: without `symfony/security-bundle`, the panel's routes fail to load with a `LogicException` that names the package.

```console
composer require symfony/security-bundle
```

The panel names two routes after its ID: `sylament.admin.auth.login` for the login page and `sylament.admin.auth.logout` for the sign-out.
The firewall's `login_path`, `check_path` and `logout` name them.
One firewall, `main`, holds the login page, the sign-out and the rest of the application, as Symfony's documentation sets up an application.
`enable_csrf` on `form_login` and `logout` needs `framework.csrf_protection` enabled.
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
            logout:
                path: sylament.admin.auth.logout
                target: sylament.admin.auth.login
                enable_csrf: true
```

`remember_me` and `login_throttling` are optional and need nothing from the panel.
`sylament:check` warns when the firewall of a login panel has no `login_throttling`.
The login page draws its "remember me" box only when the firewall has `remember_me`, and `login_throttling` needs `symfony/rate-limiter`.
`make:user` of MakerBundle makes the user class and the provider.
The rule that gates the panel, in the next section, decides who may enter, by a role, a voter or an `allow_if` expression.
The user class therefore implements nothing of Sylament's to sign in.
A panel that calls `emailVerification()` asks for `Sylament\Panels\Models\Contracts\MustVerifyEmail` on it.

#### Ordering the access rules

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

The first rule opens the guest pages to guests: the login page, and the registration and password reset pages of [the account pages](#setting-up-the-account-pages).
The login page links to registration and password reset when the panel offers them, so a panel that offers either needs this rule.
Leave `register` or `password-reset` out of the pattern when the panel does not offer that page.
The rule otherwise opens a page of your own at that path.
The pattern matches each of these paths and what is under it, because a page's own live requests post under its path, such as `/admin/register/_live/…`.
It stops there, because a rule written `^/admin/login` also opens `/admin/logins`.
That path belongs to a page or resource of the panel whose path only starts with the same letters.

The second rule lets every signed-in user sign out.
A lazy firewall runs `access_control` before its logout listener.
A user the third rule refuses would otherwise meet a 403 on the sign-out and stay signed in.
The rule ends in `$` because the logout listener answers that one path, and the rule then opens nothing below it.
A firewall that is not lazy runs its logout listener first and needs no such rule.

The third rule gates the panel, and `sylament:check` warns when a panel with `login()` has none.

#### Covering the live requests of a page

A page's live requests, its saves and its actions, are `POST` requests under the page's path.
For the page at `/admin/settings`, the URL is `/admin/settings/_live/<component>/<action>`: the path, the segment `_live`, then the component and the action.
A rule that holds for the page's path therefore holds for its live requests.
A rule on `^/admin/settings` covers both, and a page whose rule is `PUBLIC_ACCESS` serves its live requests to a guest.

Only a rule shaped as a prefix of the path holds.
A rule anchored with `$` matches the page and not its live requests, and so does a rule keyed on `route`, `attributes` or `methods`.
The live requests of every page share one route, `sylament_live`, and their method is `POST`.
`sylament:check` reports such a rule as an error for each page whose live requests it does not cover.

A rule keyed on `host` covers the page and its live requests alike on that host.
A panel served on `domain()` refuses its live request on a host that is not one of its domains with a 404.
A live request whose component belongs to another panel than the one that answers its path is refused with a 404 too.

The live route is one route for every panel, with `<page path>/_live/<component>/<action>` as its path.
A panel at `path('')`, which every panel without `path()` is, makes every path of the application a page path.
A route of your own shaped `/…/_live/<x>` is then answered by the live route when it loads after `config/routes/sylament_panels.yaml`.

Two components post under the panel's home path, `/admin`, whichever page draws them: global search and the user menu.
The rule for the whole panel therefore governs both.
A guest who types in the search of a public page meets the firewall's answer.
A user the panel's rule refuses sees the user menu on a public page of the panel.
That user meets a 403 when a menu item runs an action.

#### Setting up the account pages

`registration()`, `passwordReset()`, `emailVerification()`, `emailChangeVerification()` and `profile()` add account pages, and the links their emails carry, to a panel.
Those pages need SecurityBundle and more of your application than the login page does.

`registration()` lets anyone create an account, and the rule that gates the panel still decides whether that user enters.
A rule on `ROLE_USER` or `IS_AUTHENTICATED` opens the panel to everyone who registers.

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

The account pages leave sign-in to the firewall, so limit it with [`login_throttling`](https://symfony.com/doc/current/security.html#limiting-login-attempts).

```yaml
# config/packages/security.yaml
security:
    firewalls:
        main:
            login_throttling: ~
```

An emailed link is built on the host of the request that asks for it.
Name the hosts your application answers in `framework.trusted_hosts`, or serve the panel on [`domain()`](../panels/panel.md#serving-the-panel-on-a-domain).

Without either, a request with a forged `Host` header puts an attacker's address into a genuine password reset email.
A user who opens that link hands the attacker the account.

```yaml
# config/packages/framework.yaml
framework:
    trusted_hosts: ['^app\.example\.com$']
```

On several servers, share the [`cache.app`](https://symfony.com/doc/current/cache.html) pool between them.
The pool holds the attempt counts, and each email change that waits for its link.
A server that never saw a change answers its block link with "blocked", while the change still works.

Point `LOCK_DSN` at a store the servers share too, such as Redis or the database, because a `flock` store locks on one machine.
Symfony's [Lock](https://symfony.com/doc/current/lock.html#available-stores) documentation lists the stores.

Behind a proxy, set [`framework.trusted_proxies`](https://symfony.com/doc/current/deployment/proxies.html), or every visitor shares the proxy's address and its limits.

#### Opening your own Live Components to the panel's rules

A Live Component of your own keeps UX's route, `/_components/<component>/<action>`, where only a rule on `^/_components` covers it.
Mark a component that you use inside panel pages with `route: SylamentPanelsBundle::LIVE_ROUTE`.
It then posts under its page's path and falls under its page's rule, as the panel's own components do.
A component on UX's route is also outside the gate of `emailVerification()`, and the mark brings it in.
The example marks a note component for the panel's live route.

<Example name="getting-started/installation/panel-live-component" no-preview />

A component you also render outside panel pages keeps UX's route, because the panel's route admits only the paths of a panel.
It stays yours to guard.
Put a rule on `^/_components`, which covers only such components, or `#[IsGranted]` on the class or the action.
Symfony's [Security](https://symfony.com/doc/current/security.html) explains the attribute.
An application whose live route prefix carries the locale, `/{_locale}/_components`, needs the rule on `^/[^/]+/_components` instead, because `^/_components` matches none of its live URLs.
[Translations](../customization/translations.md#translating-sylament-into-another-locale) shows that prefix.

```yaml
# config/packages/security.yaml
security:
    access_control:
        - { path: ^/[^/]+/_components, roles: ROLE_ADMIN }
```

#### Giving a panel a firewall of its own

A panel that signs in apart from the rest of the application has a firewall of its own, listed before `main`.
It has its own `form_login` and `logout`.
`pattern` selects the panel's requests, and `context: main` shares the session's token with `main`.
Without the shared context, the panel's pages see the user, and the application's own live components see an anonymous visitor.
UX serves those components under `/_components`, which falls under `main`.
The other way is to open those components to the panel's live route, as the previous section explains.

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
            logout:
                path: sylament.admin.auth.logout
                target: sylament.admin.auth.login
                enable_csrf: true
        main:
            lazy: true
            provider: app_user_provider
```

A panel that signs in through single sign-on calls no `login()`.
Its firewall lists a `custom_authenticators:` entry, whose authenticator implements `AuthenticationEntryPointInterface` and sends a guest to the identity provider from `start()`, as [Custom Authenticators](https://symfony.com/doc/current/security/custom_authenticator.html) explains.
The firewall keeps a `logout:` with a `path` of your application, because the user menu's Sign out posts that firewall's logout form and a firewall with no `logout:` hides it.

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

The firewall's logout ends the application's session, and a link that goes straight to the identity provider does not.
The token stays stored, so the user is still signed in to `/staff` on their return.
A listener of the firewall's `LogoutEvent` sends the user on to the identity provider once the session has ended, as [Security](https://symfony.com/doc/current/security.html#logging-out) explains.
The example redirects the default Sign out to the identity provider's sign-out, on the dispatcher of the `staff` firewall.

<Example name="getting-started/installation/sso-logout-listener" no-preview />

An own sign-out that runs an `->action()` under the `logout` key of `userMenuItems()` answers to the panel's rule.
A user that rule refuses meets its 403 there and is not signed out.
A `url()` of that action must reach a path that ends the application's session, as the logout path does.

#### Answering the user a rule refuses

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
Its `checkPostAuth()` throws an `AccountStatusException`, which the login page shows as the sign-in's error, as [How to Create and Enable Custom User Checkers](https://symfony.com/doc/current/security/user_checkers.html) explains.

#### Naming and picturing the signed-in user

The user menu names the signed-in user with `getUserIdentifier()` and pictures them with an avatar from ui-avatars.com, drawn from their initials.
The browser fetches that avatar, so ui-avatars.com sees the user's IP address and the page's origin as the `Referer`, or its URL under a laxer `Referrer-Policy`.
A strict Content Security Policy must allow the host in `img-src`.
A user class implements two contracts of the panels package.
`HasName::getSylamentName()` returns the name, a string or a `Twig\Markup`, and `HasAvatar::getSylamentAvatarUrl()` returns the avatar's URL, or `null` for the default.
A user class whose `getSylamentAvatarUrl()` returns a URL avoids the request.
The panel's `defaultAvatarProvider()` names an avatar provider of your own for the users without one.
The example is a user class that names itself and gives its avatar from a path.

<Example name="getting-started/installation/staff-user" no-preview />

## Installing Sylament without a panel

Without a panel, Sylament's forms, tables and actions render in your own templates and Live Components, with your layout, routing and security.

The install requires the packages whose components you render, such as the forms, tables and notifications packages.
Those bring the actions, schemas and support packages with them.
Run these commands in your application's directory:

```console
composer require sylament/forms sylament/tables sylament/notifications

php bin/console sylament:install --scaffold
```

`sylament:install --scaffold` runs steps 1, 2 and 7 of the install with a panel, and creates no file of a panel.

It also checks that `templates/base.html.twig` loads Sylament's stylesheet through `{{ sylament_styles() }}`, which [Themes](../styling/themes.md#linking-sylaments-styles-outside-a-panel) explains.
When the file lacks it, the command prints the line to add to its `<head>`.
It edits no template.
Your own stylesheet goes after that line, as [CSS classes and tokens](../customization/css.md#adding-your-stylesheet) explains.

Your pages load Sylament's controllers through your application's `app` entrypoint, when its `assets/app.js` imports `./stimulus_bootstrap.js`, as the webapp's file does.
To add a panel later, run `composer require sylament/panels`, then `php bin/console sylament:install --panels`, which creates the panel's entrypoint, routes file and provider.

A form goes in a Live Component of your own, as [Rendering a schema in a Live Component](../live-components/schemas.md) explains.

A table goes in one too, as [Rendering a table in a Live Component](../live-components/tables.md) explains.

An action that opens a modal needs `<twig:SylamentActions:Modals />` in its component's template, as [Rendering actions in a Live Component](../live-components/actions.md#rendering-an-action-in-the-template) explains.

A notification shows only on a page that renders `<twig:SylamentNotifications:Notifications />`, which you write once in your layout, as [Notification](../notifications/notification.md#showing-notifications-on-a-page) explains.

## Checking the setup

`sylament:check` reports what Sylament needs from the rest of your application, such as `config/bundles.php`, `importmap.php` and `assets/controllers.json`.
It changes no file and downloads nothing.

Each finding is an error, a warning or a note.
An error is something you can fix and without which the application breaks.
A warning may be deliberate, degrades only part of the application, or is a third party's to fix, such as a plugin's author.
A note is advice.

The command prints errors first, then warnings, then notes, each with the repair.
It exits with code 1 when it finds an error and with code 0 otherwise.
A continuous integration step that runs it therefore fails only on what breaks the application.
When it finds nothing, it prints `Sylament is set up: no check found anything.`

The checks of a panel's access rules probe a client at an address no `ips` rule names.
A rule that opens a path to localhost only therefore does not hide a login page a stranger cannot open.
They read nothing in an application without SecurityBundle, and `login()` reports that case.

A file a check cannot read, such as an `assets/controllers.json` that is no JSON, is one error that names the checks it skipped.
A finding names a check by the first column of the table of checks.

A Sylament package's controller that `assets/controllers.json` sets to `"enabled": false` is reported like a missing one, because StimulusBundle skips it.
`sylament:install` keeps the entry as you set it, so set `"enabled"` back to `true` yourself.

`sylament:install` runs the same checks at its end.
Run them by themselves with:

```console
php bin/console sylament:check
```

| Check | What it reports |
| --- | --- |
| `assets/stimulus_bootstrap.js` | An error when this file or the `@symfony/stimulus-bundle` entry of `importmap.php` is missing, because Sylament's components then render with no controller running. `sylament:install` stops at it before it writes a file. StimulusBundle's recipe creates both, and `composer recipes:install symfony/stimulus-bundle --force` applies it, rewriting every file the recipe owns, `assets/controllers.json` included, so review `git diff` and restore your own changes. Without Flex, the finding names the file and the entry to write by hand. |
| `config/bundles.php` | An error when it does not register the bundle of an installed Sylament package, because its services, templates and catalogues are then missing. A warning for a plugin's bundle, which you can leave out on purpose. A note for a bundle that adds nothing to the application, such as those of `sylament/infolists` and `sylament/widgets`. Add the line the finding names, such as `Sylament\Tables\SylamentTablesBundle::class => ['all' => true]`. |
| `assets/controllers.json` | An error when the file is missing, lacks a controller of a Sylament package or of UX LiveComponent, or sets one to `"enabled": false`, because the markup then renders without behavior. `sylament:install` adds them, and so does Flex on `composer update "sylament/*"`, or on `composer update symfony/ux-live-component` for UX LiveComponent's. StimulusBundle's recipe creates a missing file. A warning for a plugin's controller, which you add under the plugin's name unless Flex adds it, or set back to `true`. |
| `@sylament/support` | An error when `importmap.php` has no entry of this name, maps it to a remote package, or maps it to a path no asset path holds. Every controller that imports it then fails to load. Remove a stale entry, then run `sylament:install`, or `composer update "sylament/*"` with Flex. Neither rewrites an entry the file holds. |
| `@symfony/ux-live-component` | An error when `importmap.php` has no entry of this name, maps it to a remote package, or maps it to a path no asset path holds. `@sylament/support` imports it, so no Stimulus controller starts without it. Remove a stale entry, then run `sylament:install`, or `composer update symfony/ux-live-component` with Flex. Neither rewrites an entry the file holds. |
| `importmap()` | An error when an entrypoint a panel loads is missing from `importmap.php`, lacks `'entrypoint' => true` or names a file no asset path holds. A panel loads `sylament` unless `importmap()` names others, and its pages then fail to render. `sylament:install --panels`, answered with the ID of a panel you have, writes a missing `assets/sylament.js` again, and declares a `sylament` entry that is missing or lacks the flag. For another name, add its entry or remove it from `importmap()`, as [Panel](../panels/panel.md#setting-the-importmap-entrypoints) explains. |
| `ux_live_component` | An error when no route of this name is loaded, because no Live Component of your own that keeps UX's route, such as the host of a form, an action or a table, can then make a live request. The panel's own components post to the panel's live route and need no such route. UX LiveComponent's recipe creates `config/routes/ux_live_component.yaml`, and `composer recipes:install symfony/ux-live-component --force` applies it, rewriting every file the recipe owns, so review `git diff` and restore your own changes. Without Flex, the finding names the file to write by hand. |
| `+intl-icu` | An error for a file at the top of `translations/` that overrides a Sylament domain under a name without this suffix. The translator then prints the placeholders and plural syntax of every message it overrides as written. A warning for a plugin's domain. Rename the file to `<domain>+intl-icu.<locale>.yaml`, as [Translations](../customization/translations.md#changing-a-text) explains for a changed text and [Translations](../customization/translations.md#translating-sylament-into-another-locale) for another locale. |
| `spa()` | An error for a panel that calls `spa()` while Turbo is not wired, because every navigation then reloads the page. Turbo needs `symfony/ux-turbo` installed, its bundle registered, an `@hotwired/turbo` entry in `importmap.php` and the `turbo-core` controller enabled in `assets/controllers.json`. [SPA mode](../panels/spa-mode.md#installing-turbo-for-spa-mode) explains the setup. |
| `theme()` | An error for a panel whose `theme()` names a path no asset path holds, such as a theme not compiled yet, or no path at all. Every page of the panel then fails to render. Compile the theme with the command `make:sylament-theme` printed, or name a path that `php bin/console debug:asset-map` lists, as [Themes](../styling/themes.md#creating-a-theme) explains. |
| `assets()` | An error for a panel that registers a stylesheet whose path no asset path holds, or that has no path. Every page of the panel then fails to render. Name a path that `php bin/console debug:asset-map` lists, or a remote URL, as [Themes](../styling/themes.md#adding-a-stylesheet) explains. A remote URL is not checked. |
| `sylament.stylesheets` | An error for a stylesheet under `sylament.stylesheets` whose path no asset path holds. Every page that links Sylament's styles then fails to render. Name a path that `php bin/console debug:asset-map` lists, or a remote URL, as [Themes](../styling/themes.md#adding-a-stylesheet) explains. A remote URL is not checked. |
| `framework.translator` | An error when the translator is Symfony's `IdentityTranslator`, which `framework.translator: false` leaves in place, because every Sylament text then renders as its key. Remove the setting from `config/packages/framework.yaml` or set it back to its default. |
| `discoverResources()` | A warning for a resource or page class in a directory that `discoverResources()` or `discoverPages()` names, when no service registers the class, because the panel then leaves it out. Register it as a service: your services configuration loads `src/` unless an `exclude` covers the file. |
| `symfony-ux` | A warning for a plugin or Sylament package whose `assets/package.json` declares controllers or importmap entries and whose `composer.json` lacks this keyword. Flex then syncs none of them, and removes a controller you add by hand at the next `composer update`. Ask the package's author to add `"keywords": ["symfony-ux"]`, as [Plugins](../panels/plugins.md#packaging-the-plugin-as-a-bundle) explains. |
| `login()` | An error for a panel that calls `login()` while the kernel does not register SecurityBundle, because the panel's routes then fail to load. Run `composer require symfony/security-bundle`, whose recipe registers the bundle, or register `Symfony\Bundle\SecurityBundle\SecurityBundle` in `config/bundles.php` when the package is installed. |
| `guest page access` | An error when the rule that covers the login page, the registration page or a password reset page asks a guest for a role or an authentication level, because the firewall then turns the guest away from it. A warning for a `PUBLIC_ACCESS` rule that opens such a page and the paths that merely start with it, `/admin/logins` among them, while the panel's home stays closed to a guest. Add the anchored `PUBLIC_ACCESS` rule the finding names ahead of the rule that gates the panel, as [Ordering the access rules](#ordering-the-access-rules) explains. |
| `login() panel rules` | A warning for a panel with `login()` whose home URL no `access_control` rule covers, or no firewall secures, so a guest opens the panel without signing in. Leave it only when a rule on `host` or on `ips` gates the panel. An `#[IsGranted]` guards a controller of your own and never a page of the panel. |
| `login() sign-out` | A warning for a panel with `login()` whose logout path falls under a rule that asks only for a role or a voter's attribute, because a lazy firewall judges `access_control` before its logout listener and a user the rule refuses cannot sign out. A rule that lists `PUBLIC_ACCESS` or an authentication level such as `IS_AUTHENTICATED` stays silent. Add `{ path: ^/admin/logout$, roles: IS_AUTHENTICATED }` ahead of the rule that covers the path. A warning, since a firewall that is not lazy needs none. |
| `login() throttling` | A warning for a panel with `login()` whose firewall has no `login_throttling`, so nothing limits how often a password is guessed there. Add `login_throttling: ~` to the firewall, after `composer require symfony/rate-limiter`. A warning, since a proxy or a listener of your own may limit sign-in instead. |
| `account page user class` | An error for an account page whose user class neither the `entity` provider of its firewall nor a `$userClass` on the page tells, for a `$userClass` that names no class, and, with `emailVerification()`, for a user class that does not implement `Sylament\Panels\Models\Contracts\MustVerifyEmail`. An error too for a user class that maps no `email` field, or lacks a setter or public property for a member a shipped page writes (`name`, `email`, `password`). The same applies to a user class whose constructor requires arguments or is not public while the panel uses the shipped registration page: override `makeUser()` on a page of your own, or make the constructor public with a default for every argument. The finding for an unknown user class is a warning on a panel whose account pages are all for signed-in users, while a firewall covers them. A warning for a user class that implements `EquatableInterface` under `passwordReset()` or `profile()`, because its `isEqualTo()` alone then decides whether a new password ends other sessions. Drop the interface so that Symfony compares the password, or compare it in `isEqualTo()`. The session's user holds a `crc32c` hash of it there when the class has the `__serialize()` that `make:user` writes. |
| `account email links` | An error for a panel that calls `passwordReset()`, `emailVerification()` or `emailChangeVerification()` with neither `framework.trusted_hosts` nor a `domain()`, as [Setting up the account pages](#setting-up-the-account-pages) explains. A panel whose route import gives the emailed links' routes a fixed `host` is not reported. |
| `account page limits` | A warning for a panel with an account page on an application without a `lock.factory` service, so requests that arrive together can pass a limit together. Run `composer require symfony/lock`. |
| `email verification requirement` | An error for a panel without `emailVerification()` that has a page asking for a verified address, because no unverified user is held back from that page. The panel's `requiresEmailVerification()` asks, and so does a page or resource whose `isEmailVerificationRequired()` returns `true`. Call `emailVerification()`, or remove what asks. |
| `live requests of pages` | An error for a page whose live requests fall under another rule than the page: a rule anchored with `$`, or keyed on `route`, `attributes` or `methods`. The finding names the prefix-shaped rule to write, as [Covering the live requests of a page](#covering-the-live-requests-of-a-page) explains. |
| `a rule on the live components route` | A note for a rule that covers `/_components`, which only the Live Components of your own that keep UX's route still use. It asks nothing of you when the rule is meant for them, and names `route: SylamentPanelsBundle::LIVE_ROUTE` for one that must fall under its page's rule. |
| `symfony/maker-bundle` | A note when the package is not installed or the kernel does not register MakerBundle, because the `make:sylament-*` commands then do not exist. It prints only in the `dev` environment, where MakerBundle's recipe registers it, and never in `test` or `prod`, whether or not the kernel runs in debug. [Installing MakerBundle](#installing-makerbundle) explains the setup. |

## Installing MakerBundle

The `make:sylament-*` commands are commands of [MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html), and they register only when the kernel registers MakerBundle.
Flex registers MakerBundle for `dev` in `config/bundles.php`, as `Symfony\Bundle\MakerBundle\MakerBundle::class => ['dev' => true]`, and the webapp pack brings it.
Without Flex, add that line yourself.

`php bin/console list make` lists Sylament's commands among MakerBundle's own: the eight of the table with a panel, and `make:sylament-field`, `make:sylament-column` and `make:sylament-component` without one.
Install MakerBundle in an application that lacks it with:

```console
composer require --dev symfony/maker-bundle
```

| Command | What it writes |
| --- | --- |
| `make:sylament-resource` | A resource for an entity with its list, create and edit pages, as [Resources](../panels/resources.md) explains |
| `make:sylament-page` | A page class in the directory the panel discovers pages in, and its template, as [Pages](../panels/pages.md) explains |
| `make:sylament-relation-manager` | A relation manager for a to-many association of a resource, as [Relation managers](../panels/relation-managers.md) explains |
| `make:sylament-field` | A custom field class and its template, as [Custom fields](../forms/custom-fields.md) explains |
| `make:sylament-column` | A custom column class and its template, as [Custom columns](../tables/custom-columns.md) explains |
| `make:sylament-component` | A custom schema component class and its template, as [Custom schema components](../schemas/custom-components.md) explains |
| `make:sylament-panel` | The provider of another panel in `src/Panels/`, as [Panel](../panels/panel.md#adding-another-panel) explains |
| `make:sylament-theme` | The source stylesheet of a theme for a panel, as [Themes](../styling/themes.md#creating-a-theme) explains |

## Loading Sylament's JavaScript

Sylament's JavaScript is a set of Stimulus controllers and one module, `@sylament/support`, which AssetMapper serves from each package's directory under `vendor/`.
Two files of your application list them, and Flex fills both on `composer require` and on every `composer update`.

`importmap.php` gains an entry named `@sylament/support`, with a path into the package such as `./vendor/sylament/support/assets/dist/utils/index.js`.
Your own controllers import Sylament's module through it, as [Controllers and events](../customization/javascript.md) explains.
It also gains the libraries the controllers import, such as SortableJS, FilePond and Floating UI, each at the latest release in the range Sylament declares.
It also gains the `@symfony/ux-live-component` entry of [Symfony UX Live Components](https://symfony.com/bundles/ux-live-component/current/index.html), which Sylament requires.

`assets/controllers.json` gains a block for each Sylament package that ships controllers, with every controller enabled.
It also gains the `live` controller of Symfony UX Live Components.
[Controllers and events](../customization/javascript.md#controller-identifiers) lists each controller and where it runs.

`assets/sylament.js` is the entrypoint that a panel's pages load.
It imports `./stimulus_bootstrap.js`, which starts Stimulus with every controller that `assets/controllers.json` enables.
Code of your own for a panel's pages goes in it, such as a listener that configures SortableJS or FilePond, as [Controllers and events](../customization/javascript.md#configuring-sortablejs-and-filepond) explains.
A page outside a panel loads your `app` entrypoint instead, as [Installing Sylament without a panel](#installing-sylament-without-a-panel) explains.

> [!WARNING]
> StimulusBundle starts only the controllers that `assets/controllers.json` lists with `enabled` set to `true`, and skips the others without an error.
> A component whose controller is missing or disabled renders without its behavior.
> Without the `dispatch` controller of `@sylament/actions`, every action that calls `dispatch()`, which [Action features](../actions/actions.md#dispatching-a-live-component-event) explains, does nothing.
> Without the `spa` controller of `@sylament/panels`, every panel keeps Turbo Drive on once `symfony/ux-turbo` is installed.
> That holds whether or not the panel calls `spa()`, as [SPA mode](../panels/spa-mode.md#installing-turbo-for-spa-mode) explains.
> Without the `unsaved-changes` controller of `@sylament/panels`, no page warns about unsaved changes, as [Pages](../panels/pages.md#warning-about-unsaved-changes) explains.
> Without the `notifications` controller of `@sylament/notifications`, a notification that a live request sends never appears, because only that controller inserts it.
> Keep every entry that Flex or `sylament:install` adds, with `enabled` set to `true`.

## Running the install again

`sylament:install` can run again: it skips each file that exists, and prints a line for each file it skips.
With `--panels`, it skips the `sylament` entrypoint when `importmap.php` declares it as an entrypoint, and declares it again when the entry lacks `'entrypoint' => true`.

A rerun of `--panels` asks for the panel's ID again before it skips the provider.
The answer `admin` skips the existing `src/Panels/AdminPanelProvider.php`, and a different answer writes a second provider.

Every run resolves the libraries that Sylament's packages declare on jsDelivr again, so it needs the network.
It moves each library to the latest release in its declared range.
It also rewrites `importmap.php` as `importmap:require` writes it, which drops comments, hand formatting and key order.
Without network access, the command prints one error that carries the cause and exits with code 1.
It keeps every file it wrote before that step, and when a library cannot be resolved, it creates no file of a panel.
Run the command again once the network is back.

With `--panels`, `--force` (`-F`) writes `assets/sylament.js`, the routes file and the panel provider again, and declares the `sylament` entrypoint again.
Your edits to any of these files are then lost.

| Option | What it does |
| --- | --- |
| `--panels` | Creates the panel's entrypoint and routes file, asks for a panel's ID and writes the panel's provider to `src/Panels/`, as [Installing Sylament with a panel](#installing-sylament-with-a-panel) shows. Without the panels package, the command fails naming it, before it writes anything |
| `--scaffold` | Prints the line that loads Sylament's stylesheet when `templates/base.html.twig` lacks it, and edits no template |
| `--force`, `-F` | Overwrites the files `--panels` writes and declares the `sylament` entrypoint again, where the command otherwise skips each that exists |

## Installing Sylament without Symfony Flex

An application without Symfony Flex registers Sylament's bundles and writes the files of the UX recipes itself.
`sylament:install` does not exist until the application registers the bundles, and it fails without the two YAML files of steps 4 and 5.
`composer require` adds no bundle, importmap entry, controller or recipe file to such an application.

The repairs that two checks print, for StimulusBundle's recipe and UX LiveComponent's, name `composer recipes:install`, which is a Flex command.
They then name the files to create without Flex.
Create those files by hand, as step 5 does for UX LiveComponent.

A skeleton whose Flex you removed keeps `auto-scripts` entries of the type `symfony-cmd`, which only Flex runs.
Each `composer` run of them then fails with exit code 127, which step 1 prevents.

Run `sylament:install` again after every `composer update`, as Flex's sync runs then.

Take these steps:

1. Replace the `auto-scripts` entries of `composer.json` with plain commands, when you removed Flex from a skeleton.
2. Run the `composer require` of the install with a panel or without one.
3. Register `Symfony\UX\TwigComponent\TwigComponentBundle`, `Symfony\UX\LiveComponent\LiveComponentBundle` and `Symfony\UX\Icons\UXIconsBundle` in `config/bundles.php`, each with `['all' => true]`.
   Register the bundle of each Sylament package you installed the same way.
   With a panel, those are `Sylament\Support\SylamentSupportBundle`, `Sylament\Schemas\SylamentSchemasBundle`, `Sylament\Actions\SylamentActionsBundle`, `Sylament\Forms\SylamentFormsBundle`, `Sylament\Tables\SylamentTablesBundle`, `Sylament\Notifications\SylamentNotificationsBundle`, `Sylament\Infolists\SylamentInfolistsBundle`, `Sylament\Widgets\SylamentWidgetsBundle` and `Sylament\Panels\SylamentPanelsBundle`.
   Without a panel, the forms, tables and notifications packages bring the first six of them.
4. Create `config/packages/twig_component.yaml`, because TwigComponent refuses to boot without its `defaults` key.
5. Create `config/routes/ux_live_component.yaml`, which loads the live route under `/_components`.
6. Run `sylament:install` with `--panels` or `--scaffold`, which then adds the JavaScript entries and controllers that Flex would add.

The `composer.json` of step 1 holds these scripts:

```json
{
    "scripts": {
        "auto-scripts": [
            "@php bin/console cache:clear",
            "@php bin/console assets:install public",
            "@php bin/console importmap:install"
        ]
    }
}
```

The file of step 4 holds what UX TwigComponent's recipe configures:

```yaml
# config/packages/twig_component.yaml
twig_component:
    anonymous_template_directory: 'components/'
    defaults:
        # Namespace & directory for components
        App\Twig\Components\: 'components/'
```

The file of step 5 holds what UX LiveComponent's recipe configures:

```yaml
# config/routes/ux_live_component.yaml
live_component:
    resource: '@LiveComponentBundle/config/routes.php'
    prefix: '/_components'
```
