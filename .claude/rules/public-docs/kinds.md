---
paths:
  - "/docs/public/**/*.php"
  - "/docs/public/**/*.html.twig"
  - "/apps/website/src/**"
description: Each kind of docs example, what its file returns and shows, and how its preview renders.
---
# Public docs example kinds

The `<Example>` tag and its attributes are in `public-docs/pages.md`, and what an example file calls, names and declares in `public-docs/examples.md`.

## Example kinds

The compiler picks the kind from the file, and keeps one name as either `<name>.php` or `<name>.html.twig`, never both.

- **Schema:** the file returns a schema component or a non-empty list of them; it renders inline, in a schema keyed per example so its ids are unique on the page, and its components' actions (a hint or affix action with a closure or a modal) run on the server, their modals opening over the whole docs page.
- **Table:** the file returns a closure whose first parameter is typed `Table` and whose body only returns the configured table (`fn (Table $table): Table => $table->…`); it renders inline. Give it rows through `record` or `relationship`, as a resource or a relation manager does, or `records()` for data outside Doctrine.
- **Resource:** the file returns the name of a `Resource` subclass it declares; the container builds it, and its `form()` renders inline. With `page="<key>"` naming one of its `getPages()`, that page renders in a frame instead, through a docs panel of the file's own that holds every resource the file declares, a page whose route takes `{record}` showing the first record, by key, of the resource's query. Declare its pages and relation managers in the file or under `fixtures/`, and return the resource, never one of its pages, which the compile refuses. Frame a page only for a section about the page itself (its header actions, tabs, relation managers), because the inline form shows a field in its context without a panel.
- **Action:** the file returns an `Action`; it renders as its real button inline, and its modal opens over the whole docs page as in an application. It binds no record, so show an action that needs one (`EditAction`, `DeleteAction`) as a table example with `record`, inside `recordActions()`.
- **Page:** the file declares a `Page` subclass marked `#[AsLiveComponent]` and returns its class name (`return Notes::class;`); it renders in a frame, through a docs panel of the file's own that registers every page the file declares (a navigation example's parent and child), so its sidebar lists those alone. Use a page example only when the reader needs the whole panel (navigation, layout), and show components inline everywhere else.
- **Twig:** `<name>.html.twig` is a template using `<twig:>` components; it renders inline, and the whole template is the shown code, so write no layout element into it: the compiler sets its top-level elements in a wrapping row with a gap (`.sy-docs-row`), where a block-level element shrinks to its content.
- **Code only:** a tag marked `no-preview` takes any shape above, or a class no kind renders (a panel provider) that the file returns by name; the page shows its code as a plain code block, for a feature no preview can show.
- **The shown code of a PHP example is its namespace, its `use` lines, each class it declares with its docblock, and the returned expression (a table's: the closure's returned table; a list's: each component, a blank line between, without brackets or commas), except a returned name of a class the file declares (`return Notes::class;`), so a page, a resource or a panel provider shows its class whole;** the compiler reads this from the file alone, so `no-preview` never changes it. Put everything the reader needs there; the compile refuses any other statement (a variable, a helper, a second `return`) beside `declare`, `use`, class-like declarations and the one final `return`, because the shown code would differ from the preview.
- **Know that each example file with a preview runs once per compile and its value is reused, and a `no-preview` file is only parsed,** and anything it throws fails the compile, naming the page's tag, or the file itself when it throws while the container loads it (a page or resource example's class, a `fixtures/` service); what an example may do on the server is in `website/server.md`.
- **Import every icon an example draws into `apps/website/assets/icons/`** with `php apps/website/bin/docs ux:icons:import <prefix>:<name>`; the docs kernel has Iconify off so the check needs no network, and the compile names the command for a missing icon.
- **Keep every `id` unique on a page:** the compile fails on a duplicate, and every live example keys its ids by its example or its host, so only an `id` a Twig example writes can clash.

## Previews

- **A schema, a table, an action, a Twig example and a resource's form render inline; a page and a resource's framed page render in an iframe document** (`/docs-frames/<page>/<n>.html`), because a panel page is a whole document, with its own layout and stylesheets.
- **A frame is as wide as the docs column, so a panel page shows its mobile layout:** its sidebar starts off-canvas and opens through the toggle.
- **Every preview but a Twig one runs against the live server,** so validation, sorting, searching and an action's modal work, and a notification appears in a host at the end of the page or frame; a preview reads the docs fixtures and, outside a frame, keeps its writes until the page reloads, and an upload does not work.
- **Know that a frame keeps a write only in the response that made it,** because no panel page carries a docs host's signed write log: an edit page's save shows its notification and value while a reload shows the fixtures, and a create page's redirect lands on the edit URL of a record the next request lacks, a 404, when the resource has an edit page, and on the list, without the new record, when it has none; say so in the sentence after such an example.
- **Expect a sidebar group collapsed in one frame to start collapsed in every frame holding a group of the same label,** because the sidebar keeps that state by label under one storage key of the site's origin.
- **Show a file upload's examples as `no-preview`,** because the bootstrap never registers `sylament--forms--file-upload` and the server refuses uploads, so a preview would show neither the field's look nor an upload.
- **Check a controller a page shows for the first time in the browser pass** before the page relies on it, since no gate runs a controller.

Background: `docs/internals/website.md`.
