---
paths:
  - "/docs/public/**"
  - "/apps/website/**"
description: How docs pages, their examples, previews and the site shell are written.
---
# Public docs rules

## Pages

- **Put a page at `docs/public/<package>/<topic>.md`, its examples in `docs/public/<package>/<topic>/`, and a cross-package guide in a folder of its own;** the site serves it at `/docs/<package>/<topic>/` (an `index.md` at its folder's URL), and the sidebar groups pages by top-level folder.
- **Give every page YAML frontmatter with a non-empty `title` and, optionally, a one-line string `description`;** the compile fails without the title, and the description feeds `llms.txt`.
- **Write the body in plain GitHub-flavoured Markdown, never MDX, Markdoc or a Starlight component,** so the shell stays replaceable; the one Starlight token, `not-content`, is the compiler's to write.
- **Write callouts as GitHub alerts** (`> [!NOTE]`, `[!TIP]`, `[!IMPORTANT]`, `[!WARNING]`, `[!CAUTION]`), which the compiler turns into Starlight asides, never as `:::note`.
- **Link another page by its relative `.md` path** (`../schemas/layout.md`), never by a site URL; the compiler rewrites it to the URL and fails on a target that does not exist or leaves `docs/public/`.
- **Write a capitalised tag-like word in prose as code** (`Collection<User>`): the compiler reads `<Name…` in a paragraph as a misplaced tag and fails.
- **Write every page fresh, never ported from Filament's docs, and verify each class, method, argument and behaviour it names in `packages/*/src/` before writing it,** because a reader takes a page as a promise, and a plausible claim the code does not back misleads every one of them.
- **Document only behaviour that is done (a row still in progress only for its done part), and say plainly when a behaviour needs a running application** (validation, sorting, searching, paging, saving, opening a modal), since a preview keeps only what runs in the browser alone.
- **A user-facing feature lands with its page and examples, and a change to a done feature without a page writes one;** `CLAUDE.md`'s definition of done holds the duty, this file the how.

## The `<Example>` tag

- **Write `<Example name="<package>/<topic>/<example>" />` as one self-closing tag at the start of its own line, with a blank line before and after, outside any list or quote;** CommonMark parses only that shape as an HTML block, and the compiler fails on any other.
- **`name` is the example's path under `docs/public/` without its extension, and `submit` (bare, no value) is the only other attribute, adding a submit button to a schema example;** an unknown tag or attribute fails the compile.
- **Declare a new tag once, with its attributes, in `TagDefinitions`,** so the page check validates it like `<Example>`.

## Example kinds

The compiler picks the kind from the file, and keeps one name as either `<name>.php` or `<name>.html.twig`, never both.

- **Schema:** the file returns a schema component or a non-empty list of them; it renders inline, in a schema keyed per example so its ids are unique on the page.
- **Table:** the file returns a closure whose first parameter is typed `Table` and whose body only returns the configured table (`fn (Table $table): Table => $table->…`); it renders inline. Give it rows through `records()`, since the docs kernel has no Doctrine.
- **Action:** the file returns an `Action`; it renders as its button inline, or, with `open`, mounted with its modal open in a frame.
- **Page:** the file declares a `Page` subclass marked `#[AsLiveComponent]` and returns its class name (`return Notes::class;`); it renders in a frame, through a docs panel that registers every page example by itself. Keep each class name unique across `docs/public/`, which the compile checks.
- **Twig:** `<name>.html.twig` is a template using `<twig:>` components; it renders inline, and the whole template is the shown code.
- **The shown code of a PHP example is its `use` lines plus the returned expression** (a table's: the closure's returned table; a page's: the class with its docblock), so put everything the reader needs there; the compile refuses any other statement (a variable, a helper, a second `return`) beside `declare`, `use`, class-like declarations and the one final `return`, because the shown code would differ from the preview.
- **Keep an example free of outside state:** each file runs once per compile and its value is reused, and anything it throws fails the compile, naming the page's tag or, for a page example, its file.
- **Commit every icon an example draws under `apps/website/assets/icons/`,** importing it with `php apps/website/bin/docs ux:icons:import <prefix>:<name>`; the docs kernel has Iconify off so the check needs no network, and the compile names the command for a missing icon.
- **Keep every `id` unique on a page:** the compile fails on a duplicate, which two inline tables with a filter of the same name produce.

## Previews

- **A schema, a table, a closed action and a Twig example render inline; an opened action and a page render in an iframe document** (`/docs-frames/<page>/<n>.html`), because an open `<dialog>` sits in the top layer and covers any host page, and a panel page is a whole document.
- **A frame is as wide as the docs column (about 695 px), so a panel page shows its mobile layout:** its sidebar starts off-canvas and opens through the toggle.
- **No preview has a server:** UX's `live` controller is stripped from every preview and never registered, so anything that calls a live action or re-renders does nothing.
- **Works in a preview:** `sylament--support--section`, `sylament--schemas--tabs`, `sylament--support--dropdown`, `sylament--forms--text-input`, `sylament--support--theme`, `sylament--panels--sidebar`, and dismissing a modal a preview shows open (`sylament--support--modal`, `<Example … open />`); opening an action's modal needs the server, because its trigger is a live action.
- **Inert in a preview:** `sylament--forms--select` (its native `<select>` stays), `sylament--forms--file-upload` (the native file input, no FilePond and no banner), `sylament--forms--tags-input`, `sylament--forms--repeater` and `sylament--forms--key-value` (a drag moves the row and logs a rejection), `sylament--panels--spa` (no Turbo loads, so no listener fires), table selection (`sylament--tables--table`), `sylament--tables--column-manager` and `sylament--tables--editable-cell`.
- **Needs the server:** `sylament--schemas--wizard`, `sylament--actions--dispatch` and `sylament--panels--global-search`.
- **A controller missing from these three lists is unchecked:** classify it in the browser pass before a page relies on it, and add it here.

## Checking a page

- **`composer docs:check` compiles every page into a temporary directory and keeps nothing,** and runs in `composer test`; `composer docs:compile` writes `var/docs/build/`, which the site build copies.
- **Run the browser pass by hand on every page you add or change:** `composer docs:compile && pnpm --dir apps/website build && pnpm --dir apps/website exec astro preview --root shell`, then check that the console shows no errors or unhandled rejections and that each behaviour the page says works does; it is never a CI job, because the project takes no browser dependency for it.
- **Example files are PHP and Twig the gates cover:** PHPStan, PHP-CS-Fixer, Rector and Twig-CS-Fixer include `docs/public/`, so `composer format` formats them.

## The compiler and the shell

- **The compiler lives in `apps/website/` (`Sylament\Website\`) and renders examples through its own kernel, a default install of Sylament's bundles, never the root suite's fixture kernel;** the fixture kernel overrides templates and draws placeholder icons, and a preview must show what an application renders. Configure it only as an application would.
- **Keep the head contract in its order, written once by `AssetWriter`:**
  1. `<style>@layer starlight, properties, theme, base, components, utilities;</style>`, without which Starlight's later layers override Sylament's previews;
  2. the importmap from `apps/website/config/importmap.php`, which must map `@symfony/ux-live-component`, because support's live-host module imports it and a missing entry stops every controller;
  3. support's `index.css` and `fonts.css`;
  4. the bootstrap module, which registers every controller a package's `symfony.controllers` declares, under its StimulusBundle identifier, and bridges Starlight's `data-theme` to Sylament's `.dark`.

  The compiler writes it to `head.json`, which `astro.config.mjs` hands to Starlight, and into every frame with Sylament's own layer order.
- **Map every bare specifier a dist file imports in `config/importmap.php`:** a third-party library as an exact-version jsDelivr `+esm` URL, `@symfony/ux-live-component` and `@sylament/support` as their copies under `/sylament/`; `ImportmapTest` fails on a missing one.
- **Never add Starlight's Tailwind plugin:** its layer order reuses Sylament's Tailwind layer names; brand colours go in through CSS variables in `apps/website/shell/src/styles/docs.css`, with as few component overrides as possible.
- **Pin `astro` and `@astrojs/starlight` to exact versions in `apps/website/package.json`, and commit `apps/website/pnpm-lock.yaml` with it;** Starlight is pre-1.0 and its minors break, and the site installs on its own (`pnpm --dir apps/website install`), outside the root workspace, whose lockfile must not grow Astro's tree.
- **Never edit or commit what `scripts/sync.mjs` copies in** (`src/content/docs/docs/`, `public/sylament/`, `public/docs-frames/`, `public/docs/`, `public/llms.txt`, `public/favicon.svg`); it is regenerated from `var/docs/build/` on every build.
- **Add no deploy job:** CI's `website` job builds the site on every pull request and publishes nothing until the brand and a real landing page exist.

Background: `docs/internals/website.md`.
