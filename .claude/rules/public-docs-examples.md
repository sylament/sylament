---
paths:
  - "/docs/public/**/*.md"
  - "/docs/public/**/*.php"
  - "/docs/public/**/*.html.twig"
description: The sentences around a public docs example, and what an example file calls, names and declares, and how its code is laid out.
---
# Public docs examples rules

These lines govern the example files under `docs/public/` and the sentences a page writes around them; the `<Example>` tag is in `public-docs.md`, and the example kinds and the shapes the compile refuses in `public-docs-kinds.md`.

## The sentences around an example

- **Show PHP a developer copies as an `<Example>`, `no-preview` where no preview can show it, and fence only what is not PHP (a console command, YAML, CSS), checking every name in a fence by hand,** because only an example is compiled.
- **Make the last sentence before every `<Example>` tag say what the example shows and what the user sees, with `submit` what your code receives, naming `default()` where it only seeds the preview, and never point at an example or a preview with "below", "above" or "as shown",** because the Markdown copy of a page, which AI agents read, holds the code and no preview.
- **Say in the sentence after an example how its preview differs from an application: what it lacks (a stored upload, a signed-in user) and what its host sets unshown (a `record` entity, a `relationship`'s owner),** because a developer otherwise takes the preview for the code: "The preview binds the form to a post."
- **Put one command per line in a console block, with an empty line between commands,** because each reads as its own step, and a copied block still runs.

## What an example calls

- **Prefer in an example its section's names and what they need to work, and in a page's first example only `make()` and what the component needs to render; add another feature's call only where the example would read wrong without it (a `label()` that spells an acronym),** because each extra call is one more name to read past.
- **Set a constant value of a class an application extends through its property (`$title`, `$subheading`, `$navigationIcon`), and name the method that reads it (`getTitle()`) in the same section for a value computed in code,** because the property is the shortest correct form and only the method can compute.
- **Show in a closure the feature's contract, what it receives and what it returns, and hand the work to a named method an application would have; write no logic the feature does not need (string matching, array plumbing) and no guard for a case the section does not discuss,** because a developer must understand an example at first glance.
- **Make an example's translatable text with Symfony's `t()` (`use function Symfony\Component\Translation\t;`), never `new TranslatableMessage()`,** because the function is Symfony's documented shorthand and reads as the call it replaces.
- **Reach a service as an application does, through the constructor of its class and `$this`, never as a closure parameter typed with the service, and in a test through `self::getContainer()->get()` narrowed with `$this->assertInstanceOf()`,** because the closure evaluator refuses a private service, which an application's repositories are, so the copied example would throw, and PHPStan types `get()` as `?object`.
- **Write no `static` on an example's closures,** because a closure in a class reaches its services through `$this`, which `static` removes.
- **Type a closure parameter as the component passes it, never narrower, and leave its return type to `composer format`,** because a narrower type turns a value the component does pass into a `TypeError`, and Rector adds the return type.

## What an example names and declares

- **Name things in an example as an application would (`email`, `price`, `Order`), never `foo`, `bar` or `test`,** because a realistic example shows where the feature fits.
- **Keep one value for one name across a page's examples (a post's status is `'in_review'` on every example of `forms/select.md`),** because a developer compares the examples of a page.
- **Return one component bare and several as a list,** because the compile needs one value, and the shown code (`public-docs-kinds.md`) then reads the same for a component alone or beside others.
- **Declare a class in an example only when the section's feature lives in it (an enum's `getLabel()`), in the namespace an application gives it, Sylament's makers' for a panel class (`App\Panels` for a provider, `App\Sylament\Pages` for a page) and Symfony's otherwise (`App\Enum`),** because a developer copies the shown code, every class the file declares, as it stands, and a panel discovers pages and resources only where the makers put them.
- **Give each class an example or a fixture declares a fully qualified name that no other file under `docs/public/` declares,** because the compiler autoloads every class there and fails on one declared twice, and the makers' namespaces make a clash likely (`App\Panels\AdminPanelProvider`).
- **Declare an example's Live Component that uses `HasActions` or `HasTable` without `final`,** because PHPStan analyses each trait in the context of the class, and a final class that lacks a host contract the trait tests for (`InteractsWithTable`, `InteractsWithSchemas`) makes that test constant, so the rest of the method reads as `mixed`.
- **Name a class that examples declare more than once per entity (a resource) after what its section configures, in its entity's maker namespace (`App\Sylament\Resources\Posts\PublishedPostResource`), with its record class on a blog entity,** because the plain name can be declared once, and a name that says what the example shows keeps the pages on the blog's shared records.
- **Put a class an example only uses (an entity, a plain enum, a service a page or resource example takes in its constructor) in `docs/public/fixtures/`, one per file at the path of its namespace below `App\` (`fixtures/Entity/Post.php` for `App\Entity\Post`), making a class under `fixtures/Entity/` a mapped Doctrine entity, and import it,** because the compiler autoloads every class under `docs/public/` and the gates cover it, while no shown code holds it, and the docs kernel maps `fixtures/Entity/` as entities.
- **Show a file a command writes (the panel provider of `sylament:install`) as a `no-preview` example equal to the command's output, long lines included, pinned by a test that runs the command, and skip in `rector.php` any rule that would rewrite it,** because a shown copy of generated output drifts silently when its stub changes, and a developer compares it with the file they got.
- **Give an example of a field that the form's state leaves out (a disabled one) a second field whose value the state keeps,** because a submitted state holding nothing reads like a broken preview.
- **Read stored data in an example from the docs fixtures' blog (posts, authors, tags and the first post's sections, seeded by `fixtures/DataFixtures/BlogFixtures.php`), and name things freely in an example without a database,** because a developer then follows the same records from page to page.
- **Seed as many records as an example's feature needs and no more (twelve posts give a table of ten rows its second page), in a fixed order with fixed values, and give a blog entity a property a previewable name needs (a `bool` for `TernaryFilter`) rather than moving the name to a closing table,** because every record is a row to read past, and the compile and every live request must seed the same ids.
- **Write a `true` prop of a `<twig:>` tag in an example bare (`<twig:SylamentSupport:Button disabled>`) and an evaluated one with a colon (`:color="post.color"`),** because a bare attribute reads as HTML, and Symfony UX passes it as `true`.
- **Wire a live action or a Stimulus controller, action or target in an example's Twig with Symfony UX's helpers (`live_action()`, `stimulus_controller()`, `stimulus_action()`, `stimulus_target()`), never by hand the attributes they write (`data-controller`, `data-action`, a `data-<controller>-target`, `-value` or `-param` one),** because an application copies the example, and the helpers are the form UX documents and keeps working across its releases.

## How an example is laid out

- **Put every call on a fluent builder (a component or action made by `make()`, and `$schema`, `$table`, `$panel` and `$action`) on its own line, a single call included, and leave a call that configures nothing (`$users->find($value)?->getName()`) as an application writes it,** because a developer scans an example downward, one setting per line; no formatter splits a chain, so check it by eye.
- **Write an array nested in another array, a `match` or a closure one entry per line,** because a developer scans downward and the code column is narrow; PHP-CS-Fixer keeps a multi-line array but never splits a one-line one.
- **Keep a line of shown code within 80 characters, unless it cannot be split (a property's type and value, an arrow function already on a line of its own) or its length is the feature (a long option label), or the line is a command's output,** because a line longer than the code column hides its end until the developer scrolls.

Background: `docs/internals/website.md`, "Why examples are written as they are".
