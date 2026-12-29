---
description: The boxed schemas layout component with a heading header, collapse, compact, divided, secondary and aside variants, and six auxiliary slots.
ports:
  - vendor/filament/schemas/src/Components/Section.php
  - vendor/filament/schemas/src/Components/Concerns/CanBeCollapsed.php
  - vendor/filament/schemas/src/Components/Concerns/CanBeCompact.php
  - vendor/filament/schemas/src/Components/Concerns/CanBeDivided.php
  - vendor/filament/schemas/src/Components/Concerns/CanBeSecondary.php
  - vendor/filament/schemas/src/Components/Concerns/HasDescription.php
  - vendor/filament/schemas/src/Components/Concerns/HasFooterActions.php
  - vendor/filament/schemas/src/Components/Concerns/HasFooterActionsAlignment.php
  - vendor/filament/schemas/src/Components/Concerns/HasHeaderActions.php
  - vendor/filament/schemas/src/Components/Concerns/HasHeading.php
owns:
  - packages/schemas/src/Components/Concerns/CanBeAside.php
  - packages/schemas/src/Components/Concerns/CanBeCollapsed.php
  - packages/schemas/src/Components/Concerns/CanBeCompact.php
  - packages/schemas/src/Components/Concerns/CanBeDivided.php
  - packages/schemas/src/Components/Concerns/CanBeSecondary.php
  - packages/schemas/src/Components/Concerns/HasContentBefore.php
  - packages/schemas/src/Components/Concerns/HasDescription.php
  - packages/schemas/src/Components/Concerns/HasFooterActions.php
  - packages/schemas/src/Components/Concerns/HasFooterActionsAlignment.php
  - packages/schemas/src/Components/Concerns/HasHeaderActions.php
  - packages/schemas/src/Components/Concerns/HasHeading.php
  - packages/schemas/src/Components/Section.php
  - packages/schemas/templates/partials/Section/
---
# Section (schemas)

[`Sylament\Schemas\Components\Section`](../../../packages/schemas/src/Components/Section.php) extends the schemas base [`Component`](component.md) and ports Filament's [`Section`](../../../vendor/filament/schemas/src/Components/Section.php): a box with a heading, description and label header, an icon, collapse, compact, divided, secondary and aside variants, and six auxiliary slots (after-header, footer, before/after label, above/below content).
The single-use concerns Filament composes onto `Section` are rows here, beside the extracted `CanBeAside` and `HasContentBefore`.
The shared ones have their own files: the label is [`HasLabel`](has-label.md), the icon is support's [`HasIcon`](../support/has-icon.md), [`HasIconColor`](../support/has-icon-color.md) and [`HasIconSize`](../support/has-icon-size.md), the contained flag is support's [`CanBeContained`](../support/can-be-contained.md), and binding the box's children to a to-one Doctrine association is [`EntanglesStateWithSingularRelationship`](entangles-state-with-singular-relationship.md), whose `CanEntangleWithSingularRelationships` contract `Section` implements.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make()`](../../../packages/schemas/src/Components/Section.php) | [`Section::make()`](../../../vendor/filament/schemas/src/Components/Section.php) | done | — | — |
| Array-heading constructor shorthand | [`Section::__construct()`](../../../vendor/filament/schemas/src/Components/Section.php) | skipped | — | [diverges](#the-array-heading-constructor-shorthand-is-dropped) |
| [Slot setters + key constants](../../../packages/schemas/src/Components/Section.php) | [`Section::afterHeader()` …](../../../vendor/filament/schemas/src/Components/Section.php) | done | — | [semantics](#slot-setters-replace-the-seeded-header-and-footer-actions) |
| [`makeChildSchema()` end-alignment](../../../packages/schemas/src/Components/Section.php) | [`Section::makeChildSchema()`](../../../vendor/filament/schemas/src/Components/Section.php) | done | — | — |
| [`configureChildSchema()` inline + embedded](../../../packages/schemas/src/Components/Section.php) | [`Section::configureChildSchema()`](../../../vendor/filament/schemas/src/Components/Section.php) | in progress | — | [detail](#the-content-class-replaces-the-default-child-schemas-extra-attributes) |
| [`configureChildSchema()` action size/template branch](../../../packages/schemas/src/Components/Section.php) | [`Section::configureChildSchema()`](../../../vendor/filament/schemas/src/Components/Section.php) | done | — | [semantics](#slot-setters-replace-the-seeded-header-and-footer-actions) |
| [Key derivation from heading slug](../../../packages/schemas/src/Components/Section.php) | [`Section::setUp()`](../../../vendor/filament/schemas/src/Components/Section.php) | in progress | — | [detail](#the-heading-derived-key-omits-the-state-path-segment) · [semantics](#a-translated-heading-keys-the-component-as-in-filament) · [diverges](#the-locale-of-a-live-call-is-the-requests-so-a-url-locale-application-prefixes-its-live-route) |
| [Header actions (`HasHeaderActions` + `setUp` seed)](../../../packages/schemas/src/Components/Concerns/HasHeaderActions.php) | [`Concerns/HasHeaderActions.php`](../../../vendor/filament/schemas/src/Components/Concerns/HasHeaderActions.php) | done | — | — |
| [Footer actions + alignment (`HasFooterActions`)](../../../packages/schemas/src/Components/Concerns/HasFooterActions.php) | [`Concerns/HasFooterActions.php`](../../../vendor/filament/schemas/src/Components/Concerns/HasFooterActions.php) | done | — | — |
| Extra Alpine attributes (`HasExtraAlpineAttributes`) | [`support/Concerns/HasExtraAlpineAttributes.php`](../../../vendor/filament/support/src/Concerns/HasExtraAlpineAttributes.php) | skipped | — | [diverges](#extra-alpine-attribute-passthrough-is-not-ported) · [diverges](../support/component-attribute-bag.md#extra-alpine-attributes-are-not-ported) |
| [`getHeadingsCount()`](../../../packages/schemas/src/Components/Section.php) | [`Section::getHeadingsCount()`](../../../vendor/filament/schemas/src/Components/Section.php) | done | — | — |
| [Rendering](../../../packages/schemas/templates/partials/Section/index.html.twig) | [`Section::toEmbeddedHtml()`](../../../vendor/filament/schemas/src/Components/Section.php) | done | — | [diverges](#a-hidden-label-stays-in-the-dom-as-screen-reader-only-text) |
| [`CanBeCollapsed`](../../../packages/schemas/src/Components/Concerns/CanBeCollapsed.php) | [`Concerns/CanBeCollapsed.php`](../../../vendor/filament/schemas/src/Components/Concerns/CanBeCollapsed.php) | done | — | [diverges](#a-persisted-collapsible-section-with-no-heading-id-or-key-is-refused-at-render) |
| [`CanBeCompact`](../../../packages/schemas/src/Components/Concerns/CanBeCompact.php) | [`Concerns/CanBeCompact.php`](../../../vendor/filament/schemas/src/Components/Concerns/CanBeCompact.php) | done | — | — |
| [`CanBeDivided`](../../../packages/schemas/src/Components/Concerns/CanBeDivided.php) | [`Concerns/CanBeDivided.php`](../../../vendor/filament/schemas/src/Components/Concerns/CanBeDivided.php) | done | — | — |
| [`CanBeSecondary`](../../../packages/schemas/src/Components/Concerns/CanBeSecondary.php) | [`Concerns/CanBeSecondary.php`](../../../vendor/filament/schemas/src/Components/Concerns/CanBeSecondary.php) | done | — | — |
| [`HasHeading`](../../../packages/schemas/src/Components/Concerns/HasHeading.php) | [`Concerns/HasHeading.php`](../../../vendor/filament/schemas/src/Components/Concerns/HasHeading.php) | done | — | [semantics](#a-heading-and-a-description-are-strings-markup-or-messages-translated-in-the-getter) |
| [`HasDescription`](../../../packages/schemas/src/Components/Concerns/HasDescription.php) | [`Concerns/HasDescription.php`](../../../vendor/filament/schemas/src/Components/Concerns/HasDescription.php) | done | — | [semantics](#a-heading-and-a-description-are-strings-markup-or-messages-translated-in-the-getter) |
| [`CanBeAside`](../../../packages/schemas/src/Components/Concerns/CanBeAside.php) | [`Section::aside()` (inline)](../../../vendor/filament/schemas/src/Components/Section.php) | done | — | [diverges](#aside-is-extracted-into-a-canbeaside-concern) |
| [`HasContentBefore`](../../../packages/schemas/src/Components/Concerns/HasContentBefore.php) | [`Section::contentBefore()` (inline)](../../../vendor/filament/schemas/src/Components/Section.php) | done | — | [diverges](#contentbefore-moves-into-a-hascontentbefore-concern-whose-getter-is-hascontentbefore) · [semantics](../support/section.md#contentbefore-reorders-any-section-laid-out-as-a-grid) |

## Blocks

An application overrides a block by extending `@!SylamentSchemas/partials/Section/index.html.twig`; the header, content and footer regions are support's [`Section`](../support/section.md) component's blocks.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `section_label` | [`partials/Section/index.html.twig`](../../../packages/schemas/templates/partials/Section/index.html.twig) | The label row, with its before- and after-label schemas | The `.sy-sc-section-label-ctn` `<div>`, inside the filled-label condition | no |

## Details

### The heading-derived key omits the state-path segment

Filament builds the auto key as `Str::slug(Str::transliterate($heading, strict: true)) . '::' . (filled($statePath) ? "{$statePath}::section" : 'section')`.
Sylament emits `AsciiSlugger()->slug($heading)->lower() . '::section'` with no state-path segment, so two same-heading sections at different state paths collide on one key.
The `AsciiSlugger` swap is the standard string-helper translation; the missing `{$statePath}::` segment is a gap, since components carry `getStatePath()` and [`Wizard`](wizard.md#the-key-keeps-filaments-state-path-segment-which-section-drops) and `Step` already build their keys with it.
**Next step:** read `getStatePath()` in the key closure as Filament does, and pin a keyed section under a `statePath()`.

### The content class replaces the default child schema's extra attributes

Filament's `configureChildSchema()` merges `['class' => 'fi-section-content']` into the default child schema's extra attributes with `merge: true` ([`Section::configureChildSchema()`](../../../vendor/filament/schemas/src/Components/Section.php)), so attributes set on that schema elsewhere survive beside it.
The port sets `sy-section-content` in `getExtraTemplateData()` with a replacing `extraAttributes()` call ([`Section::getExtraTemplateData()`](../../../packages/schemas/src/Components/Section.php)), so it overwrites any extra attributes set on the default child schema before the render, such as a subclass's `configureChildSchema()` adds.
**Next step:** merge the class in `configureChildSchema()` for the `default` key, as Filament does, and pin a child schema's own extra attributes surviving the render.

## Semantics

### A heading and a description are strings, markup or messages, translated in the getter

`heading()` and `description()` take `string|Markup|Template|TranslatableInterface|Closure|null`, and each getter evaluates the value and then translates a message through the section's translator, so the template and `getHeadingsCount()` read a string or a `Markup`.
A plain string stays a literal.
The slot setters (`afterHeader()`, `footer()` and the others) take a message as a child like any child schema: it becomes an escaped [`Text`](text.md), never the raw [`Html`](html.md) a non-component child otherwise becomes ([schema.md](schema.md#a-message-child-is-an-escaped-text)).

### A translated heading keys the component, as in Filament

Filament slugs the section's key from `getHeading()`, after its `__()` has run, and the key closure here slugs the translated heading the same way.
The key reaches the DOM id, the persisted-collapse storage key and the address of a mounted action, so it varies with the locale; `->key()` pins it for a section whose key must not.
`Tabs`, `Tab`, `Wizard` and `Step` slug their translated label identically ([tabs.md](tabs.md#a-translated-label-keys-the-tabs-and-each-tab-as-in-filament)).

### Slot setters replace the seeded header and footer actions

`setUp()` seeds the after-header slot with a closure returning `getHeaderActions()` and the footer slot with a closure building an alignment-matched `Schema` of `getFooterActions()`.
Slot setters replace, so a user `->afterHeader(...)` or `->footer(...)` call discards the seeded actions, as in Filament.
`configureChildSchema()` defaults actions in the four label/content slots to `Size::Small` and the link trigger template (`Action::LINK_TEMPLATE`, Filament's `LINK_VIEW`), and action groups there to the small size only; header and footer slot actions keep the button default, and an explicit `->button()` on a slot action still wins.

## Divergences

### The locale of a live call is the request's, so a URL-locale application prefixes its live route

Livewire saves the locale a component mounted in and restores it on every update, so a key slugged from translated text stays stable for the component's lifetime in Filament.
UX Live keeps no locale: each live request translates in whatever locale the application sets for it.
An application that reads the locale from the session or the user is unaffected.
One that reads it from the URL prefixes UX's live route with `{_locale}`, as UX documents, because a live request that runs in the default locale rebuilds every translated key and loses a mounted action, the validated schema keys, `goToStep()` and the active tab.
The live route of a panel's pages takes the prefix the application imports the panel routes with instead ([live-route.md](../panels/live-route.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules)).
Nothing checks it.

### The array-heading constructor shorthand is dropped

Filament's `__construct`/`make()` accept `array` and branch `is_array($heading) ? $this->components($heading) : $this->heading($heading)`, so `Section::make([...components])` doubles as a components shorthand.
Sylament types the argument `string|Markup|Template|TranslatableInterface|Closure|null` and always calls `heading()`, so callers pass children through `->components()` explicitly.
**Provisional:** re-adding the `array` arm (and `array` in the signature) restores parity if a consumer wants the shorthand.

### A hidden label stays in the DOM as screen-reader-only text

Filament's `Section::toEmbeddedHtml()` renders the label whenever it is filled and never reads `isLabelHidden()`, so `hiddenLabel()` has no effect on a Filament section.
The port honors it: the template classes the label `sy-sc-section-label-hidden`, which [`section.css`](styles.md#section-css-adds-the-sr-only-hidden-label-rule) makes `sr-only`, so the label leaves the layout but stays in the markup for assistive technology.

### `aside()` is extracted into a CanBeAside concern

Filament declares `$isAside` and `aside()`/`isAside()` inline on `Section.php`.
Sylament moves the same tri-state property (`bool|Closure|null`, default `null`, `isAside()` returning `false` when unset) and both methods into [`Concerns/CanBeAside.php`](../../../packages/schemas/src/Components/Concerns/CanBeAside.php), following the house preference for a focused `CanBe*` trait over widening the class, so the layout-only flag is reusable by other components.
The semantics are unchanged.

### `contentBefore()` moves into a HasContentBefore concern, whose getter is `hasContentBefore()`

Filament keeps `$isContentBefore` with `contentBefore()`/`isContentBefore()` inline on `Section` (default `false`), driving the `fi-section-has-content-before` class, and marks `formBefore()`/`isFormBefore()` `@deprecated` for them.
Sylament extracts the pair into [`Concerns/HasContentBefore.php`](../../../packages/schemas/src/Components/Concerns/HasContentBefore.php), names the getter `hasContentBefore()` after the trait, and ports neither deprecated spelling.
Both are recorded in [renames.md](../renames.md).

### A persisted collapsible section with no heading, id or key is refused at render

Filament stores a persisted section's state under its id, which a blank heading leaves empty, so every such section shares one storage key (`filament:section:collapsed:` in Filament, `section--isCollapsed` here), and its [Sections](../../../vendor/filament/schemas/docs/03-sections.md) page only asks the developer to set `id()` when the section has no heading or shares one.
`getExtraTemplateData()` throws a `LogicException` when `shouldPersistCollapsed()` and `isCollapsible()` hold, `isAside()` does not, and `getId()` is blank, so the configuration fails at its first render instead of sharing a key across sections.
An aside section cannot collapse, so it stores nothing and needs no key.
Two sections that share a heading still share a key, and the guard does not see it.
The support [`Section`](../support/section.md) tag has no such guard in PHP, so its controller throws on connect when a persisting section has neither a `collapseId` nor an element id ([the contract](../support/section.md#contract)).

### Extra Alpine attribute passthrough is not ported

Filament composes `HasExtraAlpineAttributes`, letting a caller attach arbitrary `x-*`/Alpine attributes onto the section's outer element.
Sylament omits it: there is no Alpine, and the collapse wiring the section needs is driven by the `sylament--support--section` Stimulus controller in the support Section component rather than inline `x-data`.
A userland JS-attribute passthrough would reverse this, targeting plain or Stimulus attributes rather than Alpine.
