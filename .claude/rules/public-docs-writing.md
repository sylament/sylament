---
paths:
  - "/docs/public/**/*.md"
description: Who a public docs page is for, what it owes, which page each name lives on, and its shape and voice.
---
# Public docs writing rules

A page is written for a Symfony developer who builds an application with Sylament and may never have used Filament.
The `docs-section` skill lists every rule file and the order of work, and `CLAUDE.md` says when a change owes a section.

## What the pages owe

- **Document every name an application developer types to build with Sylament, once its trail row is done:** a component's `make()` and fluent methods, the properties and methods of a class an application extends (`$title`, `content()`, `getHeaderActions()`), the constants it passes (`Color::Teal`), closure-injection names, config keys, console commands, `<twig:>` tags and their props, global Twig functions (`sylament_styles()`), color names and `--sy-` tokens, the interfaces an application implements and the testing helpers, because a name no page shows can only be found by reading the source.
- **Leave a section whose home page does not exist yet where it is,** because only a docs pass creates a page, and removing the section would leave its names on no page.
- **Document no getter that reads back what a fluent method set (`getLabel()`, `isRequired()`) and no `@internal` member, and keep the names used to restyle or override (blocks, partial paths, `sy-` classes, render hooks, controller identifiers, browser events, a component's overridable methods) for the customization pages, which a docs pass creates,** because what a page names is what developers come to rely on.
- **Describe only what the code does today, and of a trail row still in progress only its done part: no "coming soon", "planned", "not yet" or "added in" note, no mention of a feature Sylament lacks, no list of what is still to do, written or generated, and no sentence or step on Sylament's version or release status,** because a promise turns false when the plan changes, and the compiler writes the pre-1.0 notice (`public-docs.md`).
- **Name Filament only on `getting-started/coming-from-filament.md`, in the introduction's one sentence that links to it and in the navigation list; everywhere else never compare with it, explain a difference from it or expect the developer to know it, and name the real owner of a thing** (the palettes are Tailwind's), because most Symfony developers have never used Filament.

## Homes

- **Give each name one home and explain it only there: another page names it in the section it fits, linked to its home once the home explains it, and any page may use it in an example,** because the copy nobody updates is the one that goes stale.
- **Home a name one class declares on that class's page,** because a developer looks for a method where its class is documented.
- **Home a name every component of a kind has (its base class declares it, as `Field` does) or several components of the kind share through a trait on the kind's features page,** because a developer of any component looks for it in one place.
- **Home a name that serves one task across components (constraints, a grid placement, a state hook) on that task's concept page,** because a developer looks for every name of a task in one place.
- **Home the names a closure receives (`$get`, `$state`, `$record`) on Utility injection (`support/utility-injection.md`), one set per context, shown under a section whose example passes a closure by a `<UtilityInjection>` tag, a single method's names (`$search`, `$data`) as its extra; until the tag exists, name in the section only those its example's closure takes,** because a developer needs them where the closure is written, and one definition per set cannot drift.
- **Home a family of names whose examples need one kind of component (the options family) on its most used component's page, and a name that acts only inside another component (a field inside a repeater) on that component's page,** because their examples need that component.
- **Keep a name that behaves differently per component on each component's page,** because one shared section would fill with "on Select, it instead" sentences.
- **Home a name that components of several kinds share on its concept's page (`color()` on Colors, `icon()` on Icons) when one is owed, else on the page of the most used component that has it,** because no kind's page owns it.
- **Home a console command on the page of what it makes or sets up (`make:sylament-resource` on Resources, its options in an `Option | What it does` table; `sylament:install`, `sylament:check` and MakerBundle's setup on Installation), a `<twig:>` tag and its props on the page of what it displays (the notifications host), a config key or a global Twig function in the section of the task it serves (`sylament.colors` on Colors), and a panel method that registers a kind of class (`discoverResources()`) on that kind's page,** because a developer looks for it beside what it concerns.

## Page shape

- **Give a page one purpose, named by its title and by its first sentence,** because a developer arrives from a search and has read no other page.
- **Show the smallest working example before the first `##`, or directly under the first one on a page of several components,** because most developers start from the example.
- **Head a section that shows how to do something with a gerund phrase holding the feature's own word (`## Validating the length`), and one that defines or lists with a noun phrase (`## What a color can be`), in sentence case, never "Introduction", "Overview", "Basics" or "Usage",** because a heading is read alone in the sidebar, in search and by an AI retriever.
- **Order sections from what most applications set to what few do, never alphabetically,** because a developer reads down until the need appears.
- **Open every section with a sentence that names its subject (the class, the method or the concept), never with "it" or "this field",** because a section is often read alone.
- **Give every section one main example, then an example for each rarer name a preview can show, mirror methods (`prefixAction()`, `suffixAction()`) sharing one, and end the section with a `Method | What it does` table holding only what no preview can show (an operation-scoped name, a timing, an upload, an invisible effect), save a call no row fits (a class to extend, setup, several lines), which takes a `no-preview` example; give a name that fits no section a section of its own, and no page a `## More options` table,** because a developer tries each name beside its feature.
- **Give each feature, step or fact a paragraph of its own, the sentence before an `<Example>` joining its feature's paragraph,** because a developer scans for where the next one starts.
- **Stop a section when its task is done: give a reason in at most one sentence, describe an argument only when the example does not show it, say that a method takes a closure only where its example passes one, since nearly every method takes one, and never list the types a signature accepts or note what a method does not do,** because explanation distracts a developer who is doing.
- **Use at most two callouts on a page, each a `[!WARNING]` or `[!CAUTION]` for data loss, a security risk or a silent failure,** because a notice that appears often is skipped.
- **Label a link with the title of the page it opens, and link a target once per page outside a closing table and an overview's list of pages,** because link text is read without its sentence.
- **End a page on its last section, with no closing links or summary,** because a page stops when its task is done.

## Voice

- **Write "you" for the developer, also when the developer tries a preview, and "the user" for a person using their application, never "the reader", "we", "our" or "let's",** because one sentence often holds both people.
- **Describe behavior in the present tense, and open an instruction with its verb,** because "will" reads as a promise and a developer scans for the action.
- **Write "must" for what is required and "can" for what is optional, never "should",** because "should" leaves open whether a step can be skipped.
- **Never write basically, clearly, easy, easily, just, obviously, of course, simply or trivial,** because what is obvious to the writer is not to the developer; write "only" for the other sense of "just".
- **Write plain statements, with no jokes, metaphors, exclamation marks or contractions (don't, it's),** because developers skim for facts and many read English as a second language.
- **Write about the thing and never about the text: no "This page", "In this guide" or closing summary,** because text about the text delays the answer.
- **Spell in American English (color, behavior, labeled),** because Symfony's documentation does, and one dialect can be checked.
- **Write "for example" and "that is", never "e.g." or "i.e.",** because the abbreviations are misread.
- **Write every class, method, property, argument and config key as inline code, a method with its parentheses and without its class (`label()`) unless called statically (`TextInput::make()`) or two classes on the page share its name,** because code font marks what to type.
- **Define a Sylament term where a page first uses it, and link to Symfony's, Twig's or Doctrine's documentation for what they own,** because the developer knows Symfony and not this toolkit.
- **Split a sentence that passes about 25 words, and write one sentence per line, never breaking one across lines,** because a long sentence is harder to follow, and a diff then shows one changed line per changed sentence.

Background: `docs/internals/website.md`.
