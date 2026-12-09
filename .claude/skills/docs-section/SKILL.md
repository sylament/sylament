---
name: docs-section
description: Use when a change adds, changes or removes a name an application developer types (a fluent method, a config key, a console command, a Twig tag), or when writing a public docs page or section under docs/public/ in a docs pass.
---
# Docs section

One run writes one section: one capability of a component (the names an application sets together to get one result), or the opening of a page.
What a page must be is in the rule files below, and this skill is the order of work.
Read each that covers the page whole before the first edit, because the rule hook can deliver one and only point to the others:

- `.claude/rules/public-docs-writing.md`: what the pages owe, page types, page shape, examples, voice;
- `.claude/rules/public-docs.md`: placement, the `<Example>` tag, example kinds, previews, checks;
- `.claude/rules/public-docs-navigation.md`: the navigation list, its groups and their order;
- `.claude/rules/public-docs-page-types.md`, for the introduction, a getting-started page, a package overview or a testing page: its shape;
- `.claude/rules/public-docs-examples.md`: what an example file calls, names and declares, and how its code is laid out;
- `.claude/rules/public-docs-forms.md`, for a page under `forms/`: the homes of the fields' shared names, the Field features and Validation shapes, a field page's feature tags.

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
- **b.** Create the page from its type's line under "Page types" in the writing rule or in `public-docs-page-types.md`, or for Field features and Validation under "Shapes" in the forms rule; a component page starts from the skeleton at the end of this skill.
- **c.** Add the page to `docs/public/navigation.yaml`, because the compile fails on a page the list lacks; what the list accepts and where the page goes in it are in `public-docs-navigation.md`. Then add a link to it on its package's overview (`<package>/index.md`) when that exists, and when it is its package's overview or first page, or a guide folder's first page, add or move the link of its line under `## Packages` on the introduction (`docs/public/index.md`), as `public-docs-page-types.md` says.
- **d.** Write the opening, then the first section (the capability most applications set) by the parts of step 3. A field page names its class in the frontmatter's `component` key, from which the compiler writes its feature tags ("Shapes" in the forms rule).

Each further section of that page is another run, so list the names that still need one under "Names left".

## 1. List the owed names

1. **Open the declaring class** under `packages/<package>/src/`, and list its public methods that return `static` and the traits it uses. Open each trait's file (follow the import, since a trait can live in another package) and list its public `static` methods too, because most fluent methods of a component are declared in traits. Skip the parent class: what every component of a kind inherits belongs to that kind's features page (Field features for a field). For a class an application extends (`Page`, `Resource`), list also the properties a subclass sets and the methods it overrides, public or protected and whatever they return (`$title`, `content()`, `getHeaderActions()`). For any other kind of name (a config key, a command, a `<twig:>` tag, a constant), the declaring file is the one that defines it.
2. **Drop what is never owed,** by the lines under "What the pages owe" in the writing rule (getters, `@internal` members, restyling names). A public method that only the framework calls (`mutateDehydratedState()`, `getDefaultStateCasts()`) is not a name an application types. A method an application overrides is no getter, whatever its name starts with: `getHeaderActions()` is owed, because the application writes it.
3. **Find the trail file that owns each declaring file,** which for a trait's method is the trait's file, not the component's:

   ```sh
   grep -rlF -- "- packages/schemas/src/Components/Concerns/CanStripCharactersFromState.php" docs/progress
   ```

   Search all of `docs/progress`, because an owner can sit in another package's folder (that trait's is `docs/progress/forms/textarea.md`). No hit means a directory owns the file. Grep for the file's folder as a whole line, with its two leading spaces and its trailing slash, so that the entries of the files beneath it do not match:

   ```sh
   grep -rlxF -- "  - packages/forms/src/Components/TextInput/Actions/" docs/progress
   ```

   No hit again: repeat with the folder's parent, one level at a time, and stop at the first hit, which is the nearest owner (for `TextInput/Actions/CopyAction.php` it is `TextInput/`, in `docs/progress/forms/text-input.md`).
4. **Read the owner's whole `## Surface` table and find the row that covers each name.** A grep for the method is not enough: a row names one method (`rows()` / `getRows()`), several, a trait (`CanBeAutocapitalized`) or a capability ("Length constraints", "Read-only (`CanBeReadOnly`)"). A row in a component's file that only links a trait's own file (`has-step.md`) is a pointer, and the status that counts is the row in the owner's file.
5. **Keep a name only when its row is `done`.** For `in progress`, read the row's entry under `## Details` and keep the part it says works. Drop a `todo`, `blocked` or `skipped` name, and never mention it on the page. A name that no row covers (its file's table can end with a `_rest not audited yet_` row) is not owed yet: write nothing for it and report it under "Names left" with "no trail row".
6. **Read every entry the kept rows link in their Detail cell,** because behavior that is easy to get wrong is written there, and so are the other methods a name works with (the `numeric()` row links how it sets `step()`). Those methods belong to the same section when their home is this page. Take from a `diverges` entry what the code does, never the comparison.
7. **Open each method and follow its value to where it acts** (a validation constraint, an attribute in the template under `packages/<package>/templates/`), because the trail describes and the code decides. A done name whose value lands beside it there (the `step` attribute beside `min` and `max`) joins the section in a docs pass when its home is this page; inside a feature change it stays out, because the unit there is the change's names.

## 2. Find each name's home page

1. **Grep for the name first:** `grep -rnF 'minValue(' docs/public --include='*.md'`. A page that already explains it, rather than only calling it in an example or naming it in a row that links its home, is its home, and you update that section.
2. **A method the class itself declares** lives on the class's page, `docs/public/<package>/<class-in-kebab-case>.md` (`TextInput`: `forms/text-input.md`), or on the page that already documents the class (`grep -rlF '<Class>::make' docs/public`), unless the forms rule's "Homes" give it another (a field's constraint, such as `minValue()`, lives on Validation).
3. **A method a trait declares** depends on who composes the trait. List the composers with a pattern that also matches the qualified form (`use Concerns\<Trait>;`) and the form that opens a block (`use <Trait> {`):

   ```sh
   grep -rlE '^ +use ([A-Za-z]+\\)*<Trait>( \{|;)' packages/*/src
   ```

   The pattern matches the trait's short name, and several packages declare a trait of one name (`HasActions`, `HasLabel`), so keep a file only when its `use` import, or its own namespace when it imports none, leads to your trait's file.

   - one class: that class's page;
   - `Field`, or several fields: the home the "Homes" lines of `public-docs-forms.md` give it (Field features, Validation, the options family's lead page, each field page, or the Repeater page);
   - several classes of another kind, few or many, that share no base class declaring it: the concept's page when it exists, else the page of the most used of them, which is the one listed first in the sidebar when each of them has a page, and otherwise the more general component (`TextColumn` before `IconColumn`, a field before a table column). When that component has no page yet, the name has no home yet: never write its section on another page, because the home would move once that page is written, and report it under "Names left"; step 2.4's unlinked row still applies. Name your pick in the hand-back.
4. **What a name gets on a page that is not its home,** and where a closure-injection name (`$get`, `$state`, `$record`) goes, is in the "Give each name one home" line under "What the pages owe" in the writing rule: on a field page, a name whose home is Field features or Validation gets nothing, since the page's feature tags link its section. Before you link a name to its home, check with step 2.1's grep that the home explains it. A name whose home does not explain it yet is still named, without the link, and you report it under "Names left" as "home page lacks its section".

## 3. Write the section

Write the parts in this order.

1. **Placement,** by the "Order sections" line under "Page shape" in the writing rule. A section whose names need another section's names (value bounds need the numeric kind of input) is set by fewer applications than that section, so it goes after it. No page has a `## More options` section.
2. **Heading and subject sentence,** by "Page shape" in the writing rule. The sentence names the methods and says what they change for the user.
3. **Behavior,** in one to three sentences: what the browser receives and what your server checks, each verified in step 1.7. What a section leaves out is in the "Stop a section" line under "Page shape" in the writing rule.
4. **The example file,** at `docs/public/<package>/<topic>/<capability>.php`. `ls` the page's example folder and copy the shape of a neighbor. Write it by the examples rule (`public-docs-examples.md`): what it calls, what it names, its closures and its layout. Give the tag `submit` by the "Add `submit`" line in `public-docs.md`, or `no-preview` by the "Show PHP" line under "Examples" in the writing rule, and import every icon the example draws.
5. **The sentence before the tag,** by the "Make the last sentence" line under "Examples" in the writing rule: "The quantity must lie between 1 and 20, and a value outside the bounds shows a message beneath the field when the form is submitted." With `submit`, it says what your code receives: "Submit `ada_l` with spaces around it as the username, and your code receives `'ada_l'`."
6. **The sentence after the tag,** only when the "Say in the sentence after an example" line under "Examples" in the writing rule asks for one.
7. **The section's rarer names,** after its main example and before the next heading: an example of its own for each name a preview can show, with the sentence before it saying what the user sees (mirror methods share one: show one, name the other in that sentence), then a closing table with the columns `Method` and `What it does` for the names no preview can show, as the "Give every section one main example" line in the writing rule lists them, and a `no-preview` example for one whose call no row fits. A name that fits no section of the page gets a section of its own.
8. **Stop there,** by the "Stop a section" and "End a page" lines under "Page shape" in the writing rule.

## 4. Self-check

Run the script on every page you changed, whole and as it is. Each hit is read, never fixed blindly: the script finds candidates, and the rule line decides.

```sh
bash .claude/skills/docs-section/self-check.sh docs/public/<package>/<topic>.md
```

- **The voice checks skip text in double quotes, a quoted message of the application;** a hit inside inline code or a fenced block is no finding either.
- **`below` or `above` is a finding when it points at an example, a preview or another part of the page;** where it places something on the user's screen, keep it or write "beneath".
- **A line over 25 words** holds a sentence to split, or two sentences that each need a line of their own.
- **The script reads the page only,** so read the example file yourself for `foo`, `bar` and `test` names.
- **Most of "Page shape" and "Voice" is beyond a grep,** so reread the section once against those two groups: its first sentence names its subject, and an instruction opens with its verb.

## 5. Check the page

1. Run `composer format`, then `composer docs:check`, which must end with `Checked <n> pages.`; a failure names the tag, the example file, the page for its frontmatter, or `navigation.yaml` for the list.
2. Run the `browser-pass` skill on the page, and try in the preview each thing the section says happens.
3. Report a check you did not run as not run, with the reason, never as passed.

## 6. Fix stale mentions

Grep every name of the unit across pages and example files: `grep -rnF '<name>(' docs/public`.

- **A sentence or an example the change made false:** fix it in the same change.
- **A row or a mention on another page that lacks the link to the section you wrote:** add the link.
- **A second explanation of the name on a page that is not its home:** report it, and leave that page's wording alone.

## Hand back

Fill in every line; write "none" where a line has nothing.

```text
Entry: feature change | docs pass
Target: <capability or page>
Page: <path>, updated | created | missing (nothing written)
Names owed: <name>: <trail file>, row "<its Feature cell>", <status>
Names covered: <name>: section "<heading>", main example | own example | closing-table row; tag | used in an example only
Names left: <name>: home page <path> does not exist | home page lacks its section | row is <status> | no trail row | a further run of this page
Not owed: <name>: getter | internal | framework hook | restyling name
Checks: self-check script: <hits read, what changed>; composer docs:check: <its last line>; browser pass: <what you saw in each preview> | not run: <why>
Stale mentions: <file>: <what changed>
Decisions: <each place a rule or this skill did not settle, and what you chose>
```

## Component page skeleton

```markdown
---
title: <The component's name in words, in sentence case>
description: <One line on what the component is for.>
component: <On a field page, its class, such as Sylament\Forms\Components\Select.>
---

`<Class>` is <what the component is>, and the <package> package (`sylament/<package>`) provides it.
Create one with `<Class>::make()` and <what its argument names>.
<What the smallest example sets and what the user sees.>

<Example name="<package>/<topic>/simple" />

## <Gerund phrase holding the capability's own word>

<Subject sentence, behavior, the sentence before the tag.>

<Example name="<package>/<topic>/<capability>" />

<The sentence before a rarer name's example: what it sets and what the user sees.>

<Example name="<package>/<topic>/<rarer-capability>" />

| Method | What it does |
| --- | --- |
| `<method no preview can show>()` | <One clause.> |
```
