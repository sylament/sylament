---
paths:
  - "/docs/public/**/*.md"
description: Which page of the public docs each name lives on, and what a page that is not its home gives it.
---
# Public docs homes

Each name a page owes (`public-docs-writing.md`) has one home, the page that explains it; the forms pages bind these lines in `public-docs-forms.md`.

- **Give each name one home and explain it only there: another page names it in the section it fits, linked to its home once the home explains it, and any page may use it in an example,** because the copy nobody updates is the one that goes stale.
- **Home a name one class declares on that class's page,** because a developer looks for a method where its class is documented.
- **Home a name every component of a kind has (its base class declares it, as `Field` does) or several components of the kind share through a trait on the kind's features page,** because a developer of any component looks for it in one place.
- **Home a name that serves one task across components (constraints, a grid placement, a state hook) on that task's concept page, unless a kind declares it in a trait of its own (a filter's `columnSpan()`), which homes it like its other names,** because a developer looks for every name of a task in one place.
- **Home the names a closure receives (`$get`, `$state`, `$record`) on Utility injection (`support/utility-injection.md`), one set per context, shown under a section whose example passes a closure by a `<UtilityInjection>` tag, a single method's names (`$search`, `$data`) as its extra; a context or method `docs/public/utility-injection.yaml` lacks gets its set or extras there first,** because a developer needs them where the closure is written, and one definition per set cannot drift.
- **Home a family of names whose examples need one kind of component (the options family) on its most used component's page, and a name that acts only inside another component (a field inside a repeater) on that component's page,** because their examples need that component.
- **Home the cases of an enum an application passes to one method (`GridDirection::Row`) in that method's section, and an interface an application implements on its enums (`HasLabel`, `HasDescription`) on Enums (`support/enums.md`), named in the section of each method that reads it,** because the cases matter only to that method, and one interface serves every component that reads it.
- **Keep a name that behaves differently per component on each component's page,** because one shared section would fill with "on Select, it instead" sentences.
- **Home a name that components of several kinds share through one trait on its concept's page (`color()` on Colors, `icon()` on Icons) when one is owed, else on the page of the most used component that has it, and treat a same-named method of another trait (a filter's `label()`) as a name of its own, never linked to the other's section,** because no kind's page owns it, and two traits can behave differently under one name.
- **Home a console command on the page of what it makes or sets up (`make:sylament-resource` on Resources, its options in an `Option | What it does` table; `sylament:install`, `sylament:check` and MakerBundle's setup on Installation), a `<twig:>` tag and its props on the page of what it displays (the notifications host), a config key or a global Twig function in the section of the task it serves (`sylament.colors` on Colors), a panel method that registers a kind of class (`discoverResources()`) on that kind's page, and one that styles the panel (`colors()`, `icons()`, `theme()`, `font()`, `darkMode()`) on its Styling page,** because a developer looks for it beside what it concerns.
- **Link a name's section with its anchor (`fields.md#adding-affixes`) when the link is for one name or feature, and the page alone otherwise,** because the developer then lands on the answer, and `DocumentationFilesTest` fails on an anchor no heading has.
- **Rename a heading, or move a page or an example file, only with every link and path to it: grep its anchor or path in `docs/public/`, `apps/website/src/Page/FieldFeatures.php`, `apps/website/bin/smoke`, `rector.php` and `tests/`,** because the compile checks no anchor, and the section map, the smoke, Rector's skips and some tests name pages and example files.

Background: `docs/internals/website.md`, "Why a name has one home, and getters are not owed" and "Why a kind's shared names have one page".
