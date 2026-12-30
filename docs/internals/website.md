# The website

Why the public docs' pages are written as they are, why the docs are a PHP compiler in front of a replaceable Starlight shell, why its pages are served from Cloudflare in front of a stateless PHP backend, and why each part works as it does. The owner's one-time steps are in [Operating the site](#operating-the-site). The rules an author follows are the `.claude/rules/public-docs*.md` files, which the `docs-section` skill lists with the pages each covers, the rules for the compiler and the shell are in `.claude/rules/website/compiler.md`, and those for the server in `.claude/rules/website/server.md`.

## What the docs have to do

The docs live in this repository, in `docs/public/`, so the change that alters a feature also changes the section that documents it, and the rendered site is where they are read.
Every documented API shows its code beside the result Sylament renders from that same code: no screenshots, and no second copy of the code that could drift from what the preview shows.
A reader can try each example: type into a field and see validation, sort and search a table, open an action's modal and confirm it, so what a browser cannot do alone runs against a real Sylament backend.
A broken page or example has to fail `composer test`, before merge, not in a site build after it.

## Why the pages are written for Symfony developers, and Filament has one page

The pages address a Symfony developer who builds an application with Sylament: someone who knows Symfony, Twig and Doctrine and may never have opened Filament.
A page therefore defines Sylament's own terms where it first uses them and links to Symfony's, Twig's or Doctrine's documentation for what those projects own, which is the split Astro's writing guide makes for the tools Astro builds on.
A new page whose subject is such a term (a resource, a panel) is linked from the term's first use on every other page, because that use is where its reader lacks the definition.
A comparison with Filament teaches that developer nothing, and a sentence that explains a feature by its difference from Filament can only be read by someone who knows the other side.
The projects that serve readers arriving from another tool keep that material on a page of its own, as Astro's migration guides and Pest's guide for PHPUnit users do, so Filament is named on one page, and a developer who comes from it finds everything in one place.
That page is not a section of the introduction, because the introduction is the page every Symfony developer reads, and a section there would put Filament in front of exactly the developers the pages are written for; one sentence of the introduction links to it instead.
A page names the real owner of a thing for the same reason: the color palettes are Tailwind's, and saying so tells a Symfony developer where their values come from.

No page says what Sylament lacks or what is planned.
Google's developer style guide and GitLab's documentation style guide both rule out writing about future features, because the sentence turns false as soon as the plan changes, and no release exists whose number a note could name.
A generated list of what is still to do would be a list of Filament's surface by construction, since the port trail's rows are Filament's classes, so the trail stays the backlog and the pages say what Sylament has.
Sylament's release status is stated once, by the compiler: a banner on every page and a line in each Markdown copy and in `llms.txt`, because a developer arrives from a search on any page, and a status sentence on a page turns false at the release and would have to be found page by page, where one constant is one deletion.
No page names a version or a stability step for the same reason, so Installation keeps no `minimum-stability` step: its commands fail until the first tag, which the owner accepted, since nobody is expected to find Sylament before it.
The banner is Starlight's own `banner` frontmatter key, which the compiler writes beside the page's other keys, so the shell needs no code for it.

## Why the introduction explains Sylament and lists its packages

The introduction is the page a newcomer reads to decide whether to adopt Sylament, before choosing any other page, so it says what Sylament is, how it works and which projects it builds on, each linked to its own documentation for a developer who has not used Live Components or Stimulus.
It says when Sylament's design fits and where it fits less, since every interaction is a server round trip, and never names a missing feature, for the reason above.
It explains the choice between a panel and Sylament without one before any command, because a developer makes that choice first and the installation splits on it.
It has no code: a decision to adopt is not made from a fragment of a form, and the Quickstart shows the first one.
It lists the packages, not the pages: a list of every page repeats the sidebar and grows with each page, while a line per package, with what an application builds with it and its Composer name, explains how Sylament is split, which a developer without a panel needs.
A guide gets one line per folder (Live Components, Styling, Customization), never one per page, because the sidebar lists each folder's pages and the introduction lists how Sylament is split.
A package with code but no page keeps its line unlinked, with no marker, and gains the link with its first page, as `infolists` does; `widgets` gets no line until it has code, because a line would describe what its empty bundle does not do.
A package overview's first sentence holds the same two facts, and its list of pages follows the sidebar under a heading that names what it lists; that list takes no example, because it explains no name a preview could show.
Support has no overview either: its pages explain what every package shares (the values a closure receives, enums, text, global settings) and the tags of its Twig components, none of which an application builds alone, so the introduction's Support line links its first page.
A package of one page, such as notifications, whose application builds one class and writes one tag, has no overview, because the overview would list that one page and repeat its opening.
Other pages link the component page, so their links stay put when a second page joins and the overview is written then, while a single page at the overview's path would split and move every anchor.

## Why the Quickstart reads as it does

The Quickstart follows the shape research found in the quickstarts developers finish: about 600 words, the install command near the top, and a working result before any explanation, so its content is one form on one page, rendered, validated and submitted.
It builds a page of a panel, because that path asks the developer to write one file, where a Live Component of their own needs its class, its template, a route and an edit of the layout for the stylesheet and the notifications tag, and because a previewed page example lets the developer try the result in the docs.
A page of your own draws no `<form>`, so an empty submit shows the server's messages, where a form of the developer's own first shows the browser's.
Its form stores nothing, so the new application's default database, which is not running, is never opened.
It writes the page by hand rather than with `make:sylament-page`, because the maker's template fills `page_content` with a comment that replaces the content schema, as Filament's maker view does, so a form added to a maker-made page draws nothing.
Its task headings are gerund phrases like every other page's, `## Installing Sylament` and `## Checking the result` in place of the research's imperatives.

## Why Installation, Coming from Filament and the forms overview read as they do

Installation's requirements list what the developer's application must have, not what Composer installs, because a developer checks a requirements list against the application they have; a minimum version is checked against the packages' constraints, and DoctrineBundle stays on the list without a clause, since no package requires it, so Composer never names it, while resources, `relationship()` and `unique()` throw without it.
The install splits into two sections, with a panel and without one, rather than two tabs, because the two are different procedures, each needs an anchor the introduction links, and the Markdown copy has no tabs.
The path without a panel requires the packages its section uses, `sylament/forms`, `sylament/tables` and `sylament/notifications`, and never `sylament/panels`, because `sylament:install` lives in support, which each of them requires, and an application should hold only the packages it renders.
The page shows what `sylament:install --panels` creates, the routes file and the provider in full, and leaves discovery to the panels pages, where pages and resources are introduced.
Its access section shows only the `access_control` rule that closes a panel and links Authentication for the firewall, the login page and the rules that page needs, because a developer who has just installed a panel must not leave it open, while signing users in is a task of its own.
The panel's rule needs no second one for the live requests, because every save and action of a page is a request under that page's path ([live-route.md](../progress/panels/live-route.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules)), where a prefix-shaped rule holds; a rule on `^/_components` covers only an application's own live components, so the section says in a sentence that the panel's rule misses them and links Authentication for the fix.

Coming from Filament lists no maker: a developer finds them with `bin/console list make`, and each maker belongs on the page of what it makes; an "Artisan → MakerBundle" row was weighed and dropped for that reason.
A page of its own for the makers was weighed and dropped for the same reason: a developer reaches for `make:sylament-resource` while reading about resources, and a list of commands would explain each class a second time; the commands that set up an application (`sylament:install`, `sylament:check`, MakerBundle's own setup) belong on Installation, and a panel's discovery method on the page of what it registers (`discoverPages()` on Pages, `discoverResources()` on Resources), because a reader of Resources must learn how a resource is found without reading Pages first.
Its namespace bullet states the moves an application's imports meet, with their exceptions, rather than "among them", which leaves a developer guessing which import changes.

The forms overview names each place a form lives in one sentence with a link, and shows no host's code, because a host's example is its whole class, four of them would end the overview's one screen, and each host's page holds its setup.

A read-only field's page carries a warning, because a crafted request changed a `readOnly()` field's value in a test request and the form kept the new value, while a disabled field's value never reached the state.

Select defines its dropdown control in its opening, because sections from the placeholder on speak of it, and its relationship sections follow the multiple and search sections whose names they use.

## Why a name has one home, and getters are not owed

A page owes every name an application developer types to build with Sylament, because a name no page shows can only be found by reading the source.
It owes the name once its trail row is done, because a developer takes a page as a promise and an unfinished behavior cannot keep one.

Each name is explained on one page, the page of the class or concept that declares it, and every other page links there.
Django's guide for documentation writers asks for the same thing, a link to the reference in place of a second copy, because the copy nobody updates is the one that goes stale.
A closure-injection name that every closure of a context receives (`$get`, `$set`, `$state`, `$record`) is defined once, in its context's set on Utility injection, and a section whose example passes a closure shows that set through a `<UtilityInjection>` tag, collapsed on the site and a plain table in the Markdown copy, because a developer needs the names where the closure is written, as Filament's docs show them, and a set defined once, its names checked against the resolver by a test, cannot drift the way copies would.
The tag sits only under a section whose example passes a closure, not after every method that accepts one, since nearly every method does and a table after each would bury the sections.
Utility injection itself shows every set in one section that holds only the tags, with no example, because a set is a reference a developer opens from the section that links it, and a closure example per context would add nine previews that teach nothing the context's own pages do not.
A name that only one method's closure receives (`$search` for `getSearchResultsUsing()`, `$data` for `createOptionUsing()`) is that method's contract, which only its section can state, so it is an extra of that section's tag: `getOptionLabelFromRecordUsing()`'s `$record` is the related entity, not the form's record.
A method that components of several kinds share has no declaring page of its own, so its home is the page of its concept when one exists, and otherwise the page of the most used component that has it; the others name it in the section it fits, linked to its home, which keeps the method findable on each page without a second explanation.
Each prebuilt action (`CreateAction`, `EditAction`, `DeleteAction`…) has a page of its own, as Filament's docs give it one, because a developer looks for the action by its name and each has its own defaults; the hooks several of them compose (`using()`, `mutateRecordDataUsing()`, the lifecycle hooks, halting, the success notification) live once on the actions features page, each section naming the actions that have it, where Filament's docs repeat each hook on every action's page, which the one-home rule rules out.
The icon names that actions, notifications, sections and tabs share (`icon()`, `iconColor()`, `iconSize()`, `iconPosition()`) have such a concept page, Icons under Styling beside Colors, which also holds the icon sets and the `sylament.icons` key, so an action's icon is never explained on a column's page.
The icon aliases live there too, a table per package after `sylament.icons`, because a key whose values are named elsewhere is half a section, and replacing an icon is styling rather than overriding a component.
`$get` and `$set` are closure names, so `Get`'s and `Set`'s own methods (`string()`, `filled()`, `isAbsolute:`) live with them on Utility injection, the classes existing only to be injected.
Of `Color`'s statics, the palettes, `all()` and `generatePalette()` serve an application choosing a color and live on Colors, while the contrast maths (`calculateContrastRatio()`, `findShade()`) serves only a color policy of one's own, so it waits for that customization page.
A theme, the stylesheets a page links, the font and dark mode are Styling pages rather than Customization ones, because they change how every component looks through names a panel or a config key sets, while Customization holds the names used to override a component's markup and behavior.
An enum's cases matter only to the method that takes them, so `GridDirection::Row` lives in `gridDirection()`'s section, while an interface an application's enums implement (`HasLabel`, `HasDescription`) serves every component that reads it, so it lives on Enums and each section that reads it names it.
Enums gives each interface a section that names every component reading it and says what the component's own setting does to it (a field's `colors()` replaces the enum's whole map, a column's `color()` wins cell by cell), because a developer implementing the interface needs to know where it shows and what overrides it; each section's example declares an enum of its own (`PostVisibility`, `ReviewDecision`), since the feature lives in the enum's code and two example files cannot declare one class.
A home belongs to a declaration, not to a spelling: a filter's `label()` comes from a tables trait, not from `Field`, so it is explained on the filters' page and never linked to Field features, whose `label()` can behave differently.
A table column's `icon()`, `iconPosition()` and `color()` are such names too: tables' own traits give them per-cell maps (`icons()`, `colors()`) and the cell's `$state`, so the column pages explain them and link Icons and Colors only for the icon and color names they take. The same holds for a task's names: a filter's `columnSpan()` places a filter in the filters form through tables' own trait, and its example needs a filtered table, so it lives on the filters' page, not on Layout.
A panel method that styles the panel (`colors()`, `icons()`, `theme()`, `font()`, `darkMode()`) lives on its Styling page, not with the panel's other methods on the panel-configuration page, because a developer changing a color looks where colors are explained, and the application-wide way to do the same (`sylament.colors`) is explained in the same section.
What any label, description or heading takes beside a string (a translatable message, a `Markup`, a `template()`) is explained once, on Text in the Support group, because the writing rule names no signature's types per method, so without that page nothing would say that a label can be translated or rendered from a template.
The names that the components of one kind share are the exception, for the reasons in [Why a kind's shared names have one page](#why-a-kinds-shared-names-have-one-page).
Another page may still use the name in an example, since an example shows where a feature fits and explains nothing.
A section that sits on a page other than its home, because its home has not been written, stays there until a docs pass writes that page: moving it nowhere would leave its names on no page at all.

What the pages name is what developers come to rely on, which is also how Symfony UX defines the public surface of Live Components, so the choice of what a page names is deliberate.
A setter that only `make()` calls with its argument (a filter's `name()`) is no name either: the developer types the value in `make()`, whose sentence says what it names.
A getter reads back what a fluent method set; an application configures a component and Sylament's templates read it, so a page that listed getters would name twice as much and show nothing more that a developer types to build.
A method an application overrides in a class it extends, such as a page's `getHeaderActions()`, is typed by the developer and is owed whatever its prefix.
Which methods an application overrides is the seam definition of the stability rules (`docs/internals/stability.md`), so a page owes what the promise covers and no more: a class like `Resource` has some fifty overridable methods, and its machinery, which is no seam, belongs under `@internal`, not on a page.
The seam test is written for protected methods and leaves a public one undecided, so a public method of such a class is owed on cues the class itself carries: its maker's stub writes it, its docblock or an exception asks for an override, or it reads a property a subclass sets, which an example names beside the property; any other public method, save one an application calls (`getUrl()`), is a framework hook the panel calls (`hasPage()`).
A component an application subclasses only to change its behavior (a filter's `getDefaultName()`) is overridden, not configured, so those methods go to the customization pages with the other override names.
`@internal` members carry no promise at all.
The names an application uses to restyle or override a component (blocks, partial paths, `sy-` classes, render hooks, controller identifiers, browser events) are promised names with a different reader, the developer who customizes, and they get pages of their own so that a component page stays the length of what most applications need.

## Why a kind's shared names have one page

A component inherits most of its names from its kind's base class and shares many of the rest with a few siblings through traits: a form field from `Field`, a table column from `Column`, a filter from `BaseFilter`, an action from `Action`.
Form fields met the problem first, and the answer below became the rule for every kind: a features page per kind holds what its components share, and a concept page holds a task that crosses them, so the homes do not depend on which component pages happen to exist.
Each component has a page of its own beside its kind's features page, a table column or a filter as much as a field or a prebuilt action, so a component's own names never wait for a sibling's page or move when one is written; one page for all of a kind's components was weighed and dropped for that reason.
Such a page takes its class's name as its title (`TextColumn` gives "Text column"), because the sidebar lists it beside the kind's features page; a class named after its kind (`Filter`) or a value object only its kind's page uses (`Indicator`) has a section on that page instead, since its page would fall short of one screen and repeat the features page's first example.

A form field inherits most of its names from `Field` and shares many of the rest with a few other fields through traits: affixes, read-only, trimming, a step, attributes on the input.
Homed on the most used component that has them, those names moved whenever a page was written, had no home while that component had no page, landed on Select for features that act only inside a repeater, and filled each other composer's page with a row per name (twelve for affixes alone).
Field features (`forms/fields.md`) holds them instead, one section per feature, each naming the fields that have it, and Validation (`forms/validation.md`) holds every constraint.
The page runs to about the size of the Select page, so it is neither thin nor a dump.
The alternatives lost on measurable points: the overview would grow from one screen into the longest forms page with two purposes, a page per feature would average eight lines and double the sidebar, and copies on every field page drift, as Filament's tags input shows by composing affixes its page never documents.
Mantine's input page and MUI's form control point to a shared base page the same way, and Diátaxis asks reference to follow the structure of the machinery, here the class tree.

Both pages open with a group of what every field has (`## Common features`, `## Common constraints`), a `###` per feature, and then give a `##` to each feature only some fields have, so the page's own outline tells a developer which sections apply to every field.
The group's first `###` carries the page's first example, with no example before the group, because a complete example already opens that `###` and an opening one would repeat it.
A field page shows its features as tags under its title: "Common features" and a tag per section of Field features its field has, then "Common constraints" and a tag per section of Validation, because a field's developer must learn that a feature exists without a row per name, and a list under the title is seen before the first example.
Nobody writes the tags: the page names its class in its `component` frontmatter, and the compiler maps the class's traits to sections through its section map, so a trait that gains a composer changes the tags of every field page it reaches with no page edit.
The compiler writes them into the page's frontmatter, and the shell's one component override, Starlight's `PageTitle`, renders them beneath the title and above the title block's rule, where Starlight renders no Markdown; a replaced shell renders the same data its own way or ignores it.
The Markdown copy carries the same tags as a line of links, because an AI agent reads no HTML.
A field page keeps both rows, because the tags are the only place it names the constraints it takes: Text input's page never mentions `minLength()` or `minValue()`, which live on Validation, so a row of features alone would hide that a text input has length limits and value bounds.
The tags take the site's outlined sticker look in the gray of inline code, with the common tag of each row outlined in the link color, so the page keeps one yellow, the current sidebar item.
A section only some fields have names them in its opening sentence, or, when more fields have it than lack it, names the ones that lack it ("Every Sylament field except `Hidden`, `KeyValue`, `Repeater` and `ViewField`"): the tags say which features a field has, on that field's page, while the opening says whether the developer's field has this one without opening each field page, and "Sylament" keeps it true for a custom field from `make:sylament-field`, which extends `Field` without the trait-composed names.
The fields a section names are a fact the code also holds, so `tests/Architecture/FieldFeaturesTest.php` derives them from it, and the first trait to gain a composer fails the suite until the section says so.
`disabled()`, `hidden()`, `visible()` and `default()` are declared by schemas for every component, and still have sections there, because a form developer looks for them among the field's features.
`live()` lives on Reactive fields instead, with `afterStateUpdated()` and the rest of what a change sets off, because a field is made live only for what reacts to it, and the example that shows it needs a second field to react.
Of the names every schema component has, one about the field itself (`id()`, `extraAttributes()`) belongs on Field features, one that places a component in a grid (`columnSpan()`) on the Layout page, and a state hook on Reactive fields (`afterStateUpdated()`) or Field lifecycle (`formatStateUsing()`), because a developer looks for each beside the grid or the state it changes; a concept page applies to every field, so it takes no tag.
Three kinds of names stay off the page: the options family on Select, since its examples need an option field and Select is the one most applications use, while the option names Select lacks (`descriptions()`, `gridDirection()`) live on Radio, the most used field that has them, and another option field's page names the family in one linked sentence (an Options page shared by the option fields was weighed and dropped, since it would spread a field's names over one more page); a name that behaves differently per field, since a shared section would fill with exceptions; and a name that acts only inside a repeater, which belongs to the Repeater page.
A constraint that only one field has (`FileUpload`'s `maxSize()`) stays on that field's page, as a kind of input such as `email()` does, because its example needs that field.
A features or concept page is never split, whatever its length: it exists to be the one place a developer looks for what every field can do or how to validate, and splitting it would scatter again the homes it gathered; Starlight's table of contents carries the length, and a section of it past one screen becomes a section per kind of name instead.
A split past about 250 lines, 20 sections or 20 previews was weighed and dropped: Field features already sits at that size, and Validation's owed constraint families would pass it at once.
A feature of a component page graduates to a page of its own once its section passes about one screen, because a long section buries the rest of the component; the component page itself has no length limit, because every section on it is its own component's.
A class an application extends (`Page`, `Resource`) has a page type of its own, because the application writes a subclass and never calls `make()`, so a component page's creation sentence and smallest example do not fit it; its opening shows the smallest subclass that renders.
A custom component, a field from `make:sylament-field` first, takes that type too, because the developer writes the subclass and its template; its opening shows the maker's class and template as `no-preview` examples a test keeps equal to the maker's output.
Every example of such a page is `no-preview`: the docs kernel registers no component class an example declares as a service, so `make()` cannot build it, and resolves no template an example ships, while a registry of example components was weighed and dropped as compiler machinery for one page per kind.
Support's `template()` and `templateData()`, which every view component has, live on the first such page, Custom fields, and the later ones link there, because a custom component is what a developer writes a template for; the global Twig functions a custom field's template uses live there too, while those that lay out child components wait for the custom schema component, and those that take a color policy for the customization pages.
A component page holding only `make()` is too thin to stand alone, so `DatePicker` and `TimePicker`, whose every name `DateTimePicker` declares, share Date-time picker's page, and `ViewField`, which adds no name to `Field`, is a section of Custom fields; `Hidden` keeps a page of its own, an opening with no section, because its one warning (the user can change the value) has no other home.
`FusedGroup` groups fields without being one, so its page under Fields takes no `component` key and no feature tags, which the compiler derives only for a `Field` subclass.
The other schema components (a section, a tab, a grid, a text) have the same names from the base `Component`, and Component features (`schemas/components.md`) is their features page, because on a component that holds others the names act on everything inside: a hidden section's fields are neither validated nor submitted, even one marked `dehydratedWhenHidden()`, and a disabled section's fields are left out of the state yet still validated.
Two other homes were weighed and dropped: sections on Layout would give the grid's page a second purpose, and links from each component page to Field features would explain the cascade on about ten pages and send a section's developer to sections about a field.
A schema component page has no feature tags, which the compiler derives only for a field, so its opening links Component features once instead.
`Tab` and `Step` throw outside their `Tabs` and `Wizard`, so their names live on those pages; `View` adds only `make()` to the template methods Custom fields homes, so it is a section of Custom schema components, as `ViewField` is of Custom fields; and `Grid` and `Group`, which add only `make()` too, keep a page each with an opening alone, because their argument, their default columns and when to choose each differ.
A `Schema`'s own names (`fill()`, `getState()`, `getData()`) live on Rendering a schema in a Live Component, where a developer calls them, and a panel page, which calls them the same way, links there.

`Table` declares some 150 names through 30 traits, each composed by `Table` alone, so the one-class line alone would make Table's page the longest of the docs, with a dozen purposes.
A table setting that serves a task crossing other classes lives on that task's page instead: the data source, pagination, search and sort on Records, beside `ArrayRecord`, `Paginator` and the values a `records()` closure receives; the filters' layout and form on Filters, beside what every filter has; grouping, summaries, the actions with the selection, and the column manager on theirs.
Table keeps what serves no such task, such as its heading, a row's link, the empty state, the record labels, reordering and the default formats.
The search and sort settings sit with the records because several of them do nothing on rows from outside Doctrine, which one page then says once.
Filters is a concept page in Validation's shape rather than a features page, because the table's filter settings belong to no filter, while a features page's section opens by naming the components that have it; its `## Common features` holds what every filter has.
A column's `color()` comes from `HasStateColor`, which takes the cell's state, not from the `HasColor` of an action or a section, so it lives on Column features and links Colors only for the values it takes; its `icon()` lives on each column's page, because on an `IconColumn` the icon is the cell, while on a `TextColumn` it sits beside the text.
`summarize()` lives on Summaries, though the column kind declares it, as Validation holds a field's constraints, because every example there needs it.
An editable column takes `options()`, `step()` and a toggle's colors from the field's traits and names them linked to the field's page, since a field comes before a column and a second explanation drifts; `ViewColumn` is a section of Custom columns, as `ViewField` and `View` are.
A custom filter has no page of its own, unlike a custom column: no maker or base class makes one, since it is a `Filter` with a form of its own, so its names (`form()`, `query()` reading `$data`, the indicators) are Filters' common features.
A sort closure receives its direction as `asc` or `desc`, which Doctrine deprecates in `addOrderBy()`, so the examples hand it through `SortDirections::from()`: a ternary over the global `SortDirection` enum is string matching an example should not hold, and once pasted into a namespaced class the bare enum name resolves in that namespace and fails at the first sort.

An action has the same split: Action features (`actions/actions.md`) holds what every action has under `## Common features`, and the hooks several prebuilt actions share (`using()`, `mutateRecordDataUsing()`) each in a section naming the actions that have it, because the closure names and the return rule differ per action, and one section shows them side by side.
An action's modal, its selected records and its host each have a page of their own (Modals, Bulk actions, Rendering actions in a Live Component), because each is one thing an action opens, reads or needs, and its examples need that thing; `close()`, which closes a modal or a notification, stays on Action features, since it acts in both.
An action's `color()` and `icon()` stay on Colors and Icons, since support's traits give them to several kinds.
A prebuilt action's page has no section unless the action has a name of its own, or a behavior a preview of its own shows: what a developer compares between `EditAction` and `DeleteAction` is their defaults and what their default step writes or refuses, so those open every page as prose in one order, and a section for the write would hold no example of its own.
Each page states the action's default name, because a test calls the action by it.
A bulk variant (`DeleteBulkAction`) has a page of its own though it declares no name, as every component has (`Grid`, `ToggleColumn`): it extends `BulkAction`, not its single action, and its failure toasts and its delete by key differ, so a section on its single action's page would fill with "on `DeleteBulkAction`, instead" sentences.
An action group shows in a schema's `Actions` row, because no example kind returns a group.

A panel has the table's split: a `Panel` setting that serves a task lives on that task's page (Authentication, Authorization, Account pages, User menu, Layout, Navigation, Global search, SPA mode, Plugins, and Styling for the styling methods), and Panel holds the rest, in Table's shape, because `panel()` receives the object as `table()` does, and one page would otherwise hold the setters of every trait `Panel` composes.
The sidebar names a `Page` and a `Resource` each declare live once, on Navigation: the two classes declare separate copies with one meaning, which differ only in four ways (static or instance getters, the default label, the active route, a resource's need for an index page), and a sentence each says so, where two explanations would drift.
A method that registers a kind of class, its DI tag and a resource's `getRelations()` live where that kind is documented, and the route names of a panel, its pages and its resources share one table on Panel, since they share one pattern.
Each resource page class (`ListRecords`, `CreateRecord`, `EditRecord`) has a page of its own, as every component and every prebuilt action has: an application extends each alone, and the create and edit pages run their hooks in different orders (create mutates its data before `beforeCreate()`, edit runs `beforeSave()` first), so one shared section would fill with "on the edit page, instead" sentences; one page for the three was weighed and dropped for that reason.
A panel provider is a `no-preview` example, because no example kind renders one, and its class is named per page so that no two pages declare one name.

## Why each Twig tag has a page of its own

Support's `<twig:SylamentSupport:*>` tags are a public API of their own, props and slots an application writes into its templates, and several render under more than one PHP component (a `Section` under a schema's `Section`, a button under an action and a file upload), so no PHP component's page owns one; each gets a page in a Twig components subgroup of Support, while `Icon` and `ThemeSwitcher` live on the Styling page of what they draw.
One page for every tag was weighed and dropped, since some dozen sections of props would pass any screen, and so was Customization, since an application writes these tags to build, not to override.
A tag's page follows a component page's shape, with props described in sentences and a `Prop | What it does` closing table, because a Twig preview renders with no context: a prop that takes a PHP object (a modal's `footerActions`) or works only in a Live Component (`submitHandler`) shows in a row or a `no-preview` example.
A page's title is the tag's name in words ("Section"), even where a schema component's page has the same title, because the sidebar and `llms.txt` list each under its group and the first sentence names the tag; a "tag" in every title was weighed and dropped as a repeated word under a label that says it already.
What runs an action on a click (an attribute spread with `live_action()` or `stimulus_action()`) passes through every clickable tag alike, so it is explained once, on Button, and the other pages link there.
An example writes a `true` prop bare (`disabled`), as HTML writes its boolean attributes, because Symfony UX passes a bare attribute as `true`; the shipped templates keep the colon form their own rule sets.
The events and classes an application writes to drive or compose a tag (`sy:open-modal`, `sy-dropdown-list`) live on its page, unlike the other events and `sy-` classes, which the customization pages keep, because a static page cannot open a modal or group a dropdown's items without them.
A Twig example opens a modal with an inline handler calling `window.dispatchEvent()`, because no Stimulus helper dispatches a window event and a modal rendered open would cover the docs page as it loads; the `window.` matters, since an inline handler's bare `dispatchEvent()` is its element's and a `CustomEvent` does not bubble.

## Why the customization pages list some names and leave others to a tool

The names an application uses to change what Sylament draws (blocks and partial paths, render hooks, `sy-` classes and `--sy-` tokens, controller identifiers and events, catalogue keys, color policies, a component's overridable methods) have a group of their own, a page per mechanism across the packages, because a developer who restyles or overrides learns one mechanism and then needs its names from every package, while a component's page serves a developer who builds with it.
Each page explains its mechanism in task sections, then lists its names in reference sections, a noun `##` per package or region whose opening sentence states what holds for every row, because the scope a render hook receives or the variables a block sees is one fact for a whole table, which a column would repeat on every row.
A kind is listed whole when no tool on an installed application shows both the name and where it applies: no command lists the render-hook positions, and an empty position is invisible; `debug:twig` names a template's file but not its blocks, and the table partial runs past a thousand lines.
A kind a tool shows is taught by its scheme and a selection: the browser's inspector shows every element's `sy-` classes, and `debug:translation` lists every catalogue key with its English, so the classes page names each component's root classes, the state and scoping classes, and the translations page the domains and the texts most applications change; a full list would have added some 900 table lines, a third of them English text the stability promise keeps Internal.
A name a page leaves to its tool is still promised by the stability tiers, so the page names the tool and the scheme in the section's opening rather than dropping the names silently.
The props of a tag only a shipped template writes (the tables' search field, the column manager) appear as names in their template's blocks section, because an application meets them only as variables when it overrides a block, while the props of a tag it writes or replaces (a layout of its own, the page header) get the `Prop | What it does` table every tag has.
Every example that overrides a template, registers a hook or replaces a component or a policy is code only, and a stylesheet a CSS fence, because the docs kernel would apply such a change to every preview of the site; the few Twig previews show what a page can honestly show inline (a token set on a wrapper, a sortable list, the clipboard copy).
`CustomizationReferenceTest` keeps the lists in step with the code, since nothing else ties a public table to the templates: it compares, both ways, the backticked first column of each `Constant`, `Block`, `Identifier` and `Live action` table, and the inline tokens of CSS classes and tokens, with each render-hook class's constants, the blocks each package's templates declare, the identifiers StimulusBundle derives from each `assets/package.json`, the `#[LiveAction]` methods and the `:root` tokens of `core.css`, and it checks one way that every class and key the selection names still exists.
It checks names only, never the text beside them, a block's placement finer than its package, or the tables of props, variables, events and types.
A render hook's `$data` and `$scopes` are explained on Render hooks rather than in a `<UtilityInjection>` set, because the view manager hands them to the closure directly and no resolver passes them for the data file's test to drive.

## Why every name lives in its feature's section

A page has no table of leftover options at its end: each name sits in the section of the feature it belongs to, because a developer looks for a name beside the feature it changes, and a table at the end of a page collects names from every feature into one list that a developer reading a section never reaches.
A rarer name gets an example of its own after its section's main one, because a developer tries a name in its preview, and a name with a preview shows what it does faster than a sentence; two mirror methods, such as `prefixAction()` and `suffixAction()`, share one, since the second preview would show nothing new.
The table's first column names what its rows are, `Method`, `Option`, `Prop` or `Function`, a Twig test or filter written as it is typed, because one header for every kind of name reads wrong on a page of props or Twig functions.
Only a name no preview can show becomes a row of a small table that ends its section: one that acts only when the form creates, edits or views a record, a timing, an action the docs host cannot run, or a name with no visible effect.
A previewable name the blog cannot show yet adds a property to a blog entity, such as the `bool` a ternary filter filters by, rather than losing its preview to a table row, because a property only the docs read costs less than a name a developer cannot try, and the seeded ids stay fixed.
An argument is no name of its own: a sentence describes it, as Select's `boolean()` labels are, because an example per argument multiplies files for a fact one sentence carries.
A section says when one of its names cancels another (`inline()` drops `columns()`), though it never notes what a method does not do, because a developer who sets both sees one vanish with no message.

## Why a section lands with its change, and a new page waits

Google's documentation guide asks for the documentation change in the same change as the code, and Django asks a feature's patch to contain its documentation, because documentation that trails the code drifts from it and nothing fails when it does.
A section is small, can be checked against the diff that caused it, and is the unit the `docs-section` skill writes, so a change that adds, changes or removes a name an application developer types updates that name's section when its page exists.
A new page is a different job: it needs a place in the tree, an opening, a first example and a browser pass, and its shape decides where the names of several later changes go.
It is therefore written in a docs pass, and a feature whose page does not exist yet lands without one instead of creating a page as a by-product.

## Why a docs pass with several writers works over skeletons

A docs pass that writes a package's pages at once splits them among writers, one page each, under a lead.
Each writer would otherwise place a name on a page another writer is still deciding, so the lead first fixes every name's home page and heading in a home table, reviewed before anyone writes, and gives each page a skeleton of its frontmatter and headings.
A skeleton compiles and passes the link check, so a writer links the heading of a page still being written, and a link to a page a later pass writes waits in a ledger until that page lands.
A writer edits only its own page and example folder and never compiles: `composer format` rewrites the whole tree and `docs:check` compiles every page, so either would act on the other writers' half-written pages, and a change a shared file needs comes back as text for the lead to apply once.
A batch commits its pages with only their lines of the navigation list, staged as a file of their own, because the list holds every skeleton's line and a skeleton is never published.

## Why the order is a list

Starlight can generate a sidebar group from a folder, and it sorts the pages of that folder by file id, which is alphabetical, while a package's pages are meant to run from its overview through its concept pages and its components, the most used first, to its testing page.
Starlight's own way to change that order is a `sidebar.order` number in each page's frontmatter, which would put a Starlight key into every page and spread one order over as many files as there are pages.
The order is content: which package comes first, and which of its components most applications reach for, is a decision about the docs and not about how a shell presents them.
It therefore lives with the pages, in `docs/public/navigation.yaml`, as one list that the change adding a page edits and a reviewer reads whole.
The compiler reads the list and writes its order twice, to `sidebar.json`, which the shell reads and hands to Starlight unchanged, and to `llms.txt`, so the sidebar and the index an AI agent reads cannot disagree, and a replaced shell would receive the same order.
The list is checked in `composer test`, through `docs:check`: the compile fails on a page the list lacks, on a listed page that has no file, on a page listed twice and on a group without pages, where an order kept in the shell's configuration would be read by the site build alone.
A sidebar entry names its page by slug and carries no label, so Starlight labels it with the page's title, and the list holds no second copy of a title.
A package's overview is the one exception: inside its group, whose label is the package's name, the compiler labels it Overview, because its title is that same name and the sidebar would read "Forms > Forms"; the title still heads the page, the tab, search and `llms.txt`.
`llms.txt` writes the pages that stand outside a group first, under one heading, so the compile also refuses such a page after a group: the sidebar would show it where it is listed, and `llms.txt` before every group.
A group without pages is refused, and a folder is created only with its first page, because an empty group in a sidebar promises pages that do not exist.
Every group and subgroup is written collapsed, and Starlight opens the one holding the current page, because with a page per component the open groups ran to some sixty entries, so a developer scrolled past every package to reach the one they were reading.

Inside a package's group, the page of the object every other page configures (`Table`) follows the overview, because a developer meets it first, then the concept pages come, and the pages of one component kind sit in a subgroup, its features page first and its custom-component page last, after a page that groups the kind's components, because Forms will hold some twenty fields, and a flat group would bury Validation and the other concept pages beneath them.
Live Components follows Panels, because the two are the ways to host Sylament's components, and a developer chooses one before reading any package.
The names an application uses to restyle or override a component get a Customization group after Styling, a page per mechanism across packages (such as templates, render hooks or `sy-` classes and tokens), because a developer who customizes looks up how a mechanism works, and it works the same in every package; a page per package would repeat that explanation in each.
The pages every package leans on (Utility injection for what a closure receives, Enums for `HasLabel` and its siblings, Text for what a label takes beside a string, Global settings for `configureUsing()`), ordered from the most used, sit in a Support group like any package's pages, because the support package declares every name they explain, so the home of a name stays the package that declares it and no folder of a new kind is needed.
A kind gets its subgroup once it has a page beside its features page, since a subgroup of one page costs a click and helps nobody find anything.
A subgroup holds pages only, one level deep, which Starlight's sidebar nests as it is given.
`llms.txt` writes it as an item of its group's list with its pages one level in, so a page listed after it, such as a testing page, still reads as the group's, where a heading of its own would claim that page.

## Why headings are gerund or noun phrases

A heading is read alone, in the sidebar, in a search result and by an AI retriever that matches a question against heading text, so it holds the feature's own word and is never a generic label such as "Usage".
That word is one of its main method's name (`placeholder()` gives "Setting the placeholder", not "Setting the empty option"), because only the code fixes it, so two writers pick the same heading and anchor, and a developer searches for the word they type.
Every guide that prescribes a heading's form separates sections that show how to do something from sections that define or list, and none heads a definition with a task.
For the task sections the guides disagree on the verb: Google's developer style guide and Diátaxis prefer the infinitive or the imperative, while GitHub's content model requires the gerund and Symfony's own documentation uses it ("Creating Form Classes", "Rendering Forms").
The gerund was chosen because the pages are written for Symfony developers, who read that form in Symfony's documentation, and because Google's objection to it is translation, which pages published in English only do not have.
A section that defines or lists takes a noun phrase, and all headings are in sentence case, as Google's guide prescribes.

## Why a page never points at its preview

The compiler writes every page a second time as Markdown, with each example's code in place of its preview, and `llms.txt` lists those copies, because coding agents ask for Markdown and often read a single section picked for one question.
The copy holds no preview, so "the preview below" points at nothing there, and a sentence that tells the developer to try something without saying what happens leaves an agent, and a developer who only reads, without the result.
The sentence before an example therefore says what the example shows and what the user sees, in words that survive without the preview, and no sentence uses "below", "above" or "as shown".
Cloudflare's style guide for AI consumption asks for the same thing: the answer belongs in the main flow of the text.
The word "preview" itself is not banned, since a page must still say where a preview differs from an application, for lack of a stored upload or a signed-in user, or for what its host sets without showing it, such as the fixture entity a `record` attribute binds; a developer would otherwise take the preview's no-op or its host's setup for the behavior.
A section opens with a sentence that names its subject for the same reason: read alone, "it" has nothing to refer to.

## Why examples are written as they are

An example is copied as it stands and often read before the sentences around it, so a developer must understand it at first glance.
A constant value of a class an application extends is set through its property, the shortest correct form, and the getter that reads it is named for a computed value.
Getters throughout would take four times the lines for constants and hide a trap: `Page::getNavigationLabel()` is static and reads `$title`, so a page that overrides only `getTitle()` leaves its sidebar entry on the humanized class name.
A closure shows the feature's contract and hands the work to a named method, because plumbing only the docs need, such as filtering a constant array by hand, buries the contract the section teaches.
A service reaches an example through its class's constructor and `$this`, because the `Invoker` refuses a private service and an application's repositories are private, so a closure parameter typed with one throws once copied; `static` would take `$this` away, so closures carry none.
An example that holds a service is therefore the resource class an application writes, with the repository in its constructor and `form()` inline, never a separate form class, which Sylament does not have (`Resource.stub` writes `form()` inline), so the docs would invent the pattern and still need the resource that calls it.
A closure parameter is typed as the component passes it, because the `Invoker` calls closures from a `strict_types` file, where a narrower type turns a value the component does pass into a `TypeError`.
One component is returned bare and several as a list, because the compile needs one value, and the page shows a list's components one after another, without its brackets and commas, so a component reads the same alone or beside others.
The brackets told a developer nothing about where the components go, which only `components([...])` on a resource shows, and cost two lines and an indent level against the 80-character line; the price is that the shown code of several components is no longer one PHP expression, so pasting them into a list needs the commas back, and keeping trailing commas instead would give a single component and several two shapes again.
An example prefers its section's names over other features' calls without a strict limit: a `label()` that spells an acronym or a kind of input that keeps a field realistic can stay, so the rule guides an author rather than forbids.

Every call on a fluent builder gets its own line and a nested array one entry per line, because a developer scans an example downward, one setting per line, and the column is narrow: a code block shows at most 87 characters, in a window 1,600 pixels wide or more, and fewer on a laptop, where the page's outline takes room (79 at 1,400 pixels, 65 at 1,280), so a line stays within the 80 characters Google's style guide sets for code samples.
No check enforces the chain layout.
A translatable text is made with Symfony's `t()` function rather than `new TranslatableMessage()`, the shorter form Symfony's translation documentation shows.
A template wires a live action or a Stimulus controller through Symfony UX's Twig helpers (`live_action()`, `stimulus_controller()`, `stimulus_action()`), never through `data-` attributes written by hand, because the helpers are what UX documents, and they keep the attributes' encoding in step with the UX release an application runs.
A file a command writes, such as the panel provider of `sylament:install`, is shown exactly as the command writes it, its long lines included, and the command's test compares the two (`PanelInstallerTest`, `MakePanelCommandTest`), because a shown copy of generated output drifts silently when the stub changes; Rector skips, for each such file, the one rule that would rewrite it.
PHP-CS-Fixer has no fixer that splits a chain, and Symplify's `MethodChainingNewlineFixer` does not fit: it skips a chain that starts at a static call (`TextInput::make('website')->url()`) or a variable (`$schema->components()`), splits chains the rule keeps (`$this->users->find($id)->getName()`), and runs only inside Easy Coding Standard, whose PHP_CodeSniffer constants it reads.
A compile check of our own could enforce it, and the owner chose a rule read by eye instead.

A console block holds one command per line, with an empty line between commands, so each reads as its own step, and a copied block still runs, since the shell skips an empty line.

## Why the voice rules are the ones a grep can check

No prose linter runs in `composer test`.
Vale is the established one, and it is a dependency outside the circle the project builds on, so it needs sign-off; a check of our own in its place would be an invention where a tool exists.
The voice rules are therefore the ones that can be checked mechanically, and the `docs-section` skill carries them as greps whose hits a writer reads.
The writing rules themselves live in rule files that load whenever a page is touched, not only in the skill, because an agent that edits a page without invoking the skill would otherwise see no writing rule.
Each is a fixed list or a single form.
"You" is the developer and "the user" a person using their application, the split Google's developer style guide makes, and "we" is out, as Symfony's documentation standards require.
The banned words come from the list in Symfony's documentation standards: each belittles a developer who does not find the thing easy.
"Should" is out because it leaves open whether a step can be skipped, and Astro's writing guide avoids it as well.
The spelling is American because Symfony's documentation standards and Google's guide prescribe it, and one dialect can be checked where two cannot.
"For example" and "that is" replace the Latin abbreviations, as Google's guide asks.
A minimum version is written `PHP 8.5+`, the form developers expect, because the packages' caret constraints exclude the next major, which Composer then reports itself.
The voice greps skip text in double quotes, because a page quotes the application's messages verbatim ("This value should not be blank."), and a hit there was a false finding on every run.
Contractions are left out entirely: Google's guide recommends them and Symfony's standards allow them, and "none" was chosen because it needs no judgment about which ones are allowed.
A passage gives each feature, step or fact a paragraph of its own, because a developer scans a section for where the next explanation starts, and five facts in one block read as one; the sentence that introduces an example stays in the paragraph of the feature it shows.
A sentence is split at about 25 words, the length at which GOV.UK's content guidance finds sentences become hard to follow, and each sentence has a line of its own, as the Semantic Line Breaks specification asks, so a diff shows one changed line for one changed sentence.
Rules that need judgment, such as avoiding the passive voice, are left to review, because no pattern decides them.

## Why a PHP compiler and a replaceable shell

Three other shapes were weighed.

- **Astro and Starlight with Markdoc, the site in its own repository.** Its tag checks would have run only in the other repository, after merge. Markdoc's `{% %}` collides with Twig, which a Twig example's page has to show, and a JavaScript-only toolchain puts no check in `composer test`.
- **Starlight with MDX, the site in this repository.** The content would be written against Starlight's components, tag handling would move into the JavaScript build, and MDX is strict about `{` and `<` in prose, which pages about PHP and Twig are full of.
- **Our own Symfony site, dumped to static HTML.** One toolchain, examples inline and styled by Sylament itself, but we would build and keep the whole docs shell: layout, sidebar, table of contents, search, mobile and accessibility. It remains the fallback shell.

The chosen shape puts everything Sylament-specific in PHP in this repository, where it runs in `composer test`: parsing pages with `league/commonmark`, validating every tag, loading and rendering every example, and slicing the shown code from the example file with `nikic/php-parser`.
Starlight receives finished, plain Markdown and only presents it.
That is why page bodies stay plain Markdown and the compiler writes the one Starlight token, `not-content`: replacing the shell later changes the compiler's output, never the pages.

## Why examples render through a default-install kernel

The compiler boots its own kernel, `Sylament\Website\Kernel`, with Sylament's bundles and the Symfony bundles they need, and nothing else; the same kernel, in its `prod` environment, answers the live requests.
The root suite's fixture kernel would be the cheaper choice, but it overrides templates and draws placeholder icons, so its markup is not what an application renders.
A minimal default install rendered markup identical to the fixture kernel's except for the icons, which is the difference that matters.
The kernel turns Iconify off, so the icons an example draws are committed beside the compiler and `docs:check` needs no network in CI.
The served container needs them on disk too: it has no outbound network, so an interaction that draws an icon nobody committed answers 500 while every compiled page looks fine.
The compile only proves the icons the pages drew, so `WebsiteIconCoverageTest` checks every `heroicons:*` icon that shipped code or a docs example file names, and skips a name a page only mentions in prose.

A schema, table or action example needs a live host (`Docs:SchemaExample`, `Docs:TableExample`, `Docs:ActionExample`) to be live component roots.
The compiler renders them in its own process through UX's public `ComponentRendererInterface::createAndRender()`, a framed page through the kernel's test client, and the served kernel answers their live requests through the same classes, so the shown code stays the example file's configuration while the preview behaves as an application's does.
Each host mounts actions as an application's page does, the schema host those of its components (a hint or affix action with a closure or a modal), so an example that holds one shows it working rather than a button that answers 500.
A host's `example` prop names the example relative to the docs source root (`tables/text-column/date`), which the kernel resolves against its `sylament_docs.source_root` parameter, never by absolute path, because the prop is printed in the page's HTML: an absolute path would publish the builder's home directory and make the output differ per machine.
One use of another vendor's `@internal` API stays in the renderer: `ExampleRenderer::missingIcon()` tests for UX Icons' `IconNotFoundException`, because a missing committed icon is the one failure the compile turns into a message naming the import command, and the exception class is the only signal UX Icons gives; if a release renames it, the compile reports the raw exception, so the cost of a rename is a worse message, not a wrong page.
Compiled output is not byte-stable even so: a repeater keys each item with a random UUID, so two builds of the same source differ on a page that shows one, and nothing may compare builds byte for byte.

## Why the head contract

A preview is Sylament's markup inside Starlight's page, so the page's head has to carry what Sylament needs, in an order that was found by breaking it.

- **The layer statement comes first.** Starlight declares its cascade layers after Sylament's stylesheet otherwise, and its later layers then win over Sylament's: inputs rendered 32 px tall instead of 36. Declaring `starlight` before Sylament's own layer names fixes the order once.
- **The importmap maps `@symfony/ux-live-component`.** Support's live-host module imports it, every live-aware controller imports that module, and a bare specifier the importmap lacks fails the whole module graph, so a missing entry stopped every controller that imports `@sylament/support`, and only the controllers that import nothing from it (the dropdown, the modal, the text input) kept running.
- **The bootstrap registers each controller on its own**, from each package's `symfony.controllers`, as StimulusBundle would, after UX's `live` controller. A library that fails to load then stops only the controller importing it, and a `lazy` one loads only on a page that shows it. The file upload's controller is never registered: the server refuses uploads, so a preview could show only the browser's own input, which looks like no Sylament field and uploads nothing, and the pages show a file upload's examples as code only.
- **The theme bridge** follows Starlight's `data-theme` onto Sylament's `.dark`, in the page and in every frame. A frame also carries a classic inline script after the panel document's own theme script and before the bootstrap module: the module is deferred, and the panel's script reads `sylament.theme` and the system preference first, so a reader whose Starlight theme differs from the system's saw the frame paint in the system's scheme and flip once the module ran. The script applies the page's theme at once; the bootstrap's bridge still follows later changes.

Starlight's Tailwind plugin is ruled out for the same reason as the layer statement: its layer order reuses Sylament's Tailwind layer names.

## Why a preview is inline or framed

Inline is the default: fields, sections, tabs, dropdowns, tables with rows and an action's button all work inside the docs page, and a reader sees them in the flow of the text.
An action's modal is a `<dialog>` in the top layer, which covers the whole host page, exactly as it does in an application.

Only a panel page is framed: a page example, or the page of a resource example that its tag names with `page`.
It is a whole document, with its own layout and stylesheets, so it renders in an iframe whose asset URLs are rewritten to the copies the site serves, and a frame is as wide as the docs column, so a panel in one shows its mobile layout.
Panel pages are few on purpose: a reader needs a whole panel only for navigation, layout and a resource's own pages, and every other component shows inline.
Each docs panel carries the head contract's importmap and assets, so a panel page PHP serves, such as navigation inside the frame, has its controllers.
It also links `/favicon.svg`, which the Worker's static assets serve, so no frame makes the browser ask for `/favicon.ico` and get a 404.

Each framed example gets a docs panel of its own, at `/docs-preview/<example>`, holding only the classes its file declares: the pages of a page example (a navigation example's parent and child), or the resources of a resource example, its parent with a nested one.
One panel registering every page example put each example's sidebar entry into every frame, so a navigation example's groups showed beside the Pages examples, and a resource could not join it without its entry showing in every frame too.
The sidebar still keeps its collapsed groups by label under one storage key of the site's origin, so a group collapsed in one frame starts collapsed in any other frame holding a group of that label.
A panel per docs page was weighed: it still mixes the examples of one page, which the section beside each frame does not explain.
The panel's id is the example's name with dots for slashes and its path the name itself, so both are stable between compiles and the Worker already forwards them under `/docs-preview/`.
The class map carries which resource files a tag frames, so the served kernel registers the same panels without reading the pages.
No docs panel is the default, because nothing asks for one: a frame is a GET of its panel's own route, a panel page or relation manager names its panel in every live request it makes, and the compile builds a resource page's URL for its example's panel by id.

A framed resource page is reached as an application reaches it, through the URL `getUrl()` builds for the page's key, so its breadcrumbs, header actions and relation managers run the panel's own code.
A page whose route takes `{record}` shows the first record, by key, that the resource's own query lists, as `relationship` lists its entity's first record's association, so a resource whose query narrows its records still opens one it lists.
The attribute is `page`, a key of `getPages()` as `getUrl('edit')` names one, so one value both opts into the frame and chooses the page, and the compile refuses a key the resource does not declare.
Its pages and relation managers are services, as an application's are, so the panels' compiler passes tag them; a resource page stays out of every panel's `pages()`, where it would mount as a plain page whose breadcrumbs ask for an index route it lacks, and a file that returns one is refused with the attribute to use instead.

Inline previews share one page, which brings two constraints the compiler enforces.
Markdown ends an HTML block at a blank line and turns the rest into paragraph fragments, so every blank line inside a preview is removed, with `<textarea>` and `<pre>` content encoded so its newlines survive.
Ids must be unique across the page, so each schema is keyed per example and each live root gets a real id, and the compile fails on any duplicate that remains.
Every docs host takes the example key as each host id it has (actions, schemas and, on a table host, table), which prefix its component keys, its modals' ids and a table's filters form, so two tables filtering on one name share no id and a compile of unchanged sources writes the same inline previews.
A framed panel page is the example's own class, mounted by its route with the route's parameters only, so a subscriber of the docs kernel (`Panel\HostIdSeeder`) seeds the host ids of each live component a docs panel's request mounts, the page and a relation manager nested in it, from the panel's id and the component's name, in front of the mount data, which wins; two compiles of one source then write the same frames.
It keeps two hosts of one frame apart by the component's name, never by a count, because the compile renders every frame in one kernel, and a relation manager a later live request mounts would count from zero again and take the page's id.
It is a class of the docs kernel rather than a seam in `packages/`: a hook in `PageController`, which is internal, would be an extension point only the docs need and would reach the page alone, never a host nested in it, and route defaults on the docs kernel's import, the third way, set no table host id per page and reach no nested host either.
Every docs kernel decorates the router (`Panel\OriginRelativeRouter`) so a URL asked for with a host comes back as a path: a compile runs on `localhost` and a served request sees the site's host behind the Worker, so an absolute URL a resource's `getUrl()` or Twig's `url()` builds would send a frame's link to the wrong origin, while a path stays on whichever origin serves the frame, the public site or a local `wrangler dev`; every route the docs kernels generate is one they serve themselves, so the decorator needs no scope.
It is tagged a scoped listener for live components (`ux.twig_component.scoped_listener`), as notifications' delivery subscriber is, because an unscoped `PreMountEvent` listener makes UX dispatch the event on every component's mount and takes the anonymous components' fast path away.
A schema host finds a component's schema by the first segment of the component's key, for a method the browser calls (a server search) and an action, and the schema it revalidates after a failed submit by its whole key among `getHydratedSchemaNames()` (`schemas()` by default), so the schema host names its form by the example key as well as `form`, because a form keyed but not named by it leaves each of these lookups without its schema.

A notification an interaction sends appears in a host at the end of the page, inside the preview wrapper so Starlight's text styles do not reach it, and below Starlight's sticky header through a rule in `docs.css`.
A preview that needs stored data reads the docs fixtures' blog, which every request seeds afresh ([why](#why-previews-seed-an-in-memory-database-and-replay-their-writes)), so a relationship select, a table over a query and a resource's form run the application's code on real rows, and `record="Post"` on the tag binds a schema or table example to its entity (a schema example whose file names `Sylament\Infolists\Components\` to the entity's first record by key, since an entry shows nothing under a class name; the file's text decides, because finding the entry would run the example's closures before the form is filled), rather than binding one entity to every example, which would change and slow examples that have nothing to do with records, or a page's frontmatter key, which is too broad when most of a page's examples need no record; a controller that needs what only an application holds, such as a stored upload or a signed-in user, has nothing to act on in a preview, and a page says so.

A table example lists one record's association through `relationship="Post.tags"`, because the attach, associate, detach and dissociate actions read their owner and association from the table's `relationship()`, which a table over `record`'s query lacks.
The host sets `relationship()` on the entity's first record by key, as `record` sets `query()` on the entity, so the attribute stays a name the compile checks against the docs entity manager's mapping, with no key into the seed.
It replaces `record` rather than joining it: it already names the entity, and `query()` wins over a relationship, so a tag holding both would list `record`'s rows while its actions wrote to a relationship the table does not show.
The compile therefore refuses the pair, the attribute on any example but a table's, and a value naming no to-many association of a fixture entity, and the host answers such a value with a 400, as it does a `record` naming no entity; both are `LiveProp`s the compile signs, so a client cannot point a preview at another association.
Its writes need nothing of their own: a many-to-many writes its join table and a one-to-many its owning column, both on tables the docs entity manager maps, so the write log records and replays them.

## Why a code-only example is parsed, never run

Every PHP snippet a page shows is an example file, because a file under `docs/public/` passes PHPStan, PHP-CS-Fixer and Rector, so a rename or a changed signature fails a gate, while a fenced block drifts unseen; only what is not PHP is fenced.
A test is an example too: a `no-preview` file declaring a PHPUnit test class, which the static gates check like any example and `composer docs:test` runs outside the compile ([the testing pages' tests](testing.md#how-do-the-testing-pages-tests-run)), so a test a page teaches still passes when the code moves; PHPUnit, because a Symfony application gets it by default, where this repository's own suite uses Pest.
A testing page's test tests a component another page's example declares, named and linked before it, because the developer has met that component and PHPStan checks the import; a component no page declares is shown just before its test, never hidden under `fixtures/`, whose concrete classes the docs kernel registers as services in the served kernel too.
Each test asserts an effect its calls have, a message received or a post published, because a test that only calls a helper passes with the call deleted and teaches the reader nothing; the records it reads are the blog fixtures', chosen so (post 1 is already published, post 6 is a draft).
A test class is named `<Component><what it shows>Test`, never `<Component>Test`, because Rector's `AddSeeTestAnnotationRector` maps a `<Component>Test` to its component and would add an `@see` to that component's example on another page, which a warm Rector cache would hide until CI; `rector.php` also skips the rule for `docs/public`, so one misnamed test cannot edit another page's example.
A test reads a service through `self::getContainer()` narrowed with `assertInstanceOf()`, where every other example takes it through a constructor, because a test class has none of its own and PHPStan at level max types `get()` as `?object`; the file keeps its kebab-case name like every example, since Pest runs it and an application never sees the docs file's name, while plain PHPUnit would refuse a class whose short name does not end with the file's.
A tag marked `no-preview` shows such a file's code alone, for a file the docs kernel cannot or must not run: a panel provider has no preview, `autofocus()` would take the docs page's focus, and a panel page over data outside Doctrine would need a whole panel for one table, while a table example over the fixtures already previews its sorting and searching.
A resource example is not among them: the container builds the resource, constructor services included, and its `form()` renders inline on a schema bound to its record class, which shows the field in its real context without a panel; a resource's `table()` previews only on its framed list page, and a resource example refuses `submit`, because an application saves a resource's record through its page, never through `getState()`; a table, action, page or template example refuses it too, since only a schema example draws the button and one that was ignored would look like a broken preview.
Inline stays a resource example's default and a frame is opt-in through `page`, because a section about a field needs the field in its context, not a panel around one form, while a section about a resource's pages (their header actions, tabs, relation managers) needs the page itself; printing the record a resource's form holds, the third way weighed, would show only its class name (`Author {…}`).
`no-preview` is a bare attribute, as `submit` is, never `preview="false"`, because in HTML any value of an attribute means true, so that spelling would read as on.
The compiler parses the file and never requires it, because requiring adds no check PHPStan lacks for these shapes, and it would need a kind for a provider class that exists only to be refused a preview.
The shown code is read from the file alone, never from what the file returns, so it is the same with or without a preview, and an example gains one later by dropping the attribute.
A class the file returns by name shows whole, a resource or a panel provider as a page does: slicing out one method would need a way to name it, would print `use` lines for a class header it cuts away, and still could not be copied, while the whole class tells a developer where a call goes.
A class an example only uses, such as an entity or an enum the section does not explain, lives in `docs/public/fixtures/` at the path of its `App\` namespace: the example class loader already autoloads every class under `docs/public/`, in the compile and in the image, and the gates already cover the folder, so the example imports it as an application does and its shown code stays free of it.
A service an example's class takes through its constructor, such as `StaffDirectory`, lives there too: the docs kernel registers every concrete class of `fixtures/` outside `Entity/`, `Enum/` and `DataFixtures/` as an autowired service (`ExampleClassLoader::fixtureServiceClasses()`), as an application's `src/` glob does, so the example takes it as an application's class takes its own.
The server-search example reads such a directory rather than the database: a `UserRepository` with the id in a plain integer column models a user as no Doctrine application does, and `relationship('user', 'name')` with a search closure of its own would leave `getOptionLabelUsing()` without its example.
A section's main example is an example even when no preview can show it, and a rarer name no preview can show gets a closing-table row, which is shorter, unless its call fits no row (a class to extend, setup, several lines), because code alone teaches only what a row cannot.

## Why a submit prints what your code receives

A schema example with `submit` does what an application does on submit: it calls `getState()`, which validates, and a valid submit prints what it returns under the Submit button, because a trimmed, cast, reordered or left-out value shows nowhere else, and a valid submit that printed nothing looked like a broken preview.
`submit` alone turns the printing on: a second attribute such as `show-result` would never work alone, since there is no state without a submit, and a submit without it would leave a valid submit silent.
The state prints inline, never in a modal: nearly every such example teaches the gap between what the form shows and what the state holds (`  ada_l ` against `'ada_l'`, a disabled field on screen and absent from the state), which a modal would cover while it shows the state, and Sylament's own modal would make a docs-only output read as the form's behavior.
Its caption is "Your code receives", never `getState()`, which no page names, nor "Submitted values", since what the browser submits is the untrimmed text, nor "What the form saves", since the preview saves nothing; without a caption, the printed array could not be told from what the browser sent.
The state prints as PHP literals, a string in quotes so trimmed whitespace shows and an enum case by the short class name its example imports, through a printer of the website's own: Symfony's VarExporter prints an enum fully qualified and any other object as code that rebuilds it.
The printed state lives in a plain property, never a `LiveProp`, so only the valid submit's response shows it, and the bootstrap module clears it at the first write to its preview's model, through UX's `model:set` hook, because a field that is not live sends no request when it is edited, so only the browser knows the state went stale, and a control that writes through `component.set()`, such as Select's chips or a tags input, fires no DOM `input` or `change` to listen for; a failed submit shows its errors alone, never beside an earlier state.
The clearing is one delegated listener in the bootstrap module, which already holds the docs' browser code, rather than a docs Stimulus controller, which would add a file, a registration and an identifier for one line of work.
A form holding a file upload only validates, because `getState()` runs the upload's dehydration hook, which stores the file.

## Why closure names come from one data file

The names a closure can take live in one data file, `docs/public/utility-injection.yaml`, read by the compiler beside the pages, because a name defined once and shown by many tags cannot be copied wrong into a page, and one file keeps each description in one place for the site and the Markdown copy alike.
A tag with `extras` lists the method's own names first and heads its table with the method instead of the set's title, because a reader comes to that table for what that method's closure takes; the method travels as data on the resolved set, so each output writes it as code in its own format.
The site form is an HTML `<details>` holding an HTML `<table>` with no blank line inside, because Markdown inside a `<details>` renders as plain text unless a blank line precedes it, and a blank line would end the HTML block.
In the Markdown copy a name and a type stay in code spans with every `|` escaped, because a row splits at a bare pipe before it reads the span, and `object|array|null` would otherwise become three cells.
A title and a description in the Markdown copy backslash-escape every character Markdown reads inside a cell (`\`, `` ` ``, `*`, `_`, `[`, `]`, `<`, `>`, `|`), because the data file holds plain text and the copy must show it as written, while the site form escapes it as HTML.
A test asks the context's real resolver for each listed name and checks the value against the listed type, because the invoker hands `null` to a nullable or optional parameter that nothing resolves, so running a closure with that parameter proves nothing and a misspelled name would pass.
A set or an extras id with no driver in that test fails it, so a new set cannot be added unchecked.
An extra that redefines a name of its set (a repeater item's `$state`, the cast value `dehydrateStateUsing()` receives as `$state`) replaces the set's entry in the tag, because one name listed twice with two meanings leaves the developer to guess which one the closure gets.
The test is one-way: it proves every listed name resolves, but it cannot find a name the resolver accepts and the file lacks, so the file lists the names a developer should write, Filament's where its docs teach one, and leaves out an alias (`$context` for `$operation`, `$selectedRecords` for `$records`); a new name in a resolver still needs its row by hand.

## Why a preview sits on a tint

A preview and its code are two blocks: the code keeps Expressive Code's outlined frame, and the preview sits on the code frame's background color, padded and with the same corner, without an outline of its own.
Before, a preview's edge depended on its content, so bare fields and buttons stood on the page with nothing marking where the preview began, while a section or a table brought Sylament's card; one card around preview and code together was tried and rejected, since two separate blocks read more cleanly.
A panel page's frame keeps its hairline and takes the same corner.

The submit button a schema example asks for sits 24 px under the form and at its end, in a row the host template writes, since the button is the host's and not the example's: the schema's own gap stops at its last component, so without the row the button would touch the form.
A Twig example's top-level elements sit in a wrapping row with a gap, which the compiler writes around the template, because inline components otherwise wrap onto lines with no space between them and the template, being the shown code, cannot carry a layout element.

Expressive Code's copy button stays as it is, although on a touch screen it covers the end of a long first line: wrapping every code block breaks names mid-word, and keeping an empty row for the button costs each block 40 px on a phone.

## Why the site is served from Cloudflare

The static pages are Astro's output, served from Cloudflare's edge without waking anything, so a page stays readable while the backend sleeps or fails and only an interaction waits.
Cloudflare Containers keeps everything on one account and one domain, and the same platform offers a container per visitor, which the later demo needs.
Cloud Run behind Firebase Hosting is the fallback, and the image is a standard one, so moving is mostly configuration; that a LiveComponent POST passes through a Hosting rewrite to Cloud Run is unverified, so a move starts by trying one.
The cost is that Containers has no spend cap and no instance limit, which is why the pool is fixed and the budget alert in [Operating the site](#operating-the-site) is the second guard.

## Why one Worker and one domain

The Worker serves static assets first and forwards only the backend paths to the container pool, so a preview posts to its own origin: no CORS, no preflight, no second domain to configure.
Showing every preview in an iframe served by PHP would lose the inline flow and the static first paint.
`run_worker_first` names the paths the Worker takes before the static assets, and the Worker forwards only the paths on its own list to PHP and hands everything else to the assets, so a new backend path is a deliberate edit in both.
The docs paths are Worker-first too, for the reason in [Why an agent is led to the Markdown copy](#why-an-agent-is-led-to-the-markdown-copy), and none of them is on the list that reaches PHP.
The Worker also owns what a client must not choose: it caps the body, and sets every forwarded header the front controller trusts.
It addresses the pool through the `eu` jurisdiction, which `LOCAL_DEV` turns off only under `wrangler dev`.
It refuses to start a container without `APP_SECRET`, since that container would sign and verify with another secret than the compile.
It destroys a running container whose image is not the deployed one, because Wrangler never restarts a running container on deploy; through that roll-over a recompile, whose new pages change the image, restarts every container and so delivers a changed Worker secret.
The front controller trusts those headers from any address because only the Worker reaches the container, so a header the Worker left through would let a client spoof its host or address; it therefore sets `X-Forwarded-For` from `CF-Connecting-IP` itself, since Cloudflare appends to an inbound one and only its own client address is true.

## Why an agent is led to the Markdown copy

An agent that fetches a page's URL receives HTML unless something tells it of the copy.
Its fetch tool turns that HTML into text, where a code block loses its line breaks, because the code frame marks each line as an element with no newline between them, and where the sidebar, the table of contents and every preview's text surround the prose.
Four things lead to the copy, because agents differ in what they read.
The Worker answers a page's URL with the copy when the request's `Accept` header ranks `text/markdown` at least as high as HTML, which the fetch tools of coding agents such as Claude Code do and no browser does, and it marks both answers `Vary: Accept`.
The page's head links the copy as `rel="alternate"` of the type `text/markdown`, and `llms.txt` as `rel="describedby"`.
The title block links the copy in the page's body, as "View as Markdown", because a tool that converts HTML keeps the body and drops the head; the button beside it copies the same file for a developer who pastes a page into a chat.
`llms.txt` states the two ways of asking.
The compiler writes the copy's path into the page's frontmatter, as `markdownUrl` for the title block and as the page's `head` entries, so the shell computes no path.

An agent also guesses, by replacing a page's trailing slash with `.md`.
That path exists for every page but an overview, whose copy is its folder's `index.md`, as its source is.
The Worker therefore answers `/docs/forms.md` and `/docs.md` with those copies and names the real path in `Content-Location`, and the copies keep the paths that mirror `docs/public/`.

Every link in `llms.txt` and in a copy is absolute, where a page's own links are site paths.
A copy loses its URL when it is pasted into a chat, cut into chunks by an indexer or served at its page's URL, and a relative link then resolves against nothing or against the wrong folder.
The cost is that the copies of a local build link to the public site.

This is why `/docs/*` and `/docs.md` are Worker-first although nothing under them reaches PHP: static assets cannot choose a file by a request header.
Every docs view therefore runs the Worker, which Cloudflare bills per request, and a failing Worker would take the pages down with the previews, so its part there is kept to choosing a file.
Cloudflare can convert a zone's HTML to Markdown for such a request, and that stays off: it would convert the page an agent already struggles with, where the compiled copy holds each example's code in place of its preview.
No file holds every page (`llms-full.txt`), because it would grow with the docs past what an agent can load, and an agent with one question reads one page.

A copy answers with `Content-Type: text/markdown; charset=utf-8`, since a client may otherwise read its UTF-8 as another charset, and with its page as `rel="canonical"` in a `Link` header, so a search engine lists the page and never the copy.
The Worker sets both, because the canonical page is computed from the copy's path, which a rule in `shell/public/_headers` cannot do; that file gives `llms.txt` its charset and keeps the frames of page examples out of search indexes.
`robots.txt` allows every crawler, names the sitemap, and disallows the backend paths, where a crawler's request would start a container.

## Why the server is stateless

Any container of the pool answers any request, a cold one starts from nothing, and there is nothing to leak, back up or migrate, so the pool's size is the whole cost.
The server keeps nothing between requests, the database included: each request that queries builds its own in-memory SQLite database from the docs fixtures when its connection first opens and drops it with the request, and a preview carries the writes it made in a signed prop of its own, which the next request replays ([why](#why-previews-seed-an-in-memory-database-and-replay-their-writes)).
`Notification::send()` always goes through the session's flash bag, which a live response pulls in the same request, so the served kernel gives a request-scoped session in memory that is never stored and never sent; "no session" would make every `send()` throw.
A subscriber then strips any cookie a response still carries, the Worker deletes `Set-Cookie` from every backend response as a second guard, and a test pins that a live action that sends a notification answers without `Set-Cookie`.
A notification therefore lives only within its request, which is the docs' case, since nothing redirects, and the notifications package keeps Filament's session delivery unchanged.
Uploads are off, because nothing may be stored.

## Why previews seed an in-memory database and replay their writes

A preview of a stored-data feature has to run exactly the application's code, a `relationship('author', 'name')` select, a table over a Doctrine query, a resource's `form()`, so the docs kernel maps the docs fixtures' entities (`App\Entity` in `docs/public/fixtures/Entity/`) on one `pdo_sqlite` connection with `memory: true`.
A database that lives in memory dies with its request, which keeps the server stateless, and the price is that every request that queries must build it again.
The ways around a database did not run the application's code: a create-option example without storage fails on submit, since a static `options()` select validates by `Choice` over its options, and a recording from the demo app goes stale with no gate to notice and is missing from the Markdown copy.
The connection runs DBAL's `EnableForeignKeys` middleware, because SQLite otherwise leaves orphan join rows and accepts what an application's database refuses, and a preview must refuse it too.
A host reaches the record's manager through `ManagerRegistry` by the record's class, as Sylament's own code does, never as the default manager.

**Seeding.** `FixtureSeedWarmer`, a cache warmer that is not optional, runs `BlogFixtures` through the ORM once per container build on a throwaway in-memory connection that records its statements, and writes the schema's DDL, the seed's recorded statements and the mapped table names to `docs_fixtures.php` in the cache directory.
The image's `cache:warmup` bakes the file in, so nothing is copied into the image; the compile's debug kernel rebuilds its container, and with it the file, whenever a `.php` or `.md` file under the source root changes.
`FixtureDatabaseMiddleware` then runs the DDL, the seed and the preview's logged writes on the raw driver connection when the connection first opens, in that order, so a request that never queries pays nothing; a missing file throws, with no fallback.
Two other ways were weighed: running the fixtures through the ORM on every request costs about twice as much as replaying recorded SQL (5.6 ms against 2.5 ms for a probe of 24 posts), and cannot run inside the connection's opening, so every request of a database example would seed eagerly; a committed SQL dump goes stale at the first mapping change, and only a broken preview would show it.
The seed is a list of recorded statements, as a preview's log is, so one replay routine serves both.

**Recording.** The same middleware records a write at the DBAL statement level: an `INSERT`, `UPDATE` or `DELETE`, its SQL and its parameters with their `ParameterType`, which are scalars by the time they reach the driver.
A Doctrine flush listener was the other candidate, and it misses writes that bypass the unit of work: `DeleteBulkAction` deletes through a DQL query builder, `DissociateBulkAction` updates through DBAL and DQL, and a many-to-many change reaches a listener as a collection update, a second shape to translate.
A probe of an insert, an update, a many-to-many add and remove, a delete, a DQL bulk delete and an insert after a delete recorded seven statements, and replayed onto a fresh seed they reproduced every row and id, the AUTOINCREMENT counters included.
A write enters the log only after it succeeds and only once its transaction commits, savepoints included, and a statement outside any transaction counts as committed at once, because a statement the database refused or a rollback undid would, replayed, shift every later id.
The seed and the replay run on the driver connection before the recording wrapper exists, so they are never recorded again and the log does not double.

**Carrying the log.** Each schema, table and action host keeps its log in a `writes` `LiveProp` that is not writable, so UX signs it, through the `KeepsWrites` trait: its `hydrateWith` hands the log to the request's `FixtureDatabase` while UX hydrates the host, before any hook or query runs, and dehydration writes back the received log plus this request's committed writes.
A connection opened before the handover throws a `LogicException`, which pins that order, since a log handed over after the seed ran would never be replayed.
A write lasts until the page reloads, never one request only, because a later submit or sort in the same preview would otherwise lose it, and a database per visitor would need sticky routing and a cookie, too heavy for the docs.
Each preview keeps its own log, so two previews on one page never see each other's writes, and a page reload, which serves the compiled props again, starts from the seed.
A frame carries no log: the page it shows is the example's own class or a resource's page, and the trait would have to sit in the example's shown code or on the classes `packages/` ships, so a frame keeps a write only in the response that made it.
An edit page's save therefore shows its notification and its value, while the next request reads the fixtures again, and a create page's redirect lands, when the resource has an edit page, on the edit URL of a record the next request lacks, which answers 404, and, when it has none, on the list, which lacks the new record; a page says so in the sentence after such an example.

**The replay filter.** Replay accepts only `INSERT INTO`, `UPDATE` and `DELETE FROM` naming a table the docs entity manager maps, join tables included, and the same check decides which statements are recorded.
A log entry of another shape, a statement outside the filter, or one that fails on replay answers 400 with "Reload the page to start again.": the last is a tab left open across a deploy whose schema no longer has a column the log names, which must not answer 500.
The signature already blocks a forged log, so the filter matters only if `APP_SECRET` leaks; it then limits a forged log to statements on the fixture tables of one request's database, though not their cost, since a statement that starts as a write may still carry a recursive `SELECT`, a cartesian product or `zeroblob()`.

**The cap.** The log is capped at 16 KiB of JSON, about 190 writes at the 85 bytes a probe's writes averaged, which leaves most of the Worker's 64 KiB body cap for the other props and the input.
The write that would cross it is refused before it runs, with 413 and the same text, because the alternative, dropping the oldest writes, would change the ids later writes refer to.
The warmer records the seed with no cap, because the seed lives in the warmed file and no prop carries it, so a seed past 16 KiB still builds.

**The answers a reader sees.** UX shows an error response in its modal, and debug is off in `prod`, so the served kernel overrides TwigBundle's 400 and 413 error templates (`templates/bundles/TwigBundle/Exception/`) with that fixed text, never the exception's message, instead of Symfony's generic page.
A host's first query often runs while its template renders, a table's rows for one, and Twig wraps any exception thrown there in a `RuntimeError`, which would turn the replay's 400 or the cap's 413 into a 500; `RenderedHttpExceptionSubscriber` therefore answers a client error Twig wrapped as that exception, ahead of UX's exception subscriber and Symfony's error listener, and leaves a server error wrapped, so it answers 500.

**Resetting.** `FixtureDatabase` is the one owner of the request's database: on `kernel.reset` it closes the docs connection through the registry, clears the entity manager and both logs, and marks the database unopened for the next host's handover, and `ExampleRenderer` resets it before each example and after each live host's render, which no request's end closes when the render runs in the compile's own process, so every compiled example starts from the seed although the compile renders them all in one kernel without a reboot.
The middleware closes nothing, since a driver middleware never holds DBAL's wrapper connection.

**Every source root carries the fixtures.** DoctrineBundle refuses a mapping directory that does not exist when it builds the container, and the warmer loads `BlogFixtures` at every build, so the kernel has no branch without fixtures, and a test's temporary source root holds a copy of the real `docs/public/fixtures/`.
The warmer lists the docs entities through the example class map (`ExampleClassLoader::classesIn()`) rather than `getAllMetadata()`, which requires every mapping file again and fails with "Cannot redeclare class" in a process that holds two source roots.

**Why the warmer reads metadata through a manager of its own.** On a fresh container the kernel's boot runs the non-optional warmers, and `cache:warmup` then runs DoctrineBundle's optional metadata warmer in the same process, which refuses to run on a manager whose metadata factory has already loaded a class.
The warmer therefore builds a throwaway entity manager over the docs manager's configuration to read the metadata and another to run the fixtures, and never asks the docs manager for metadata; `FixtureSeedWarmerTest` warms beside Doctrine's warmer as the image does.
The metadata the throwaway manager loads reaches the shared metadata cache, and a later cache hit fires no `loadClassMetadata` event on the docs manager's event manager; that is harmless while no listener changes the docs mapping.

**What it costs.** Measured in the image, FrankenPHP in classic mode capped to Cloudflare's `basic` instance (¼ vCPU, 1 GiB) on emulated amd64, as medians of 300 requests: registering DoctrineBundle costs nothing a request can measure, a schema re-render takes 4–5 ms and a table's 9–12 ms, seeding adds about 2.5 ms at the probe's 24 posts and 6.3 ms at 120, and replaying 20 writes about 1 ms.
The p95 of 65–85 ms is the quota's throttling, which `/health` shows too, not Doctrine.
A fresh container's first Doctrine request costs 300–400 ms once; the wake request touches no database, so the first database interaction after a cold start pays it.
FrankenPHP's worker mode would keep no write either, since `kernel.reset` drops each request's database before the next request starts; what it would keep is process-wide static state, such as the example values `ExampleClassLoader` memoizes, which the smoke does not see, so the smoke's write check proves only that a write does not outlive its request and that replay restores it, and a guard for that state comes with a move to worker mode, not before.

## Why previews keep a static first paint

Every page is compiled to static HTML with each preview's markup in it, and a panel page is a compiled frame, so a reader sees the whole page without any container.
Only an interaction needs the backend, and a page with a live root wakes a pool member as it loads, with a cheap request the Worker answers once that container is up, so the first click rarely meets a cold start.
The Worker picks the pool member from a hash of `CF-Connecting-IP`, for the wake request and every interaction alike, so the member a page wakes is the one its visitor's clicks reach; a request without the header picks at random.
The Worker probes `/health` only after it started or replaced a container, or when its instance has not yet seen one answer, since each forwarded request would otherwise boot the kernel twice.
The fixed pool bounds what a crawler waking it can cost.

## Why one shared secret

UX signs each live root's props when the page is compiled and verifies them on every live request, so the compile and the server must hold the same `framework.secret`.
Pages are static files signed once, so the secret is one long-lived `APP_SECRET`, kept as a GitHub Actions secret and a Worker secret, and not one per build or per container, which could not verify a page already served.
A fixed development default, which only the `docs` environment has, lets `docs:check` and local work run with none, and the Operating section below says how that default can silently sign a deploy.
The served `prod` environment has no default and refuses a live request without `APP_SECRET`, because a default in the repository would let anyone sign a forged `example` prop for a server started without one.
The GitHub secret and the Worker secret can still differ, and the smoke step after each deploy is what catches it; CI does not upload the Worker's secret itself with `--secrets-file`, because that would change a model in which the owner sets the Worker's secret once, and it rests on a flag nobody verified.
No fingerprint of the secret in the Worker's `start()` restarts a container on a changed secret: rotation already changes the image ([Operating the site](#operating-the-site), step 6), and the first deploy pipes one exported value to both sides, which prevents the mismatch such a label would catch.

## Why FrankenPHP, in classic mode

PHP's built-in server is not an option, because PHP's manual says it must not face a network.
FrankenPHP is one binary serving the built files and PHP, so `docker run` also serves the whole site locally.
It runs in classic mode: the front controller is plain PHP and no runtime component is installed that would boot the kernel once in worker mode, and a third-party runtime package would need sign-off first.
The image holds a production `vendor/` with the Symfony cache warmed at build, because the server then needs no dev tool.

## Why the class map is built at compile time

Finding the page classes an example declares takes `nikic/php-parser`, which is a dev-only grant, and a served kernel that parsed PHP would need it in production.
The compile therefore writes `example-classes.php`, and the front controller registers that map instead of parsing, so the image installs with `--no-dev` and holds neither the parser nor `league/commonmark`.

The map also records, for each class, whether every `<Example>` tag naming its file is marked `no-preview`, and whether a tag with a preview frames one of its resource's pages through `page`, both read by the loader from the pages themselves.
The kernel registers no code-only class: a page example shown as code alone gets no docs panel and no route, and a code-only resource is never built or run; the served kernel registers from the map the same panels the compile registers from the pages.
A file no tag names registers as previewed, which a class under `fixtures/` needs, such as a relation manager a framed resource mounts, and which a test's source root without pages relies on.
Outside `fixtures/` such a file is a misspelled `name` or a leftover, yet the served kernel would still walk its class's parents at warmup.
A dev-only parent, such as PHPUnit's `TestCase` behind a testing page's `KernelTestCase`, then fails only in the `--no-dev` image while every gate passes, so the compile refuses such a file, naming it.
A concrete class under `fixtures/` outside `Entity/`, `Enum/` and `DataFixtures/` registers as a service, and one no tag names as previewed, so the compile refuses any class there whose parent chain reaches PHPUnit's `TestCase`; a test a page shows is a `no-preview` example in its testing page's folder, never a fixture.
Because the map now depends on the pages, the compile's debug kernel watches `.md` files under the source root as well as `.php`, so a page edit, such as a tag gaining `no-preview`, rebuilds the container and its routes; the price is that every page edit rebuilds it.

## Why a smoke script replays the compiled pages

Every gate but one runs on a development checkout, whose `vendor/` holds the require-dev packages, while the image holds a `--no-dev` install, a Caddyfile and a `php.ini` no test reads.
An example that calls a guarded optional such as `TextColumn::markdown()` therefore compiles, passes `docs:check` and the served-kernel tests, builds into an image whose warmup never runs it, and answers 500 on every interaction of its host behind a page that looks fine.
`apps/website/bin/smoke`, beside `bin/docs` as the app's other entry point, closes that gap: given a running server and the compiled build directory, it fetches one panel route and re-renders every live root the compile wrote, sending the request the live controller sends, and expects 200 and no `Set-Cookie` from each.
It then creates an author through the create-option action of `forms/select/create-option-form`'s preview, and expects the author in that response, back in a re-render with the props the response returned, and gone in a re-render with the compiled props, which proves both the replay and that nothing outlived its request.
CI's `website` job runs it against the image it built, and the deploy job runs it against the public site, where it also proves that the GitHub secret the pages were signed with is the one the Worker holds.
It is plain PHP with stream contexts and no dependency, so it runs on a runner that has only the checkout's PHP.
`/health` is checked only on request, because the Worker never routes it from outside.
It paces its requests under the rate-limit rule's 30 per 10 seconds, and retries only a transport error or a 5xx, since a 4xx never changes.

## Why the image's allowlist is the root `.dockerignore`

The build context is the repository root, which holds `vendor/`, `node_modules/` and every build output, so the image needs an allowlist that denies everything and names what it copies.
Wrangler builds with the Dockerfile on standard input (`docker build -f - <context>`), and BuildKit then reads only the ignore file at the context's root, never `Dockerfile.dockerignore` beside the Dockerfile, so the root `.dockerignore` is the one home, and CI's own `docker build` reads it too.

## Why the browser check is manual

The compile proves that every page parses and every example renders, but not that the controllers in a preview run, or that the console stays clean.
That needs a browser, and a CI job would need a browser dependency the project does not take for it.
So the browser pass is a manual step in the rule, run by whoever adds or changes a page, on the local stack: `wrangler dev` runs the Worker, the assets and the container on Docker.
workerd has no jurisdictions, so `LOCAL_DEV` in the gitignored `.dev.vars` makes the Worker skip the `eu` pin there, and only there.
Under `wrangler dev`, a request sent within about a second of a 204 from the container can answer 500 with "Container port connection closed unexpectedly", which is what a browser meets when it follows a live action's redirect (a create or a save answers 204 and names its target) at once, while the same request a moment later answers 200.
The race is in wrangler's local container proxy (`cloudflare/proxy-everything`), not in the site: the container writes a bodiless 204 and keeps its connection open, and the public site answers the same create and redirect with 200.

## Why the site has its own lockfile

The shell installs `astro` and `@astrojs/starlight` from `apps/website/package.json`, with its own lockfile, outside the library's pnpm workspace, whose lockfile would otherwise grow Astro's dependency tree.
Both are pinned exactly, because Starlight is pre-1.0 and its minor releases break; `wrangler` is pinned there too.

## Why the look is tokens, variables and a few rules

The website has two kinds of page, Starlight's docs and the standalone page at `/`, and both read one file, `shell/src/styles/tokens.css`: the Plum scale and the `--site-*` roles, light by default and dark under `data-theme="dark"`, inside `@media screen` so that print keeps the light values.
A value the panel owns (its grays, its radii, its font) is read through the panel's `--sy-*` variable with the same value as the fallback, because the docs load support's stylesheet and the page at `/` does not: linking 360 KB of panel CSS there for five grays was the alternative.

`docs.css` sets Starlight's variables first, since they carry the colors, both font stacks and the heading sizes without a selector, and adds a rule only where no variable reaches: the heading face, the 3 px structural lines, the search box, the two yellow current items, the card around the table of contents, the wordmark's height, inline code's corner, the link and copy button of a page's Markdown copy, and the feature tags under a field page's title.
The file is unlayered, as Starlight loads custom CSS, so it beats Starlight's layers without repeating their selectors, and for the same reason it would beat Sylament's own layers inside a preview.
Every selector therefore starts at a Starlight structure or at an element the compiler or a docs host writes (`sy-docs-`), and none restyles Sylament's markup, placing a notification below the sticky header excepted; a preview keeps the panel's look, and the check for it is a browser one, comparing a preview's computed styles before and after a change to this file.
A heading size is set only from 50em up, where Starlight raises its own, because an unlayered value would otherwise override Starlight's smaller phone sizes as well.
Text stays aligned left, never justified: paragraphs full of method names in code font, which cannot stretch or break, widen the spaces around them, most on a phone; the hyphenation that would shrink those gaps split `hintIconTooltip()` into `hintIcon-` and `Tooltip()`, which a reader could copy wrongly; and WCAG 1.4.8 advises against justified text, whose uneven spacing is harder to read with dyslexia.
The docs column is 50rem wide instead of Starlight's 45rem, so a line of text holds about 108 characters and a wide screen keeps less of the gap Starlight leaves after the left sidebar; a column wide enough to close that gap would stretch a line past 115 characters.

The code frame's outline, corner, padding and line height are Expressive Code's own style settings in `shell/astro.config.mjs`, not rules.
A Twig block names its file in a first-line `{# path #}` comment, as a PHP or YAML block does with its own comment syntax; Expressive Code turns only `//`, `#`, `<!-- -->` and `/* */` comments into a file tab, so a small plugin in the same file reads Twig's, and a replaced shell still shows the comment as written.
Its shadow is set in `customizeTheme`, because Starlight writes that one value into each theme, which a style setting cannot override.
A titled block keeps Expressive Code's tab and the bar it sits in, the bar a terminal block draws its dots in, but not the line Starlight draws along the active tab's top, which stacked under the frame's outline as a second stripe; `customizeTheme` turns that line off beside the shadow.
The tab stays inset from the frame's top, because flush with it the tab paints over the outline, at its top and down its left side.
Expressive Code's `borderRadius` is the corner inside the border, so the outer corner the design names is that value plus the border's width.
The syntax colors stay Starlight's.

The site build runs with `--force`, because Astro's content cache keeps each rendered page's link to the code-block stylesheet, whose file name is a hash of the code-block settings: after a setting changes, a cached page links a stylesheet the build no longer emits, and its code blocks lose their styles.
CI never has that cache; a local build did.

Rubik and JetBrains Mono come from their `@fontsource-variable` packages, imported by `tokens.css` so Astro emits the woff2 files itself; Inter is support's own `fonts.css`, which the docs carry in their head and the page at `/` links by reading its address from `head.json`, so the two cannot drift.

The logo is not committed a second time: `sync.mjs` copies the wordmarks from `brand/` into the gitignored `shell/src/assets/brand/`, as it copies the favicon.
Sylli's coming-soon pose is committed in `shell/src/assets/` instead, because it was made for this page: `brand/mascot/` keeps only her sources, and an image made from them lives where it is used ([brand.md](brand.md#why-sylli-is-a-beaver-and-generated)).
Astro's image service writes the sizes a page needs.
The image is encoded at quality 90, as AVIF with a WebP fallback, because she is flat color inside a hard dark line: Astro's default AVIF quality smears that line at the size the page shows her, and lossy WebP halves the color resolution, which blurs the edge between two saturated fills.
Its widths are the page's two layouts at one, two and three device pixels per CSS pixel, and the file's own width for a zoomed or denser screen.
The docs pages show no mascot; her image is on the page at `/` only.

The page at `/` is not a Starlight page, so it sets `data-theme` itself, from the theme a visitor chose in the docs (`starlight-theme` in local storage) and otherwise from the system's, the same order Starlight applies.
Its card is one inline SVG behind the text: two rectangles sized in percentages, and the bite marks as paths in a nested `<svg>` anchored to a corner, so the bites keep their size while the card follows its content.
The bites are drawn as an eraser in the ground color, the part of the shadow the cut reveals, and the outline along the cut, which is what a single path with a second, offset copy would paint.

## Operating the site

The one-time steps below are the owner's; CI's `website-deploy` job does the rest after every push to `main` that passes every gate, and replays the compiled pages against the live site afterwards (see [A red smoke step](#a-red-smoke-step)).
The first deploy runs from the owner's machine with the same commands as the job, after steps 1 to 3 and before the branch reaches `main`, because the first push to `main` that passes the gates deploys.
Docker must be running, since Wrangler builds the container image on it.
Keep Bot Fight Mode off for the zone: Cloudflare says it may challenge API traffic and cannot be skipped by a WAF custom rule, and the smoke step is a script, not a browser.
Turn on Always Use HTTPS for the zone (SSL/TLS, Edge Certificates), because without it `http://sylament.com` serves the site unencrypted instead of redirecting.
Export `APP_SECRET` with the exact value given to `wrangler secret put` in step 3 before compiling: locally an unset variable falls back to the development default, the compile succeeds, and the pages ship signed with a secret the container does not hold.
Export `CLOUDFLARE_API_TOKEN` and `CLOUDFLARE_ACCOUNT_ID` too, because Wrangler's OAuth login would otherwise bypass the token, which is then first exercised by CI: `composer docs:compile && pnpm --dir apps/website build && pnpm --dir apps/website exec wrangler deploy`.
Then run `php apps/website/bin/smoke https://sylament.com var/docs/build`, which is the check CI makes after each deploy and proves the exported value is the Worker's.
The first deploy provisions the containers for several minutes, so this first run may fail; rerun it after a pause.
If every root answers 400, choose and export a new value, set it in the environment and in the Worker as in steps 2 and 3, and run the compile, the build, the deploy and the smoke again in the same shell; step 6 says why setting only the Worker's secret is not enough.

1. **Create the API token.** In the Cloudflare dashboard, create the Worker's own CI/CD token ("Create API token for sylament-website"), which scopes the script and the `sylament.com` zone, and add the three account permissions under Advanced, so it holds exactly:
   - Workers, `sylament-website`: Individual Workers Editor, which uploads the script and sets its secrets;
   - Account: Workers Containers Write;
   - Account: Cloudchamber Write, which Wrangler uses to build and roll out the container image;
   - Zone `sylament.com`: Workers Routes Write, which the custom domain in `wrangler.jsonc` needs;
   - Account: Workers Metadata Read-Only (Workers Scripts Read where the picker lacks it), because a Worker last changed outside a deploy, as `wrangler secret put` leaves it, makes the next `wrangler deploy` compare its settings with the dashboard first, and that comparison lists the account's Worker domains, which the per-Worker grant cannot read: without it the deploy stops with "Unable to fetch bindings, routes, or services metadata".

   Grant nothing else, such as the broad "Edit Cloudflare Workers" template, because a leaked token can do only what it holds; the three account permissions have no narrower scope.
   Durable Objects have no permission group of their own: the Worker script's edit right covers them.
   A first deploy that uploads the Worker and the image but refuses the custom domain because `sylament.com` "already has externally managed DNS records" (code 100117) needs the apex's A, AAAA and CNAME records deleted, keeping MX and TXT, and then `pnpm --dir apps/website exec wrangler triggers deploy`, which attaches the domain without uploading again; the token needs no DNS permission for that.
   If the domain is refused for a missing permission instead, add Zone, DNS: Edit; the docs do not list it for custom domains, so add it only on that error.
   Containers needs the Workers Paid plan on the account; Workers scripts alone run on the free plan.
2. **Create the `production` environment and put the secrets in it.** In the repository's Settings, Environments, create `production`, set its Deployment branches and tags to "Selected branches and tags" and add a branch rule for `main`, then add `CLOUDFLARE_API_TOKEN`, `CLOUDFLARE_ACCOUNT_ID` and `APP_SECRET` under Environment secrets.
   Make `APP_SECRET` a long random string, for example the output of `openssl rand -hex 32`, and keep it out of shell history: export it with `export APP_SECRET="$(openssl rand -hex 32)"`, or read a chosen value without echoing it with `read -rs APP_SECRET` in zsh and then `export APP_SECRET`.
   Paste it into the environment secret from the clipboard (`printf %s "$APP_SECRET" | pbcopy` on macOS, then `pbcopy </dev/null`), and run steps 2 and 3 and the first deploy in that one shell, since the variable lives only there.
   Delete any repository secret of the same name: a repository secret is readable by every workflow run, including a pull request that edits the workflow, so only the environment's copy is protected.
   The deploy job names the environment, and GitHub matches the run's ref against the branch rule before it releases the environment's secrets, so a run from any other branch cannot read them or deploy.
   Environments with a branch rule are available in every public repository and, for a private one, on a Pro, Team or Enterprise plan.
3. **Set the Worker's secret** with the same value, piped from the exported variable: `printf %s "$APP_SECRET" | pnpm --dir apps/website exec wrangler secret put APP_SECRET`.
   Before the first deploy no Worker of that name exists, so Wrangler creates a placeholder Worker named after `name` in `wrangler.jsonc` to hold the secret; interactively it asks first and the answer is yes, and with a piped value it proceeds without asking.
   The compile signs every live example with `APP_SECRET` and the container verifies it, so a mismatch makes every interaction fail while the pages still look right, which the smoke step after each deploy catches.
   Set the secret before the first deploy that serves traffic, and again whenever the environment's `APP_SECRET` changes.
4. **Add a rate-limiting rule** for the backend paths, in the dashboard under the zone's Security, then WAF, then Rate limiting rules.
   - Expression: `starts_with(http.request.uri.path, "/_components/") or starts_with(http.request.uri.path, "/docs-preview") or http.request.uri.path eq "/_wake"`.
     The rule builder's "starts with" and "equals" operators on the Path field joined by Or express the same condition in one rule; one rule per path would take three rules, so it needs a plan with at least three slots (Business).
   - Characteristic: IP, the only one on the Free and Pro plans; Business adds IP with NAT support, and IP is still the right choice.
   - Numbers for the Free plan, whose rule has one slot, a fixed 10-second counting period and a 10-second mitigation timeout: 30 requests per 10 seconds per IP, action Block.
   - On Pro or Business, the period may reach 1 minute (Pro) or 10 minutes (Business) and the timeout longer: 100 requests per minute per IP, block for 1 minute.
   - Why these numbers: a person clicking through a form, table or modal sends a request per click, a few per second at the very most, so a person clicking never hits the rule, and a script hammering the pool does.
   - Plan facts: the Free plan includes one rule, Pro two, Business five; the zone's plan decides this, while the Workers Paid plan the container needs is a separate, account-level subscription, so a Free zone with a Workers Paid account has the Free column's limits.
5. **Create a budget alert**, in the dashboard under Manage Account, Billing, Billable Usage, Create budget alert: a dollar threshold a little above the expected monthly bill, and the owner's email.
   It measures the account's whole usage-based spend, sends one email when the threshold is crossed and resets each billing period; it is informational and stops nothing.
   The hard bound is the fixed pool, `POOL_SIZE` in `worker/index.ts` times one `basic` container, and changing it is the owner's call.
6. **Rotate the secret** by choosing a new value, setting it in both places and deploying, in this order:
   1. update the `production` environment's secret `APP_SECRET`;
   2. run `printf %s "$APP_SECRET" | pnpm --dir apps/website exec wrangler secret put APP_SECRET` with the new value exported;
   3. re-run the latest `website-deploy` job, which recompiles every page with the new secret.

   Between steps 2 and 3 the live pages carry signatures of the old secret and their interactions fail; run both steps back to back.
   A Worker secret reaches a container only at its next start, while the recompile changes the pages and so the image, which the Worker rolls over to; that is why rotation, and not setting the Worker's secret alone, is the recovery for a mismatch.

Removing a Worker with `wrangler delete` leaves its container application running and billing, because Wrangler only warns about it when run non-interactively: remove the application with `wrangler containers delete <id>` and its images with `wrangler containers images delete`.

## A red smoke step

The `website-deploy` job ends by fetching one panel route, re-rendering every live root of the compiled build and creating an author in one preview against `https://sylament.com`, and it fails when any answers anything but 200, sets a cookie, or loses the author with the returned props or keeps it with the compiled ones.
It runs the replay up to ten times, 30 seconds apart, starting a new one only after a failed check, because for a few minutes after a deploy some requests still reach the previous Worker version or a container that has not rolled over to the new image; a red step is therefore a failure that outlasted the rollout.
Any other exit code of the script, such as a usage error, ends the step at once, and the step is stopped after 15 minutes.
Every request carries `User-Agent: Mozilla/5.0 (compatible; sylament-smoke; +https://sylament.com)`, the form crawlers use, since PHP sends none and Browser Integrity Check challenges a missing or non-standard agent.
A red step after a green `wrangler deploy` means one of four things, and the step's output tells which.

- **Every root answers 400:** the `production` environment's `APP_SECRET` is not the Worker's, so the pages are signed with one secret and the container verifies with another.
  Rotate the secret as in step 6, which says why setting only the Worker's secret does not clear it.
- **Every request answers 403:** a zone security feature challenged the runner, such as Browser Integrity Check, Bot Fight Mode or a WAF custom rule.
  The smoke sends a User-Agent, though Browser Integrity Check also challenges a non-standard one, so look for the rule that fired in the zone's Security events, and turn it off or exempt the backend paths.
- **Roots answer 429:** a rate-limiting rule blocked the runner's address through every replay, so running the job again changes nothing until the rule changes.
  The smoke sends one request per live root plus five (the panel route and the author's four), 400 ms apart, at most 25 in 10 seconds; find the rule in the zone's Security events and raise its limit above what one replay sends in its period.
- **The panel route or one root answers 5xx, or none answers:** the deploy broke the site, most often an example that needs a package a `--no-dev` install lacks, or a container that did not start.
  Read the Worker's logs in the dashboard, and revert the commit or fix it forward.

A deploy that was skipped, because a newer commit is the head of `main`, writes a notice in the job and runs no smoke step: the newer commit's own run deploys and checks once its gates pass.
