<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="brand/svg/sylament-wordmark-white.svg">
    <img src="brand/svg/sylament-wordmark-black.svg" alt="Sylament" width="320">
  </picture>
</p>

<p align="center">
  <a href="https://github.com/sylament/sylament/actions/workflows/ci.yml"><img alt="Tests" src="https://img.shields.io/github/actions/workflow/status/sylament/sylament/ci.yml?branch=main&label=tests&logo=github&style=for-the-badge"></a>
  <a href="https://www.php.net"><img alt="PHP 8.5+" src="https://img.shields.io/badge/PHP-8.5+-777BB4?logo=php&logoColor=white&style=for-the-badge"></a>
  <a href="https://symfony.com"><img alt="Symfony 8.2+" src="https://img.shields.io/badge/Symfony-8.2+-000000?logo=symfony&style=for-the-badge"></a>
</p>

**Build admin panels, internal tools and whole applications on Symfony, in plain PHP: no templates, no JavaScript, no API endpoints to write.**

> [!WARNING]
> Sylament is still under active development: until 1.0, any API may change between releases.

Sylament is a server-driven UI (SDUI) framework.
You describe a screen as PHP objects (a table and its columns, a form and its fields, an action and its modal), and the server renders it and keeps it live as users search, sort and click.
Logic and validation stay in one place, there is no frontend to build, and a new field or column is one line of code.

| Package | What it gives you |
| --- | --- |
| [**`sylament/panels`**](https://github.com/sylament/panels) | Resources, pages, relation managers and navigation, ready to run |
| [**`sylament/tables`**](https://github.com/sylament/tables) | Browse, search, sort and filter records, with actions on one row or many |
| [**`sylament/forms`**](https://github.com/sylament/forms) | Fields from text inputs to selects, repeaters and file uploads, with validation |
| [**`sylament/actions`**](https://github.com/sylament/actions) | Buttons that open a modal to confirm or fill in a form, then run your code |
| [**`sylament/notifications`**](https://github.com/sylament/notifications) | Messages that tell users what an action did |
| [**`sylament/schemas`**](https://github.com/sylament/schemas) | The layouts, such as sections and tabs, that every screen is built from |
| [**`sylament/support`**](https://github.com/sylament/support) | The shared base: icons, colours and styling |
| [**`sylament/infolists`**](https://github.com/sylament/infolists) | Coming soon |
| [**`sylament/widgets`**](https://github.com/sylament/widgets) | Coming soon |

<p align="center">
  <a href="https://sylament.com/docs/"><img alt="Documentation" src="https://img.shields.io/badge/Documentation-sylament.com-8e42a5?style=for-the-badge"></a>
  <img alt="Demo: coming soon" src="https://img.shields.io/badge/Demo-coming%20soon-lightgrey?style=for-the-badge">
</p>

## Credits

Sylament would not exist without [**Filament**](https://filamentphp.com).
Its team set the standard for how pleasant building an admin panel can be, and Sylament is inspired by their work: it sets out to bring the same experience to Symfony developers.
Thank you to the Filament team and everyone who contributes to it.
