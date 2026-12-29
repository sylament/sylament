---
title: User menu
description: "Add items to a panel's user menu, change its profile item and Sign out, place it, and set the user's name and avatar."
---

The user menu is the dropdown of a panel of `sylament/panels` that holds what belongs to the signed-in user.
A signed-in user opens it from their avatar.
It holds their name, your items and Sign out.
On a panel with a theme switcher, which [Dark mode](../styling/dark-mode.md) explains, it holds that too.

A guest opens it from an icon button, and finds at most the theme switcher in it.
A guest sees none of your items and no Sign out, and cannot run the action of an item.
An application without SecurityBundle has no signed-in user, so everyone gets the menu of a guest.
[Authentication](authentication.md) explains how users sign in.

The example adds a link to the documentation to the user menu of the helpdesk panel.

<Example name="panels/user-menu/link" no-preview />

A guest can still open the URL of a link that the menu hides from them.
Give the target of a link an access rule of its own.

## Adding items to the user menu

`userMenuItems()` takes the items of the user menu, each an `Action` or a closure that returns one.
An item with a `url()` is a link.
An item with an `action()` runs it, and can first ask for confirmation or open a form, as [Modals](../actions/modals.md) explains.

The action of an item runs under the home path of the panel, such as `/newsroom`, whichever page draws the menu.
The `access_control` rule for that path therefore decides who runs it, as [Authentication](authentication.md#covering-the-live-requests-of-a-page) explains.
No `canAccess()` of the page that draws the menu applies to it.

> [!WARNING]
> Every signed-in user whom the rule of the panel's home path admits can run the action of an item.
> Restrict it on the action itself, with `visible()`, `hidden()` or `authorize()`, as [Action features](../actions/actions.md) explains.
> Write a condition on the user as a closure, as the example does, because `panel()` runs once per process.
> In a worker, a plain `isGranted()` result holds the first user's answer for every user.
> A hidden item cannot be run, but hiding an item with a `url()` does not guard the page it opens.

The example adds an item that only a user with `ROLE_ADMIN` sees, and that asks them to confirm before it logs an announcement.

<Example name="panels/user-menu/items" no-preview />

A closure is called when the menu is drawn for a signed-in user, so it can use a service such as the router.
It is called again on each live request of the menu, such as the click that runs an item.
The current request is then that live request, not the page's.
An item with an `action()` therefore must not depend on the page's route.
A list of lists makes groups, each a list of its own in the menu.
`sort()` orders the items of a group, and an item with a negative sort goes above the theme switcher, after the name of the user.
The example draws a help link in a first group, and the changelog before the status page in a second one.

<Example name="panels/user-menu/groups" no-preview />

## Changing the profile item and Sign out

The menu of a signed-in user has a profile item and Sign out by default.
The profile item shows the name of the signed-in user.
On a panel with `profile()`, it links to the profile page, as [Account pages](account-pages.md#editing-the-profile) explains.
Sign out posts the logout form of the request's firewall, and is not drawn when that firewall has no `logout`.

A closure under the key `profile`, or `account`, changes the profile item, and a closure under `logout` changes Sign out.
The closure receives the default item as `$action`.
Give these keys a closure, because an action under a key goes by its own name.
`'logout' => Action::make('leave')` adds a second item and keeps Sign out.
The example renames the profile item and points it at another page, and renames Sign out and colors it red.

<Example name="panels/user-menu/defaults" no-preview />

The closure of `logout` can change the label, icon, color, sort and visibility of Sign out.
Another look, such as `button()` or `link()`, a `url()` of its own, `requiresConfirmation()` and an `action()` are refused.
Sign out could then no longer post the form of the firewall.
The menu throws a `LogicException` the first time it draws for a signed-in user.

An action of your own named `logout` replaces Sign out: `Action::make('logout')`, among the items or returned by a closure.
It draws as any other item, whether or not the firewall has a `logout`.
A sign-out of your own that runs an `action()` answers to the rule of the panel's home path.
A user that rule refuses meets its 403 there and is not signed out.
Such a sign-out also fails for a user with an unverified address, on a panel whose `emailVerification()` requires a verified one, as [Account pages](account-pages.md#verifying-an-email-address) explains.
That user is sent to the verification prompt and stays signed in.
A `url()` of your action must reach a path that ends the session.
An access rule must admit every signed-in user to that path, as [Authentication](authentication.md#ordering-the-access-rules) explains.
On a panel that prefetches pages on hover, list that path in `spaUrlExceptions()`, or a hover signs the user out, as [SPA mode](spa-mode.md#prefetching-pages-on-hover) explains.

> [!WARNING]
> A sign-out of your own must end the session of your application.
> A link straight to the sign-out of an identity provider leaves the user signed in to your application.
> The default Sign out can redirect there instead, as [Authentication](authentication.md#signing-in-through-single-sign-on) explains.

An item named `logout` that links to the panel's own logout route is refused with a `LogicException`.
That route takes only a `POST`.
A link to another logout path of the firewall is refused too when that path takes no `GET`.
Under `enable_csrf`, it is also refused when its query holds no token.
A path and an absolute URL count alike, with a trailing slash or without one.

`getLogoutUrl()` of the panel returns a URL whose query holds the token.
Link to it only when the firewall's `logout.path` is a route of your application that takes a `GET`.

| Function | What it does |
| --- | --- |
| `sy_logout_form()` | Returns the `action` path, the `fields` to post and `csrf_field`, the name of the token's field, to sign out of the request's firewall, or `null` without a `logout`. Put `data-controller="csrf-protection"` on that field, or a stateless CSRF setup can refuse the sign-out |

## Placing the user menu

The user menu sits last in the topbar, and at the bottom of the sidebar on a panel without a topbar.
`userMenu()` takes a `position`, `UserMenuPosition::Topbar` or `UserMenuPosition::Sidebar`, which moves the menu there.
The example puts the menu of the studio panel at the bottom of its sidebar, though the panel has a topbar.

<Example name="panels/user-menu/position" no-preview />

A position that the panel does not draw leaves its pages without the menu, and so without Sign out.
That is `Topbar` on a panel with `topbar(false)`, as [Layout](layout.md#hiding-the-topbar) explains.
It is `Sidebar` on a panel with `navigation(false)`, as [Navigation](navigation.md#building-the-navigation-yourself) explains.
A panel that calls both draws neither position.
With `topNavigation()`, a wide screen has no sidebar, so `Sidebar` shows the menu only on narrow ones, as [Layout](layout.md#moving-the-navigation-to-the-topbar) explains.
A page without the sidebar draws the menu in its top corner, whichever position you choose, as [Pages](pages.md#showing-a-page-without-the-sidebar) explains.

`userMenu(false)` removes the menu from every page, with Sign out and the actions of your items.
Your users then need another way to sign out.

## Naming the signed-in user

The user menu names the signed-in user with `getUserIdentifier()`.
A user class that implements `HasName` of the panels package gives another name through `getSylamentName()`, a string or a `Twig\Markup`.
The menu shows the text of a `Markup`, without its tags.
The example is a user class that the menu names by the full name of the user.

<Example name="panels/user-menu/staff-user" no-preview />

| Function | What it does |
| --- | --- |
| `sy_current_user()` | Returns the signed-in user, or `null` for a guest |
| `sy_user_name(user)` | Returns the name the user menu shows for the user, as a string |

## Setting the avatar

The user menu pictures the signed-in user with an avatar from ui-avatars.com, drawn from their initials.
The initials come from the name the menu shows, so without `HasName` they come from the user identifier.
The browser fetches that avatar, so ui-avatars.com receives the initials and sees the user's IP address.
It also sees the page's origin as the `Referer`, or its URL under a laxer `Referrer-Policy`.
A strict Content Security Policy must allow the host in `img-src`.

A user class that implements `HasAvatar` gives the avatar's URL through `getSylamentAvatarUrl()`, or `null` for the default.
The menu uses the URL as it is, so start a path of your application with `/`.
A user class whose `getSylamentAvatarUrl()` returns a URL of your own avoids the request to ui-avatars.com.
The example is a user class that gives its avatar from a stored path.

<Example name="panels/user-menu/member-user" no-preview />

The panel's `defaultAvatarProvider()` names an avatar provider of your own for the users without an avatar.
A provider implements `AvatarProvider`, whose `get()` receives the user and returns a URL.
Autoconfiguration, which the default `services.yaml` of Symfony turns on for the classes under `src/`, tags the class as a provider.
A provider registered without it takes the `SylamentPanelsBundle::AVATAR_PROVIDER_TAG` tag.
For a class that is no tagged service, the menu throws a `LogicException`.
The example is a provider that pictures every such user with one image of the application.

<Example name="panels/user-menu/avatar-provider" no-preview />

The example hands that provider to the members panel, whose users then send nothing to ui-avatars.com.

<Example name="panels/user-menu/avatar-panel-provider" no-preview />

`<twig:SylamentPanels:UserAvatar>` draws the avatar of its `user` in a template of your own.
Its `panel` prop is the current panel by default, and its `loading` prop sets the image's `loading` attribute, `lazy` by default.
Outside a panel there is no current one, so pass `panel`, such as the one `PanelRegistry::get()` returns, as [Panel](panel.md#reading-the-current-panel) explains.
The example draws the avatar and the name of the signed-in user, and nothing for a guest.

<Example name="panels/user-menu/avatar" no-preview />

| Function | What it does |
| --- | --- |
| `sy_user_avatar_url(user)` | Returns the URL of the user's avatar on the current panel, and takes another `Panel` as a second argument, which it needs outside a panel |
