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
- **Document only behaviour that is done (a row still in progress only for its done part), and say plainly when a behaviour needs an application's own data** (a saved record, a stored upload, a signed-in user), since a preview runs against a stateless server that holds none.

## The `<Example>` tag

- **Write `<Example name="<package>/<topic>/<example>" />` as one self-closing tag at the start of its own line, with a blank line before and after, outside any list or quote;** CommonMark parses only that shape as an HTML block, and the compiler fails on any other.
- **`name` is the example's path under `docs/public/` without its extension, and `submit` (bare, no value) is the only other attribute, adding a submit button to a schema example;** an unknown tag or attribute fails the compile.
- **Declare a new tag once, with its attributes, in `TagDefinitions`,** so the page check validates it like `<Example>`.

## Example kinds

The compiler picks the kind from the file, and keeps one name as either `<name>.php` or `<name>.html.twig`, never both.

- **Schema:** the file returns a schema component or a non-empty list of them; it renders inline, in a schema keyed per example so its ids are unique on the page.
- **Table:** the file returns a closure whose first parameter is typed `Table` and whose body only returns the configured table (`fn (Table $table): Table => $table->…`); it renders inline. Give it rows through `records()`, since the docs kernel has no Doctrine.
- **Action:** the file returns an `Action`; it renders as its real button inline, and its modal opens over the whole docs page as in an application.
- **Page:** the file declares a `Page` subclass marked `#[AsLiveComponent]` and returns its class name (`return Notes::class;`); it renders in a frame, through a docs panel that registers every page example by itself. Use a page example only when the reader needs the whole panel (navigation, layout), and show components inline everywhere else; keep each class name unique across `docs/public/`, which the compile checks.
- **Twig:** `<name>.html.twig` is a template using `<twig:>` components; it renders inline, and the whole template is the shown code.
- **The shown code of a PHP example is its `use` lines plus the returned expression** (a table's: the closure's returned table; a page's: the class with its docblock), so put everything the reader needs there; the compile refuses any other statement (a variable, a helper, a second `return`) beside `declare`, `use`, class-like declarations and the one final `return`, because the shown code would differ from the preview.
- **Know that each example file runs once per compile and its value is reused,** and anything it throws fails the compile, naming the page's tag or, for a page example, its file; what an example may do on the server is in `website-server.md`.
- **Import every icon an example draws into `apps/website/assets/icons/`** with `php apps/website/bin/docs ux:icons:import <prefix>:<name>`; the docs kernel has Iconify off so the check needs no network, and the compile names the command for a missing icon.
- **Keep every `id` unique on a page:** the compile fails on a duplicate, which two inline tables with a filter of the same name produce.

## Previews

- **A schema, a table, an action and a Twig example render inline; a page renders in an iframe document** (`/docs-frames/<page>/<n>.html`), because a panel page is a whole document, with its own layout and stylesheets.
- **A frame is as wide as the docs column, so a panel page shows its mobile layout:** its sidebar starts off-canvas and opens through the toggle.
- **Every preview runs against the live server,** so validation, sorting, searching and an action's modal work, and a notification appears in a host at the end of the page or frame; behaviour that needs a stored record or upload does not.
- **A file-upload preview keeps the native input,** because the bootstrap never registers `sylament--forms--file-upload` and the server refuses uploads; the page says uploading needs an application.
- **Check a controller a page shows for the first time in the browser pass** before the page relies on it, since no gate runs a controller.

## Checking a page

- **`composer docs:check` compiles every page into a temporary directory and keeps nothing,** and runs in `composer test`; `composer docs:compile` writes `var/docs/build/` and, through `asset-map:compile`, the gitignored `apps/website/public/assets/`; the site build copies both.
- **Run the browser pass by hand on every page you add or change:** `composer docs:compile && pnpm --dir apps/website build && pnpm --dir apps/website exec wrangler dev`, then check that the console shows no errors or unhandled rejections and that each interaction the page claims works; it needs Docker running and a gitignored `apps/website/.dev.vars` holding `APP_SECRET=sylament-docs-development` and `LOCAL_DEV=1`, and it is never a CI job, because the project takes no browser dependency for it.
- **Example files are PHP and Twig the gates cover:** PHPStan, PHP-CS-Fixer, Rector and Twig-CS-Fixer include `docs/public/`, so `composer format` formats them.

## The compiler and the shell

- **The compiler lives in `apps/website/` (`Sylament\Website\`) and renders examples through its own kernel, a default install of Sylament's bundles, never the root suite's fixture kernel;** the fixture kernel overrides templates and draws placeholder icons, and a preview must show what an application renders. Configure it only as an application would.
- **Keep the head contract in its order, written once by `AssetWriter`:**
  1. `<style>@layer starlight, properties, theme, base, components, utilities;</style>`, without which Starlight's later layers override Sylament's previews;
  2. the importmap from `apps/website/config/importmap.php`, which must map `@symfony/ux-live-component`, because support's live-host module imports it and a missing entry stops every controller;
  3. support's `index.css` and `fonts.css`;
  4. the bootstrap module, which registers UX's `live` controller, then every controller a package's `symfony.controllers` declares (the file upload's excepted) under its StimulusBundle identifier, wakes the backend once when the document holds a live root, and bridges Starlight's `data-theme` to Sylament's `.dark`.

  The compiler writes it to `head.json`, which `shell/astro.config.mjs` hands to Starlight, and into every frame with Sylament's own layer order.
- **Map every bare specifier a dist file imports in `config/importmap.php`:** a third-party library as an exact-version jsDelivr `+esm` URL, `@symfony/ux-live-component` and `@sylament/support` as their copies under `/sylament/`; `ImportmapTest` fails on a missing one.
- **Never add Starlight's Tailwind plugin:** its layer order reuses Sylament's Tailwind layer names; the look goes in through Starlight's variables in `shell/src/styles/docs.css`, which reads the tokens in `tokens.css`, with as few rules and component overrides as possible.
- **Start every `docs.css` selector at a Starlight structure, and let none match inside `.not-content`:** the file is unlayered, so it beats Sylament's own layers, and a preview must keep the panel's look.
- **Keep `--force` on the site build:** Astro's content cache keeps a page's link to the code-block stylesheet, whose name changes with every code-block setting.
- **Pin `astro`, `@astrojs/starlight` and `wrangler` to exact versions in `apps/website/package.json`, and commit `apps/website/pnpm-lock.yaml` with it;** Starlight is pre-1.0 and its minors break, and the site installs on its own (`pnpm --dir apps/website install`), outside the root workspace, whose lockfile must not grow Astro's tree.
- **Never edit or commit what `shell/scripts/sync.mjs` copies in** (`shell/src/content/docs/docs/`, `shell/src/assets/brand/`, `shell/public/{assets,sylament,docs-frames,docs}/`, `shell/public/llms.txt`, `shell/public/favicon.svg`); every build regenerates it, and a brand file reaches the site only this way, from `brand/`.

Background: `docs/internals/website.md`.
