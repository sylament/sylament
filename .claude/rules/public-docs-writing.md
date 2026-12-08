---
paths:
  - "/docs/public/**/*.md"
description: Who a public docs page is for, what it owes, and its shape, its examples and its voice.
---
# Public docs writing rules

A page is written for a Symfony developer who builds an application with Sylament and may never have used Filament.
Placement, frontmatter, links, tags, example kinds, previews, checks and verifying names in the source are in `public-docs.md`; when a change owes a section is in `CLAUDE.md`, and how to write one in the `docs-section` skill.

## What the pages owe

- **Document every name an application developer types to build with Sylament, once its trail row is done:** a component's `make()` and fluent methods, the properties and methods of a class an application extends (`$title`, `content()`, `getHeaderActions()`), the constants it passes (`Color::Teal`), closure-injection names, config keys, console commands, `<twig:>` tags and their props, global Twig functions (`sylament_styles()`), color names and `--sy-` tokens, the interfaces an application implements and the testing helpers, because a name no page shows can only be found by reading the source.
- **Give each name one home, the page of the class or concept that declares it:** a name the components of one kind share belongs on the kind's shared pages, as `public-docs-forms.md` assigns them for fields, one that a few components share on its concept's page or else on the page of the most used component that has it, and a closure-injection name (`$get`, `$state`, `$record`) on its concept's page, never in a component's section; other pages name a shared method in the section it fits, linked to its home once the home explains it (a field page leaves it to its feature tags), and any page may use a name in an example without explaining it again, because the copy nobody updates is the one that goes stale.
- **Leave a section whose home page does not exist yet where it is,** because only a docs pass creates a page, and removing the section would leave its names on no page.
- **Document no getter that reads back what a fluent method set (`getLabel()`, `isRequired()`) and no `@internal` member, and keep the names used to restyle or override (blocks, partial paths, `sy-` classes, render hooks, controller identifiers, browser events) for the customization pages, which a docs pass creates,** because what a page names is what developers come to rely on.
- **Describe only what the code does today, and of a trail row still in progress only its done part: no "coming soon", "planned", "not yet" or "added in" note, no mention of a feature Sylament lacks, and no list of what is still to do, written or generated,** because a promise turns false when the plan changes, and no release exists to name; the introduction's sentence on stability describes today and stays.
- **Name Filament only on `getting-started/coming-from-filament.md`, in the introduction's one sentence that links to it and in the navigation list; everywhere else never compare with it, explain a difference from it or expect the developer to know it, and name the real owner of a thing** (the palettes are Tailwind's), because most Symfony developers have never used Filament.

## Page types

A page's path tells its type.

- **Component page** (`<package>/<component>.md`): a first sentence saying what the component is and which package provides it, a sentence on creating it, the smallest example, then one `##` per capability.
- **Package overview** (`<package>/index.md`, titled with the package's name): what the package builds, where it lives in an application, one realistic example (a form as an application builds it) using only names its listed pages explain, and a linked list of its pages, within one screen.
- **Testing page** (`<package>/testing.md`): one `##` per task, then `## All testing methods` as a table; its code is fenced, because no example kind runs a test.
- **Guide** (a folder of its own, such as `styling/`): one task that crosses packages.
- **Coming from Filament:** what carries over, what Symfony provides instead and the names that differ, and never a row for what was not ported.
- **List every new page in the navigation list as `public-docs.md` says, and create a folder only with its first real page,** because an empty group promises pages that do not exist.

## Page shape

- **Give a page one purpose, named by its title and by its first sentence,** because a developer arrives from a search and has read no other page.
- **Show the smallest working example before the first `##`, or directly under the first one on a page of several components,** because most developers start from the example.
- **Head a section that shows how to do something with a gerund phrase holding the feature's own word (`## Validating the length`), and one that defines or lists with a noun phrase (`## What a color can be`), in sentence case, never "Introduction", "Overview", "Basics" or "Usage",** because a heading is read alone in the sidebar, in search and by an AI retriever.
- **Order sections from what most applications set to what few do, never alphabetically,** because a developer reads down until the need appears.
- **Open every section with a sentence that names its subject (the class, the method or the concept), never with "it" or "this field",** because a section is often read alone.
- **Give every section one main example, then an example for each rarer name a preview can show, mirror methods (`prefixAction()`, `suffixAction()`) sharing one, and end the section with a `Method | What it does` table holding only what no preview can show (an operation-scoped name, a timing, a server-run action, an invisible effect); give a name that fits no section a section of its own, and no page a `## More options` table,** because a developer tries each name beside its feature.
- **Stop a section when its task is done: give a reason in at most one sentence, describe an argument only when the example does not show it, say that a method takes a closure only where its example passes one, since nearly every method takes one, and never list the types a signature accepts or note what a method does not do,** because explanation distracts a developer who is doing.
- **Use at most two callouts on a page, each a `[!WARNING]` or `[!CAUTION]` for data loss, a security risk or a silent failure,** because a notice that appears often is skipped.
- **Label a link with the title of the page it opens, and link a target once per page outside a closing table and an overview's list of pages,** because link text is read without its sentence.
- **End a page on its last section, with no closing links or summary; only the quickstart ends with `## Next steps`, of two or three links,** because a page stops when its task is done.

## Examples

- **Show PHP a developer copies as an `<Example>`, and use a fenced block only for what no example kind renders (a console command, a YAML config, CSS, a panel provider, a test, code the docs kernel cannot run), checking every name in it by hand,** because only an example is compiled.
- **Make the last sentence before every `<Example>` tag say what the example shows and what the user sees, and never point at an example or a preview with "below", "above" or "as shown",** because the Markdown copy of a page, which AI agents read, holds the code and no preview.
- **Say in the sentence after an example how its preview differs from an application, whenever the preview lacks what the code needs (a saved record, a stored upload, a signed-in user),** because a developer otherwise takes the preview's no-op for the behavior: "The preview holds no posts, so nothing is deleted."
- **Name things in an example as an application would (`email`, `price`, `Order`), never `foo`, `bar` or `test`,** because a realistic example shows where the feature fits.

## Voice

- **Write "you" for the developer, also when the developer tries a preview, and "the user" for a person using their application, never "the reader", "we", "our" or "let's",** because one sentence often holds both people.
- **Describe behavior in the present tense, and open an instruction with its verb,** because "will" reads as a promise and a developer scans for the action.
- **Write "must" for what is required and "can" for what is optional, never "should",** because "should" leaves open whether a step can be skipped.
- **Never write basically, clearly, easy, easily, just, obviously, of course, simply or trivial,** because what is obvious to the writer is not to the developer; write "only" for the other sense of "just".
- **Write plain statements, with no jokes, metaphors, exclamation marks or contractions (don't, it's),** because developers skim for facts and many read English as a second language.
- **Write about the thing and never about the text: no "This page", "In this guide" or closing summary,** because text about the text delays the answer.
- **Spell in American English (color, behavior, labeled),** because Symfony's documentation does, and one dialect can be checked.
- **Write "for example" and "that is", never "e.g." or "i.e.",** because the abbreviations are misread.
- **Write every class, method, property, argument and config key as inline code, a method with its parentheses and without its class (`label()`) unless it is called statically (`TextInput::make()`) or two classes on the page share the name,** because code font marks what to type.
- **Define a Sylament term where a page first uses it, and link to Symfony's, Twig's or Doctrine's documentation for what they own,** because the developer knows Symfony and not this toolkit.
- **Split a sentence that passes about 25 words, and write one sentence per line, never breaking one across lines,** because a long sentence is harder to follow, and a diff then shows one changed line per changed sentence.

Background: `docs/internals/website.md`.
