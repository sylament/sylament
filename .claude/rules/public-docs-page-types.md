---
paths:
  - "/docs/public/index.md"
  - "/docs/public/getting-started/**"
  - "/docs/public/*/{index,testing}.md"
description: The shapes of the introduction, the getting-started pages, a package overview and a testing page of the public docs.
---
# Public docs page types

These page types complete the "Page types" of `public-docs-writing.md`, and win over that file where the two differ.

- **Introduction** (`index.md`): an opening on what Sylament is that links Installation and Coming from Filament, then `## How Sylament works` (PHP objects, Twig, Live Components, Stimulus, AssetMapper and Doctrine, each linked to its own documentation), `## Using Sylament with or without a panel` (what each gives, and when to choose it), `## When to use Sylament` (where its design fits and where it fits less, never a missing feature) and `## Packages` (per package with code, what an application builds with it, its Composer name and a link to its overview, else to its first page under that page's title, else none; then a line per guide), with no code, because a newcomer decides whether to adopt Sylament before choosing a page.
- **Quickstart** (`getting-started/quickstart.md`): ends with `## Next steps`, of two or three links, the one page that ends on links.
- **Package overview** (`<package>/index.md`, titled with the package's name): a first sentence on what the package lets you build and its Composer name, the facts of its line on the introduction, then where it lives in an application, one realistic example (a form as an application builds it) using only names its listed or linked pages explain, and its pages in the sidebar's order under a heading that names what it lists (`## Pages of the forms package`), a list that takes no example, within one screen.
- **Testing page** (`<package>/testing.md`): one `##` per task, then `## All testing methods` as a table; its code is fenced, because no example kind runs a test.
- **Coming from Filament:** what carries over, what Symfony provides instead and the names that differ, and never a row for what was not ported.

Background: `docs/internals/website.md`.
