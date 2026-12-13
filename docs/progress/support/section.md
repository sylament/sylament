---
description: The presentational `<twig:SylamentSupport:Section>` Twig component, its collapse controller and stylesheet, the port of Filament's `filament::section` view.
ports:
  - vendor/filament/support/resources/views/components/section/index.blade.php
  - vendor/filament/support/resources/views/components/section/heading.blade.php
  - vendor/filament/support/resources/views/components/section/description.blade.php
  - vendor/filament/support/resources/css/components/section.css
owns:
  - packages/support/assets/src/controllers/section_controller.ts
  - packages/support/assets/src/styles/components/section.css
  - packages/support/templates/components/Section/
---
# Section (support)

[`Section/index.html.twig`](../../../packages/support/templates/components/Section/index.html.twig) is the support-level Section Twig component, the port of Filament's `filament::section` Blade view.
It renders the section chrome (header with icon, heading, description and after-header, collapsible disclosure, content and footer containers) and nothing schema-aware: it is a presentational widget that takes literal props.
The schemas [`Section`](../schemas/section.md) component wraps it, embedding `<twig:SylamentSupport:Section>` and feeding it computed values, so this file tracks only the support widget.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [Header + body structure](../../../packages/support/templates/components/Section/index.html.twig) | [`section/index.blade.php`](../../../vendor/filament/support/resources/views/components/section/index.blade.php), with [`section/heading`](../../../vendor/filament/support/resources/views/components/section/heading.blade.php) and [`section/description`](../../../vendor/filament/support/resources/views/components/section/description.blade.php) rendered inline | done | — | — |
| [Icon rendering (color + size)](../../../packages/support/templates/components/Section/index.html.twig) | [`section/index.blade.php`](../../../vendor/filament/support/resources/views/components/section/index.blade.php) | done | — | — |
| [Variant + state classes](../../../packages/support/templates/components/Section/index.html.twig) | [`section/index.blade.php`](../../../vendor/filament/support/resources/views/components/section/index.blade.php) | done | — | — |
| [Collapsible disclosure](../../../packages/support/assets/src/controllers/section_controller.ts) | [`section/index.blade.php`](../../../vendor/filament/support/resources/views/components/section/index.blade.php) | done | — | [diverges](#the-collapsed-state-is-rendered-server-side-not-bound-client-side) |
| [Element ids + ARIA landmark](../../../packages/support/templates/components/Section/index.html.twig) | [`section/index.blade.php`](../../../vendor/filament/support/resources/views/components/section/index.blade.php) | done | — | [diverges](#element-ids-and-aria-landmark-wiring-are-rendered-from-server-computed-props) |
| [Disclosure labels](../../../packages/support/templates/components/Section/index.html.twig) | [`section/index.blade.php`](../../../vendor/filament/support/resources/views/components/section/index.blade.php) | done | — | [diverges](#the-expand-and-collapse-labels-are-props-defaulting-to-the-catalogue-and-the-controller-holds-no-text) |
| [`section.css`](../../../packages/support/assets/src/styles/components/section.css) | [`components/section.css`](../../../vendor/filament/support/resources/css/components/section.css) | done | — | [diverges](#section-css-adds-a-dark-mode-text-color-to-the-content-container) · [diverges](#the-after-header-text-leading-rule-is-written-in-supports-stylesheet) · [diverges](#a-compact-sections-footer-takes-the-compact-padding) · [semantics](#contentbefore-reorders-any-section-laid-out-as-a-grid) |

## Blocks

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `section_header` | [`Section`](../../../packages/support/templates/components/Section/index.html.twig) | the header: `icon`, `heading`, `description`, `afterHeader` and the collapse button | the `<header class="sy-section-header">`, inside `hasHeader` | no |
| `section_content` | [`Section`](../../../packages/support/templates/components/Section/index.html.twig) | the content, the `content` slot | the `<div class="sy-section-content">`, or the bare `content` print when `hasContentEl` is false, both arms in one block, inside `hasBody` | no |
| `section_footer` | [`Section`](../../../packages/support/templates/components/Section/index.html.twig) | the footer, the `footer` slot | the `<footer class="sy-section-footer">`, inside `hasFooter` | no |

The header is the unit here and the icon has no block of its own, because the icon sits in the header's one layout beside the heading and description, and the icon itself is the `icon` prop its caller sets (a schema `Section`'s `icon()`), so an override that rearranges it takes `section_header` whole.

## Contract

What application JavaScript touches; the Stimulus values, targets and actions are written by the template alone and are Internal.

| Piece | Value |
| --- | --- |
| Identifier | `sylament--support--section`, on the `<section>` of a collapsible section only (the `collapsible` prop, a schemas Section's `collapsible()`) |
| `sy:collapse-section` | `{ id }`, dispatched on `window`: the matching section collapses |
| `sy:expand-section`, `sy:open-section` | `{ id }`, dispatched on `window`: the matching section expands; the two names are Filament's pair for one behaviour |
| `sy:toggle-section` | `{ id }`, dispatched on `window`: the matching section flips its state |
| Matching | `id` is compared as a string with the `collapseId` prop, or with the element's own `id` when that prop is empty; a schemas Section passes the DOM id its key gives it, which `->key()` pins ([section.md](../schemas/section.md#a-translated-heading-keys-the-component-as-in-filament)) |

A section that persists its state writes what an event sets, as a click would.
A persisting section whose `collapseId` prop and element id are both empty throws when the controller connects, because it would store under the one key every such section shares.

## Semantics

### contentBefore reorders any section laid out as a grid

`sy-section-has-content-before` moves the content container first from the `md` breakpoint (`md:order-first`), and the rule is not limited to aside sections.
An aside section, and an uncontained one that is not aside (`contained(false)`), are laid out as a grid, so both show their content before the header from `md`.
A contained section that is not aside, a block, is unchanged.
It is Filament's stylesheet as written, which its [Sections](../../../vendor/filament/schemas/docs/03-sections.md) page describes for aside sections alone.

## Divergences

### Element ids and ARIA landmark wiring are rendered from server-computed props

Filament's support section mints only the content-container id, client-side, through Alpine's `x-id` / `$id('fi-section-content')`, and leaves `aria-labelledby` / `aria-describedby` and the heading and description ids to its schemas-layer wrapper.
Sylament has no Alpine to mint ids in the browser, so the support template accepts `headingId`, `descriptionId`, `contentId` and `labelledById` as props, computed server-side by the schemas `Section` and threaded in, and renders the `id=…`, `aria-labelledby` and `aria-describedby` attributes itself.
The prop contract is wider than Filament's, and the ARIA landmark wiring lives one layer lower.
It follows from the systematic Alpine → Stimulus [translation](../translations.md#idiom).

### The collapsed state is rendered server-side, not bound client-side

Filament never emits `fi-collapsed` on the server: Alpine applies the class (`x-bind:class="isCollapsed && 'fi-collapsed'"`), so the initial paint is always the expanded markup, and the content container is `x-cloak`ed whenever the section starts collapsed (`@if ($collapsed || $persistCollapsed) x-cloak`) to hide the flash until Alpine settles the state.
Sylament renders `sy-collapsed` server-side (`'sy-collapsed': collapsible and collapsed`), so an initially collapsed section is correct on first paint, with no flash and no cloak.
The only case that can still flash is a persisted section, whose localStorage value may override the server default on connect, so `sy-cloak` is emitted for `collapsible and persistCollapsed` alone, a narrower condition than Filament's.
It is pinned: `sy-cloak` is absent on a collapsible section that persists nothing and present under `persistCollapsed`.

### The expand and collapse labels are props defaulting to the catalogue, and the controller holds no text

Filament resolves the disclosure button's labels inline with `__('filament::components/section.actions.expand.label')` / `…collapse.label`.
The template exposes `expandLabel` / `collapseLabel` props whose defaults translate Filament's key paths in the catalogue's shape, `components.section.actions.expand.label` and `components.section.actions.collapse.label`, from the `sylament` catalogue, in Filament's English.
A caller can pass either prop to replace the catalogue's text.
Filament keys the pair twice, under `filament-schemas::components.section.actions.*` and `filament::components/section.actions.*`, and the port reads only the `sylament` pair, so a Filament locale's `filament-schemas` pair is imported onto the `sylament` key, and an override in `sylament-schemas` never reaches the widget.
The button's `aria-label` and the controller's `expandLabel` / `collapseLabel` Stimulus values are rendered from the same two props, so the controller, which rewrites the `aria-label` on every toggle, reads both texts from them ([i18n.md](../../internals/i18n.md#a-count-the-browser-updates-reaches-it-as-a-map-of-plural-forms)): the server's locale at render time fixes both texts, and a client-side locale change needs a re-render.

### Section CSS adds a dark-mode text color to the content container

Support's `section.css` applies `.sy-section-content-ctn { @apply dark:text-white }`, which Filament's support `section.css` has no counterpart for: Filament colors only the schemas label container and lets the content inherit its base text color from the panels layout.
Support's Section also renders outside panels' layout, whose root sets `dark:text-white` ([`layout.css`](../../../packages/panels/assets/src/styles/components/layout.css)), so the stylesheet supplies the color locally on the content container, dark mode only; light mode inherits the host app.

### The after-header text leading rule is written in support's stylesheet

Filament's `leading-6` for a `.fi-sc-text` inside the after-header container is a rule of the schemas package's `section.css`, nested under `.fi-section > .fi-section-header > .fi-section-header-content > .fi-section-header-after-ctn`, and its support `section.css` gives that container's `leading-6` to `.fi-link` alone.
Support's `section.css` writes both selectors in the one rule, `.sy-sc-text` beside `.sy-link`, under the same `.sy-section-header-content > .sy-section-header-after-ctn` path, so the rendered result matches Filament's.
Schemas' [Text](../schemas/text.md) partial emits `.sy-sc-text`, which is why a class of a schemas component is named in support; its stylesheet lives in support too ([styles](../schemas/styles.md#text-css-was-ported-into-the-support-package)).

### A compact section's footer takes the compact padding

Filament's compact footer rule, `.fi-compact > .fi-section-footer`, targets a direct child of the section that the markup never has, since the footer sits inside the content container, so a compact section's footer keeps the full `px-6 py-4`.
Support's `section.css` writes the rule as `.sy-compact > .sy-section-content-ctn > .sy-section-footer`, so the footer takes `px-4 py-2.5`, the padding the rule meant to give.
