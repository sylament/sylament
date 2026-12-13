---
title: SPA mode
description: "Navigate a panel without full page loads through Turbo Drive: turn it on, exclude URLs from it and prefetch pages on hover."
---

SPA mode makes a panel navigate without full page loads, and the panels package (`sylament/panels`) provides it with Turbo Drive.
The [Turbo Handbook](https://turbo.hotwired.dev/handbook/drive) explains Turbo Drive.
With SPA mode on, each link and form of the panel's pages is a visit that swaps the page in place.
`spa()` turns it on for the whole panel, in the provider that [Panel](panel.md) explains.

It needs `symfony/ux-turbo`, which [Installing Turbo for SPA mode](#installing-turbo-for-spa-mode) explains.
The example turns SPA mode on for the portal panel, so a visit between its pages swaps the page without a full load.

<Example name="panels/spa-mode/portal" no-preview />

In a panel with SPA mode on, the search field of [Global search](global-search.md) keeps its term and its results across a visit.

## Installing Turbo for SPA mode

SPA mode needs `symfony/ux-turbo`, the [Symfony UX Turbo](https://symfony.com/bundles/ux-turbo) package, which the panels package only suggests.
Install it with Composer:

```console
composer require symfony/ux-turbo
```

Symfony Flex sets the package up as it sets up Sylament's own packages, which [Installation](../getting-started/installation.md#requirements) describes.
The install registers `Symfony\UX\Turbo\TurboBundle`, adds `@hotwired/turbo` to `importmap.php` and enables the `turbo-core` controller in `assets/controllers.json`.
Without Flex, register the bundle in `config/bundles.php` yourself.
Then run `php bin/console importmap:require @hotwired/turbo`, and add the `turbo-core` controller of `@symfony/ux-turbo` to `assets/controllers.json` with `enabled` set to `true`.

A panel that calls `spa()` without the package throws a `LogicException` that names `symfony/ux-turbo`, when one of its pages renders.
`sylament:check` also reports a `spa()` panel whose application lacks the bundle, the importmap entry or the enabled controller, as [Installation](../getting-started/installation.md#checking-the-setup) explains.

> [!WARNING]
> The `spa` controller of `@sylament/panels` switches Turbo Drive on or off for each panel.
> When `assets/controllers.json` leaves it out or sets its `enabled` to `false`, every panel keeps Turbo Drive on, whether or not it calls `spa()`.
> `spaUrlExceptions()` then excepts no URL.
> Both hold once `symfony/ux-turbo` is installed.
> No error shows in the page or the log.
> `sylament:check` reports the entry when it is missing or sets `enabled` to `false`.
> Keep the entry with `enabled` set to `true`, as [Installation](../getting-started/installation.md#loading-sylaments-javascript) explains.

## Excluding URLs from SPA mode

`spaUrlExceptions()` sets the URLs of a panel with SPA mode on that load as a full page.
Each entry is a pattern in which `*` matches any characters and every other character is literal.
A pattern must match the whole path with its query string, or the whole absolute URL.
A click on a matching link, a redirect after an action and any other visit to a matching URL load the whole page.
Turbo does not prefetch such a URL.

A page of the panel can turn Turbo Drive off for its links and forms.
It returns `['data-turbo' => 'false']` from its `getExtraBodyAttributes()`, which [Templates](../customization/templates.md#adding-attributes-to-the-pages-html-and-body) explains.

A second call to `spaUrlExceptions()` replaces the list.
The example excepts the exports path of the accounting panel and any URL that ends with `/statement.pdf`.

<Example name="panels/spa-mode/url-exceptions" no-preview />

## Prefetching pages on hover

Prefetching makes Turbo request the page of a link when the user hovers over it, so the visit that follows finds the response ready.
`spa()` takes it as its `hasPrefetching` argument, off by default.
Each prefetch is a full render of the page on your server, so every link the user hovers over costs a request, clicked or not.
A panel with SPA mode off prefetches nothing, whatever `hasPrefetching` holds.
`spa()` sets both its arguments, so a later call without `hasPrefetching` turns prefetching off again.
The example turns on SPA mode and prefetching for the wiki panel, so a page starts to load as the user hovers over its link.

<Example name="panels/spa-mode/prefetching" no-preview />

## What a panel without SPA mode does

A panel that does not call `spa()` loads the whole page on every visit.
Each link and form of its pages is a full load, as in an application without Turbo.
This holds in an application that installs `symfony/ux-turbo` for its own pages too.
Turbo Drive is on there, and each panel switches it off for its own pages unless it calls `spa()`.
The attribute `data-turbo="true"` on a link does not opt it back in.
A visit that code starts, such as `Turbo.visit()`, loads the whole page too.
A `<turbo-frame>` on a page of your own navigates inside its frame, with SPA mode on or off.
