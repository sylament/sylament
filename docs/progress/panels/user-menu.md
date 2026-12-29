---
description: 'The panel''s user menu: its component and live host, the items `userMenuItems()` registers, the profile and Sign out items, its position and the avatar trigger.'
ports:
  - vendor/filament/filament/resources/views/components/user-menu.blade.php
  - vendor/filament/filament/src/Panel/Concerns/HasUserMenu.php
  - vendor/filament/filament/src/Enums/UserMenuPosition.php
  - vendor/filament/filament/src/Livewire/Concerns/HasUserMenu.php
  - vendor/filament/filament/resources/views/components/avatar/user.blade.php
owns:
  - packages/panels/src/Concerns/HasUserMenu.php
  - packages/panels/src/Enums/UserMenuPosition.php
  - packages/panels/src/Panel/Concerns/HasUserMenu.php
  - packages/panels/src/Twig/Components/UserMenu.php
  - packages/panels/templates/components/UserAvatar/
  - packages/panels/templates/components/UserMenu/
  - packages/panels/templates/partials/UserMenu/
---
# User menu (panels)

The user menu holds the signed-in user's account items and the theme switcher, and for a signed-in user it is a live component that hosts its own items' actions.
The topbar, the sidebar's footer and the simple layout's strip draw it: the shell is [layout-templates.md](layout-templates.md)'s, and the strip and the live host [`SimpleUserMenu`](simple-page.md#the-simple-layouts-strip-holds-a-signed-in-users-live-menu-and-a-guests-ordinary-one) are [simple-page.md](simple-page.md)'s.
The user's name and avatar contracts and the avatar providers are [authentication.md](authentication.md#surface)'s.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`UserMenu`](../../../packages/panels/templates/components/UserMenu/index.html.twig) — the dropdown holding the signed-in user's account half and the theme switcher, backed by [a class](../../../packages/panels/src/Twig/Components/UserMenu.php) that renders a signed-in user's menu as its own live host | [`user-menu.blade.php`](../../../vendor/filament/filament/resources/views/components/user-menu.blade.php) | done | — | [semantics](#the-account-half-draws-for-a-signed-in-user-and-a-guest-keeps-the-theme-switcher) · [semantics](#the-items-are-actions-the-live-host-mounts-in-groups-sorted-by-their-sort) · [semantics](#the-sign-out-item-posts-the-firewalls-own-logout-form) · [semantics](layout-templates.md#the-topbar-the-sidebar-and-the-user-menu-render-filaments-positions-unscoped) · [semantics](layout-templates.md#the-topbars-user-menu-is-teleported-because-safari-clips-what-hangs-below-the-bar) · [diverges](layout-templates.md#the-shells-fixed-texts-are-catalogue-keys) |
| `userMenu()`, `hasUserMenu()`, `getUserMenuPosition()` and [`UserMenuPosition`](../../../packages/panels/src/Enums/UserMenuPosition.php) | [`Panel/Concerns/HasUserMenu.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasUserMenu.php), [`Enums/UserMenuPosition.php`](../../../vendor/filament/filament/src/Enums/UserMenuPosition.php) | done | — | [semantics](#the-account-half-draws-for-a-signed-in-user-and-a-guest-keeps-the-theme-switcher) |
| [`userMenuItems()`, `getUserMenuItemGroups()` and `getUserMenuItems()`](../../../packages/panels/src/Panel/Concerns/HasUserMenu.php), with `Action` and closure items and the `profile`, `account` and `logout` keys | [`Panel/Concerns/HasUserMenu.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasUserMenu.php) | done | — | [semantics](#the-items-are-actions-the-live-host-mounts-in-groups-sorted-by-their-sort) · [semantics](#the-profile-item-is-the-menus-header-while-it-has-no-url-and-no-action) · [semantics](#the-sign-out-item-posts-the-firewalls-own-logout-form) · [semantics](#a-logout-link-is-judged-by-where-it-leads-not-by-how-it-is-spelled) · [edit-profile.md](edit-profile.md#the-user-menus-item-keeps-the-users-name) |
| `hasMultipleUserMenuItemGroups()` and the item groups, each a list after the theme switcher | the same, and [`Livewire/Concerns/HasUserMenu.php`](../../../vendor/filament/filament/src/Livewire/Concerns/HasUserMenu.php)'s `getUserMenuItemGroupsAfterTheme()` | done | — | [semantics](#the-items-are-actions-the-live-host-mounts-in-groups-sorted-by-their-sort) |
| The user menu as the action host of its own items, [`SimpleUserMenu`](simple-page.md#the-simple-layouts-strip-holds-a-signed-in-users-live-menu-and-a-guests-ordinary-one) wherever it is drawn, whose [host concern](../../../packages/panels/src/Concerns/HasUserMenu.php) caches the menu's actions for a signed-in user | [`Livewire/Topbar.php`](../../../vendor/filament/filament/src/Livewire/Topbar.php), [`Livewire/Sidebar.php`](../../../vendor/filament/filament/src/Livewire/Sidebar.php) and [`Livewire/Concerns/HasUserMenu.php`](../../../vendor/filament/filament/src/Livewire/Concerns/HasUserMenu.php) | done | — | [semantics](#a-menu-action-runs-on-the-menus-own-live-root-under-its-panels-home-path-and-only-for-a-signed-in-user) · [diverges](layout-templates.md#the-topbar-and-the-sidebar-host-no-actions-the-user-menu-is-its-own-host) · [diverges](#the-host-mounts-its-own-copy-of-each-action-the-panel-holds) |
| The user menu's account half: the avatar trigger, the user's name, the items and Sign out, drawn only for a signed-in user | `user-menu.blade.php` and the topbar's `auth()->check()` gate | done | — | [semantics](#the-account-half-draws-for-a-signed-in-user-and-a-guest-keeps-the-theme-switcher) · [semantics](#the-sign-out-item-posts-the-firewalls-own-logout-form) · [diverges](#the-sidebar-trigger-has-no-chevron) |
| The theme switcher in the user menu, support's [`ThemeSwitcher`](../../../packages/support/templates/components/ThemeSwitcher/index.html.twig), behind the panel's `hasDarkMode()`, `isDarkModeForced()` and `hasThemeSwitcher()` and seeded with `getDefaultThemeMode()` | the gate in `user-menu.blade.php` and the seed in `theme-switcher/index.blade.php` | done | — | [semantics](#the-switcher-renders-behind-filaments-gate-which-the-layouts-hand-down-as-props) · [theme-switcher.md](../support/theme-switcher.md) |
| `hasDarkModeForced()` | the gate in `user-menu.blade.php` | skipped | — | [deprecated for `isDarkModeForced()`](../README.md#statuses) |
| [`UserAvatar`](../../../packages/panels/templates/components/UserAvatar/index.html.twig): the signed-in user's avatar image, named by its alt | [`avatar/user.blade.php`](../../../vendor/filament/filament/resources/views/components/avatar/user.blade.php) | done | — | [semantics](#the-account-half-draws-for-a-signed-in-user-and-a-guest-keeps-the-theme-switcher) |
| _rest not audited yet_ | — | — | — | — |

## Blocks

`UserMenu`'s whole body is a `Dropdown` tag, so its trigger and its list are captured before the tag and printed in its slots.
`UserMenu` is backed by a class, which declares its template, so its blocks are overridden through the bundle path alone, `templates/bundles/SylamentPanelsBundle/components/UserMenu/index.html.twig`, as global search's are, and a file in the application's `components/SylamentPanels/` folder is never read for it.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `user_menu_trigger` | [`UserMenu`](../../../packages/panels/templates/components/UserMenu/index.html.twig) | the trigger | the avatar button of a signed-in user, else the `IconButton` call, printed in the `Dropdown`'s `trigger` slot | yes |
| `user_menu_theme_switcher` | [`UserMenu`](../../../packages/panels/templates/components/UserMenu/index.html.twig) | the theme switcher list | `<div class="sy-dropdown-list">` holding the `ThemeSwitcher` call inside `{% if hasThemeSwitcher %}`, printed in the `Dropdown`'s `content` slot | yes |
| `user_menu_dropdown` | [`UserMenu`](../../../packages/panels/templates/components/UserMenu/index.html.twig) | the menu | the `Dropdown` call, after the two captures | no |

## Semantics

### The account half draws for a signed-in user, and a guest keeps the theme switcher

`UserMenu` reads the signed-in user through `CurrentUser` and the panel from the request.
For a signed-in user of a panel whose menu is on, it renders as [`SimpleUserMenu`](simple-page.md#the-simple-layouts-strip-holds-a-signed-in-users-live-menu-and-a-guests-ordinary-one), the menu's own live host, handing it its props and its caller's attributes, wherever it is drawn: in the topbar, the sidebar's footer, a simple page's strip or a template of the application's own ([semantics](#a-menu-action-runs-on-the-menus-own-live-root-under-its-panels-home-path-and-only-for-a-signed-in-user)); inside that host it draws the dropdown and reads its items from the host, the nearest action host on UX's component stack, as Blade's `$this` is Filament's Livewire host there.
For a signed-in user its trigger is the avatar in a button labelled `Open user menu`, or, in the sidebar's footer, the avatar and the user's name in a button labelled by the name, and its dropdown holds, in Filament's order, the profile header with the name, the items that sort below zero, the theme switcher and the items from zero up, Sign out last.
A guest keeps the trigger icon and the theme switcher alone, so a guest's menu on the login page is what it was before authentication.
No signed-in user's menu draws without its host, the login page's strip included ([authentication.md](authentication.md#the-login-pages-strip-holds-the-live-user-menu-whose-actions-answer-to-the-panels-rule)), so every item it lists, a link or an action, is one the host holds.
Pinned by the static topbar rendered for a signed-in user, which holds the menu's live root.
`userMenu(false)` hides the whole menu, in the topbar, the sidebar and the simple layout's strip, and `userMenu(position:)` moves it: the topbar and the sidebar draw it when their position is the panel's, which defaults to the topbar for a panel with one and the sidebar otherwise, and the simple layout's strip, which has no position, always holds it.
`UserAvatar` is the avatar image: the user's own `HasAvatar` URL, else the panel's default provider's, with the alt `Avatar of <name>`.

### The items are actions the live host mounts, in groups sorted by their sort

`userMenuItems()` takes Filament's `Action` items and closures returning one, keyed by the action's own name; `MenuItem` is `@deprecated` in Filament and is not ported.
A list of arrays is a list of groups, and a call with a flat list adds its items to the last group, so `userMenuItems([[$billing], [$help]])` makes two groups and a later `userMenuItems([$status])` joins `$help`'s.
An item that is neither, as in a list mixing items and groups, is refused with a `LogicException` naming its key, where Filament's typed closure fails with a `TypeError`, and a closure under any other key that returns no action is refused alike.
`getUserMenuItemGroups()` puts the profile item first in the first group and Sign out last in the last unless the application registered them, and `getUserMenuItems()` flattens the groups, drops the hidden items and orders the rest by their `sort()`, the profile at -1 and Sign out at `PHP_INT_MAX`.
The live host caches each visible item under its name, in the grouped look, and with more than one group draws each group's visible items from sort zero up as a list of its own after the theme switcher, as Filament's `getUserMenuItemGroupsAfterTheme()` does, while the items that sort below zero stay in one list before it.
An item that runs an action draws as an entry whose click mounts it on that host, a URL item as a link.
The `profile`, `account` and `logout` keys restyle a default item: a closure there receives it as `$action` and returns it changed, or an action of its own in its place, and one that returns null leaves the default.
The icons of the profile item and of Sign out are resolved when the item is built, under `USER_MENU_PROFILE_ITEM` and `USER_MENU_LOGOUT_BUTTON`.

### The profile item is the menu's header while it has no URL and no action

The profile item's label is the user's name, which `HasName::getSylamentName()` gives and a user without it takes from `getUserIdentifier()`, and it links to [the profile page](edit-profile.md) of a panel that offers one.
While the first item below zero has neither a URL nor an action, the profile item draws as the header Filament draws, with its pair of `USER_MENU_PROFILE_BEFORE` and `_AFTER` positions around it; with a URL, the profile page's or one the `profile` key gives, or an action, it draws as an entry of the first list with the pair around that.
The header reads `hasAction()`, which [the actions package ports](../actions/has-action.md) for it.
The header draws in gray whatever the item's `color()`, where Filament's `dropdown.header` takes the item's color, because support's `DropdownHeader` has no color yet ([dropdown.md](../support/dropdown.md#the-dropdown-header-has-no-color-until-a-caller-asks-for-one)), and this header is the caller that row waits for.
Pinned by a profile item the `profile` key gives an action, which draws as an entry mounting it on the menu's live root, with no header.

### A menu action runs on the menu's own live root under its panel's home path, and only for a signed-in user

`SimpleUserMenu` composes `HasActions` and `HasSchemas`, as Filament's `SimpleUserMenu` composes `InteractsWithActions` and `InteractsWithSchemas`, so an item's `->action()` closure runs on a live request of the menu, and an item's modal and its form open there.
The menu names `SylamentPanelsBundle::LIVE_ROUTE` and is stamped with its panel's home path, as [the global search](global-search.md#the-field-posts-under-its-panels-home-path) is, so it posts to `<home path>/_live/SylamentPanels:SimpleUserMenu/<action>` wherever it is drawn, and every menu action falls under the panel-wide `access_control` rule (`^/admin`), whichever page drew the menu: a user the panel's rule refuses meets its 403 from the menu a public page of the panel draws, and an admitted user runs the item there.
The host lists no schema of its own, since the only schemas it holds are its mounted actions'.
On every live request, before the host resolves the actions it holds mounted, `bootHasUserMenu()` caches the menu's visible actions under their names, as Filament's boot does, and only when a user is signed in and the panel has a user menu, so a guest's request finds no menu action to mount whatever name it sends.
A cached action is mounted only under the host's own [`getAction()` rules](../actions/has-actions.md#getaction-finds-an-action-by-its-method-and-mounts-it-only-under-its-own-name).
A hidden item is not drawn, because the host caches the visible items alone, and a request naming one runs nothing, which actions' own guard answers before the host's filter is reached: `CanBeDisabled::isDisabled()` counts a hidden action as disabled, and `mountAction()` refuses a disabled one.
The host caches a copy of each action ([diverges](#the-host-mounts-its-own-copy-of-each-action-the-panel-holds)).
The menu renders its action modals inside its own root, after the dropdown, as Filament's `livewire/simple-user-menu.blade.php` does, so a template that draws `<twig:SylamentPanels:UserMenu>`, an application's replacement of the whole topbar included, opens an item's confirmation with no modals tag of its own.
The root is a `<div>` drawn `display: contents`, so the dropdown lays out in the topbar's end, the sidebar's footer and the strip as the static menu does.
The menu keeps the props and the attributes it was drawn with across its own live requests, so it renders again where and as it was drawn.
Pinned by the render of a hidden item, which the menu leaves out, and by client replays of a signed-in user's menu props: the user's `mountAction` runs the item, a hidden item's name runs nothing by actions' guard, a guest replaying the same props runs nothing, and two mounts on one kernel, the first with arguments, show the second without them; by replays of an item asking for confirmation from the menu in the topbar, in the sidebar's footer and in a simple page's strip, each opening its modal inside the menu's root and running the item on `callMountedAction`; by the sidebar footer's menu, which keeps its placement and its trigger after a replay; and, on a gated panel's public page, by a refused user's replay of an item, which meets the panel's 403, by an admitted user's, which runs it, and by a guest's replay of an admitted user's menu, which meets the firewall's 401.

### The sign-out item posts the firewall's own logout form

Sign out is an `Action` named `logout` whose look is [`partials/UserMenu/Logout.html.twig`](../../../packages/panels/templates/partials/UserMenu/Logout.html.twig): the form `LogoutUrlGenerator::getLogoutForm()` gives for the request's firewall, its action, its fields and the CSRF field under the firewall's own token id, submitted by a dropdown item, so the logout is a `POST` carrying the firewall's token and the application's `logout:` configuration decides everything else.
Filament's logout item is `->url(Filament::getLogoutUrl())->postToUrl()`, a form carrying Laravel's session token; the port keeps the firewall's form, since Symfony has no application-wide token and `postToUrl()` is [not ported](../actions/can-open-url.md#post-to-url-support-is-not-ported), and sets the form's action as the item's URL, so a live request naming the item mounts nothing.
A firewall without `logout` hides the default item, because `FirewallConfig::getLogout()` is null there.
A closure under the `logout` key of `userMenuItems()` that changes the default item it receives restyles it (its label, icon, color, sort or visibility) and never gives it another target, since the look reads the firewall's form, not the item's URL.
An action of the application's own replaces Sign out, as in Filament: an `Action` named `logout` among the items, one a closure under another key returns, or one a closure under the key makes in place of the default it receives, is the application's sign-out, which for a panel that signs in elsewhere must end the application's session (a link straight to the identity provider's logout leaves the token stored; the firewall's `LogoutEvent` redirect to the provider is the safe shape), and draws as that action does, a link to its URL or an entry that mounts it, with no firewall form and whatever the firewall's `logout`.
An own sign-out that runs an `->action()` runs on [the menu's live root under the panel's home path](#a-menu-action-runs-on-the-menus-own-live-root-under-its-panels-home-path-and-only-for-a-signed-in-user), so a user the panel's rule refuses meets that rule there, the 403 or the firewall's sign-in, and is not signed out, where the default's form reaches the logout path through [a rule that admits it](authentication.md#a-user-the-panels-rule-refuses-signs-out-only-through-a-rule-that-admits-the-logout-path); a sign-out every signed-in user must reach is a link (`->url()`) to a path a rule admits them to.
The default item that its closure changed so it could not post that form, giving it another look (`->button()`, `->link()`, `->iconButton()`, `->grouped()`) or template, a URL of its own or an `->action()`, is refused with a `LogicException` when the menu's groups are built, at the menu's first render, rather than drawn as an entry that never signs anyone out, where Filament's `postToUrl()` carries a form on any look and to any URL; `postToUrl()` is [not ported](../actions/can-open-url.md#post-to-url-support-is-not-ported), so a sign-out with another look or target is an action of the application's own.
A confirmation the default item's closure asks for (`->requiresConfirmation()` under the key) is refused alike, since the form posts without mounting the item, so no modal ever opens, and the message names the logout item's restriction where actions' refusal of a confirmed link would suggest dropping its URL; one a broad `configureUsing()` spreads onto every action is left alone, which `isConfirmationRequiredByCaller()` tells apart.
The item's modal settings and `openUrlInNewTab()` do not apply to it either, since the form posts without mounting the item and names no target, as Filament's `postToUrl()` form names none; they are not refused, because nothing tells the key's own call from a broad `configureUsing()` that spreads them.
A clone of the default (`$action->getClone()`) that a closure returns is judged by what it carries, since it is another instance: one that keeps the default's look is held to the default's restriction, and one given another look still carries the default's URL, the firewall's logout path, which the next two sentences judge.
Any item named `logout` that links to its panel's own `auth.logout` route, in [any spelling](#a-logout-link-is-judged-by-where-it-leads-not-by-how-it-is-spelled), is refused with a `LogicException` naming the URL, since that route takes only a `POST` ([authentication.md](authentication.md#the-login-and-logout-routes-are-mounted-for-a-login-panel)), so the link's `GET` answers 405 and signs nobody out: a restyled clone of the default, and an application's action given `getLogoutUrl()`, the port of Filament's `->url(Filament::getLogoutUrl())` without the `postToUrl()` that made it post.
Any item named `logout` that links to the request firewall's logout path, the action of its logout form, in any spelling, while that form posts fields, the CSRF token `enable_csrf` adds, is refused alike with a `LogicException` naming the path when it signs nobody out: where the link's query does not hold the token, and where no route takes a `GET`, as on a panel whose firewall's `logout.path` names another panel's `auth.logout`.
Where the form posts no field, a link is not judged.
Pinned by a button, a link, an icon button, the grouped look, a URL, a confirmation and an action given to the default item through the key, and a URL given to a clone of it, each refused with the message that names the restriction; by a restyled clone of the default and an application's action given the panel's logout URL, among the items or by a closure under another key, each refused as a link to the panel's logout route; by a clone of the default restyled as a button and as a link and an application's action given the firewall's logout path, as a path, as an absolute URL, with a query, with a trailing slash, percent-encoded and with an empty token, behind a firewall whose `logout.path` names another route than the panel's, each refused as a link to the firewall's logout path; by a link to another panel's logout route on the same firewall, refused with its token; by the link of `getLogoutUrl()`, followed until it signs out; by an application's action that links to that route's path on another host and one that runs, each taken as the sign-out, and one a closure under another key returns, taken as the sign-out in place of the default; and by an action named `logout` among the items and another a closure under the key returns, each drawn as a link to its URL with no form.

### A logout link is judged by where it leads, not by how it is spelled

A link leads to a logout path when it holds that path, percent-encoded or not and with or without a trailing slash, on the path's host and port or naming none, whatever its query and fragment, because the browser and the router take each of these to the same place.
The host is read off the firewall's absolute logout URL, since its form's action is a path, so the same path on an identity provider's host, or on another port of a development machine, is another place and is drawn.
A path under the logout path is another route, and is drawn too.

Whether a `GET` signs out there (`CurrentUser::isLogoutReachedByGet()`) is asked of the router and of `HttpUtils::checkRequestPath()`, the question the firewall's logout listener asks, since the firewall's configuration names a path or a route and no method.
A route that takes only a `POST`, and a path no route answers, sign nobody out whatever the link carries.
Neither does a page that answers the `GET` in place of the route `logout.path` names, a catch-all or a confirmation of the same path, so an item that opens such a page takes another name than `logout`.
A link Turbo sends by another method (`data-turbo-method`) makes no `GET`, so only its token is asked for.
Where a `GET` does, a link whose query holds the token's field is drawn: `Panel::getLogoutUrl()` answers the firewall's logout URL with the token there, as Symfony's `logout_url()` does, and a `GET` of it signs out where the route takes one, as a route of `security.route_loader.logout` does.
The token's value is not checked beyond being there, since only a request can.

### The switcher renders behind Filament's gate, which the layouts hand down as props

`UserMenu` renders its switcher list only when its `hasThemeSwitcher` prop is true, and hands the switcher its `defaultThemeMode` prop, Filament's `hasDarkMode() && ! isDarkModeForced() && hasThemeSwitcher()` and `getDefaultThemeMode()`.
`Layout` computes both from its `panel` prop and passes them through `Topbar`'s props of the same names, the live topbar and sidebar compute them from their panel on every render, and `SimpleLayout` passes them to its strip's menu, the way [the brand settings thread down](layout-templates.md#the-brand-settings-thread-down-as-props-where-filaments-blades-read-the-facade); a layout handed no panel, and a `UserMenu` rendered alone, show the switcher on the `system` default, Filament's defaults.
So the switcher follows the panel the layout was handed, which is also the panel a card builds for the demo's `PanelShellCard`, not merely the panel of the request.
A custom layout that renders `Topbar` or `UserMenu` itself passes both props from its `panel`, or the switcher renders on those defaults whatever the panel sets; [the layout contract](custom-pages.md#every-layout-takes-one-five-prop-contract) states the obligation.

## Divergences

### The host mounts its own copy of each action the panel holds

Filament's host caches the very `Action` instances the panel holds; ours caches a copy of each, made once per request so the flat list and the groups after the theme switcher share it.
A panel outlives its request in a long-running worker (FrankenPHP, RoadRunner, Swoole), and mounting merges a request's arguments into the action and binds its record, data and status, so the panel's own instance would carry them into the next request, another user's included.
The copy is as shallow as `getClone()`, yet a modal [reads copies](../actions/can-open-modal.md#a-modal-reads-copies-of-the-actions-it-was-given) of the modal and footer actions registered as instances.
An instance handed to `modalSubmitAction()` or `modalCancelAction()` is answered as it is, so it is still the panel's, and a mount of it keeps its state on that shared object.

### The sidebar trigger has no chevron

Filament's sidebar trigger ends in a chevron under `USER_MENU_TOGGLE_BUTTON`; ours shows the avatar and the name alone, and the alias is not ported.
