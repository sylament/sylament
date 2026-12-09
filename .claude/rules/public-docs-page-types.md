---
paths:
  - "/docs/public/index.md"
  - "/docs/public/getting-started/**"
  - "/docs/public/*/{index,testing}.md"
description: The shapes of the introduction, the getting-started pages, a package overview and a testing page of the public docs.
---
# Public docs page types

These page types complete the "Page types" of `public-docs-writing.md`, and win over that file where the two differ.

- **Package overview** (`<package>/index.md`, titled with the package's name): what the package builds, where it lives in an application, one realistic example (a form as an application builds it) using only names its listed pages explain, and a linked list of its pages, within one screen.
- **Testing page** (`<package>/testing.md`): one `##` per task, then `## All testing methods` as a table; its code is fenced, because no example kind runs a test.
- **Coming from Filament:** what carries over, what Symfony provides instead and the names that differ, and never a row for what was not ported.

Background: `docs/internals/website.md`.
