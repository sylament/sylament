---
title: Installation
description: Add Sylament to a Symfony application and open its first panel.
---

Sylament installs into a Symfony application through Composer and the panels package (`sylament/panels`), which brings every other Sylament package with it.
Its `sylament:install` console command then creates your first panel.
A panel is an admin area of your application: a sidebar of pages, a top bar and the page you are on.

## Requirements

Sylament requires:

- PHP 8.5 or a later 8.x release, with the `ctype`, `dom`, `filter`, `intl` and `mbstring` extensions
- Symfony 8.2 or a later 8.x release
- Doctrine ORM 3.7 or a later 3.x release
- [AssetMapper](https://symfony.com/doc/current/frontend/asset_mapper.html) and [StimulusBundle](https://symfony.com/bundles/StimulusBundle), with StimulusBundle's recipe applied

Composer installs Doctrine ORM, Twig and the Symfony UX packages that Sylament depends on.
`sylament:install` writes to AssetMapper's `importmap.php`, and stops when `assets/stimulus_bootstrap.js` or the `@symfony/stimulus-bundle` entry of `importmap.php` is missing.
StimulusBundle's recipe creates both.
In a new application, `composer require webapp` adds Symfony's webapp pack, which installs and configures Twig, Doctrine ORM, AssetMapper and StimulusBundle.
To create one, see [Installing & Setting up the Symfony Framework](https://symfony.com/doc/current/setup.html).

## Installing Sylament

Sylament has no tagged release, so Composer must accept development versions.
Run these commands in your application's directory:

```bash
composer config minimum-stability dev
composer require sylament/panels
php bin/console sylament:install --panels
```

`composer require sylament/panels` installs the Sylament packages, and Symfony Flex configures each of them.
With the `prefer-stable` setting of Symfony's skeleton, every other package stays on a stable release.

## What the install command creates

`sylament:install --panels` asks for the panel's ID ("What is the panel's ID?") and offers `admin`; with `--no-interaction`, it takes `admin`.
For the ID `admin`, it creates three files:

- `assets/sylament.js`, which imports StimulusBundle's `assets/stimulus_bootstrap.js`, and which the command declares in `importmap.php` as the `sylament` entrypoint
- `config/routes/sylament_panels.yaml`, which imports the routes of every panel
- `src/Panels/AdminPanelProvider.php`, the panel provider: the class that configures the panel, here with the path `admin`, the Plum primary color and a dashboard page

The panel provider also discovers the classes you add to `src/Sylament/Pages` and `src/Sylament/Resources`.
The command makes sure that `importmap.php` lists the JavaScript libraries the Sylament packages declare (Stimulus, Floating UI, Cropper.js, FilePond and its plugins, SortableJS).
Symfony Flex already added them during `composer require`, so the `sylament` entrypoint is the only line the command adds to `importmap.php`.

## Checking the installation

Serve the application and open `/admin`: the panel answers with its dashboard, a page titled "Dashboard".
The dashboard needs no database.
PHP's built-in web server is enough to try it:

```bash
php -S 127.0.0.1:8765 -t public
```

With the server running, open `http://127.0.0.1:8765/admin`.

> [!WARNING]
> When the application's security configuration restricts no path, anyone who reaches the application can open `/admin`.
> To require a sign-in, see [Security](https://symfony.com/doc/current/security.html).

To serve the application another way, see [Configuring a Web Server](https://symfony.com/doc/current/setup/web_server_configuration.html).
