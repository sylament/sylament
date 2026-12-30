<p align="center">
  <a href="https://sylament.com">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="https://github.com/sylament/sylament/blob/main/brand/png/sylament-banner-dark.png?raw=true">
      <img src="https://github.com/sylament/sylament/blob/main/brand/png/sylament-banner-light.png?raw=true" alt="Sylament: admin panels for Symfony, in plain PHP" width="100%">
    </picture>
  </a>
</p>

<p align="center">
  <a href="https://github.com/sylament/sylament/actions/workflows/ci.yml"><img alt="Tests" src="https://img.shields.io/github/actions/workflow/status/sylament/sylament/ci.yml?branch=main&label=tests&logo=github&style=for-the-badge"></a>
  <a href="https://www.php.net"><img alt="PHP 8.5+" src="https://img.shields.io/badge/PHP-8.5+-777BB4?logo=php&logoColor=white&style=for-the-badge"></a>
  <a href="https://symfony.com"><img alt="Symfony 8.2+" src="https://img.shields.io/badge/Symfony-8.2+-000000?logo=symfony&style=for-the-badge"></a>
</p>

**Build admin panels, internal tools and whole applications on Symfony, in plain PHP: no templates, no JavaScript, no API endpoints to write.**

Sylament is a server-driven UI (SDUI) framework.
You describe a screen as PHP objects (a table and its columns, a form and its fields, an action and its modal), and the server renders it and keeps it live as users search, sort and click.
Logic and validation stay in one place, there is no frontend to build, and a new field or column is one line of code.

> [!WARNING]
> Sylament is still under active development: until 1.0, any API may change between releases.

<table>
  <tr><th width="200">Package</th><th width="800">What it gives you</th></tr>
  <tr><td><a href="https://github.com/sylament/panels"><code>sylament/panels</code></a></td><td>Resources, pages, relation managers and navigation, ready to run</td></tr>
  <tr><td><a href="https://github.com/sylament/tables"><code>sylament/tables</code></a></td><td>Browse, search, sort and filter records, with actions on one row or many</td></tr>
  <tr><td><a href="https://github.com/sylament/forms"><code>sylament/forms</code></a></td><td>Fields from text inputs to selects, repeaters and file uploads, with validation</td></tr>
  <tr><td><a href="https://github.com/sylament/actions"><code>sylament/actions</code></a></td><td>Buttons that open a modal to confirm or fill in a form, then run your code</td></tr>
  <tr><td><a href="https://github.com/sylament/notifications"><code>sylament/notifications</code></a></td><td>Messages that tell users what an action did</td></tr>
  <tr><td><a href="https://github.com/sylament/schemas"><code>sylament/schemas</code></a></td><td>The layouts, such as sections and tabs, that every screen is built from</td></tr>
  <tr><td><a href="https://github.com/sylament/support"><code>sylament/support</code></a></td><td>The shared base: icons, colors and styling</td></tr>
  <tr><td><a href="https://github.com/sylament/infolists"><code>sylament/infolists</code></a></td><td>Entries that show a record's values, read-only, inside any layout</td></tr>
  <tr><td><a href="https://github.com/sylament/widgets"><code>sylament/widgets</code></a></td><td>Coming soon</td></tr>
</table>

<p>Each package repository is a read-only split: open issues and pull requests in the monorepo, <a href="https://github.com/sylament/sylament"><code>sylament/sylament</code></a>.</p>

<p align="center">
  <a href="https://sylament.com/docs/"><img alt="Documentation" src="https://img.shields.io/badge/Documentation-sylament.com-8e42a5?style=for-the-badge"></a>
  <img alt="Demo: coming soon" src="https://img.shields.io/badge/Demo-coming%20soon-lightgrey?style=for-the-badge">
</p>

## Credits

Sylament would not exist without [**Filament**](https://filamentphp.com).
Its team set the standard for how pleasant building an admin panel can be, and Sylament is inspired by their work: it sets out to bring the same experience to Symfony developers.
Thank you to the Filament team and everyone who contributes to it.
