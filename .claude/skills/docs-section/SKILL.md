---
name: docs-section
description: Use when a change adds, changes or removes a name an application developer types (a fluent method, a config key, a console command, a Twig tag), or when writing a public docs page or section under docs/public/ in a docs pass.
---
# Docs section

One run writes one section: one capability of a component (the names an application sets together to get one result, or alternatives that check one kind of value, such as `ipv4()` and `ipv6()`), or the opening of a page; in a docs pass with several writers, one run writes one page (`several-writers.md` beside this skill).
What a page must be is in the rule files below, and this skill is the order of work.
Read each that covers the page whole before the first edit, because the rule hook can deliver one and only point to the others:

- `.claude/rules/public-docs/writing.md`: what the pages owe, page shape, voice;
- `.claude/rules/public-docs/homes.md`: which page each name lives on, and what another page gives it;
- `.claude/rules/public-docs/pages.md`: placement, the `<Example>` and `<UtilityInjection>` tags, checks;
- `.claude/rules/public-docs/kinds.md`: each example kind, what its file returns and shows, and its preview;
- `.claude/rules/public-docs/navigation.md`: the navigation list, its groups and their order;
- `.claude/rules/public-docs/page-types.md`: every page type and its shape, and when a page splits or merges;
- `.claude/rules/public-docs/examples.md`: the sentences around an example, and what an example file calls, names and declares, and how its code is laid out;
- `.claude/rules/public-docs/forms.md`, for a page under `forms/`: which forms page each field name lives on, Field features and Validation, a field page's feature tags;
- `.claude/rules/public-docs/schemas.md`, for a page under `schemas/` or `live-components/schemas.md`: Component features, how a schema component page links it, the guide's names;
- `.claude/rules/public-docs/tables.md`, for a page under `tables/` or `live-components/tables.md`: which page a table setting lives on, Column features and Filters, how a column or filter page links them, the guide's names;
- `.claude/rules/public-docs/actions.md`, for a page under `actions/` or `live-components/actions.md`: which page an action name lives on, a prebuilt action's page, where an action group previews, the guide's names;
- `.claude/rules/public-docs/panels.md`, for a page under `panels/`: which page a panel setting, a sidebar entry, a registration or a route name lives on, the resource pages, how a provider example is named.

## Two entries

**Inside a feature change.** The unit is every name the change adds, changes or removes.
Run steps 1 and 2 for each name the change adds or changes, then:

- **its home page exists:** write or update its section (steps 3 to 6);
- **its home page does not exist:** write no section for it and report it under "Names left", because only a docs pass creates a page; step 2.4 says what the pages of the other components that have it still get.

**A name the change removes** skips steps 1 to 3, because its method and its trail row can be gone with it.
Grep for it across pages and example files (`grep -rnF '<name>' docs/public`), delete its sentences, its closing-table rows and its calls in examples on every page that holds it, and run steps 4 and 5 on each page you changed.

**In a docs pass.** The unit is the target you were given: a capability on a page that exists, or a page that does not exist yet.
Run steps 1 to 6 either way.
A page that does not exist yet is created at step 3, before its first section is written, in this order:

- **a.** `ls` the folder the page goes in, and read one page of the same type for its frontmatter and `<Example>` tags, never for its wording, because an older page can predate the rules.
- **b.** Create the page from its type's line in `public-docs/page-types.md`, a page under `forms/` also by "Shapes" in the forms rule; a component page starts from `skeleton.md` beside this skill.
- **c.** Add the page to `docs/public/navigation.yaml`, because the compile fails on a page the list lacks; what the list accepts and where the page goes in it are in `public-docs/navigation.md`. Then add a link to it on its package's overview (`<package>/index.md`) when that exists, and when it is its package's overview or first page, or a guide folder's first page, add or move the link of its line under `## Packages` on the introduction, as `public-docs/page-types.md` says.
- **d.** Write the opening, then the first section (the capability most applications set) by the parts of step 3. A field page names its class in the frontmatter's `component` key, from which the compiler writes its feature tags ("Shapes" in the forms rule).

Each further section of that page is another run, so list the names that still need one under "Names left".

**In a docs pass with several writers,** the lead runs steps a to c and step 5 for every page, and each writer writes one page whole: follow `several-writers.md` beside this skill.

## 1. List the owed names

Follow `owed.md` beside this skill, steps 1.1 to 1.7: the names the declaring class, its traits and its parents give, those never owed, each name's owner and row, and the code that decides its behavior.

## 2. Find each name's home page

1. **Grep for the name first,** as code a page writes it (`` `minValue()` ``, `->minValue(`, `::make(`), so that a longer name holding it (`skip(` for `ip(`) does not match:

   ```sh
   grep -rnE '(->|::|`)minValue\(' docs/public --include='*.md'
   ```

   A page that already explains it, rather than only calling it in an example or naming it in a row that links its home, is its home, and you update that section.
2. **A method the class itself declares** lives on the class's page, `docs/public/<package>/<class-in-kebab-case>.md` (`TextInput`: `forms/text-input.md`), or on the page that already documents the class (``grep -rlF '`<Class>`' docs/public --include='*.md'``, keeping a page whose opening or a `##` opening names the class as its subject), unless the homes rule, or for a field the forms rule's "Homes", give it another (a field's constraint, such as `minValue()`, lives on Validation).
3. **A method a trait declares** depends on who composes the trait. List the composers with a pattern that also matches the qualified form (`use Concerns\<Trait>;`) and the form that opens a block (`use <Trait> {`):

   ```sh
   grep -rlE '^ +use ([A-Za-z]+\\)*<Trait>( \{|;)' packages/*/src
   ```

   The pattern matches the trait's short name, and several packages declare a trait of one name (`HasActions`, `HasLabel`), so keep a file only when its `use` import, or its own namespace when it imports none, leads to your trait's file: ``grep -rlE '^use <its namespace, each backslash doubled>\\<Trait>;' packages/*/src``, plus the files of the trait's own namespace that use it unimported.
   Read the hits before counting them: a hit that is a trait counts as its own composers (rerun the grep for it), an abstract class as its concrete subclasses, and a kind's base class, abstract or not (`BaseFilter`), as the kind's components.

   - one class: that class's page;
   - components of one kind: by the homes rule, the kind's features page or the concept, family or per-component home a line there gives it, and for fields the forms rule's "Homes"; a component of another kind that also composes the trait names it on its own page, linked there;
   - components of several kinds: the concept's page when it exists, else the page of the most used of them, which is the one listed first in the sidebar when each of them has a page, and otherwise the more general component (a field before a table column).

   When the home page does not exist yet, the name has no home yet: never write its section on another page, because the home would move once that page is written, and report it under "Names left"; step 2.4's unlinked row still applies. Name your pick in the hand-back.
4. **What a name gets on a page that is not its home,** and where a closure-injection name (`$get`, `$state`, `$record`) goes, is in the homes rule; on a field page, a name whose home is Field features or Validation gets nothing, since the page's feature tags link its section (forms rule). Before you link a name to its home, check with step 2.1's grep that the home explains it; in a docs pass with several writers, link the heading the home table fixes instead (`several-writers.md`). A name whose home does not explain it yet is still named, without the link, and you report it under "Names left" as "home page lacks its section".

## 3. Write the section

Write the parts in this order, each by the rule line named in quotes: "Page shape" is in the writing rule, the homes in the homes rule, the lines on an example's sentences in the examples rule.

1. **Placement,** by "Order sections". A section whose names need another section's names (value bounds need the numeric kind of input) is set by fewer applications than that section, so it goes after it. A new `##` on Field features or Validation also goes into `FieldFeatures::SECTIONS` (`apps/website/src/Page/FieldFeatures.php`) at the same place, with its label and traits.
2. **Heading and subject sentence,** by "Page shape": the sentence names the methods and says what they change for the user.
3. **Behavior:** each fact the section's names add that its example does not show, a paragraph each, verified in step 1.7: what the browser does and what your server checks, where the user or your code notices the difference. What a section leaves out is in "Stop a section".
4. **The example file,** at `docs/public/<package>/<topic>/<capability>.php`. `ls` the page's example folder and copy the shape of a neighbor. Write it by the examples rule (`public-docs/examples.md`): what it calls, what it names, its closures and its layout. Give the tag `submit` by "Add `submit`" (`public-docs/pages.md`) or `no-preview` by "Show PHP", and import every icon the example draws.
5. **The sentence before the tag,** by "Make the last sentence". With `submit`, it says what your code receives: "Submit `ada_l` with spaces around it as the username, and your code receives `'ada_l'`."
6. **The sentence after the tag,** only when "Say in the sentence after an example" asks for one.
7. **The names its closure can take,** when the main example passes a closure, or the section or its closing-table row explains a method that takes one: a `<UtilityInjection set="<context>" />` tag after the example's sentences, or after that table, with `extras` for a method that hands its closure names of its own (`$search`), by the homes rule's closure line and `public-docs/pages.md`'s tag line; add a missing set or extras to `docs/public/utility-injection.yaml` first, with its driver in `UtilityInjectionReaderTest`.
8. **The section's rarer names,** after its main example and before the next heading: an example of its own for each name a preview can show, with the sentence before it saying what the user sees (mirror methods share one: show one, name the other in that sentence), then a closing table whose first column names what its rows are (`Method`, `Option`, `Prop`, `Function`, by the writing rule) and whose second is `What it does`, for the names no preview can show, as "Give every section one main example" lists them, and a `no-preview` example for one whose call no row fits.
9. **Stop there,** by "Stop a section" and "End a page".

## 4. Self-check

Run the script on every page you changed, whole and as it is. Each hit is read, never fixed blindly: the script finds candidates, its headers say when a hit is no finding, and the rule line decides.

```sh
bash .claude/skills/docs-section/self-check.sh docs/public/<package>/<topic>.md
```

The script reads the page only: read the example files yourself for `foo`, `bar` and `test` names, and reread the section once against "Page shape" and "Voice", since most of them is beyond a grep (its first sentence names its subject, an instruction opens with its verb).

## 5. Check the page

1. Run `composer format`, then `composer docs:check`, which must end with `Checked <n> pages.`; a failure names the tag, the example file, the page for its frontmatter, or `navigation.yaml` for the list.
2. Stage your new files (`git add -N <file>`), then run `vendor/bin/phpstan analyse <your example files>` and `vendor/bin/pest tests/Architecture/DocumentationFilesTest.php tests/Architecture/FieldFeaturesTest.php`, which `docs:check` does not run: PHPStan checks the examples, the first test the anchors of tracked files' links, the second the Field features and Validation openers and map. When you changed `docs/public/utility-injection.yaml`, also run `vendor/bin/pest tests/Website/Page/UtilityInjectionReaderTest.php`, which resolves every listed name.
3. When the page is a testing page, or you changed an example or a name a testing page's test uses, run `composer docs:test`, which runs the tests `docs:check` only parses, as an application's suite does; what a new test needs registered is `public-docs/pages.md`'s `docs:test` line.
4. Run the `browser-pass` skill on the page, and try in the preview each thing the section says happens.
5. Report a check you did not run as not run, with the reason, never as passed.

When another session shares the checkout, give `docs:check` your own `SYLAMENT_DOCS_VAR` (`var/docs-<name>`), `docs:test` your own `SYLAMENT_TEST_RUN` (`[a-z0-9_]{1,16}`), and `wrangler dev` free ports (`browser-pass`), since the runs otherwise share a kernel cache, a test directory and ports.

## 6. Fix stale mentions

Grep every name of the unit across pages and example files, and for a new page its class too, as step 2.1 does without `--include`: ``grep -rnE '(->|::|`)<name>\(' docs/public``, and a property with ``grep -rnF '`$<name>`' docs/public``. For a new page whose subject is a Sylament term (a resource, a panel), grep the term in prose too (``grep -rniwE '<term>s?' docs/public --include='*.md'``): its first use on each page where it means the subject is a mention below, save on the introduction's `## Packages` lines, whose links `public-docs/page-types.md` fixes.

- **A sentence or an example the change made false:** fix it in the same change.
- **A row or a mention on another page that lacks the link to the section you wrote:** add the link, and on a row that names several components (a Coming from Filament row), one link per component whose home explains the name.
- **A second explanation of the name on a page that is not its home:** report it, and leave that page's wording alone.

## Hand back

Fill in every line of the template in `hand-back.md` beside this skill; write "none" where a line has nothing.
