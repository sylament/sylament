---
title: CSS classes and tokens
description: "Restyle Sylament with your own CSS: the sy- classes on every element, the --sy- tokens, and where your stylesheet loads."
---

A `sy-` class names the role of an element in a component.
A `--sy-` token is a CSS variable that sets a scale the stylesheet reads.
Your own CSS restyles Sylament by selecting a class or setting a token, with no build.
`sylament/support` provides the stylesheet and the tokens, and the templates of each package emit the classes of its own components.
Your CSS needs no `!important`, because it sits outside Sylament's [cascade layers](#the-cascade-layers-and-the-load-order).
The example squares the corners of every button.

```css
/* assets/styles/app.css */
.sy-btn {
    border-radius: 0;
}
```

## Adding your stylesheet

A stylesheet of your own is plain CSS that selects `sy-` classes and sets `--sy-` tokens.
A rule for the dark mode selects the `.dark` class on `<html>`, as [Dark mode](../styling/dark-mode.md#writing-css-for-the-dark-mode) explains.

On a panel, add the sheet with `assets()`, which [Themes](../styling/themes.md#adding-a-stylesheet) explains, or import it from an importmap entrypoint that the panel names, which [Panel](../panels/panel.md#setting-the-importmap-entrypoints) explains.
A stylesheet that an importmap entrypoint imports loads after every other sheet of the page.

Change a palette through `sylament.colors` or `colors()` rather than in CSS.
A component picks its shades from the palette the server holds, as [Colors](../styling/colors.md#overriding-a-shade-in-css) explains.

On a page of your own, link the sheet after `sylament_styles()`, which [Themes](../styling/themes.md#linking-sylaments-styles-outside-a-panel) explains.
The example links `styles/app.css` in the `<head>` of a layout of your own.

```twig
{# templates/base.html.twig #}
<head>
    {{ sylament_styles() }}
    <link rel="stylesheet" href="{{ asset('styles/app.css') }}">
</head>
```

## How the classes are named

A Sylament class is `sy-<code>-<component>`, where `<code>` is two letters that name the package emitting it.
The classes of `sylament/support` carry no code, so a support component's class is `sy-<component>`, such as `sy-btn`.
A part appends its name to the component's class: `sy-<component>-<part>`.

| Package | Class prefix |
| --- | --- |
| `sylament/support` | `sy-` |
| `sylament/actions` | `sy-ac-` |
| `sylament/forms` | `sy-fo-` |
| `sylament/infolists` | `sy-in-` |
| `sylament/notifications` | `sy-no-` |
| `sylament/panels` | `sy-pa-` |
| `sylament/schemas` | `sy-sc-` |
| `sylament/tables` | `sy-ta-` |

A part's name ends in its role: `-ctn` for a container (`sy-ta-ctn`), `-btn` for a button (`sy-pa-sidebar-item-btn`) and `-wrp` for a wrapper (`sy-input-wrp`).
`-has-<part>` says that a part is present (`sy-pa-page-has-sub-navigation`), and `-not-<state>` that a state is off.

A class that names no component, such as `sy-active` and the families `sy-size-<size>` and `sy-align-<alignment>`, marks a state or a modifier that several packages share.
[State and modifier classes](#state-and-modifier-classes) lists them.
A component's color adds `sy-color` and `sy-color-<name>`, as [Color policies](color-policies.md#painting-the-slots-in-your-stylesheet) explains.

The bare `sy` class marks every component root that can render standalone.
Sylament's reset applies to an element with `sy` and to everything inside it, never to the rest of the page.
Add `sy` to an element of your own that renders outside any Sylament component and needs that reset.

## Finding a component's class

Your browser's inspector shows the classes of any element Sylament draws and the rules that style it.
A component's root carries `sy` and the component's class.
Every other class follows the naming scheme, so the inspector shows it, and so does the template that draws the element.

A package's templates are under `vendor/sylament/<package>/templates/`: `components/<Name>/index.html.twig` for a `<twig:>` tag and `partials/<Name>/` for the rest, as [Templates](templates.md#finding-a-template-and-its-blocks) explains.
This command lists every word of a package's templates that starts with `sy-`, which includes a few attribute names:

```console
grep -rhoE 'sy-[a-z0-9-]+' vendor/sylament/tables/templates | sort -u
```

## Scoping a rule to one panel

A panel's pages carry `sy-panel-<id>` on `<body>`, beside `sy`, where `<id>` is the id the panel's `id()` sets, as [Panel](../panels/panel.md#setting-the-id-and-the-path) explains.
A rule that starts with it applies to the pages of that panel and to no other.
A Sylament component on a page of your own is outside it, since only a panel's pages carry the class.
The example sets the radius and the sidebar's width for the backoffice panel only.

```css
.sy-panel-backoffice {
    --sy-radius-lg: 0;
    --sy-sidebar-width: 20rem;
}
```

## Scoping a rule to one page

The root `<div>` of a panel page carries `sy-pa-page`, and the root of a [simple page](../panels/pages.md#showing-a-page-without-the-sidebar) carries `sy-pa-simple-page`.
A page also carries the classes its `getPageClasses()` returns, which is an empty list on a page of your own.

The page templates write the first two classes, and the pages of a [resource](../panels/resources.md) return the others from `getPageClasses()` by default.
The `<slug>` is the resource's slug with each `/` turned into `-`, and `<key>` is the route key of the page's record.

| Class | Where it sits |
| --- | --- |
| `sy-pa-page` | The root of a page drawn with Sylament's page template, a simple page excepted |
| `sy-pa-simple-page` | The root of a simple page |
| `sy-pa-resource-list-records-page` | The root of a resource's list page |
| `sy-pa-resource-create-record-page` | The root of a resource's create page |
| `sy-pa-resource-edit-record-page` | The root of a resource's edit page |
| `sy-pa-resource-manage-related-records-page` | The root of a resource's [page of related records](../panels/relation-managers.md#listing-related-records-on-a-page-of-their-own) |
| `sy-pa-resource-<slug>` | The root of each of those four pages |
| `sy-pa-resource-record-<key>` | The root of an edit page and of a page of related records |

An override of `getPageClasses()` on a resource's page replaces these defaults.
Spread `parent::getPageClasses()` into the list to keep them.
The first example gives the ledger page the class `app-ledger-page`.

<Example name="customization/css/page-classes" no-preview />

A rule that starts with that class styles the ledger page only:

```css
.app-ledger-page .sy-pa-header-heading {
    font-family: var(--sy-font-serif);
}
```

The second example keeps the defaults of a post's edit page and adds the class `app-post-editor`.

<Example name="customization/css/resource-page-classes" no-preview />

## Styling one column by its name

A table gives each body cell of a column the class `sy-ta-cell-<name>`, and the column's header cell `sy-ta-header-cell-<name>`.
The summary and search rows carry neither class.

`<name>` is the name that `make()` gives the column, as [Column features](../tables/columns.md#naming-the-value-a-column-shows) explains, with each dot-separated segment in kebab case and the dots kept.
The names `published_at` and `publishedAt` give `published-at`, and `author.name` gives `author.name`.
A selector escapes the dot with a backslash.

A hook at `TablesRenderHook::HEADER_CELL` that returns HTML replaces the header cell, and its class with it, as [Render hooks](render-hooks.md#table-positions) explains.

The example styles the cells of a `published_at` column and the header of an `author.name` column.

```css
.sy-ta-cell-published-at {
    font-variant-numeric: tabular-nums;
}

.sy-ta-header-cell-author\.name {
    color: var(--sy-primary-600);
}
```

## Styling the panel by its layout

The shell root of a panel page is a `<div class="sy sy-pa-body">` inside `<body>`.
It carries a class for each layout choice the panel makes, and a simple page's root carries none of the `sy-pa-body-has-*` classes.
`sy-pa-sidebar-collapsed` sits on `<html>` whatever the width of the window.
Every shipped rule that reads it applies from the `lg` breakpoint, so write a rule of yours inside `@media (min-width: 64rem)`.
The example draws a divider beside the sidebar's rail while the user keeps it collapsed.

```css
@media (min-width: 64rem) {
    .sy-pa-sidebar-collapsed .sy-pa-body-has-sidebar-collapsible-on-desktop .sy-pa-sidebar {
        border-inline-end: 1px solid var(--sy-gray-200);
    }
}
```

| Class | Where it sits |
| --- | --- |
| `sy-pa-document` | The `<body>` of every panel page, which carries the panel's font |
| `sy-pa-body` | The shell root of every panel page, a simple page's included |
| `sy-pa-body-has-navigation` | The shell root while the panel has navigation, which `navigation(false)` removes, as [Navigation](../panels/navigation.md#building-the-navigation-yourself) explains |
| `sy-pa-body-has-topbar` | The shell root while the panel has a topbar, as [Layout](../panels/layout.md#hiding-the-topbar) explains |
| `sy-pa-body-has-top-navigation` | The shell root of a panel that moves its navigation to the topbar, as [Layout](../panels/layout.md#moving-the-navigation-to-the-topbar) explains |
| `sy-pa-body-has-sidebar-collapsible-on-desktop` | The shell root of a panel whose sidebar collapses to a rail on a wide screen, as [Layout](../panels/layout.md#collapsing-the-sidebar-on-desktop) explains |
| `sy-pa-body-has-sidebar-fully-collapsible-on-desktop` | The shell root of a panel whose sidebar collapses away on a wide screen, unless the rail is on too |
| `sy-pa-sidebar-open` | The shell root while the drawer is open on a narrow screen |
| `sy-pa-sidebar-collapsed` | `<html>`, while the user keeps the sidebar collapsed on a wide screen |

## Changing the corner radius

`--sy-radius-sm`, `--sy-radius-md`, `--sy-radius-lg` and `--sy-radius-xl` set the corners of the components.
Set them on `:root` to change every component, or on an element to change those inside it.
A shape that is fully rounded, such as a toggle's track, keeps its shape.
The example draws a button, a badge and a section twice, the second time inside an element that sets the three radii to `0`.

<Example name="customization/css/radius" />

| Token | What it rounds |
| --- | --- |
| `--sy-radius-sm` | Such as the focus ring of a link; `0.25rem` |
| `--sy-radius-md` | Such as a badge, a dropdown item, the theme switcher's buttons, a table's sort button and a color column's swatch; `0.375rem` |
| `--sy-radius-lg` | Such as a button, an icon button, an input's box, a dropdown panel, a tab, the pagination and the sidebar and topbar items; `0.5rem` |
| `--sy-radius-xl` | Such as a section, a fieldset, a modal window, a repeater item, a table's card, contained tabs and a notification; `0.75rem` |

## Changing the density

`--sy-spacing` is the step that every padding, margin, gap and size in spacing units multiplies, `0.25rem` by default.
A smaller value draws a denser interface, and the icons shrink with it.
The example draws a button and a section twice, the second time inside an element that sets the step to `0.1875rem`.

<Example name="customization/css/density" />

## Changing the type scale

Each size reads `--sy-text-<step>` for its font size and `--sy-text-<step>--line-height` for its line height, which is a number without a unit.
An element that sets a line height of its own ignores the token, as a text input does.
The example draws a button and a badge twice, the second time inside an element that enlarges the `sm` and `xs` steps.

<Example name="customization/css/type-scale" />

| Token | Default and readers |
| --- | --- |
| `--sy-text-xs` | `0.75rem`; a badge, and a button or a link of size `xs` |
| `--sy-text-xs--line-height` | `calc(1 / 0.75)` |
| `--sy-text-sm` | `0.875rem`; a button, a dropdown item, a link, a label and most text of tables and forms |
| `--sy-text-sm--line-height` | `calc(1.25 / 0.875)` |
| `--sy-text-base` | `1rem`; the headings of a section and a modal, a table's header, a text of size `md`, and an `<h5>` in `sy-prose` |
| `--sy-text-base--line-height` | `calc(1.5 / 1)` |
| `--sy-text-lg` | `1.125rem`; the subheading of a panel's page, a text of size `lg`, and an `<h4>` in `sy-prose` |
| `--sy-text-lg--line-height` | `calc(1.75 / 1.125)` |
| `--sy-text-xl` | `1.25rem`; the brand name of a panel, and an `<h3>` in `sy-prose` |
| `--sy-text-xl--line-height` | `calc(1.75 / 1.25)` |
| `--sy-text-2xl` | `1.5rem`; the heading of a panel's page below a 40rem wide screen and of a simple page, and an `<h2>` in `sy-prose` |
| `--sy-text-2xl--line-height` | `calc(2 / 1.5)` |
| `--sy-text-3xl` | `1.875rem`; the heading of a panel's page from a 40rem wide screen, and an `<h1>` in `sy-prose` |
| `--sy-text-3xl--line-height` | `calc(2.25 / 1.875)` |

## Changing the font families

`--sy-font` is the face of a panel, read only inside a panel's pages, so a page of your own keeps its own typography.
`--sy-font-mono` and `--sy-font-serif` are read everywhere.
`code`, `kbd`, `samp` and `pre` inside `sy` markup read the mono face, and so does text set in mono.
Text set in serif reads the serif face.
`font()`, `monoFont()` and `serifFont()` set the three tokens for a panel, and load the family's files, as [Themes](../styling/themes.md#changing-the-font) explains.
A rule of yours outside the layers beats those setters, but a family that CSS alone names loads no font file.

The example sets the serif face to Georgia on every page.

```css
:root {
    --sy-font-serif: Georgia, serif;
}
```

| Token | Default |
| --- | --- |
| `--sy-font` | `'Inter Variable', ui-sans-serif, system-ui, sans-serif` |
| `--sy-font-mono` | `ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', 'Courier New', monospace` |
| `--sy-font-serif` | `ui-serif, Georgia, Cambria, 'Times New Roman', Times, serif` |

## Sizing the sidebar and the topbar

`--sy-sidebar-width` sets the width of the sidebar on a wide screen and of the drawer on a narrow one.
`--sy-sidebar-collapsed-width` sets the width of the rail, and `--sy-topbar-height` the minimum height of the topbar, which taller content still grows.
`sidebarWidth()` and `collapsedSidebarWidth()` set the first two for a panel, as [Layout](../panels/layout.md#setting-the-sidebar-width) explains.
A rule of yours outside the layers beats both setters.
Set the topbar's height in CSS.
The example raises the topbar's minimum height on the backoffice panel.

```css
.sy-panel-backoffice {
    --sy-topbar-height: 3.5rem;
}
```

| Token | Default |
| --- | --- |
| `--sy-sidebar-width` | `18rem` |
| `--sy-sidebar-collapsed-width` | `4.5rem` |
| `--sy-topbar-height` | `4rem` |

## Drawing your own control with a shipped skin

`sy-checkbox` on an `<input type="checkbox">` draws it as Sylament draws a checkbox, and `sy-radio-input` does the same for an `<input type="radio">`.
Both skins draw the checked, disabled and focus states, and the danger look of `aria-invalid="true"`.
The example draws a checked checkbox and a checked radio button of your own markup with the skins.

<Example name="customization/css/control-skin" />

## The cascade layers and the load order

Sylament's rules sit in four cascade layers that your CSS meets, in this order: `theme`, `base`, `components` and `utilities`.
Tailwind uses the same four names, so a Tailwind build of your own shares them, and its `utilities` outrank Sylament's `components`.
A normal declaration outside every layer beats any layered one, whatever its specificity or position, so your CSS overrides Sylament without `!important`.

A layered `!important` declaration beats every unlayered one, an unlayered `!important` included, so a rule of yours outside the layers cannot override it.
An `!important` of yours beats it inside the same layer, by a higher specificity or a later position.
It also beats it inside an earlier layer, such as `theme`.
Sylament ships these `!important` declarations.

| Declaration | What it forces |
| --- | --- |
| `.sy-cloak` | `display: none` while scripting is on, until a controller removes the class |
| `@media (prefers-reduced-motion: reduce)` | Near instant animations and transitions, and no smooth scrolling, inside `sy` markup |
| `[hidden]` | `display: none` on an element with the `hidden` attribute inside `sy` markup |
| `.filepond--drop-label` | The opacity of the file upload's drop label |
| FilePond and Cropper.js | The vendors' own `!important` declarations, scoped to the file upload |

A page prints its sheets in this order, and when two rules of one layer have the same specificity, the later sheet wins:

1. Sylament's stylesheet, or the compiled theme that replaces it, then its fonts.
2. The stylesheets of `sylament.stylesheets`, in the order of the configuration.
3. The sheets of a panel's `assets()`, or the `assets` that you hand to `sylament_styles()`.
4. A `<style>` with the palettes that differ from the defaults, outside every layer.
5. The font providers' tags, and a panel's `<style>` that sets the sidebar's widths and the fonts in the `theme` layer.
6. The stylesheets that the importmap entrypoints import, then the importmap.

On a page of your own, `sylament_styles()` prints the first four, and your sheet comes after them.
The order has three limits.
CSS that a lazy controller or a dynamic `import()` adds at runtime lands after yours.
On a page of your own, a Turbo Drive visit adds the new page's sheets after the old page's.
A stray `@layer components;` statement in a sheet that loads before your Tailwind reorders the layers, whatever the load order.

## State and modifier classes

A state or modifier class names no component, and several packages emit it beside the class of the element they change.
A rule selects it together with that class, such as `.sy-btn.sy-disabled`.

### States

Each class reports a state of the element it sits on, beside the class that names the element.

| Class | What it marks |
| --- | --- |
| `sy-active` | The current one of a set: a tab, a wizard step, a navigation item, the pressed theme switcher button |
| `sy-clickable` | On a modal's `<dialog>` that closes on a click away, and on a table row the user can click |
| `sy-cloak` | On an element hidden until its controller applies the stored state: a persisted section, repeater or tabs |
| `sy-collapsed` | On a section, a repeater item, a table group or a sidebar group while it is collapsed |
| `sy-collapsible` | On a section, a repeater, a table group's header or a sidebar group that the user can collapse |
| `sy-disabled` | On a disabled badge, button, dropdown item, icon button, input wrapper or link, and on a disabled toggle button |
| `sy-hidden` | On an element its component hides: a grid item, a flex child, a repeater's reorder actions with fewer than two items, and an unused wizard footer button |
| `sy-loading` | On an editable table cell while its write runs, which dims it |
| `sy-selected` | On a selected table row or select option, a tab strip's active overflow tab, and a dropdown item you mark, as [Dropdown](../support/dropdown.md#marking-an-item-as-selected) explains |
| `sy-striped` | On every second record row of a table with `striped()`, restarting at each group. Also on the summary's header row, and on the all-records summary row when the table has no page summary |
| `sy-fixed-positioning-context` | Always on a modal's `<dialog>`: a select inside it positions its dropdown with `fixed` |
| `sy-absolute-positioning-context` | You write it on a container inside a modal: a select inside it positions its dropdown with `absolute` |

### Modifiers and families

Each class is added by a setting of its component, or is a family whose value a setting picks.

| Class | What it marks |
| --- | --- |
| `sy-align-<alignment>` | A component's alignment: `start`, `left`, `center`, `end`, `right`, `justify` or `between`; a summary cell falls back to `sy-align-start` |
| `sy-vertical-align-<alignment>` | `start`, `center` or `end`. A start- or left-aligned modal's header carries `sy-vertical-align-center` with an icon and a heading but no description |
| `sy-size-<size>` | `xs` to `xl` on a badge, a button, an icon button and a link, up to `2xl` on an icon. A size of your own becomes a class as written |
| `sy-font-<weight>` | The weight of a link or a text, from `sy-font-thin` to `sy-font-black` |
| `sy-font-<family>` | The family of a text or a text column: `sy-font-sans`, `sy-font-serif` or `sy-font-mono` |
| `sy-compact` | On a section and a table repeater drawn with `compact()`: tighter padding |
| `sy-contained` | On tabs and a wizard drawn in a card |
| `sy-vertical` | On tabs drawn with `vertical()`: stacked in a column |
| `sy-inline` | On an input affix inside the box, and on an inline radio field, toggle buttons field, [schema](../schemas/index.md) or table cell |
| `sy-growable` | On a child that fills the free width: a child of a flex component, and a table header cell with `grow()` |
| `sy-wrapped` | On content allowed to wrap onto several lines: a badge's label, a table's header and cells, a table repeater's header |
| `sy-sr-only` | Hides an element visually and leaves it to screen readers; forms, tables and panels write it on labels and live regions |
| `sy-autosizable` | On the input wrapper of a textarea with `autosize()` |
| `sy-reorderable` | On each chip of a tags input with `reorderable()` |
| `sy-revealable` | On the `<input>` of a text input with `revealable()` |
| `sy-truncated` | On a repeater item's label while `truncateItemLabel()` holds |
| `sy-bulleted` | On a text column's cell drawn with `bulleted()`, and on the list of a `Values` summary |
| `sy-circular` | On the root of an image column drawn with `circular()` |
| `sy-stacked` | On the root of an image column drawn with `stacked()` |

## Classes of the support components

The templates of `sylament/support` carry these classes, none of which has a package code.
A component's root also carries the bare `sy`, and a part of a component is `sy-<component>-<part>`.
The inspector shows the other parts.

### Buttons, links and badges

The tags that draw a button, a link, a badge, an icon and a spinner write these classes on their root.

| Class | What it marks |
| --- | --- |
| `sy-btn` | Root of `<twig:SylamentSupport:Button>`, a `<button>` or an `<a>`; also each option label of a toggle buttons field |
| `sy-outlined` | On a button drawn with the `outlined` prop, beside `sy-btn` |
| `sy-icon-btn` | Root of `<twig:SylamentSupport:IconButton>`, a `<button>` by default; the modal's close button is one |
| `sy-link` | Root of `<twig:SylamentSupport:Link>`, an `<a>` by default |
| `sy-badge` | Root of `<twig:SylamentSupport:Badge>`, a `<span>` by default; also each value badge of a select field |
| `sy-icon` | Every icon: an `<svg>`, an `<img>` for an icon name that holds a `/`, or a `<span>` around an icon that is a `Markup` |
| `sy-loading-indicator` | Root of the spinner; it carries `sy-size-<size>` when a size is set, and no `sy-icon` |

### Inputs and menus

The input wrapper, the dropdown and the theme switcher carry `sy` on their root.

| Class | What it marks |
| --- | --- |
| `sy-input-wrp` | Root of `<twig:SylamentSupport:InputWrapper>`, the box that draws a text input's border and ring |
| `sy-invalid` | On the input wrapper's root while its value is invalid; draws the danger ring |
| `sy-input` | The text `<input>` or `<textarea>` inside an input wrapper, which draws it without a border; a text input column draws it too |
| `sy-input-has-inline-prefix` | Beside `sy-input` under an inline prefix; drops the input's padding at the start |
| `sy-input-has-inline-suffix` | Beside `sy-input` under an inline suffix; drops the input's padding at the end |
| `sy-select-input` | The native `<select>` inside an input wrapper, drawn without a border and with a chevron; a select column and the table's grouping selects draw it too |
| `sy-select-input-has-inline-prefix` | Beside `sy-select-input` under an inline prefix; drops the select's padding at the start |
| `sy-radio-input` | An `<input type="radio">` drawn with the radio skin |
| `sy-toggle` | The switch's root, a `<label>`, or a `<span>` on an inline toggle; a toggle column draws it too |
| `sy-toggle-track` | The `<span>` that draws the switch's track |
| `sy-toggle-thumb` | The `<span>` that draws the switch's thumb, inside the track |
| `sy-dropdown` | Root `<div>` of `<twig:SylamentSupport:Dropdown>` |
| `sy-dropdown-panel` | The floating panel of a dropdown, hidden until the dropdown opens |
| `sy-dropdown-item` | Root of `<twig:SylamentSupport:DropdownItem>`, a `<button>` by default |
| `sy-dropdown-item-label` | The `<span>` of an item that holds its label |
| `sy-theme-switcher` | Root `<div role="group">` of `<twig:SylamentSupport:ThemeSwitcher>` |

### Sections, fieldsets and modals

A section and a modal draw each part only while it has something to show, and each row says when.

| Class | What it marks |
| --- | --- |
| `sy-section` | Root `<section>` of `<twig:SylamentSupport:Section>` |
| `sy-section-header` | The `<header>`, drawn while the section has an icon, a heading, a description or content after the header, or is collapsible |
| `sy-section-content` | The padded `<div>` around the content, not drawn when the `hasContentEl` prop is `false` |
| `sy-section-footer` | The `<footer>`, drawn while the section has footer content |
| `sy-aside` | On the root of a section with `aside`: the header and the content side by side |
| `sy-divided` | On the root of a section with `divided`: a line between the content's elements |
| `sy-secondary` | On the root of a section with `secondary`: a card on a gray background |
| `sy-fieldset` | Root `<fieldset>` of `<twig:SylamentSupport:Fieldset>` |
| `sy-modal` | Root `<dialog>` of `<twig:SylamentSupport:Modal>`, which spans the viewport and paints the dimmed backdrop |
| `sy-modal-window` | The visible panel: a `<div>`, or a `<form>` when the modal has a submit handler |
| `sy-modal-header` | The `<header>`, drawn while the modal has an icon, a heading or a description |
| `sy-modal-heading` | The `<h2>` that holds the heading |
| `sy-modal-content` | The `<div>` around the content, drawn while the modal has content |
| `sy-modal-footer` | The `<footer>`, drawn while the modal has footer content or footer actions |
| `sy-modal-footer-actions` | The `<div>` around the footer actions, drawn when the modal gets no footer slot |

### Navigation, grids and drag and drop

The tab strip, the breadcrumbs, the pagination and the grid write these classes, and two are set by a controller.

| Class | What it marks |
| --- | --- |
| `sy-tabs` | Root `<nav>` of `<twig:SylamentSupport:Tabs>` |
| `sy-tabs-item` | Root of `<twig:SylamentSupport:TabsItem>`, a `<button>` or an `<a>`; also the button that opens a tab strip's overflow menu |
| `sy-breadcrumbs` | Root `<nav>` of `<twig:SylamentSupport:Breadcrumbs>` |
| `sy-ltr` | On the separator icon for a left-to-right document; the stylesheet hides it in a right-to-left one |
| `sy-rtl` | On the separator icon for a right-to-left document; the stylesheet hides it in a left-to-right one |
| `sy-pagination` | Root `<nav>` of `<twig:SylamentSupport:Pagination>`, which a table draws under its records |
| `sy-grid` | The container class that [`sy_grid()`](../schemas/custom-components.md#laying-out-items-on-the-grid) returns, on a schema's or a form layout's grid |
| `<breakpoint>:sy-grid-col-span` | On a grid item with a span set for a breakpoint, written with the breakpoint, a colon and the class: `lg:sy-grid-col-span` |
| `sy-sortable-ghost` | The placeholder of the item the user is dragging in a sortable list; the sortable controller sets it |
| `sy-copyable-live-region` | A visually hidden `<div>` the clipboard controller adds at the first copy, to announce each copy to screen readers |

### Long rich text

`sy-prose` styles the headings, lists, links, code, quotes, tables, rules and images of the HTML inside it, in light and in dark mode.
A text entry carries it under `prose()` and `markdown()`, and you can write both classes on elements of your own.
Write them inside a Sylament component, or beside `sy` outside one.

| Class | What it marks |
| --- | --- |
| `sy-prose` | The element around long rich text |
| `sy-not-prose` | A part inside it that the heading, list, link, code and table styles leave alone; its text still takes the color and size around it, a `<blockquote>` its quote style, and no space separates the part from what stands before and after it |

## Classes of the forms package

The templates of `sylament/forms` carry these classes, each written `sy-fo-<field>-<part>` unless the row says otherwise, and the inspector shows the rest of a field's parts.
A field's control sits inside the field wrapper's `sy-fo-field`.

| Class | What it marks |
| --- | --- |
| `sy-fo-field` | Root `<div>` of every field but a hidden one, and of each child of a fused group |
| `sy-fo-field-has-inline-label` | The same root `<div>`, while the field's [label sits beside it](../forms/fields.md#placing-the-label-beside-the-field) |
| `sy-fo-field-label-content` | The `<span>` with the label text and the required mark, drawn while the label is visible |
| `sy-fo-field-error-list` | The `<ul>` that holds a field's validation messages |
| `sy-fo-field-error-message` | One `<li>` per validation message of the field |
| `sy-fo-textarea` | The textarea's input wrapper, with `sy-autosizable` under `autosize()`; the `<textarea>` itself carries `sy-input`, which [Input wrapper](../support/input-wrapper.md) explains |
| `sy-fo-text-input-copy` | The copy button that `copyable()` adds to a text input's affixes |
| `sy-fo-text-input-hide-password` | The hide button that `revealable()` adds to a text input |
| `sy-fo-text-input-show-password` | The show button that `revealable()` adds to a text input |
| `sy-fo-checkbox` | The `<input type="checkbox">` of a checkbox and of each option of a checkbox list, beside `sy-checkbox` |
| `sy-fo-checkbox-list` | Root `<div role="group">` of a checkbox list |
| `sy-fo-radio` | Root `<div role="radiogroup">` of a radio field, with `sy-inline` under `inline()` |
| `sy-fo-toggle-buttons` | Root of a toggle buttons field, with `sy-inline` under `inline()` and `sy-btn-group` when grouped |
| `sy-btn-group-btn` | Each button of a grouped toggle buttons field; no rule styles it |
| `sy-fo-tags-input` | The tags input's input wrapper, which holds the chips |
| `sy-fo-key-value` | The key-value field's input wrapper, which holds its table |
| `sy-fo-file-upload` | Root `<div role="group">` of a file upload, with a modifier class under `avatar()` |
| `sy-fo-fused-group` | Root `<div role="group">` of a fused group, which draws its children in one ring |
| `sy-fo-repeater` | Root of a repeater in its default view |
| `sy-fo-repeater-item` | Each item of a repeater in its default view, an `<li>` |
| `sy-fo-repeater-item-header` | The header of a repeater item, drawn while the item has one |
| `sy-fo-simple-repeater` | Root of a repeater drawn with `simple()` |
| `sy-fo-table-repeater` | Root of a repeater drawn with `table()`, with `sy-compact` under `compact()` |
| `sy-fo-hidden` | The `<input type="hidden">` of a hidden field; no rule styles it |

## Classes of the schemas package

The templates of `sylament/schemas` carry these classes, each written `sy-sc-<component>` unless the row says otherwise.
The inspector shows the other parts of a component.

| Class | What it marks |
| --- | --- |
| `sy-sc` | Root `<div>` of every schema, beside `sy-inline` for an inline schema and the grid classes otherwise |
| `sy-sc-section` | The outer `<div>` of a section component, around its label and the support section |
| `sy-sc-fieldset` | Added to the root of the support fieldset a fieldset component draws |
| `sy-sc-grid` | Root `<div>` of a grid component; no rule styles it |
| `sy-sc-group` | Root `<div>` of a group component; no rule styles it |
| `sy-sc-flex` | Root `<div>` of a flex component, beside `sy-from-<breakpoint>` and the alignment classes |
| `sy-dense` | On the root of a flex component with `dense()`: a smaller gap between its children |
| `sy-from-<breakpoint>` | On a flex component's root: its `from()` breakpoint (`sy-from-md`), or `sy-from-default` when none is set |
| `sy-sc-actions` | Root `<div>` of an actions component |
| `sy-sc-actions-ctn` | The row that holds the actions, with `sy-width-full` under `fullWidth()`, else the alignment class |
| `sy-width-full` | On `sy-sc-actions-ctn` under `fullWidth()`: the actions share the width in equal columns |
| `sy-sc-text` | The `<span>` of a text component, with its size, weight, font family and color classes |
| `sy-sc-icon` | The `<svg>` of an icon component, beside its color classes |
| `sy-sc-tabs` | Root `<div>` of a tabs component, with `sy-contained`, `sy-vertical` and `sy-cloak` as set |
| `sy-invisible` | On the tab strip's `<nav>` of tabs with `scrollable(false)`, until the tabs controller has measured it |
| `sy-tabs-item-badge-placeholder` | A `<span>` in the badge slot of a tab with a lazy loaded badge, until the controller fills it |
| `sy-sc-wizard` | Root `<div>` of a wizard component, with `sy-contained` as set |
| `sy-sc-wizard-header-step` | Each step of the wizard's header, an `<li>` |
| `sy-completed` | On each header step before the current one; the wizard controller toggles it |

## Classes of the infolists package

The wrapper that `sylament/infolists` draws around an entry carries these classes, each written `sy-in-entry-<part>` unless the row says otherwise.

| Class | What it marks |
| --- | --- |
| `sy-in-entry` | Root `<div>` of an entry's wrapper |
| `sy-in-entry-has-inline-label` | The same root `<div>`, while the entry's label sits beside its content |
| `sy-in-entry-label` | The `<div role="term">` with the label's text, which carries `sy-sr-only` under `hiddenLabel()` |
| `sy-in-entry-label-col` | The column that holds the visible label, the hint and the label schemas |
| `sy-in-entry-content-col` | The column that holds what the entry shows, the content schemas and the helper text |
| `sy-in-entry-affix` | The `<div>` of what stands before or after what the entry shows, such as a text entry's actions |
| `sy-in-entry-content` | What the entry shows: an `<a>` under `url()`, a `<button>` under `action()`, else a `<div>`, with `sy-align-<alignment>` when it is aligned |
| `sy-in-placeholder` | The `<p>` with the placeholder of an entry whose value is blank |
| `sy-in-text` | Root `<div>` of what a text entry shows, with `sy-numeric` under `money()` and `numeric()` |
| `sy-in-text-item` | Each value of a text entry: a `<span>`, or an `<li>` in a list, with `sy-prose` when the value is prose or Markdown |
| `sy-in-text-icon-before`, `sy-in-text-icon-after` | The icon of a value, by its side |
| `sy-in-text-has-badges`, `sy-in-text-has-line-breaks` | The root of a list of badges, or of one value per line |
| `sy-in-text-list-limited` | The root of a list cut at its limit |
| `sy-in-text-list-limited-message` | The `<div>` that counts, shows or hides the rest of the list |
| `sy-in-icon` | Root `<div>` of what an icon entry shows |
| `sy-in-icon-has-line-breaks` | The same `<div>`, with one icon per line |
| `sy-in-color` | Root `<div>` of what a color entry shows |
| `sy-in-color-item` | The swatch of each value of a color entry |
| `sy-in-key-value` | The `<table>` of a key-value entry |
| `sy-in-repeatable` | The `<ul>` with the items of a repeatable entry, or a `<div>` while it has none, with `sy-contained` unless `contained(false)` is called |
| `sy-in-repeatable-item` | The `<li>` of each item |
| `sy-in-table-repeatable` | The `<div>` around the table of a repeatable entry under `table()` |
| `sy-in-image` | Root `<div>` of what an image entry shows, with `sy-circular`, `sy-wrapped` and `sy-stacked` by what you set |
| `sy-in-image-overlap-<steps>`, `sy-in-image-ring`, `sy-in-image-ring-<width>` | The same root `<div>` of a stacked image entry, by its overlap and ring |
| `sy-in-image-limited-remaining-text` | The `<div>` that counts the images past the limit |

## Classes of the actions package

The templates of `sylament/actions` carry the class `sy-ac` on an action's trigger.
A few other elements carry `sy-ac-<part>`, which the inspector shows.
An action's own look is the support tag that draws it, so its button is `sy-btn`, its link `sy-link`, and so on.

| Class | What it marks |
| --- | --- |
| `sy-ac` | On the root of an action's trigger, beside the class of the support tag that draws it |
| `sy-ac-group` | The `<div>` around the inline row of an action group drawn with `dropdown(false)` |
| `sy-ac-modal-errors` | The `<ul>` in an action's modal that lists the errors naming no field |

## Classes of the notifications package

The templates of `sylament/notifications` carry these classes, each written `sy-no-<part>` unless the row says otherwise.
The parts of a toast, from its icon to its close button, follow the scheme, and the inspector shows them.

| Class | What it marks |
| --- | --- |
| `sy-no` | Root `<div role="status">` of the notifications host, with `sy-align-<alignment>` and `sy-vertical-align-<alignment>` |
| `sy-no-notification` | Root `<div>` of each toast, with `sy-status-<status>` and, for a color other than gray, the color classes |
| `sy-status-<status>` | On a toast whose `status()` is set: `danger`, `info`, `success`, `warning` or a string of your own; no rule styles it |
| `sy-closing` | On a toast while it closes, from the moment its controller starts the fade until the element removes itself |

## Classes of the tables package

The templates of `sylament/tables` carry these classes, each written `sy-ta-<component>-<part>`, and the inspector shows the rest of a table's parts.
Every one sits inside the root `sy-ta` unless the row says otherwise.

### The frame, the toolbar and the banners

Every row is an element of the table's frame, from its card to the box that scrolls the records.

| Class | What it marks |
| --- | --- |
| `sy-ta` | Root `<div>` of every table, with the table controller when selection, reordering, grouping, polling or lazy loading is on |
| `sy-ta-ctn` | The card inside the root, which draws the ring and clips what it holds to its rounded corners |
| `sy-ta-header` | The band with the heading, the description and the header actions, drawn while the table has one of them |
| `sy-ta-grouping-settings` | The grouping selector in the toolbar |
| `sy-ta-search-field` | Root `<label>` of `<twig:SylamentTables:SearchField>`, the global search and each column's search |
| `sy-ta-search-input` | The `<input type="search">` inside the search field |
| `sy-ta-col-manager` | Root of `<twig:SylamentTables:ColumnManager>`, drawn when the column manager opens as a dropdown |
| `sy-ta-filters` | Root of `<twig:SylamentTables:Filters>`, the filters panel, drawn when the filters are not in a modal |
| `sy-ta-filter-indicators` | The row of active filters, drawn while any filter has an indicator |
| `sy-ta-filter-indicator` | Each chip of that row; the look is the badge's |
| `sy-ta-reorder-indicator` | The banner shown while the user reorders the records |
| `sy-ta-selection-indicator` | The banner with the selected count and the links that select or deselect all; hidden until a record is selected |
| `sy-ta-content-ctn` | The box under the toolbar and the banners that scrolls horizontally, around the loading state, the records `<table>` or the `content()` template; the empty state follows it |

### The records table

Every row sits inside the card: the `<table>`, its header cells, the search row and the group rows.

| Class | What it marks |
| --- | --- |
| `sy-ta-table` | The records `<table>`, drawn while the table has records or a column that is searchable on its own |
| `sy-ta-table-reordering` | On the `<table>` while the user reorders the records |
| `sy-ta-header-cell` | The `<th>` of each visible column, with `sy-ta-header-cell-<name>` |
| `sy-ta-empty-header-cell` | On a `<th>` with no label: the record actions' column and the reorder column |
| `sy-ta-reorder-header-cell` | The empty `<th>` over the drag handles while the user reorders the records |
| `sy-ta-selection-cell` | The `<th>` that holds the page checkbox, and each record's `<td>` that holds its checkbox |
| `sy-ta-page-checkbox` | The checkbox in the header that selects the records of the page |
| `sy-ta-column-search-row` | The first body `<tr>`, which holds one search field per column that is searchable on its own |
| `sy-ta-individual-search-cell` | The `<td>` of such a column in that row |
| `sy-ta-group-header` | The `<div>` in a group's header cell, with the heading, the description and the collapse button |
| `sy-ta-group-heading` | The group's title, an `<h>` element |
| `sy-ta-group-description` | The group's description, a `<p>` |
| `sy-ta-group-selection-cell` | The `<td>` in a group's header row that holds the group's checkbox |
| `sy-ta-group-checkbox` | The group's checkbox |

### Records and their cells

Every row is a record's row or an element inside it.

| Class | What it marks |
| --- | --- |
| `sy-ta-row` | Each record's `<tr>`, and the group header and summary rows; the per-column search row has none |
| `sy-ta-cell` | Every body `<td>`: a column's cell, the actions cell and the selection and reorder cells |
| `sy-ta-col` | The wrapper inside a column's cell: an `<a>` for a URL, a `<button>` for an action, else a `<div>` |
| `sy-ta-actions` | The `<div>` that holds a record's visible actions, drawn while the table has record actions |
| `sy-ta-record-checkbox` | Each record's checkbox |
| `sy-ta-reorder-handle` | The drag handle of a record, drawn while the user reorders the records |
| `md:sy-ta-hidden` | On the cells of a column with `hiddenFrom()`, hidden from the breakpoint up: `sm`, `md`, `lg`, `xl` or `2xl` |
| `md:sy-ta-visible` | On the cells of a column with `visibleFrom()`, shown from the breakpoint up |
| `sy-ta-empty-state` | The default empty state, drawn while the table has no record and no empty state of your own |

### Column cells

Each kind of column draws its cell inside `sy-ta-col`, and the root of the cell carries the class of its kind.

| Class | What it marks |
| --- | --- |
| `sy-ta-text` | Root `<div>` of a text column's cell |
| `sy-ta-text-item` | Each value of a text column: a `<span>`, or an `<li>` in a list |
| `sy-ta-placeholder` | The `<p>` with the placeholder of an empty text, icon, image or color cell |
| `sy-ta-icon` | Root of an icon column's cell |
| `sy-ta-image` | Root of an image column's cell |
| `sy-ta-color` | Root of a color column's cell |
| `sy-ta-toggle` | Root of a toggle column's cell, which holds the switch |
| `sy-ta-checkbox` | Root of a checkbox column's cell |
| `sy-ta-select` | Root of a select column's cell, which holds a native `<select>` |
| `sy-ta-cell-error` | The `<p>` under an editable cell that shows why a write was refused |

### Summaries

The summary rows sit under the records, and each summarizer draws one body.

| Class | What it marks |
| --- | --- |
| `sy-ta-summary-header-row` | The `<tr>` that names each summarized column over the page's summary |
| `sy-ta-summary-header-cell` | Each cell of that row: a `<th>` for a labeled column, else an empty `<td>` |
| `sy-ta-summary-row` | A summary `<tr>`: the page's, the all records' and a group's |
| `sy-ta-text-summary` | Root of the body that `Sum`, `Average` and `Count` draw |
| `sy-ta-values-summary` | Root of the body that `Values` draws |
| `sy-ta-range-summary` | Root of the body that `Range` draws |

## Classes of the panels package

The templates of `sylament/panels` carry these classes, each written `sy-pa-<component>-<part>` unless the row says otherwise.
The inspector shows the other parts of the shell and of a page.

### The shell

These classes are in the order the layout draws them, from the skip link to the card of a simple page.

| Class | What it marks |
| --- | --- |
| `sy-pa-skip-link` | The "Skip to content" link, first in the shell and hidden until it has focus; a simple page's shell draws it only with a topbar |
| `sy-pa-topbar` | The topbar's `<nav>`, drawn while the panel has a topbar |
| `sy-pa-logo` | The brand: an `<img>` for a logo URL, a `<span>` with the brand name, or a logo that is a `Markup` |
| `sy-pa-global-search` | The element that holds the global search field and its results, drawn while the panel has global search |
| `sy-pa-user-menu` | The user menu's dropdown: in the topbar, else in the sidebar's footer, and in a simple page's header strip |
| `sy-pa-user-menu-trigger` | The button that opens the user menu: the signed-in user's avatar, or an icon for a guest |
| `sy-pa-user-menu-trigger-text` | The signed-in user's name beside the avatar, drawn when the menu sits in the sidebar |
| `sy-pa-user-avatar` | The `<img>` of a user's avatar |
| `sy-pa-user-menu-logout` | The sign-out form of the user menu's Sign out item |
| `sy-pa-layout` | The row after the topbar that holds the sidebar's overlay, the sidebar and the content column |
| `sy-pa-sidebar-overlay` | The backdrop behind the open drawer below the `lg` breakpoint, drawn while the panel has navigation |
| `sy-pa-sidebar` | The `<aside>` that is the sidebar on a wide screen and the drawer on a narrow one, drawn while the panel has navigation |
| `sy-pa-sidebar-group-label` | The `<span>` that holds a navigation group's label |
| `sy-pa-sidebar-item` | The `<li>` of a navigation item, with `sy-active` while its page is the current one |
| `sy-pa-sidebar-item-btn` | The `<a>` inside a navigation item |
| `sy-pa-main` | The `<main>` that holds a page, with a `sy-width-<width>` class |
| `sy-width-<width>` | On `<main>`: the content width, `sy-width-7xl` by default and `sy-width-lg` on a simple page; the value of a `Width` case |
| `sy-pa-simple-layout` | On the shell root of a simple page, beside `sy-pa-body` |
| `sy-pa-simple-main` | The `<main>` of a simple page, the card that holds it, with a `sy-width-<width>` class |

### Pages

Every row is an element inside a page, in the order the page draws it.
The roots are in [Scoping a rule to one page](#scoping-a-rule-to-one-page).

| Class | What it marks |
| --- | --- |
| `sy-pa-page-has-sub-navigation` | On the page's root while the page has [sub-navigation](../panels/sub-navigation.md) |
| `sy-pa-page-header-main-ctn` | The `<div>` that holds the page's header, its main part and its footer |
| `sy-pa-header` | The page's `<header>`, drawn while the page has header actions, breadcrumbs, a heading or a subheading |
| `sy-pa-header-heading` | The `<h1>` that holds the page's heading |
| `sy-pa-page-main` | The `<div>` that holds the sub-navigation and `sy-pa-page-content` |
| `sy-pa-sub-navigation-mobile-menu-render-hook-ctn` | The `<div>` around each of the two mobile menu hook positions, shown below the `md` breakpoint only |
| `sy-pa-sub-navigation-dropdown` | The dropdown of sub-navigation on a narrow screen, hidden from the `md` breakpoint |
| `sy-pa-sub-navigation-sidebar` | The `<ul>` of sub-navigation at the start or the end of a page |
| `sy-pa-sub-navigation-tabs` | The tab strip of sub-navigation at the top of a page, hidden below the `md` breakpoint |
| `sy-pa-page-content` | The `<div>` that holds the page's content |
| `sy-pa-form` | The `<form>` of a create or edit page, of the login page and of an account page |
| `sy-pa-relation-manager` | Root `<section>` of a [relation manager](../panels/relation-managers.md) |
| `sy-pa-unsaved-changes` | An empty `<div>` that carries the unsaved changes controller, last in a page that guards its changes |
| `sy-pa-simple-page-content` | The `<div>` that holds a simple page's header and content |
| `sy-pa-simple-header` | A simple page's `<header>` with the logo, the heading and the subheading, drawn while it has one of them |
| `sy-pa-login-form` | The `<form>` of a panel's [login page](../panels/authentication.md) |
| `sy-pa-login-submit` | The button that submits the login page's form |
