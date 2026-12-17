---
description: 'Panel authentication on SecurityBundle: the login half of HasAuth, the user name and avatar contracts, the avatar providers and the CurrentUser reader the user menu and the login page share.'
ports:
  - vendor/filament/filament/src/Panel/Concerns/HasAuth.php
  - vendor/filament/filament/src/Panel/Concerns/HasAvatars.php
  - vendor/filament/filament/src/Models/Contracts/HasName.php
  - vendor/filament/filament/src/Models/Contracts/HasAvatar.php
  - vendor/filament/filament/src/AvatarProviders/
  - vendor/filament/filament/src/Auth/Pages/Login.php
owns:
  - packages/panels/src/Auth/CurrentUser.php
  - packages/panels/src/Auth/Pages/Login.php
  - packages/panels/src/AvatarProviders/
  - packages/panels/src/Models/Contracts/
  - packages/panels/src/Panel/Concerns/HasAuth.php
  - packages/panels/src/Panel/Concerns/HasAvatars.php
---
# Authentication (panels)

A panel signs in through SecurityBundle, which the application configures: who may enter a panel is the application's `access_control`, and Sylament ships what sits around it.
This file holds the login half of `HasAuth` (`login()` and its route slug, URLs and password reveal), the contracts a user class may implement for its name and avatar, the avatar providers, and [`CurrentUser`](../../../packages/panels/src/Auth/CurrentUser.php), the one reader of the signed-in user and of the request's firewall.

`symfony/security-bundle` is a `suggest` of `sylament/panels`: a panel that calls `login()` on a kernel without the bundle throws a `LogicException` naming the package when the route loader reads the panel, and a panel that calls no `login()` behaves as it did, so the docs site's kernel, which has no SecurityBundle, renders every panel page unchanged.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`login()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php), `getLoginRouteAction()`, `hasLogin()` | [`HasAuth`](../../../vendor/filament/filament/src/Panel/Concerns/HasAuth.php) | done | — | [semantics](#login-without-securitybundle-throws-where-the-panel-is-read) |
| [`loginRouteSlug()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php), `getLoginRouteSlug()` | the same | done | — | — |
| [`getLoginUrl()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php) | the same | done | — | — |
| [`getLogoutUrl()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php) | the same | done | — | [diverges](#the-logout-url-answers-null-for-a-panel-without-a-login) |
| [`revealablePasswords()`](../../../packages/panels/src/Panel/Concerns/HasAuth.php), `arePasswordsRevealable()` | the same | done | — | — |
| [`Models\Contracts\HasName`](../../../packages/panels/src/Models/Contracts/HasName.php) | [`HasName`](../../../vendor/filament/filament/src/Models/Contracts/HasName.php) | done | — | [renamed](../renames.md#renames) · [diverges](#the-user-contracts-carry-the-toolkits-name-and-twigs-markup) |
| [`Models\Contracts\HasAvatar`](../../../packages/panels/src/Models/Contracts/HasAvatar.php) | [`HasAvatar`](../../../vendor/filament/filament/src/Models/Contracts/HasAvatar.php) | done | — | [renamed](../renames.md#renames) · [diverges](#the-user-contracts-carry-the-toolkits-name-and-twigs-markup) |
| [`AvatarProviders\Contracts\AvatarProvider`](../../../packages/panels/src/AvatarProviders/Contracts/AvatarProvider.php) | [`AvatarProvider`](../../../vendor/filament/filament/src/AvatarProviders/Contracts/AvatarProvider.php) | done | — | [diverges](#an-avatar-provider-takes-any-user-and-is-a-tagged-service) |
| [`AvatarProviders\UiAvatarsProvider`](../../../packages/panels/src/AvatarProviders/UiAvatarsProvider.php) | [`UiAvatarsProvider`](../../../vendor/filament/filament/src/AvatarProviders/UiAvatarsProvider.php) | done | — | [semantics](#the-default-avatar-is-a-request-to-ui-avatarscom) · [diverges](#an-avatar-provider-takes-any-user-and-is-a-tagged-service) |
| [`defaultAvatarProvider()`](../../../packages/panels/src/Panel/Concerns/HasAvatars.php), `getDefaultAvatarProvider()` | [`HasAvatars`](../../../vendor/filament/filament/src/Panel/Concerns/HasAvatars.php) | done | — | — |
| [`CurrentUser`](../../../packages/panels/src/Auth/CurrentUser.php) | `FilamentManager::getUserName()` and `getUserAvatarUrl()` | done | — | [diverges](#the-current-user-is-read-through-a-service-that-needs-no-securitybundle-to-exist) |
| [`Auth\Pages\Login`](../../../packages/panels/src/Auth/Pages/Login.php) | [`Login`](../../../vendor/filament/filament/src/Auth/Pages/Login.php) | in progress | — | [detail](#the-login-page-is-a-bare-simple-page-until-its-form-lands) |
| `authGuard()`, `auth()`, `getAuthGuard()`, `authPasswordBroker()` | [`HasAuth`](../../../vendor/filament/filament/src/Panel/Concerns/HasAuth.php) | skipped | — | [diverges](#a-firewall-replaces-the-guard-and-the-panel-gate) |
| `emailVerification()`, `registration()`, `passwordReset()`, `profile()`, `multiFactorAuthentication()`, `strictAuthorization()` and their getters | the same | todo | — | — |
| _rest not audited yet_ | — | — | — | — |

## Details

### The login page is a bare simple page until its form lands

`Login` is the class `login()` names by default, so a panel can already declare the call; it has no form, routes or title yet.

## Semantics

### `login()` without SecurityBundle throws where the panel is read

The route loader learns whether the kernel runs SecurityBundle from `kernel.bundles` and throws a `LogicException` naming `symfony/security-bundle` for a panel whose `hasLogin()` is true, so a misconfiguration surfaces when the routes are built, not at the first request.

### The default avatar is a request to ui-avatars.com

`UiAvatarsProvider` builds Filament's URL: the user's initials and the panel's gray 950 as the background.
The browser fetches it, so ui-avatars.com sees the user's IP address and the page as `Referer`, and a strict Content Security Policy has to allow the host; a user class avoids it through `HasAvatar`, or an application through `defaultAvatarProvider()`.

## Divergences

### The user contracts carry the toolkit's name and Twig's markup

`getFilamentName()` is `getSylamentName()` and `getFilamentAvatarUrl()` is `getSylamentAvatarUrl()` ([renames.md](../renames.md#renames)), and a name is `string|Markup` where Filament's is `string|Htmlable`.
`CurrentUser::getName()` reduces a `Markup` to its text, as Filament's `getUserName()` does for an `Htmlable`, and a user class implements neither contract: a user without `HasName` is named by its `getUserIdentifier()`, a user without `HasAvatar` takes the panel's default provider, where Filament reads an `avatar_url` attribute.
An avatar URL `HasAvatar` returns is used as it is, a relative path included, where Filament passes it through `url()`.

### An avatar provider takes any user and is a tagged service

`AvatarProvider::get()` takes an `object` where Filament's takes a `Model`, and `UiAvatarsProvider` accepts any `UserInterface`.
A provider is a container service that autoconfiguration tags (`SylamentPanelsBundle::AVATAR_PROVIDER_TAG`), and `CurrentUser` resolves the panel's `getDefaultAvatarProvider()` class from that tag's locator, where Filament calls `app()`; a class that is no tagged service throws a `LogicException`.
`UiAvatarsProvider` upper-cases each initial, which ui-avatars.com does itself, so an identifier such as `ada` asks for `A`.

### The logout URL answers null for a panel without a login

`getLogoutUrl()` returns `?string`, `null` when the panel has no `login()`, because the route it names is mounted only for a panel with one; Filament's always answers.
The user menu's Sign out does not read it: it renders the logout form of the request's firewall, whose path and CSRF field the application's `logout:` configuration owns.

### The current user is read through a service that needs no SecurityBundle to exist

Filament reads the user through the `auth()` facade.
`CurrentUser` is a service that gets SecurityBundle's `Security` and `LogoutUrlGenerator` through a setter the bundle calls only when the kernel runs SecurityBundle, so a kernel without it still builds the service and every reader answers no user, no logout form and no remember-me.

### A firewall replaces the guard and the panel gate

`authGuard()`, `auth()`, `getAuthGuard()` and `authPasswordBroker()` are not ported: a Symfony firewall and its user provider are what a guard and a broker are, and the application configures them in `security.yaml`, where a panel's `access_control` rules decide who enters.
