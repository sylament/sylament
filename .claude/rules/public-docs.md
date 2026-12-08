---
paths:
  - "/docs/public/**"
  - "/apps/website/src/**"
description: How docs pages are placed, tagged and checked, and how their examples and previews work.
---
# Public docs rules

What a page owes, its shape, the sentences around an example and its voice are in `public-docs-writing.md`, what an example file calls, names and how it is laid out in `public-docs-examples.md`; the compiler's kernel, the head contract and the shell are in `website-server.md`.

## Pages

- **Put a page at `docs/public/<package>/<topic>.md`, a package's overview at `<package>/index.md`, a page's examples in `docs/public/<package>/<topic>/`, and a cross-package guide in a folder of its own;** the site serves it at `/docs/<package>/<topic>/` (an `index.md` at its folder's URL).
- **List every page in `docs/public/navigation.yaml` by its path without `.md`, in a group's `pages` or, before the first group only, as an entry of its own;** the list orders the sidebar and `llms.txt`, the sidebar labels a group's `<package>/index` page Overview and every other page by its title, and the compile fails on a page it lacks, on a listed page that has no file, and on an ungrouped page listed after a group, which `llms.txt` and the sidebar would place differently.
- **Order the groups Getting started (Installation, Quickstart, Coming from Filament), Panels, Forms, Tables, Schemas, Actions, Notifications, Styling, and a package's group as its overview, its features page (Field features), its components from most used to least, its concept pages (Validation), then its testing page,** because a developer reads the sidebar from the top down, and a page placed wherever its author thought of it breaks the order the other pages keep.
- **Give every page YAML frontmatter with a non-empty `title` and a non-empty one-line `description`;** the compile fails without either, and the description feeds `llms.txt`.
- **Give a form field's page a `component` key naming its class** (`Sylament\Forms\Components\Select`): the compiler derives the tags under its title and in its Markdown copy from it, and fails on a class that is no form field.
- **Write the body in plain GitHub-flavoured Markdown, never MDX, Markdoc or a Starlight component,** so the shell stays replaceable; the one Starlight token, `not-content`, is the compiler's to write.
- **Write callouts as GitHub alerts** (`> [!NOTE]`, `[!TIP]`, `[!IMPORTANT]`, `[!WARNING]`, `[!CAUTION]`), which the compiler turns into Starlight asides, never as `:::note`; which of these kinds a page may use, and how many, is in `public-docs-writing.md`.
- **Link another page by its relative `.md` path** (`../schemas/layout.md`), never by a site URL; the compiler rewrites it to the URL and fails on a target that does not exist or leaves `docs/public/`.
- **Write a capitalised tag-like word in prose as code** (`Collection<User>`): the compiler reads `<Name…` in a paragraph as a misplaced tag and fails.
- **Write every page fresh, never ported from Filament's docs, and verify each class, method, argument and behaviour it names in `packages/*/src/` before writing it,** because a reader takes a page as a promise, and a plausible claim the code does not back misleads every one of them.

## The `<Example>` tag

- **Write `<Example name="<package>/<topic>/<example>" />` as one self-closing tag at the start of its own line, with a blank line before and after, outside any list or quote;** CommonMark parses only that shape as an HTML block, and the compiler fails on any other.
- **`name` is the example's path under `docs/public/` without its extension, and `record="<Entity>"` and two bare attributes (no value) may follow it: `record` binds a schema or table example to that fixture entity, `submit` adds a submit button to a schema example, which validates and, when valid, prints what `getState()` returns under "Your code receives" until the next edit (a form holding a file upload only validates, since `getState()` would store the upload; a resource example takes none, since its page saves the record), and `no-preview` shows the file's code alone and never runs it;** an unknown tag, attribute or entity fails the compile, and so does `no-preview` with `submit` or `record`, which it never runs.
- **Add `submit` to an example whose feature shows as a validation message or changes what your code receives (a value trimmed, cast, reordered or left out), and end the sentences before the tag with which message shows or what your code then receives,** because the message or the printed state is the only place that effect shows, and the Markdown copy has no preview.
- **Declare a new tag once, with its attributes, in `TagDefinitions`,** so the page check validates it like `<Example>`.

## Example kinds

The compiler picks the kind from the file, and keeps one name as either `<name>.php` or `<name>.html.twig`, never both.

- **Schema:** the file returns a schema component or a non-empty list of them; it renders inline, in a schema keyed per example so its ids are unique on the page, and its components' actions (a hint or affix action with a closure or a modal) run on the server, their modals opening over the whole docs page.
- **Table:** the file returns a closure whose first parameter is typed `Table` and whose body only returns the configured table (`fn (Table $table): Table => $table->…`); it renders inline. Give it rows through `record`, which sets the query a resource would, or `records()` for data outside Doctrine.
- **Resource:** the file returns the name of a `Resource` subclass it declares; the container builds it, and its `form()` renders inline.
- **Action:** the file returns an `Action`; it renders as its real button inline, and its modal opens over the whole docs page as in an application.
- **Page:** the file declares a `Page` subclass marked `#[AsLiveComponent]` and returns its class name (`return Notes::class;`); it renders in a frame, through a docs panel that registers every page example with a preview by itself. Use a page example only when the reader needs the whole panel (navigation, layout), and show components inline everywhere else; keep each class name unique across `docs/public/`, which the compile checks.
- **Twig:** `<name>.html.twig` is a template using `<twig:>` components; it renders inline, and the whole template is the shown code, so write no layout element into it: the compiler sets its top-level elements in a wrapping row with a gap (`.sy-docs-row`), where a block-level element shrinks to its content.
- **Code only:** a tag marked `no-preview` takes any shape above, or a class no kind renders (a panel provider) that the file returns by name; the page shows its code as a plain code block, for a feature no preview can show.
- **The shown code of a PHP example is its namespace, its `use` lines, each class it declares with its docblock, and the returned expression (a table's: the closure's returned table; a list's: each component, a blank line between, without brackets or commas), except a returned name of a class the file declares (`return Notes::class;`), so a page, a resource or a panel provider shows its class whole;** the compiler reads this from the file alone, so `no-preview` never changes it. Put everything the reader needs there; the compile refuses any other statement (a variable, a helper, a second `return`) beside `declare`, `use`, class-like declarations and the one final `return`, because the shown code would differ from the preview.
- **Know that each example file with a preview runs once per compile and its value is reused, and a `no-preview` file is only parsed,** and anything it throws fails the compile, naming the page's tag or, for a page example, its file; what an example may do on the server is in `website-server.md`.
- **Import every icon an example draws into `apps/website/assets/icons/`** with `php apps/website/bin/docs ux:icons:import <prefix>:<name>`; the docs kernel has Iconify off so the check needs no network, and the compile names the command for a missing icon.
- **Keep every `id` unique on a page:** the compile fails on a duplicate, which two inline tables with a filter of the same name produce.

## Previews

- **A schema, a table, an action and a Twig example render inline; a page renders in an iframe document** (`/docs-frames/<page>/<n>.html`), because a panel page is a whole document, with its own layout and stylesheets.
- **A frame is as wide as the docs column, so a panel page shows its mobile layout:** its sidebar starts off-canvas and opens through the toggle.
- **Every preview runs against the live server,** so validation, sorting, searching and an action's modal work, and a notification appears in a host at the end of the page or frame; a preview reads the docs fixtures and keeps its writes until the page reloads, and an upload does not work.
- **A file-upload preview keeps the native input,** because the bootstrap never registers `sylament--forms--file-upload` and the server refuses uploads; the page says uploading needs an application.
- **Check a controller a page shows for the first time in the browser pass** before the page relies on it, since no gate runs a controller.

## Checking a page

- **`composer docs:check` compiles every page into a temporary directory and keeps nothing,** and runs in `composer test`; `composer docs:compile` writes `var/docs/build/` and, through `asset-map:compile`, the gitignored `apps/website/public/assets/`; the site build copies both.
- **Run the `browser-pass` skill on every page you add or change,** by hand: no gate runs a controller or a click, and it is never a CI job, because the project takes no browser dependency for it.
- **Example files are PHP and Twig the gates cover:** PHPStan, PHP-CS-Fixer, Rector and Twig-CS-Fixer include `docs/public/`, so `composer format` formats them.

Background: `docs/internals/website.md`.
