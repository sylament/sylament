---
paths:
  - "/docs/public/**"
  - "/apps/website/src/**"
description: How docs pages are placed, tagged and checked.
---
# Public docs rules

What a page owes, a page's shape and its voice are in `public-docs/writing.md`, the home of each name in `public-docs/homes.md`, its type and size in `public-docs/page-types.md`, the sentences around an example and what an example file calls, names and how it is laid out in `public-docs/examples.md`, the example kinds and their previews in `public-docs/kinds.md`, and the navigation list in `public-docs/navigation.md`; the compiler's kernel, the head contract and the shell are in `website/compiler.md`, and what the server may do in `website/server.md`.

## Pages

- **Put a page at `docs/public/<package>/<topic>.md`, a package's overview at `<package>/index.md`, a page's examples in `docs/public/<package>/<topic>/`, and a cross-package guide in a folder of its own;** the site serves it at `/docs/<package>/<topic>/` (an `index.md` at its folder's URL).
- **Leave the pre-1.0 notice to the compiler:** `PageWriter::PRE_RELEASE_NOTICE` is every page's Starlight `banner`, the line under each Markdown copy's description and a sentence of `llms.txt`, so the release removes it in one place and no page holds a copy.
- **Give every page YAML frontmatter with a non-empty `title` and a non-empty one-line `description`;** the compile fails without either, and the description feeds `llms.txt`.
- **Give a form field's page a `component` key naming its class** (`Sylament\Forms\Components\Select`): the compiler derives the tags under its title and in its Markdown copy from it, and fails on a class that is no form field.
- **Write the body in plain GitHub-flavored Markdown, never MDX, Markdoc or a Starlight component,** so the shell stays replaceable; the one Starlight token, `not-content`, is the compiler's to write.
- **Write callouts as GitHub alerts** (`> [!NOTE]`, `[!TIP]`, `[!IMPORTANT]`, `[!WARNING]`, `[!CAUTION]`), which the compiler turns into Starlight asides, never as `:::note`; which of these kinds a page may use, and how many, is in `public-docs/writing.md`.
- **Link another page by its relative `.md` path** (`../schemas/layout.md`), never by a site URL; the compiler rewrites it to the URL and fails on a target that does not exist or leaves `docs/public/`.
- **Write a capitalized tag-like word in prose as code** (`Collection<User>`): the compiler reads `<Name…` in a paragraph as a misplaced tag and fails.
- **Write every page fresh, never ported from Filament's docs, and verify each class, method, argument and behavior it names in `packages/*/src/` before writing it,** because a reader takes a page as a promise, and a plausible claim the code does not back misleads every one of them.

## The `<Example>` and `<UtilityInjection>` tags

- **Write `<Example name="<package>/<topic>/<example>" />` as one self-closing tag at the start of its own line, with a blank line before and after, outside any list or quote;** CommonMark parses only that shape as an HTML block, and the compiler fails on any other.
- **`name` is the example's path under `docs/public/` without its extension, and `record="<Entity>"`, `relationship="<Entity>.<association>"`, `page="<key>"` and two bare attributes may follow it: `record` binds a schema or table example to that fixture entity (a schema example whose file names `Sylament\Infolists\Components\` to its first record by key, so one that only imports an entry subclass of its own, from `fixtures/`, does not count), `relationship` a table example to that association of the entity's first record, `page` frames a resource example's page of that key in `getPages()` in place of its inline form, `submit` adds a submit button to a schema example, which validates and, when valid, prints what `getState()` returns under "Your code receives" until the next edit (a form holding a file upload only validates, since `getState()` would store the upload; every other kind refuses it), and `no-preview` shows the file's code alone and never runs it;** an unknown tag, attribute, entity, association or page key fails the compile, and so does `no-preview` with any attribute but `name`, `page` on any example but a resource's, `submit` on any but a schema's, or `record` with `relationship`, whose query wins; and so does a `.php` or `.html.twig` file outside `fixtures/` that no tag names, which the class map would register as a previewed example, or a class under `fixtures/` whose parent chain reaches PHPUnit's `TestCase`, which the production image does not install.
- **Add `submit` to an example whose feature shows as a validation message or changes what your code receives (a value trimmed, cast, reordered or left out),** because the message or the printed state is the only place that effect shows.
- **Show the names a closure can take with `<UtilityInjection set="<id>" />`, shaped as `<Example>` is, adding `extras="<Class>::<method>"` for one method's own names:** the sets live in `docs/public/utility-injection.yaml`, whose test resolves every name through its context's resolver, and an unknown set or extras fails the compile.
- **Declare a new tag once, with its attributes, in `TagDefinitions`,** so the page check validates it like `<Example>`.

## Checking a page

- **`composer docs:check` compiles every page into a temporary directory and keeps nothing,** and runs in `composer test`; `composer docs:compile` writes `var/docs/build/` and, through `asset-map:compile`, the gitignored `apps/website/public/assets/`; the site build copies both.
- **`composer docs:test` runs every test a testing page shows, as an application's suite runs it, and runs in `composer test`;** a test of a panel's page mounts it on the default `admin` panel, so add the resource or page to `DocsTestsPanelProvider`'s lists, a test of another panel's page names that panel in its `panelId`, so add the panel's docs provider to `DocsTestsKernel::PANEL_PROVIDERS`, and a component no docs template example renders draws only its schemas, table and modals, so map one that is rendered in `DocsTestsTemplates::EXAMPLES`.
- **In a test that a testing page shows, sign the user in by persisting an `App\Entity\User` and passing it to `actingAs()`, and gate the page it mounts on a role that the page's own `canAccess()` asks for,** because the firewall of `DocsTestsKernel` reloads that stored entity alone and has no `access_control` rule, and a voter an example declares is no service there, so it is never asked.
- **Run the `browser-pass` skill on every page you add or change,** by hand: no gate runs a controller or a click, and it is never a CI job, because the project takes no browser dependency for it.
- **Example files are PHP and Twig the gates cover:** PHPStan, PHP-CS-Fixer, Rector and Twig-CS-Fixer include `docs/public/`, so `composer format` formats them.

Background: `docs/internals/website.md`.
