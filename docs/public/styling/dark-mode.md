---
title: Dark mode
description: Set the mode a page starts in, turn dark mode off or let the user switch.
---

Every Sylament component has a light and a dark look, and a page shows the dark one while its mode is dark.

A panel shows the logo `darkModeBrandLogo()` sets in place of its brand logo while its mode is dark, as [Panel](../panels/panel.md#setting-the-brand-name-and-logo) explains.

The user can pick the mode, or leave it to the operating system.
A page resolves its mode from the user's own pick first, then from its default mode.
The `System` mode follows the operating system's light or dark setting, and changes with it.

`defaultThemeMode()` sets the mode a panel starts in for a user who has picked none.
Call it in the `panel()` method of a panel provider, which [Panel](../panels/panel.md) explains.
It takes a case of `Sylament\Panels\Enums\ThemeMode`: `System`, the default, `Light` or `Dark`.
The example starts the newsroom panel in the dark mode.

<Example name="styling/dark-mode/default-mode" no-preview />

## Turning dark mode off

`darkMode(false)` in the `panel()` method of a panel provider keeps the panel light, whatever the user or the operating system prefers.
The example keeps the kiosk panel light.

<Example name="styling/dark-mode/off" no-preview />

Call `darkMode(isForced: true)` instead to keep the panel dark.

Either way, the panel shows no theme switcher.

## Showing a theme switcher

A panel shows a theme switcher in its user menu, three buttons that pick the light mode, the dark mode or the operating system's.

The browser keeps the user's pick, so it holds on the user's next visit, and on every page of the application that follows the user's mode.

`themeSwitcher(false)` hides the switcher, and the panel still follows a pick the user made elsewhere, then its default mode.
The example hides the partner panel's switcher.

<Example name="styling/dark-mode/switcher" no-preview />

## Adding the theme script to your own page

A page of your own follows the user's mode through the `ThemeScript` partial of the support package (`sylament/support`), included in the page's `<head>`.

The partial puts the page in the user's mode before it first paints.
It also stores and applies a pick the user makes in a theme switcher, which `<twig:SylamentSupport:ThemeSwitcher>` draws:

```twig
{# templates/base.html.twig #}
<head>
    {{ include('@SylamentSupport/partials/ThemeScript/index.html.twig', {
        defaultMode: 'system',
    }, withContext: false) }}
</head>
<body>
    <twig:SylamentSupport:ThemeSwitcher />
</body>
```

The partial's `defaultMode` is the mode a user who has picked none sees: `'system'`, `'light'` or `'dark'`.
`withContext: false` keeps a variable of your template from reaching the partial in place of its own.

The switcher presses the button of the mode the partial applied, and only marks a pick.
A page that shows the switcher must therefore include the partial.
The switcher's `defaultMode` prop names the button it presses on a page without the partial.

The partial also takes `isEnabled: false`, which keeps the page light.
With `isForced: true` it applies no mode, so the page is dark only when you print the `dark` class on its `<html>` element.

With Turbo Drive, the partial's listeners outlive a visit to another page.
A page that keeps itself light or dark then still follows a pick made after a visit from a page with the partial.

## Writing CSS for the dark mode

The `dark` class on the page's `<html>` element marks the dark mode, and a rule of your stylesheet selects it to style the dark look.
The `ThemeScript` partial puts the class there before the page first paints, and a panel whose dark mode is forced prints it on the server.
Sylament's own dark styles select the same class, never the operating system's `prefers-color-scheme`.

Sylament's stylesheet holds `:root.dark { color-scheme: dark }`, so the browser also draws its form controls, its scrollbars and the page's canvas dark.
The `--sy-` color tokens keep one value in both modes, and a component reads other shades of its palette while the mode is dark.
A Tailwind build of your own follows the same class once it imports Sylament's `tailwind-bridge.css`, as [Themes](themes.md#using-sylaments-palettes-in-your-own-tailwind-build) explains.
The example gives a post card of your own a white background, and a dark gray one in the dark mode.

```css
/* assets/styles/app.css */
.post-card {
    background-color: white;
}

.dark .post-card {
    background-color: var(--sy-gray-900);
}
```

## Switching the mode from JavaScript

`sy:theme-changed`, dispatched on `window` with the mode in its `detail`, switches the page to that mode, as a pick in a theme switcher does.
The mode is `'light'`, `'dark'` or `'system'`, and any other value changes nothing.
The `ThemeScript` partial applies the mode and stores it in the browser, so the page must include the partial.
[Adding the theme script to your own page](#adding-the-theme-script-to-your-own-page) shows where it goes.
Every theme switcher on the page then presses the button of that mode.

A theme switcher dispatches the same event when the user picks another mode, so a listener of yours hears each change.
It dispatches nothing when the page loads or when the operating system's setting changes.
The example logs each mode the page switches to, then switches the page to the dark mode when the user clicks Night mode.

```js
// assets/app.js
window.addEventListener('sy:theme-changed', (event) => {
    console.log(event.detail.mode);
});

document.querySelector('#night-mode')?.addEventListener('click', () => {
    window.dispatchEvent(new CustomEvent('sy:theme-changed', {
        detail: { mode: 'dark' },
    }));
});
```
