# The website

Why the public docs are a PHP compiler in front of a replaceable Starlight shell, and why the compiler and the shell work as they do. The rules an author follows are in `.claude/rules/public-docs.md`.

## What the docs have to do

The docs live in this repository, in `docs/public/`, so the change that alters a feature also changes its page, and the rendered site is where they are read.
Every documented API shows its code beside the result Sylament renders from that same code: no screenshots, and no second copy of the code that could drift from what the preview shows.
A broken page or example has to fail `composer test`, before merge, not in a site build after it.

## Why a PHP compiler and a replaceable shell

Three other shapes were weighed.

- **Astro and Starlight with Markdoc, the site in its own repository.** Its tag checks would have run only in the other repository, after merge. Markdoc's `{% %}` collides with Twig, which a Twig example's page has to show, and a JavaScript-only toolchain puts no check in `composer test`.
- **Starlight with MDX, the site in this repository.** The content would be written against Starlight's components, tag handling would move into the JavaScript build, and MDX is strict about `{` and `<` in prose, which pages about PHP and Twig are full of.
- **Our own Symfony site, dumped to static HTML.** One toolchain, examples inline and styled by Sylament itself, but we would build and keep the whole docs shell: layout, sidebar, table of contents, search, mobile and accessibility. It remains the fallback shell.

The chosen shape puts everything Sylament-specific in PHP in this repository, where it runs in `composer test`: parsing pages with `league/commonmark`, validating every tag, loading and rendering every example, and slicing the shown code from the example file with `nikic/php-parser`.
Starlight receives finished, plain Markdown and only presents it.
That is why page bodies stay plain Markdown and the compiler writes the one Starlight token, `not-content`: replacing the shell later changes the compiler's output, never the pages.

## Why examples render through a default-install kernel

The compiler boots its own kernel, `Sylament\Website\Kernel`, with Sylament's bundles and the Symfony bundles they need, and nothing else.
The root suite's fixture kernel would be the cheaper choice, but it overrides templates and draws placeholder icons, so its markup is not what an application renders.
A minimal default install rendered markup identical to the fixture kernel's except for the icons, which is the difference that matters.
The kernel turns Iconify off, so the icons an example draws are committed beside the compiler and `docs:check` needs no network in CI.

An action or table example needs a live host, and the compiler drives it through Sylament's testing API, which is how a preview can show a modal already open while the shown code stays the action's configuration.

## Why the head contract

A preview is Sylament's markup inside Starlight's page, so the page's head has to carry what Sylament needs, in an order that was found by breaking it.

- **The layer statement comes first.** Starlight declares its cascade layers after Sylament's stylesheet otherwise, and its later layers then win over Sylament's: inputs rendered 32 px tall instead of 36. Declaring `starlight` before Sylament's own layer names fixes the order once.
- **The importmap maps `@symfony/ux-live-component`** although no preview runs UX's `live` controller. Support's live-host module imports it, every live-aware controller imports that module, and a bare specifier the importmap lacks fails the whole module graph, so a missing entry stopped every controller on the page.
- **The bootstrap registers each controller on its own**, from each package's `symfony.controllers`, as StimulusBundle would. A library that fails to load then stops only the controller importing it, and a `lazy` one such as the file upload's loads only on a page that shows it.
- **The theme bridge** follows Starlight's `data-theme` onto Sylament's `.dark`, in the page and in every frame.

Starlight's Tailwind plugin is ruled out for the same reason as the layer statement: its layer order reuses Sylament's Tailwind layer names.

## Why a preview is inline or framed

Inline is the default: fields, sections, tabs, dropdowns and tables with rows all work inside the docs page, and a reader sees them in the flow of the text.

Two kinds cannot be inline.
An open modal is a `<dialog>` in the top layer, which covers the whole host page, so an opened action renders in an iframe document of its own.
A panel page is a whole document, with its own layout and stylesheets, so it is framed too, with its asset URLs rewritten to the copies the site serves.
A frame is as wide as the docs column, so a panel in one shows its mobile layout.

Inline previews share one page, which brings two constraints the compiler enforces.
Markdown ends an HTML block at a blank line and turns the rest into paragraph fragments, so every blank line inside a preview is removed, with `<textarea>` and `<pre>` content encoded so its newlines survive.
Ids must be unique across the page, so each schema is keyed per example and each live root gets a real id, and the compile fails on any duplicate that remains.

No preview has a server.
UX's `live` controller is stripped, and what runs in the browser alone works, while validation, sorting, saving and opening a modal through its live action need a running application.
A controller that needs a live host stays inert without one rather than throw or show an error state, so a static preview logs nothing.

## Why there is no deploy yet

The site builds on every pull request in CI's `website` job, so a broken shell fails before merge, but nothing is published.
The deploy waits for the brand and a real landing page; it will be a job in this repository's CI after the existing gates, publishing to GitHub Pages.

## Why the browser check is manual

The compile proves that every page parses and every example renders, but not that the controllers in a preview run, or that the console stays clean.
That needs a browser, and a CI job would need a browser dependency the project does not take for it.
So the browser pass is a manual step in the rule, run by whoever adds or changes a page.

## Why the site has its own lockfile

The shell installs `astro` and `@astrojs/starlight` from `apps/website/package.json`, with its own lockfile, outside the library's pnpm workspace, whose lockfile would otherwise grow Astro's dependency tree.
Both are pinned exactly, because Starlight is pre-1.0 and its minor releases break.
