---
paths:
  - "/docs/public/**/*.md"
description: Every page type of the public docs and its shape, and when a page splits off a section or merges back.
---
# Public docs page types

A page's type follows what it documents; the shape of its sections and its voice are in `public-docs-writing.md`.

## Pages of a package

- **Component page** (`<package>/<component>.md`): a first sentence saying what the component is and which package provides it, a sentence on creating it, the smallest example, then one `##` per capability.
- **Extended-class page** (`<package>/<kinds>.md`, such as Pages, `panels/pages.md`, or a custom component's, such as Custom fields, `forms/custom-fields.md`), for a class an application extends: a first sentence saying what a subclass is and which package provides the base class, a sentence on creating one (its maker, else a class that extends it), the smallest subclass that renders, then one `##` per capability, because the application writes the subclass and never calls `make()`.
- **Twig component page** (`support/<tag>.md`, such as Button, `support/button.md`), for a `<twig:SylamentSupport:*>` tag: a first sentence saying the tag is a Twig component of `sylament/support` and what it draws, a sentence on where you write it, the smallest example, then one `##` per capability, each prop a Twig preview can show in an example of its own and the rest (a prop that takes a PHP object, one that works only in a Live Component) in a `Prop | What it does` closing table or a `no-preview` example, because the developer writes the tag in a template and a Twig preview renders with no context.
- **Features page** (`<package>/<kinds>.md`, such as Field features, `forms/fields.md`), the home of the names every component of a kind has or several share: a group of what every component of the kind has (`## Common features`: one sentence and no example, then a `###` per feature, each with its main example), then a `##` per feature only some have, from common to rare, each opening with a sentence that names the components that have it, or, when fewer lack it, those as "Every Sylament <kind> except …" (each class as inline code, subclasses included), and showing it on one of them, because a developer of any component scans one page for what it can do, and the opening tells whether a section applies.
- **Concept page** (`<package>/<concept>.md`, such as `actions/modals.md`), the home of one task or idea that crosses a package's components: a first sentence defining the concept and naming the package that provides it, the smallest example on the most used component, then a gerund `##` per task; it is the home of the closure-injection names its context passes, takes no `component` key, and takes a features page's groups when only some components have its names (Validation's `## Common constraints`), because a developer looks for every name of a task in one place.
- **Package overview** (`<package>/index.md`, titled with the package's name), for a package of more than one page, since an overview of one page would repeat it: a first sentence on what the package lets you build and its Composer name, the facts of its line on the introduction, then where it lives in an application, one realistic example (a form as an application builds it) using only names its listed or linked pages explain, and its pages in the sidebar's order under a heading that names what it lists (`## Pages of the forms package`), a list that takes no example, within one screen.
- **Testing page** (`<package>/testing.md`): one `##` per task, then `## All testing methods` as a table; each test is a `no-preview` example whose file declares a PHPUnit test class (`App\Tests\…`, extending `KernelTestCase`) and returns its name, because PHPUnit is what a Symfony application runs by default, and PHPStan, PHP-CS-Fixer and Rector then check every name, though no example kind runs a test.

## Other pages

- **Guide** (a folder of its own, such as `styling/` or `live-components/`): one task that crosses packages.
- **Introduction** (`index.md`): an opening on what Sylament is that links Installation and Coming from Filament, then `## How Sylament works` (PHP objects, Twig, Live Components, Stimulus, AssetMapper and Doctrine, each linked to its own documentation), `## Using Sylament with or without a panel` (what each gives, and when to choose it), `## When to use Sylament` (where its design fits and where it fits less, never a missing feature) and `## Packages` (per package with code, what an application builds with it, its Composer name and a link to its overview, else to its first page under that page's title, else none; then a line per guide), with no code, because a newcomer decides whether to adopt Sylament before choosing a page.
- **Customization page** (`customization/<mechanism>.md`, such as Render hooks, `customization/render-hooks.md`), the home of one mechanism an application uses to change what Sylament draws, across its packages: a first sentence defining the mechanism, the smallest example, a gerund `##` per task from most used to least, then reference sections, a noun `##` per package, split into a noun `###` per region when one table would pass a screen, each opening with a sentence that names the class or template holding its names and states what holds for every row (the scopes passed, when it draws), then a two-column table whose first column names its rows' kind (`Constant | Where it renders`, `Block | What it wraps`) and no example; every example that overrides, registers or replaces something is `no-preview` and a stylesheet a CSS fence, because one placed in the docs kernel would change every preview of the site, and a developer learns the mechanism once and then looks a name up.
- **Quickstart** (`getting-started/quickstart.md`): ends with `## Next steps`, of two or three links, the one page that ends on links.
- **Installation:** write a minimum version as `PHP 8.5+`, never "8.5 or a later 8.x release", because it is the form developers expect, and Composer names the next major itself.
- **Coming from Filament:** what carries over, what Symfony provides instead and the names that differ, and never a row for what was not ported.
- **List every new page in the navigation list as `public-docs-navigation.md` says, and create a folder only with its first real page,** because an empty group promises pages that do not exist.

## Size

- **Keep a features, concept or customization page whole whatever its length, and split a section of it that passes about one screen (40 lines) into a section per kind of name,** because the page's value is the one place a developer looks.
- **Give a feature of a component page a page of its own once its section passes about one screen, and merge such a page back once it falls under about 40 lines,** because a long section buries the rest of the component, and a page under that is too thin to stand alone.

Background: `docs/internals/website.md`.
