---
paths:
  - "/docs/public/**"
  - "/apps/website/src/**"
description: How docs pages are placed, tagged and checked, and how their examples and previews work.
---
# Public docs rules

What a page owes, a page's shape and its voice are in `public-docs-writing.md`, the home of each name in `public-docs-homes.md`, its type and size in `public-docs-page-types.md`, the sentences around an example and what an example file calls, names and how it is laid out in `public-docs-examples.md`, and the navigation list in `public-docs-navigation.md`; the compiler's kernel, the head contract and the shell are in `website-server.md`.

## Pages

- **Put a page at `docs/public/<package>/<topic>.md`, a package's overview at `<package>/index.md`, a page's examples in `docs/public/<package>/<topic>/`, and a cross-package guide in a folder of its own;** the site serves it at `/docs/<package>/<topic>/` (an `index.md` at its folder's URL).
- **Leave the pre-1.0 notice to the compiler:** `PageWriter::PRE_RELEASE_NOTICE` is every page's Starlight `banner`, the line under each Markdown copy's description and a sentence of `llms.txt`, so the release removes it in one place and no page holds a copy.
- **Give every page YAML frontmatter with a non-empty `title` and a non-empty one-line `description`;** the compile fails without either, and the description feeds `llms.txt`.
- **Give a form field's page a `component` key naming its class** (`Sylament\Forms\Components\Select`): the compiler derives the tags under its title and in its Markdown copy from it, and fails on a class that is no form field.
- **Write the body in plain GitHub-flavoured Markdown, never MDX, Markdoc or a Starlight component,** so the shell stays replaceable; the one Starlight token, `not-content`, is the compiler's to write.
- **Write callouts as GitHub alerts** (`> [!NOTE]`, `[!TIP]`, `[!IMPORTANT]`, `[!WARNING]`, `[!CAUTION]`), which the compiler turns into Starlight asides, never as `:::note`; which of these kinds a page may use, and how many, is in `public-docs-writing.md`.
- **Link another page by its relative `.md` path** (`../schemas/layout.md`), never by a site URL; the compiler rewrites it to the URL and fails on a target that does not exist or leaves `docs/public/`.
- **Write a capitalised tag-like word in prose as code** (`Collection<User>`): the compiler reads `<Name…` in a paragraph as a misplaced tag and fails.
- **Write every page fresh, never ported from Filament's docs, and verify each class, method, argument and behaviour it names in `packages/*/src/` before writing it,** because a reader takes a page as a promise, and a plausible claim the code does not back misleads every one of them.

## The `<Example>` and `<UtilityInjection>` tags

- **Write `<Example name="<package>/<topic>/<example>" />` as one self-closing tag at the start of its own line, with a blank line before and after, outside any list or quote;** CommonMark parses only that shape as an HTML block, and the compiler fails on any other.
- **`name` is the example's path under `docs/public/` without its extension, and `record="<Entity>"`, `relationship="<Entity>.<association>"` and two bare attributes may follow it: `record` binds a schema or table example to that fixture entity, `relationship` a table example to that association of the entity's first record, `submit` adds a submit button to a schema example, which validates and, when valid, prints what `getState()` returns under "Your code receives" until the next edit (a form holding a file upload only validates, since `getState()` would store the upload; a resource example takes none, since its page saves the record), and `no-preview` shows the file's code alone and never runs it;** an unknown tag, attribute, entity or association fails the compile, and so does `no-preview` with any attribute but `name`, or `record` with `relationship`, whose query wins.
- **Add `submit` to an example whose feature shows as a validation message or changes what your code receives (a value trimmed, cast, reordered or left out),** because the message or the printed state is the only place that effect shows.
- **Show the names a closure can take with `<UtilityInjection set="<id>" />`, shaped as `<Example>` is, adding `extras="<Class>::<method>"` for one method's own names:** the sets live in `docs/public/utility-injection.yaml`, whose test resolves every name through its context's resolver, and an unknown set or extras fails the compile.
- **Declare a new tag once, with its attributes, in `TagDefinitions`,** so the page check validates it like `<Example>`.

## Example kinds

The compiler picks the kind from the file, and keeps one name as either `<name>.php` or `<name>.html.twig`, never both.

- **Schema:** the file returns a schema component or a non-empty list of them; it renders inline, in a schema keyed per example so its ids are unique on the page, and its components' actions (a hint or affix action with a closure or a modal) run on the server, their modals opening over the whole docs page.
- **Table:** the file returns a closure whose first parameter is typed `Table` and whose body only returns the configured table (`fn (Table $table): Table => $table->…`); it renders inline. Give it rows through `record` or `relationship`, as a resource or a relation manager does, or `records()` for data outside Doctrine.
- **Resource:** the file returns the name of a `Resource` subclass it declares; the container builds it, and its `form()` renders inline.
- **Action:** the file returns an `Action`; it renders as its real button inline, and its modal opens over the whole docs page as in an application. It binds no record, so show an action that needs one (`EditAction`, `DeleteAction`) as a table example with `record`, inside `recordActions()`.
- **Page:** the file declares a `Page` subclass marked `#[AsLiveComponent]` and returns its class name (`return Notes::class;`); it renders in a frame, through a docs panel that registers every page example with a preview by itself. Use a page example only when the reader needs the whole panel (navigation, layout), and show components inline everywhere else.
- **Twig:** `<name>.html.twig` is a template using `<twig:>` components; it renders inline, and the whole template is the shown code, so write no layout element into it: the compiler sets its top-level elements in a wrapping row with a gap (`.sy-docs-row`), where a block-level element shrinks to its content.
- **Code only:** a tag marked `no-preview` takes any shape above, or a class no kind renders (a panel provider) that the file returns by name; the page shows its code as a plain code block, for a feature no preview can show.
- **The shown code of a PHP example is its namespace, its `use` lines, each class it declares with its docblock, and the returned expression (a table's: the closure's returned table; a list's: each component, a blank line between, without brackets or commas), except a returned name of a class the file declares (`return Notes::class;`), so a page, a resource or a panel provider shows its class whole;** the compiler reads this from the file alone, so `no-preview` never changes it. Put everything the reader needs there; the compile refuses any other statement (a variable, a helper, a second `return`) beside `declare`, `use`, class-like declarations and the one final `return`, because the shown code would differ from the preview.
- **Know that each example file with a preview runs once per compile and its value is reused, and a `no-preview` file is only parsed,** and anything it throws fails the compile, naming the page's tag or, for a page example, its file; what an example may do on the server is in `website-server.md`.
- **Import every icon an example draws into `apps/website/assets/icons/`** with `php apps/website/bin/docs ux:icons:import <prefix>:<name>`; the docs kernel has Iconify off so the check needs no network, and the compile names the command for a missing icon.
- **Keep every `id` unique on a page:** the compile fails on a duplicate, and every live example keys its ids by its example or its host, so only an `id` a Twig example writes can clash.

## Previews

- **A schema, a table, an action and a Twig example render inline; a page renders in an iframe document** (`/docs-frames/<page>/<n>.html`), because a panel page is a whole document, with its own layout and stylesheets.
- **A frame is as wide as the docs column, so a panel page shows its mobile layout:** its sidebar starts off-canvas and opens through the toggle.
- **Every preview but a Twig one runs against the live server,** so validation, sorting, searching and an action's modal work, and a notification appears in a host at the end of the page or frame; a preview reads the docs fixtures and, outside a frame, keeps its writes until the page reloads, and an upload does not work.
- **Show a file upload's examples as `no-preview`,** because the bootstrap never registers `sylament--forms--file-upload` and the server refuses uploads, so a preview would show neither the field's look nor an upload.
- **Check a controller a page shows for the first time in the browser pass** before the page relies on it, since no gate runs a controller.

## Checking a page

- **`composer docs:check` compiles every page into a temporary directory and keeps nothing,** and runs in `composer test`; `composer docs:compile` writes `var/docs/build/` and, through `asset-map:compile`, the gitignored `apps/website/public/assets/`; the site build copies both.
- **Run the `browser-pass` skill on every page you add or change,** by hand: no gate runs a controller or a click, and it is never a CI job, because the project takes no browser dependency for it.
- **Example files are PHP and Twig the gates cover:** PHPStan, PHP-CS-Fixer, Rector and Twig-CS-Fixer include `docs/public/`, so `composer format` formats them.

Background: `docs/internals/website.md`.
