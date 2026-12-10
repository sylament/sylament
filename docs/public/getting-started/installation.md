---
title: Installation
description: Add Sylament to a Symfony application, with a panel or without one.
---

Install Sylament with a panel, a complete admin area, or without one, to place its forms, tables and actions in your own pages.

## Requirements

Sylament requires a Symfony application with:

- PHP 8.5+
- Symfony 8.2+ and Symfony Flex
- Doctrine ORM 3.7+ with DoctrineBundle
- [AssetMapper](https://symfony.com/doc/current/frontend/asset_mapper.html) and [StimulusBundle](https://symfony.com/bundles/StimulusBundle), with StimulusBundle's recipe applied

Symfony Flex registers Sylament's bundles in `config/bundles.php`, and adds its JavaScript libraries to `importmap.php` and its Stimulus controllers to `assets/controllers.json`.

StimulusBundle's recipe creates `assets/stimulus_bootstrap.js` and the `@symfony/stimulus-bundle` entry of `importmap.php`, which `sylament:install` needs.

In a new application, `composer require webapp` installs and configures DoctrineBundle, AssetMapper and StimulusBundle.
To create one, see [Installing & Setting up the Symfony Framework](https://symfony.com/doc/current/setup.html).

## Installing Sylament with a panel

A panel is installed with the panels package (`sylament/panels`), which brings every other Sylament package with it.
Run these commands in your application's directory:

```bash
composer require sylament/panels

php bin/console sylament:install --panels
```

`sylament:install --panels` then sets up the panel:

1. It checks StimulusBundle's setup, and stops when `assets/stimulus_bootstrap.js` or the `@symfony/stimulus-bundle` entry of `importmap.php` is missing.
2. It creates `assets/sylament.js`, which imports `assets/stimulus_bootstrap.js`, and declares it in `importmap.php` as the `sylament` entrypoint.
3. It creates `config/routes/sylament_panels.yaml`, which imports the routes of every panel.
4. It asks "What is the panel's ID?" and offers `admin`, the ID the next steps use; the ID is also the panel's path.
5. It creates `src/Panels/AdminPanelProvider.php`, the panel provider, which is the class that configures the panel.

The routes file holds one import:

```yaml
# config/routes/sylament_panels.yaml
sylament_panels:
    resource: sylament_panels.route_loader
    type: service
```

The panel provider gives the panel the ID and path `admin`, the Plum primary color and a dashboard page.

<Example name="getting-started/installation/panel-provider" no-preview />

### Checking the installation

Serve the application and open `/admin`: the panel answers with its dashboard, a page titled "Dashboard".
The dashboard needs no database.

PHP's built-in web server is enough to try it:

```bash
php -S 127.0.0.1:8765 -t public
```

With the server running, open `http://127.0.0.1:8765/admin`.

To serve the application another way, see [Configuring a Web Server](https://symfony.com/doc/current/setup/web_server_configuration.html).

### Restricting access to the panel

> [!WARNING]
> Sylament restricts no path.
> Until your security configuration does, anyone who reaches your application can open `/admin` and run every action of its panel.

The webapp pack's `config/packages/security.yaml` holds a rule for `^/admin` under `access_control`, commented out.
Enable it, and add a rule for the live route under `/_components`:

```yaml
# config/packages/security.yaml
security:
    access_control:
        - { path: ^/admin, roles: ROLE_ADMIN }
        - { path: ^/_components, roles: ROLE_ADMIN }
```

The rule on `^/admin` guards the loading of the panel's pages only.

Every save and every action of the panel is a request to the live route under `/_components`, which only its own rule guards.
That rule covers every Live Component of your application, so it also requires the role for a public one, such as a contact form.

To let users sign in, see [Security](https://symfony.com/doc/current/security.html).

## Installing Sylament without a panel

Without a panel, Sylament's forms, tables and actions render in your own templates and Live Components, with your layout, routing and security.

The install still requires the panels package, whose `sylament:install` command sets up Sylament's JavaScript:

```bash
composer require sylament/panels

php bin/console sylament:install --scaffold
```

`sylament:install --scaffold` runs the first three steps of the install with a panel, and creates no panel.

It then checks that `templates/base.html.twig` loads Sylament's stylesheet through `{{ sylament_styles() }}`, which [Themes](../styling/themes.md#linking-sylaments-styles-outside-a-panel) explains, and prints the line to add to its `<head>` when it does not.

To place a form in a Live Component of your own, see [Rendering a schema in a Live Component](../live-components/schemas.md).
