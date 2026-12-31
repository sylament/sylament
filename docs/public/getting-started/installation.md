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
   The panel it created is checked from the next command on, so run `sylament:check` after it.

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

An `access_control` rule of `config/packages/security.yaml` closes the panel.
The rule needs SecurityBundle, which `composer require webapp` installs too and whose recipe creates the file:

```console
composer require symfony/security-bundle
```

The rule opens the panel, its pages and their actions only to users with the role `ROLE_ADMIN`:

```yaml
# config/packages/security.yaml
security:
    access_control:
        - { path: ^/admin, roles: ROLE_ADMIN }
```

A Live Component of your own that a panel page draws posts to a route of Symfony UX, which this rule does not cover.
[Authentication](../panels/authentication.md#opening-your-own-live-components-to-the-panels-rules) explains how to bring it under the panel's rules.

Symfony applies the rule only where a firewall covers the path, and only the first rule that matches decides.
Keep the `main` firewall of SecurityBundle's recipe, which has no `pattern`.
Put this rule ahead of any broader one, such as a rule on `^/`.
Otherwise the panel can stay open.
With the rule in force, every visitor is turned away until a firewall signs users in.
[Authentication](../panels/authentication.md#configuring-the-firewall) explains the firewall, the panel's login page and the rules that page needs.
[Account pages](../panels/account-pages.md) adds registration, password reset, email verification and a profile page to the panel.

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
Without SecurityBundle, no rule can close a panel, so `panel access rules` warns about each panel and the other access checks find nothing.
A panel with `login()` is reported by the check of that name instead.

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
| `config/bundles.php` | An error when it does not register the bundle of an installed Sylament package, because its services, templates and catalogues are then missing. A warning for a plugin's bundle, which you can leave out on purpose. A note for a bundle that adds nothing to the application, such as that of `sylament/widgets`. Add the line the finding names, such as `Sylament\Tables\SylamentTablesBundle::class => ['all' => true]`. |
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
| `guest page access` | An error when the rule that covers the login page, the registration page or a password reset page asks a guest for a role or an authentication level, because the firewall then turns the guest away from it. A warning for a `PUBLIC_ACCESS` rule that opens such a page and the paths that merely start with it, `/admin/logins` among them, while the panel's home stays closed to a guest. Add the anchored `PUBLIC_ACCESS` rule the finding names ahead of the rule that gates the panel, as [Authentication](../panels/authentication.md#ordering-the-access-rules) explains. |
| `panel access rules` | A warning for a panel, with `login()` or without it, whose home URL no `access_control` rule covers, or no firewall secures, so anyone who reaches the application opens the panel without signing in. The panel is judged on each of its domains, and without SecurityBundle it is always reported. A rule on `host` or on `ips` leaves the panel open on every other host or to every other address. Add a rule without either key after it, or, for a `host` rule, serve the panel on `domain()`. Leave the warning only for a panel that is meant to be public, or end it with the `PUBLIC_ACCESS` rule that the finding names, listed after every narrower rule. An `#[IsGranted]` guards a controller of your own and never a page of the panel. |
| `login() sign-out` | A warning for a panel with `login()` whose logout path falls under a rule that asks only for a role or a voter's attribute, because a lazy firewall judges `access_control` before its logout listener and a user the rule refuses cannot sign out. A rule that lists `PUBLIC_ACCESS` or an authentication level such as `IS_AUTHENTICATED` stays silent. Add `{ path: ^/admin/logout$, roles: IS_AUTHENTICATED }` ahead of the rule that covers the path. A warning, since a firewall that is not lazy needs none. |
| `login() throttling` | A warning for a panel with `login()` whose firewall has no `login_throttling`, so nothing limits how often a password is guessed there. Add `login_throttling: ~` to the firewall, after `composer require symfony/rate-limiter`. A warning, since a proxy or a listener of your own may limit sign-in instead. |
| `account page user class` | An error for an account page whose user class neither the `entity` provider of its firewall nor a `$userClass` on the page tells, for a `$userClass` that names no class, and, with `emailVerification()`, for a user class that does not implement `Sylament\Panels\Models\Contracts\MustVerifyEmail`. An error too for a user class that maps no `email` field, or lacks a setter or public property for a member a shipped page writes (`name`, `email`, `password`). The same applies to a user class whose constructor requires arguments or is not public while the panel uses the shipped registration page: override `makeUser()` on a page of your own, or make the constructor public with a default for every argument. The finding for an unknown user class is a warning on a panel whose account pages are all for signed-in users, while a firewall covers them. A warning for a user class that implements `EquatableInterface` under `passwordReset()` or `profile()`, because its `isEqualTo()` alone then decides whether a new password ends other sessions. Drop the interface so that Symfony compares the password, or compare it in `isEqualTo()`. The session's user holds a `crc32c` hash of it there when the class has the `__serialize()` that `make:user` writes. |
| `account email links` | An error for a panel that calls `passwordReset()`, `emailVerification()` or `emailChangeVerification()` with neither `framework.trusted_hosts` nor a `domain()`, as [Account pages](../panels/account-pages.md#installing-what-the-account-pages-need) explains. A panel whose route import gives the emailed links' routes a fixed `host` is not reported. |
| `account page limits` | A warning for a panel with an account page on an application without a `lock.factory` service, so requests that arrive together can pass a limit together. Run `composer require symfony/lock`. |
| `email verification requirement` | An error for a panel without `emailVerification()` that has a page asking for a verified address, because no unverified user is held back from that page. The panel's `requiresEmailVerification()` asks, and so does a page or resource whose `isEmailVerificationRequired()` returns `true`. Call `emailVerification()`, or remove what asks. |
| `pages and their live requests` | An error for a page whose live requests fall under another rule than the page: a rule anchored with `$`, or keyed on `route`, `attributes` or `methods`. The finding names the shape of the rule to write, as [Authentication](../panels/authentication.md#covering-the-live-requests-of-a-page) explains. An error too for a page that no firewall secures on a panel whose home one does, such as a page under `/assets/`, which the recipe's `dev` firewall answers, and for a page whose live requests fall under another firewall than the page. Two firewalls with one `context` count as one. Change the page's path, or narrow that firewall's pattern, which is not enough under `/assets/`. Both are a warning where no rule would refuse a guest. |
| `a rule on the live components route` | A note for a rule that covers `/_components`, which only the Live Components of your own that keep UX's route still use. It asks nothing of you when the rule is meant for them, and names `route: SylamentPanelsBundle::LIVE_ROUTE` for one that must fall under its page's rule. |
| `symfony/maker-bundle` | A note when the package is not installed or the kernel does not register MakerBundle, because the `make:sylament-*` commands then do not exist. It prints only in the `dev` environment, where MakerBundle's recipe registers it, and never in `test` or `prod`, whether or not the kernel runs in debug. [Installing MakerBundle](#installing-makerbundle) explains the setup. |

## Installing MakerBundle

The `make:sylament-*` commands are commands of [MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html), and they register only when the kernel registers MakerBundle.
Flex registers MakerBundle for `dev` in `config/bundles.php`, as `Symfony\Bundle\MakerBundle\MakerBundle::class => ['dev' => true]`, and the webapp pack brings it.
Without Flex, add that line yourself.

`php bin/console list make` lists Sylament's commands among MakerBundle's own: the nine of the table with a panel, and `make:sylament-field`, `make:sylament-column` and `make:sylament-component` without one.
`make:sylament-entry` belongs to `sylament/infolists`, which a panel brings and an application without one requires itself.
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
| `make:sylament-entry` | A custom infolist entry class and its template |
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
