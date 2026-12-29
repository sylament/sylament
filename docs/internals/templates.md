# Templates

The reasoning behind `.claude/rules/twig/templates.md`, `.claude/rules/twig/components.md` and the two override rules in `.claude/rules/testing/template-overrides.md`. Each section answers one question; the rule file holds the imperative.

## Why does `templates/` split into `components/` and `partials/`?

Because ux-twig-component decides what is a tag by path. `ComponentTemplateFinder::findAnonymousComponentTemplate()` tries four candidates in order: `<dir>/<Name>.html.twig` and `<dir>/<Name>/index.html.twig` under the application's anonymous-template directory, then `@<Bundle>/components/<Name>.html.twig` and `@<Bundle>/components/<Name>/index.html.twig`. The `components/` segment is hard-coded, so any file under a bundle's `templates/components/` is callable as `<twig:Sylament<Pkg>:<Name> />` whether or not it was written to be. A template `ViewComponent::render()` renders expects the `component` variable that method passes (with `getExtraTemplateData()` and `templateData()` after it); invoked as a tag it has no such variable and dies.

The second finder path is also why an anonymous component gets `<Name>/index.html.twig` for free.

`tests/Architecture/ComponentTemplateLocationTest.php` pins the shape of each half: every file under `components/` must be `components/<Name>/index.html.twig`, and every file under `partials/` must sit one directory deep, `partials/<Name>/<anything>.html.twig`. A component rendered from PHP can therefore grow variants without restructuring, while a second rendering of a tag component has to be a sibling component (panels' `SubNavigationSidebar`, `SubNavigationTabs` and `SubNavigationMobileMenu` beside `SubNavigation`).

## What kinds of template sit under `partials/`?

Anything rendered from PHP or from another template, never as a tag:

- a `ViewComponent::$template` (most of schemas', forms' and tables' partials; `Repeater`, `ToggleButtons` and tables' `Summarizer` carry variants selected by a `*_TEMPLATE` constant or an overridden `$defaultTemplate`);
- an `{% include %}` target (actions' `ActionGroup/*Trigger` templates, chosen by `ActionGroup::getTriggerTemplate()`);
- a controller's or a Twig extension's own `$twig->render()` (panels' `Document/index.html.twig`, the HTML document `PageController` returns, and support's `Styles/index.html.twig`, which `ColorExtension` renders);
- a live component's `template_from_method` target (panels' page and relation-manager partials, set by `PageComponentPass` and `RelationManagerComponentPass` to `getTemplate`);
- a support `Template` value, which the getter that answers it renders through `renderTemplate()` (panels' `Login/Subheading.html.twig` and `EmailVerificationPrompt/Resend.html.twig`);
- a `TemplatedEmail`'s `htmlTemplate()` target, rendered by twig-bridge's `BodyRenderer` (panels' `Email/VerifyEmail.html.twig`);
- a macro file (forms' `TagsInput/Chip.html.twig`, imported by `TagsInput/index.html.twig`).

The macro file exists because `_self` inside a `<twig:>` block resolves to the embedded component template, which carries none of the outer template's macros.

A directory may have no `index.html.twig`. Actions' `partials/Action/` holds five variants and no index, because `Action::$defaultTemplate` is itself one of them (`BUTTON_TEMPLATE`).

Panels' `Page/form.html.twig` and `Page/table.html.twig` `{% extends %}` `Page/index.html.twig` and fill its `page_content` block, and `EditRecord/index.html.twig` extends the form variant. The login page's and the account pages' own templates extend `SimplePage/index.html.twig` and fill its `simple_page_content` block, and the account emails' extend `Email/index.html.twig`, `VerifyEmailChange.html.twig` through `VerifyEmail.html.twig`. That inheritance is the variant freedom `partials/` exists to give.

## Why must a class-backed component declare `template:` and `name:`?

`ComponentFactory::metadataFor()` returns a class component's compile-time configuration before it ever asks the template finder, so a class component never searches for its template. Its name, when not given, is derived in `TwigComponentPass` by matching the FQCN against the **application's** `twig_component.defaults` namespaces; no bundle prepends an entry there, so for a Sylament class derivation either throws or yields whatever name the app's configuration happens to produce. `Modals`, `Notifications`, `GlobalSearch`, support's `LoadingIndicator`, panels' `UserMenu` and `SimpleUserMenu`, and panels' live `Topbar` and `Sidebar` (named `SylamentPanels:LiveTopbar` and `SylamentPanels:LiveSidebar`, beside the anonymous `Topbar` and `Sidebar` tags they render) each declare both.

A class component exists only where PHP reaches something a template cannot. `Modals` walks ux-twig-component's `ComponentStack` to find its host live component, because inside a Twig component `this` is that component, not the host (`docs/progress/actions/modals.md`). `GlobalSearch` is live and keeps the panel id in a `LiveProp` whose hydration writes it back onto the request, since a live request carries no `_sylament_panel` route default (`docs/progress/panels/global-search.md`). Panels' `Topbar` and `Sidebar` classes exist to make the shell live: each is a live component named `SylamentPanels:LiveTopbar` or `SylamentPanels:LiveSidebar` that re-renders the anonymous `Topbar` or `Sidebar` tag on `refresh-topbar` or `refresh-sidebar`, with its panel read on every render (`docs/progress/panels/layout-templates.md`). How a bundle registers its class components is in `.claude/rules/shipped/bundles.md`.

## Why does the block form leak the caller's context?

The pre-lexer compiles a self-closing `<twig:X />` to `{{ component('X', {…}) }}`, and `ComponentRenderer::render()` renders it with an empty outer context, so it inherits nothing. The block form `<twig:X>…</twig:X>` compiles to `{% component 'X' with {…} %}` with no `only` (the tag accepts `only`; the HTML syntax never emits it), and `ComponentNode` then hands the caller's whole context in.

`PropsNode` decides what a prop ends up holding:

- a prop already in the context (passed explicitly, or inherited) keeps that value; the test is `array_key_exists()`, so an explicit `null` counts;
- a prop with a default is reset to the default whenever `__context` carries its name, and `__context` is the caller's context minus the attributes the tag passed, so an inherited same-named variable never wins over a default while an explicit `:name=` still does;
- a prop without a default that is not in the context throws `Prop "<name>" should be defined.`

So the leak is exactly a defaultless prop under the block form: it is silently filled from a same-named caller variable. Under the self-closing form the same prop throws. A prop holding the object a template cannot render without (a field wrapper's `field`, an action modal's `action`, a pagination's `paginator`) stays defaultless on purpose: a default would only move the failure to the template's first read of it, while the bare prop's throw names the prop the call forgot. And a nullable getter passed explicitly (`:color="component.getColor"`) replaces `color = 'primary'` with `null`, which renders uncolored; the call site passes the default itself (`?? 'primary'`, `?? 'md'`).

## Why are bare attributes on a `<twig:>` tag strings?

The pre-lexer treats an attribute prefixed with `:` as an expression and copies it verbatim; any other value becomes a quoted string. `hasContentEl="false"` passes `'false'`, which is truthy. An attribute with no `=` at all passes `true`.

## How do the two attribute bags render a value?

Sylament's `ComponentAttributeBag` (behind `sy_attrs()`) and ux-twig-component's `ComponentAttributes` (which renders through `twig/html-extra`'s `HtmlExtension::htmlAttrValue()`) agree:

| Value | Renders |
| --- | --- |
| `null`, `false` | nothing |
| `true` on `aria-*` | `aria-x="true"` |
| `false` on `aria-*` | `aria-x="false"` |
| `true` on `data-*` | `data-x="true"` |
| `true` elsewhere | `x=""` |
| any other scalar, `0` included | the scalar as a string |

`data-controller` and `data-action` are the exception on the `sy_attrs()` side: the bag reads them as token lists, so a list renders its tokens joined by spaces where ux-twig-component would JSON-encode it, and a `true` adds no token.

`sy_attrs()` merges its sources left to right: later scalars win, `class` and `style` token lists append, `data-controller` and `data-action` append their tokens with each token once, as `ComponentAttributes::defaults()` concatenates the same two keys, and a `class` value may be a string, a list or a conditional map. The append is what lets an application's controller from `extraAttributes()` connect beside the toolkit controller a later source puts on the same root; a `<twig:>` spread (`{{ ...map }}`) builds one props hash instead, so there a later `data-action` still replaces an earlier one. It also accepts `null`, `false` and `''` as a whole source, for the implicit else of a ternary.

Two shapes the bag cannot infer. An attribute guarded on truthiness needs `?: false`, or an empty placeholder renders `placeholder=""`. An attribute that must render empty rather than vanish needs `?? ''`; why `TextInput` and `Hidden` need it for `value` is in `docs/progress/forms/hidden.md`.

## Why is `style` merged by hand in a component tag?

`ComponentAttributes::defaults()` concatenates only `class`, `data-controller` and `data-action`; every other key, `style` included, is replaced by the caller's value. (It merges any key whose value implements `twig/html-extra`'s `MergeableInterface`, but `sy_styles()` returns a plain string, so that path never applies here.) A component emitting an inline color palette through `defaults()` would have the whole palette wiped by any caller `style`, while `sy-color` stayed on the element, so nothing looks broken until the color is wrong. Support's `Button`, `Badge`, `Link`, `IconButton` and `DropdownItem` merge it as `attributes.without('style').defaults({style: sy_styles(ours, attributes.all.style ?? null)})`, ours first so a caller's declaration still wins per property; `Modal` merges its `extraOverlayAttributes` style the same way, since both land on the dialog.

## Why are `twig/html-extra`'s helpers banned when the package is installed?

ux-twig-component requires `twig/html-extra` to render its own bag, so the package is present in every install. Sylament still declares it nowhere and keeps one attribute implementation: `.twig-cs-fixer.dist.php` adds a `ForbiddenFunctionRule` for `html_attr` and `html_classes`, the two helpers that would compete with `sy_attrs()` and `sy_classes()`. Support's bundle registers `AttributeExtension`, so a consuming app needs nothing else.

## Why order props by meaning?

Alphabetical order scrambles names whose order is their meaning, such as `FieldWrapper`'s child schemas `above`, `below`, `before`, `after`, and splits pairs such as `stickyHeader` and `stickyFooter`. Grouping by the order the markup renders them (identity, state, header, content, footer, layout, behavior, passthrough) lets a reader find a prop from the markup. No formatter touches Twig, so the order is judgment; it pays on long lists such as `Section`'s and `Modal`'s.

## Why is a block named `<template>_<region>`?

Every `{% block %}` is a promised name an application overrides through `{% extends '@!<Namespace>/…' %}`, so the name has to say which template and which region it belongs to, and it must never collide with a slot. In an anonymous component every block name is also a slot a caller can fill, and a block named like a slot the props read with `block('content')` changes that slot's emptiness test as soon as it has a non-blank default, renders twice beside the prop's print, and fails with "Variable does not exist" when its default prints the prop it feeds. Slots are camelCase (`content`, `afterHeader`, `labelPrefix`) and a scheme name always holds `_`, so the two sets stay apart. support `Tabs` keeps its `content` block, because that block is the slot's only print and no prop reads it. A block a template inherits keeps its parent's name, since renaming it would declare a second block instead of overriding the first.

A template gets one block per region its component configures as a unit, and no root block, because a file override already replaces the whole file and a root block would only be a second spelling of it.

## Why is a region inside a component tag captured before the tag?

A block written inside a `<twig:X>…</twig:X>` body is silently ignored by an application's override. UX's `ComponentTokenParser` compiles the body into an embedded template of its own, with a fake `{% extends __parent__ %}`, and the override's blocks reach that template only renamed to `outer__<name>_<n>`, or not at all, so the embedded template's block never yields to them. Twig raises no error, and the default renders.

Three other placements were tried. A block wrapping the whole tag is overridable but coarse: an application changing one part re-emits the whole tag call. A block defined outside the tag and printed with `block(outerBlocks.x)` works at one level, but renders empty at the inner level of a partial nested in itself (a `Section` in a `Section`), because UX's `BlockStack` looks the block up under a different host index than it stored it under; that is the commonest schema shape. `{% use %}` of a partial is an error, since a partial with a body is not a trait.

The capture, `{% set x %}{% block … %}{% endblock %}{% endset %}` before the tag and `{{ x }}` inside it, is overridable, takes `parent()`, and holds at every nesting level, because the block belongs to the partial itself. It renders eagerly, whether or not the slot is shown, and sees only the variables set before it. `TemplateBlocksTest` fails an underscore-named block inside a tag body, the shape that would compile and do nothing.

A capture has a second reason, which has nothing to do with a tag body. A region that prints at one of several positions the configuration picks (`table_record_actions` before or after the cells or the columns, `iconHtml` before or after a label, `checkbox_control` and `toggle_control`) is declared once, inside `{% set x %}…{% endset %}`, and `{{ x }}` is printed at each candidate position. Twig forbids two `{% block %}`s of one name in a template, so the region cannot be written at each position, and a block written at only one cannot move with the configuration. The conditions are exclusive, so the captured block prints once per render, and an override of it applies wherever it lands. The trail's `Captured` column says `yes` for either reason.

## Why does a render-hook pair sit outside the block it brackets?

An application overriding a region without `{{ parent() }}` replaces everything inside the block, so a `.before`/`.after` pair inside it would vanish with the region, and another package's hooks with it. Outside the block, the pair survives any override. A start or end hook belongs to its region and sits inside the block at the edge (`panels::body.start` inside `document_body`), so an override that keeps `parent()` keeps it in place.

## What traps does an anonymous component's override hold?

An override at `templates/components/<Ns>/<Name>.html.twig` or `templates/bundles/<Bundle>/components/<Name>/index.html.twig` extends the shipped component, and the anonymous-directory file wins when both exist. A caller's `<twig:block name="x">` fill beats the application's override of block `x`, because the caller's embedded template is the most-derived child. An override that declares its own `{% props %}` drops every parent prop it does not redeclare: the child's `PropsNode` runs first and unsets every context key still in the attribute bag, so the parent's props fall back to their defaults with no error.
