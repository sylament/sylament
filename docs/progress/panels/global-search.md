---
description: 'The topbar search across a panel''s resources: the result value objects, the resource concern, the providers, the panel knobs and the live component.'
ports:
  - vendor/filament/filament/src/GlobalSearch/GlobalSearchResult.php
  - vendor/filament/filament/src/GlobalSearch/GlobalSearchResults.php
  - vendor/filament/filament/src/Resources/Resource/Concerns/HasGlobalSearch.php
  - vendor/filament/filament/src/GlobalSearch/Providers/Contracts/GlobalSearchProvider.php
  - vendor/filament/filament/src/GlobalSearch/Providers/DefaultGlobalSearchProvider.php
  - vendor/filament/filament/src/Panel/Concerns/HasGlobalSearch.php
  - vendor/filament/filament/src/Livewire/GlobalSearch.php
  - vendor/filament/filament/resources/views/livewire/global-search.blade.php
  - vendor/filament/filament/resources/js/components/global-search.js
owns:
  - packages/panels/assets/src/controllers/global_search_controller.ts
  - packages/panels/assets/src/styles/components/global-search.css
  - packages/panels/src/DependencyInjection/Compiler/GlobalSearchProviderPass.php
  - packages/panels/src/GlobalSearch/
  - packages/panels/src/Panel/Concerns/HasGlobalSearch.php
  - packages/panels/src/Resources/Resource/Concerns/HasGlobalSearch.php
  - packages/panels/src/Twig/Components/GlobalSearch.php
  - packages/panels/templates/components/GlobalSearch/
---
# Global search (panels)

The topbar search that answers across every resource of a panel.
The `Topbar` template that mounts it is [layout-templates.md](layout-templates.md)'s.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`GlobalSearchResult`](../../../packages/panels/src/GlobalSearch/GlobalSearchResult.php) | [`GlobalSearchResult.php`](../../../vendor/filament/filament/src/GlobalSearch/GlobalSearchResult.php) | done | — | [diverges](#hasdetaillabels-is-a-per-result-check) · [diverges](#a-result-title-or-detail-value-may-be-a-message-and-the-component-translates-it) · [diverges](#a-result-action-with-neither-a-url-nor-a-dispatch-is-refused) |
| [`GlobalSearchResults`](../../../packages/panels/src/GlobalSearch/GlobalSearchResults.php) | [`GlobalSearchResults.php`](../../../vendor/filament/filament/src/GlobalSearch/GlobalSearchResults.php) | done | — | [diverges](#the-value-objects-answer-with-arrays-not-collections) · [diverges](#globalsearchresultsmake-has-no-container-seam) |
| [`canGloballySearch()`](../../../packages/panels/src/Resources/Resource/Concerns/HasGlobalSearch.php) | `HasGlobalSearch::canGloballySearch()` | done | — | [semantics](#a-resource-is-searched-only-where-the-user-may-open-it-and-each-of-its-ancestors-and-no-answer-is-kept) |
| [`getGloballySearchableAttributes()`](../../../packages/panels/src/Resources/Resource/Concerns/HasGlobalSearch.php) | `HasGlobalSearch::getGloballySearchableAttributes()` | done | — | — |
| [`getGlobalSearchResults()`](../../../packages/panels/src/Resources/Resource/Concerns/HasGlobalSearch.php) | `HasGlobalSearch::getGlobalSearchResults()` | done | — | [semantics](#the-result-limit-is-spent-before-the-url-filter-runs) |
| [`getGlobalSearchResultTitle()`](../../../packages/panels/src/Resources/Resource/Concerns/HasGlobalSearch.php) | `HasGlobalSearch::getGlobalSearchResultTitle()` | done | — | [diverges](#a-result-title-or-detail-value-may-be-a-message-and-the-component-translates-it) |
| [`getGlobalSearchResultDetails()`](../../../packages/panels/src/Resources/Resource/Concerns/HasGlobalSearch.php) | `HasGlobalSearch::getGlobalSearchResultDetails()` | done | — | [diverges](#a-result-title-or-detail-value-may-be-a-message-and-the-component-translates-it) |
| [`getGlobalSearchResultActions()`](../../../packages/panels/src/Resources/Resource/Concerns/HasGlobalSearch.php) | `HasGlobalSearch::getGlobalSearchResultActions()` | done | — | — |
| [`getGlobalSearchResultUrl()`](../../../packages/panels/src/Resources/Resource/Concerns/HasGlobalSearch.php) | `HasGlobalSearch::getGlobalSearchResultUrl()` | done | — | [diverges](#the-result-urls-index-arm-links-the-list-without-filaments-table-action-parameters) |
| [`applyGlobalSearchAttributeConstraints()`](../../../packages/panels/src/Resources/Resource/Concerns/HasGlobalSearch.php) | `HasGlobalSearch::applyGlobalSearchAttributeConstraints()` | done | — | [diverges](#the-per-attribute-constraint-hook-is-collapsed-into-one-method) |
| [`modifyGlobalSearchQuery()`](../../../packages/panels/src/Resources/Resource/Concerns/HasGlobalSearch.php) | `HasGlobalSearch::modifyGlobalSearchQuery()` | done | — | — |
| [`getGlobalSearchRecordQuery()`](../../../packages/panels/src/Resources/Resource/Concerns/HasGlobalSearch.php) | `HasGlobalSearch::getGlobalSearchEloquentQuery()` | done | — | [diverges](#getglobalsearcheloquentquery-is-getglobalsearchrecordquery) |
| [`getGlobalSearchResultsLimit()`](../../../packages/panels/src/Resources/Resource/Concerns/HasGlobalSearch.php) | `HasGlobalSearch::getGlobalSearchResultsLimit()` | done | — | — |
| [`isGlobalSearchForcedCaseInsensitive()`](../../../packages/panels/src/Resources/Resource/Concerns/HasGlobalSearch.php) | `HasGlobalSearch::isGlobalSearchForcedCaseInsensitive()` | done | — | — |
| [`shouldSplitGlobalSearchTerms()`](../../../packages/panels/src/Resources/Resource/Concerns/HasGlobalSearch.php) | `HasGlobalSearch::shouldSplitGlobalSearchTerms()` | done | — | — |
| [`getGlobalSearchSort()`](../../../packages/panels/src/Resources/Resource/Concerns/HasGlobalSearch.php) | `HasGlobalSearch::getGlobalSearchSort()` | done | — | — |
| `globalSearchSort(?int)` | `HasGlobalSearch::globalSearchSort()` | skipped | — | [diverges](#the-resource-opt-in-mode-and-the-globalsearchsort-setter-are-not-ported) |
| Resource opt-in mode | `canGloballySearch()`'s `ReflectionProperty` dance | skipped | — | [diverges](#the-resource-opt-in-mode-and-the-globalsearchsort-setter-are-not-ported) |
| [`GlobalSearchProvider`](../../../packages/panels/src/GlobalSearch/Providers/Contracts/GlobalSearchProvider.php) | [`Providers/Contracts/GlobalSearchProvider.php`](../../../vendor/filament/filament/src/GlobalSearch/Providers/Contracts/GlobalSearchProvider.php) | done | — | — |
| [`DefaultGlobalSearchProvider`](../../../packages/panels/src/GlobalSearch/Providers/DefaultGlobalSearchProvider.php) | [`Providers/DefaultGlobalSearchProvider.php`](../../../vendor/filament/filament/src/GlobalSearch/Providers/DefaultGlobalSearchProvider.php) | done | — | [semantics](#the-default-provider-searches-the-current-panel-and-sorts-before-it-skips) · [diverges](#the-default-provider-narrows-the-contracts-nullable-return) · [diverges](#resources-sharing-a-plural-label-merge-into-one-category) |
| [`GlobalSearchProviderRegistry`](../../../packages/panels/src/GlobalSearch/GlobalSearchProviderRegistry.php) | — | done | — | [diverges](#the-provider-is-resolved-through-a-tagged-registry-rather-than-app) |
| [`DependencyInjection\Compiler\GlobalSearchProviderPass`](../../../packages/panels/src/DependencyInjection/Compiler/GlobalSearchProviderPass.php) | — | done | — | [diverges](#the-provider-is-resolved-through-a-tagged-registry-rather-than-app) |
| [`globalSearch()`](../../../packages/panels/src/Panel/Concerns/HasGlobalSearch.php) | `Panel\Concerns\HasGlobalSearch::globalSearch()` | done | — | [diverges](#the-provider-is-resolved-through-a-tagged-registry-rather-than-app) · [diverges](#the-panels-position-platform-suffix-and-opt-in-arms-are-not-ported) |
| [`getGlobalSearchProviderClass()`](../../../packages/panels/src/Panel/Concerns/HasGlobalSearch.php) | `Panel\Concerns\HasGlobalSearch::getGlobalSearchProvider()` | done | — | [diverges](#the-provider-is-resolved-through-a-tagged-registry-rather-than-app) |
| [`globalSearchDebounce()`](../../../packages/panels/src/Panel/Concerns/HasGlobalSearch.php) | `Panel\Concerns\HasGlobalSearch::globalSearchDebounce()` | done | — | — |
| [`getGlobalSearchDebounce()`](../../../packages/panels/src/Panel/Concerns/HasGlobalSearch.php) | `Panel\Concerns\HasGlobalSearch::getGlobalSearchDebounce()` | done | — | — |
| [`getGlobalSearchDebounceMilliseconds()`](../../../packages/panels/src/Panel/Concerns/HasGlobalSearch.php) | — | done | — | [diverges](#the-debounce-is-translated-for-ux-live-component-the-way-tables-already-does-it) |
| [`globalSearchKeyBindings()`](../../../packages/panels/src/Panel/Concerns/HasGlobalSearch.php) | `Panel\Concerns\HasGlobalSearch::globalSearchKeyBindings()` | done | — | [diverges](#the-key-binding-is-suppressed-while-a-modal-is-open) |
| [`getGlobalSearchKeyBindings()`](../../../packages/panels/src/Panel/Concerns/HasGlobalSearch.php) | `Panel\Concerns\HasGlobalSearch::getGlobalSearchKeyBindings()` | done | — | [diverges](#the-key-binding-is-suppressed-while-a-modal-is-open) |
| [`globalSearchFieldSuffix()`](../../../packages/panels/src/Panel/Concerns/HasGlobalSearch.php) | `Panel\Concerns\HasGlobalSearch::globalSearchFieldSuffix()` | done | — | — |
| [`getGlobalSearchFieldSuffix()`](../../../packages/panels/src/Panel/Concerns/HasGlobalSearch.php) | `Panel\Concerns\HasGlobalSearch::getGlobalSearchFieldSuffix()` | done | — | [diverges](panel.md#the-brand-name-and-a-registered-navigation-group-may-be-messages) |
| [`isGlobalSearchEnabled()`](../../../packages/panels/src/Panel/Concerns/HasGlobalSearch.php) | `FilamentManager::isGlobalSearchEnabled()` | done | — | [diverges](#isglobalsearchenabled-sits-on-the-panel-not-on-a-manager) |
| `globalSearchPosition` | `HasGlobalSearch::globalSearch()`'s `$position` | todo | — | [detail](#the-search-sits-in-the-topbar-or-without-one-in-the-sidebar-and-takes-no-position) |
| `globalSearchFieldKeyBindingSuffix()` | `Panel\Concerns\HasGlobalSearch::globalSearchFieldKeyBindingSuffix()` | skipped | — | [diverges](#the-panels-position-platform-suffix-and-opt-in-arms-are-not-ported) |
| `globalSearchResourceOptIn()` | `Panel\Concerns\HasGlobalSearch::globalSearchResourceOptIn()` | skipped | — | [diverges](#the-panels-position-platform-suffix-and-opt-in-arms-are-not-ported) |
| [`GlobalSearch` component](../../../packages/panels/src/Twig/Components/GlobalSearch.php) | [`Livewire/GlobalSearch.php`](../../../vendor/filament/filament/src/Livewire/GlobalSearch.php) | done | — | [semantics](#the-component-restores-its-panel-onto-a-live-request) · [semantics](#the-field-posts-under-its-panels-home-path) · [diverges](#nothing-dispatches-an-open-event-the-response-to-a-keystroke-reopens-the-panel) · [diverges](#the-searched-term-is-trimmed) |
| [Search template](../../../packages/panels/templates/components/GlobalSearch/index.html.twig) | [`livewire/global-search.blade.php`](../../../vendor/filament/filament/resources/views/livewire/global-search.blade.php) | done | — | [semantics](#the-stimulus-controller-rides-the-inner-element-not-the-live-root) |
| [Topbar mount](../../../packages/panels/templates/components/Topbar/index.html.twig) | [`livewire/topbar.blade.php`](../../../vendor/filament/filament/resources/views/livewire/topbar.blade.php)'s `fi-topbar-end` | done | — | [semantics](#the-topbar-mount-is-a-threaded-flag-rather-than-a-facade-call) · [semantics](#the-field-is-a-live-child-of-the-live-topbar-or-sidebar) |
| [Sidebar mount](../../../packages/panels/templates/components/Sidebar/index.html.twig) on a panel without a topbar | [`livewire/sidebar.blade.php`](../../../vendor/filament/filament/resources/views/livewire/sidebar.blade.php)'s `fi-sidebar-header-controls` | done | — | [layout-templates.md](layout-templates.md#without-a-topbar-the-sidebar-carries-the-logo-global-search-and-the-user-menu) |
| [`PanelsIconAlias::GLOBAL_SEARCH_FIELD`](../../../packages/panels/src/Twig/PanelsIconAlias.php) | `PanelsIconAlias::GLOBAL_SEARCH_FIELD` | done | — | — |
| The `sylament--panels--global-search` Stimulus controller | the field's `x-mousetrap.global` binding and the results container's inline Alpine `x-data` | in progress | — | [detail](#focus-leaving-the-search-does-not-close-the-results-panel) · [detail](#escape-inside-the-results-drops-focus-to-the-page) · [detail](#down-arrow-on-a-closed-panel-does-not-reopen-it) · [diverges](#the-key-binding-is-suppressed-while-a-modal-is-open) · [diverges](#nothing-dispatches-an-open-event-the-response-to-a-keystroke-reopens-the-panel) |
| Render hooks around the field | `PanelsRenderHook::GLOBAL_SEARCH_*` | done | — | [semantics](#the-fields-render-hooks-sit-inside-the-live-root-and-around-the-topbar-mount) |
| The field's screen-reader and status layer: the `field.instructions` text through `aria-describedby`, the `role="status"` live region, `results_label` with `aria-controls`, the `results_count` plural, `loading_message` and `failure_message` | [`livewire/global-search.blade.php`](../../../vendor/filament/filament/resources/views/livewire/global-search.blade.php), [`lang/en/global-search.php`](../../../vendor/filament/filament/resources/lang/en/global-search.php), [`js/components/global-search.js`](../../../vendor/filament/filament/resources/js/components/global-search.js) | done | — | [semantics](#the-status-region-is-written-by-the-controller-alone) · [diverges](#a-render-answers-the-search-by-a-keystroke-counter-not-by-its-query) · [diverges](#the-keyboard-instructions-say-the-arrows-stop-on-result-actions) · [diverges](#nothing-dispatches-an-open-event-the-response-to-a-keystroke-reopens-the-panel) |
| Each result action described by its category and result headings (`aria-describedby`) | the per-action `aria-describedby` in [`livewire/global-search.blade.php`](../../../vendor/filament/filament/resources/views/livewire/global-search.blade.php) | todo | — | [detail](#a-result-action-is-not-described-by-its-headings) |
| Busy indicator on the field | the input wrapper's `wire:target="search"` in [`livewire/global-search.blade.php`](../../../vendor/filament/filament/resources/views/livewire/global-search.blade.php) | blocked | a loading branch on support's [`InputWrapper`](../../../packages/support/templates/components/InputWrapper/index.html.twig) | [detail](#the-field-carries-no-busy-indicator) |
| Results panel enter/leave fade | `x-transition:enter-start` / `x-transition:leave-end` on `fi-global-search-results-ctn` | skipped | — | [diverges](#the-panel-opens-and-closes-with-no-fade) |
| Topbar-end `x-persist` | [`livewire/topbar.blade.php`](../../../vendor/filament/filament/resources/views/livewire/topbar.blade.php)'s `x-persist="topbar.end.panel-…"` | done | — | [diverges](#the-search-field-is-permanent-under-spa-and-the-rest-of-the-topbar-end-is-not) |
| _rest not audited yet_ | — | — | — | — |

## Blocks

A result's link and actions sit inside `global_search_results` and declare no block of their own.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `global_search_field` | [`GlobalSearch`](../../../packages/panels/templates/components/GlobalSearch/index.html.twig) | the search field | `<div class="sy-pa-global-search-field">` with its label and its `InputWrapper` call | no |
| `global_search_results` | [`GlobalSearch`](../../../packages/panels/templates/components/GlobalSearch/index.html.twig) | the results panel | `<div class="sy-pa-global-search-results-ctn">` inside `{% if results is not null %}` | no |

## Details

### The search sits in the topbar, or without one in the sidebar, and takes no position

Filament's `globalSearch(position:)` takes a `GlobalSearchPosition` that defaults to the topbar when the panel has one and to the sidebar otherwise.
The port renders that default and nothing else: `Topbar` mounts the field in its end group, and on a panel with `topbar(false)` `Sidebar` mounts it under its header, in the `sidebar_header_controls` block, without the topbar's `panels::global-search.before` and `.after`, as Filament's sidebar renders it.
The parameter and the enum, which would put the field in the sidebar beside a topbar, wait as a todo.

### A result action is not described by its headings

Filament gives each category heading and each result heading an id and sets every result action's `aria-describedby` to both ([`livewire/global-search.blade.php`](../../../vendor/filament/filament/resources/views/livewire/global-search.blade.php)), so a screen reader reads an action's label with the category and the record it acts on.
The port's headings carry no id and its template renders each action through `sy_render_component(action)` as the result built it, so an action reads its own label alone.

**Next step:** id the headings in the template and hand it the actions through a component method that clones each one with the two ids merged into its extra attributes, as Filament's `(clone $action)->extraAttributes()` does, since a template cannot clone an action.

### The field carries no busy indicator

Filament passes `wire:target="search"` to its input wrapper, which swaps the prefix magnifying glass for a spinner while the search request is in flight.
Support's [`InputWrapper`](../../../packages/support/templates/components/InputWrapper/index.html.twig) has no loading branch, and adding one is a cross-package template change every suite that renders a field depends on, so the field ships without the affordance rather than working around it locally.

The design when it lands: ux-live-component ships a `LoadingPlugin` that reads `data-loading` off any element inside a live root and scopes it to one action or model (`data-loading="model(search)|…"`, the direct translation of `wire:target="search"`), so the seam is a prop on `InputWrapper` — a loading target it stamps onto the prefix slot — rather than anything global search owns.
Doing it that way is what makes the same indicator available to tables' search field and to every text-like forms control, which is also why it is not worth half-building inside this template.

### Focus leaving the search does not close the results panel

Filament's search root binds `x-on:focusout="focusLeft($event)"` ([`livewire/global-search.blade.php`](../../../vendor/filament/filament/resources/views/livewire/global-search.blade.php)), and `focusLeft()` dismisses the results once focus has moved to an element outside the component ([`resources/js/components/global-search.js`](../../../vendor/filament/filament/resources/js/components/global-search.js)), so tabbing out of the field or off the last result closes the panel.
The port's [controller](../../../packages/panels/assets/src/controllers/global_search_controller.ts) closes only on a document `pointerdown` outside its element or on Escape (`connect()`, `#onKeydown` and `#onPointerDown`), so a keyboard user who tabs past the search leaves its results panel open over the page.

**Next step:** add a `focusout` action on the controller's element that closes the panel when the event's `relatedTarget` lies outside the element and, after a tick, `document.activeElement` does too, as `focusLeft()` checks both.

### Escape inside the results drops focus to the page

Filament's `keydown()` handles Escape only while a term is typed, dismisses the results, and returns focus to the field when the key was pressed inside them ([`resources/js/components/global-search.js`](../../../vendor/filament/filament/resources/js/components/global-search.js)).
The port's document `#onKeydown` closes the panel on every Escape and moves focus nowhere ([controller](../../../packages/panels/assets/src/controllers/global_search_controller.ts)), so a keyboard user who presses Escape on a focused result is left on a hidden element and focus falls to the page, though the field's instructions promise Escape closes the results.

**Next step:** in `#onKeydown`, return unless a term is typed, note whether the event target lies inside the results panel before `close()`, and focus the input after closing when it did.

### Down arrow on a closed panel does not reopen it

Filament's Down arrow in the field reopens a dismissed panel for the typed term and then focuses its first result ([`resources/js/components/global-search.js`](../../../vendor/filament/filament/resources/js/components/global-search.js)).
The port's `focusFirstResult()` focuses the first result only while the panel shows ([controller](../../../packages/panels/assets/src/controllers/global_search_controller.ts)), so after Escape or a click outside, Down does nothing until the user types again, though the instructions say Down browses the results.

**Next step:** when the panel is hidden, a term is typed and the rendered results are current, clear the dismissed flag, unhide the panel, announce its `data-message`, and then focus the first result.

## Semantics

### The result limit is spent before the URL filter runs

`getGlobalSearchResults()` caps the **query** at `getGlobalSearchResultsLimit()`, then drops every record whose `getGlobalSearchResultUrl()` came back blank — so a resource that answers no URL for some of its records returns fewer results than the limit, never a topped-up page.
Filament's `limit()`-then-`filter()` chain does exactly the same thing; re-deriving it the other way round (filter, then cap) would quietly change how many results a group shows.

### A nested resource answers no global search result URL

`getGlobalSearchResultUrl()` returns null for a resource with a parent registration, Filament's own admitted limitation ported with its shape: a nested resource's pages need ancestor route parameters a search result carries nothing to fill.
No `canGloballySearch()` guard is needed on top: the resource's own `getGlobalSearchResults()` loop skips a record whose URL is blank, and the default provider skips a resource that yields no results, so a searchable nested resource renders no rows that go nowhere.
A nested resource that overrides `getGlobalSearchResultUrl()` with its own URL is searched like any other.

### The default provider searches the current panel, and sorts before it skips

The resources it walks are the **current** panel's (`CurrentPanel::get() ?? PanelRegistry::getDefault()`), so the same provider service answers differently per request — Filament reads the same thing off its `Filament` facade.
It sorts that whole list by `getGlobalSearchSort() ?? 0` **before** dropping the unsearchable and the empty-handed, so a resource's sort is independent of how many of the resources around it answered; `usort()` is stable, so resources that share a sort — every resource that sets none — keep the panel's registration order.

The walk has no `try`/`catch`, and neither has Filament's: a resource that throws while answering — a refusal raised while keying one of its hits — takes the whole panel's topbar search down with it rather than dropping that resource's category.
That is the honest failure for a misconfigured resource, and it is the one to look for when a single resource's refusal surfaces as a panel-wide search error.

### The component restores its panel onto a live request

The topbar field is a live component of its own, so it re-renders on a request carrying no panel route default — `_sylament_panel` is a default of the *page* routes, and a live request goes to [the live route](#the-field-posts-under-its-panels-home-path) instead.
`mount()` therefore reads the panel once (`CurrentPanel::get() ?? PanelRegistry::getDefault()`) into the `panelId` prop, whose hydration writes that id back onto the request and boots the panel on every subsequent round trip ([semantics](page.md#the-panel-prop-names-and-boots-the-panel-while-it-hydrates)).
Without it the provider would silently search the **default** panel's resources and every `Resource::getUrl()` underneath would generate against it — right on a single-panel application, wrong the moment there are two.

### The field posts under its panel's home path

The component names `SylamentPanelsBundle::LIVE_ROUTE` in its `#[AsLiveComponent]`, like every live component Sylament draws on a page ([live-route.md](live-route.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules)), but it is stamped with its panel's home path rather than the path of the page that drew it, and every search posts to `<home path>/_live/SylamentPanels:GlobalSearch`, wherever the field is drawn.
The home path is the path of the panel's `home` route as a request for it arrives, decoded and without a trailing slash, the way a page's stamp is written, so it carries any prefix the application imports the panel routes with (`/en/admin`).
[`RestoreLiveComponentPanelListener`](../../../packages/panels/src/EventListener/RestoreLiveComponentPanelListener.php) writes that stamp as the field mounts, and [`LivePagePathListener`](../../../packages/panels/src/EventListener/LivePagePathListener.php) puts the home's prefix on the router context while UX writes the field's root element and puts the page's back before its template renders, or as the kernel handles the failure when that write throws ([live-route.md](live-route.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules)), so the URL on its root names the home path and the guard admits a search only there, while a live component a hook or a block draws inside the field keeps posting under the page that drew it.
The user menu's live host is stamped and posts the same way, for the same reason: its items' actions serve the whole panel rather than the page that drew it ([user-menu.md](user-menu.md#a-menu-action-runs-on-the-menus-own-live-root-under-its-panels-home-path-and-only-for-a-signed-in-user)).
A search answers what no page load draws, the titles and links of records across every resource the panel registers, so it falls under the panel-wide rule (`^/admin`) and no page's: a guest on a public page of a gated panel is refused the search that page draws, a page rule narrower than the panel's does not reach it, and a panel no rule gates keeps it for everyone, unless the panel asks for a verified email address, which [the email verification gate](email-verification.md#an-unverified-user-is-held-on-a-page-load-and-on-every-live-request-under-its-path) then requires for a search too.
Which results a signed-in user may see within the panel is [the searchability check's](#a-resource-is-searched-only-where-the-user-may-open-it-and-each-of-its-ancestors-and-no-answer-is-kept) and the result URL's.
`Layout` draws the field in the static topbar or sidebar only when the request renders a page, where [`sy_current_page_path()`](live-route.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules) answers a path, because the field takes its panel from the request it mounts in, the current panel else the default one, which a request no panel page serves does not name: a static shell such a request draws, an application's own route rendering `Layout` with a registered panel, has no search field.

### The status region is written by the controller alone

The template renders the `role="status"` paragraph empty, with Filament's `aria-atomic="true"` and with `data-live-ignore`, UX LiveComponent's `wire:ignore`, so a morph never touches what the controller wrote.
The results text rides the results container's `data-message`, as in Filament: the `results_count` plural over every category's results, or `no_results_message`, both formatted by the server, so no [plural-form map](../../internals/i18n.md#a-count-the-browser-updates-reaches-it-as-a-map-of-plural-forms) reaches the browser.
The controller writes the region when `global-search.js` does: after a render that answers the latest keystroke, the container's `data-message` while the panel is open and nothing while it is closed; `loading_message` 350 ms after a search request starts; `failure_message` when UX's `response:error` hook reports the latest request, or 30 s after a search request starts with no response; and nothing on a keystroke and on a close.
The two messages reach it as Stimulus values the template fills from the catalogue, where Filament's `x-data` takes them from `__()`, so no English ships in the TypeScript.
A request that dies without a response, a dropped connection, reaches no UX hook, so the 30 s timeout is its only report, as it is in Filament.

### The Stimulus controller rides the inner element, not the live root

The root `div` renders the live component's own `attributes` bag, which always carries `data-controller="live"`.
[`sy_attrs()`](../../../packages/support/src/Twig/Extension/AttributeExtension.php) appends a repeated `data-controller` token, so a `stimulus_controller()` merged into that bag would sit beside `live` rather than replace it.
The search controller still sits on the inner `.sy-pa-global-search` element, because every target and action it owns is inside that element and it needs nothing from the root; the root's bag stays the live component's own.

### The topbar mount is a threaded flag rather than a facade call

Filament's topbar blade asks the `filament()` facade (`isGlobalSearchEnabled()`) mid-template.
There is no facade here, and the shell receives its panel as `Layout`'s `panel` prop, so the answer is computed once where the panel already is — `Layout`, or the live topbar and sidebar, which read their panel on every render — and threaded down as `hasGlobalSearch` into `Topbar`, or into `Sidebar` on a panel without a topbar, defaulting to `false` so a shell rendered outside a panel — a `Layout` handed no panel or a `Topbar` invoked as a bare tag — carries no field.
`Layout` threads it as `true` only into a request carrying a page path, since the field [takes its panel from the request](#the-field-posts-under-its-panels-home-path).
The position inside `.sy-pa-topbar-end` is Filament's: the search opens the group, ahead of the end slot and the user menu.

### The field is a live child of the live topbar or sidebar

On a page of the panel serving it, the field renders inside the [live topbar](layout-templates.md#the-topbar-and-the-sidebar-are-live-on-a-page-of-the-panel-serving-them), or inside the live sidebar on a panel without a topbar, so it is that component's live child.
A refresh of its parent leaves it as it is, the same node with its typed term, its results and its focus, and sends no request of its own, because UX re-renders a child only when the props its parent passes change, and the field takes none; a term typed while a refresh is in flight survives it too.

### The field's render hooks sit inside the live root and around the topbar mount

`panels::global-search.start` and `.end` are the first and last children of the component's live root, outside the inner element the controller rides, where `livewire/global-search.blade.php` renders them, so they render on the page and again on every live re-render, with the panel the component [restores](#the-component-restores-its-panel-onto-a-live-request).
`panels::global-search.before` and `.after` are the topbar's, around the mount and outside its `hasGlobalSearch` condition, so they render on a panel with nothing to search too, as `livewire/topbar.blade.php` renders them outside its `isGlobalSearchEnabled()` test.
None of the four passes scopes, as Filament's pass none, so only a hook registered without scopes renders there.

### A resource is searched only where the user may open it and each of its ancestors, and no answer is kept

`canGloballySearch()` adds the resource's `canAccess()` and then each ancestor's, nearest first, to the static flag and the searchable attributes, as Filament's does; a resource refused anywhere on its chain is skipped by the default provider and, where every resource is, leaves the topbar without a field.
The ancestors are read through the registry, since a nested resource names its parent by class.
Nothing remembers the answer: [`isGlobalSearchEnabled()`](#isglobalsearchenabled-sits-on-the-panel-not-on-a-manager) and the provider ask the voters on every call, because the panel and the resource instances live as long as the container, and a kept answer would serve one user's result to the next request of a worker.

## Divergences

### The debounce is translated for ux-live-component the way tables already does it

`getGlobalSearchDebounce()` keeps Filament's duration string (`500ms` by default, evaluated so a closure may answer it), and `getGlobalSearchDebounceMilliseconds()` turns it into the bare integer `data-model="debounce(N)|search"` wants — `1s` → 1000, a bare `300` → 300, anything else throws an `InvalidArgumentException` naming the value, where Livewire falls back to 150 ms.
The body is [`CanSearchRecords::getSearchDebounceMilliseconds()`](../../../packages/tables/src/Table/Concerns/CanSearchRecords.php)'s, the same translation tables' own search field already needed; the name has no Filament source and the [renames trail](../renames.md) carries it beside the tables one.

### `isGlobalSearchEnabled()` sits on the panel, not on a manager

Filament puts this on `FilamentManager`, which delegates every other question here to the current panel anyway.
There is no manager in this port — a panel is reached through `PanelRegistry`/`CurrentPanel` — so the method sits on `Panel` under its Filament name: false when the provider is switched off, otherwise true as soon as one registered resource `canGloballySearch()`.
A provider of the application's own, which is any class that is not a `DefaultGlobalSearchProvider`, skips the resource check and shows the field whatever the resources, since it answers without them; Filament asks the resources whatever the provider.
Filament's manager loops `canGloballySearch()` on every call as ours does, and [no answer is kept](#a-resource-is-searched-only-where-the-user-may-open-it-and-each-of-its-ancestors-and-no-answer-is-kept).

### Nothing dispatches an open event; the response to a keystroke reopens the panel

Filament's component dispatches `open-global-search-results` from `getResults()`, and the results container listens for it on the window to set its Alpine `isOpen` back to true.
We need no such event: the container is only in the markup when `getResults()` answered non-null, and after every render the controller sets its `hidden` from whether the panel was closed since the last keystroke, so typing reopens it with the next response and a response landing after a close leaves it closed, as Filament's `isDismissed` does.
The controller derives it after the render rather than leaving it to the morph because UX LiveComponent re-applies an attribute the client set to the element the morph keeps, so a `hidden` from the close action would otherwise survive every later search.
Because the container comes and goes, the field carries `aria-controls` only while the container is there, where Filament's container is always in the markup and the attribute always resolves.

### The result URL's index arm links the list without Filament's table action parameters

`getGlobalSearchResultUrl()` answers as Filament's does, view page if the resource has one and the user may view the record, else the edit page if it has one and the user may edit it, with the one arm Filament adds that has no port target: where neither page applies, Filament links the index with `tableAction` and `tableActionRecord` query parameters so the list page opens a view or edit modal, and ours links the index URL without them, since our tables read no such parameters.
The index arm is taken when the user may view or edit the record, and a result the user may neither view nor edit answers `null`, which drops it.
A nested resource answers `null` first, as Filament's does.

### A result title or detail value may be a message, and the component translates it

`GlobalSearchResult` is built with `new` by a resource or a provider, so no translator sits on it and its public `title` and `details` hold whatever it was given.
Both widen to take a `TranslatableInterface`, and so do `getGlobalSearchResultTitle()` and the values of `getGlobalSearchResultDetails()`; the [`GlobalSearch` component](../../../packages/panels/src/Twig/Components/GlobalSearch.php), which holds a translator, translates each result before the template reads it, so a custom `GlobalSearchProvider` may return messages and the template meets text.
A category name and a detail label are array keys, which cannot be messages: the default provider passes the resource's plural label, already text, and a provider translates a label itself.
The detail label's trailing colon is the port-added `global_search.result.detail_label` message, `{label}:`, so a locale that spaces its colons says so in the catalogue.

### The value objects answer with arrays, not collections

`GlobalSearchResults::getCategories()` returns `array<string, array<GlobalSearchResult>>` and `getGlobalSearchResults()` a `list<GlobalSearchResult>`, where Filament returns Illuminate `Collection`s.
Same systematic translation the rest of the port makes: no collection library is in the graph, and every consumer here iterates or counts.

### `GlobalSearchResults::make()` has no container seam

Filament's `make()` is `app(static::class)`, so an application can rebind the value object.
Ours is `new static()`.
The seam that matters is the **provider** — `GlobalSearchProvider` is a contract resolved through a registry — and a value object with no dependencies has nothing for the container to give it.

### `hasDetailLabels()` is a per-result check

Filament's `global-search.blade.php` decides once per render whether details carry labels, memoizing `Arr::isAssoc()` over the first result it sees.
We put the question on the result itself (`$this->details !== [] && ! array_is_list($this->details)`), so two results in one search may legitimately disagree — a list of values renders label-less beside a labeled map.
The name has no Filament source; the [renames trail](../renames.md) carries it.

### `getGlobalSearchEloquentQuery()` is `getGlobalSearchRecordQuery()`

The Eloquent → record translation the rest of the resource surface already makes (`getEloquentQuery()` → `getRecordQuery()`), and the method still defaults to `getRecordQuery()`, so the read path cannot drift unless a resource deliberately overrides it.
Recorded in the [renames table](../renames.md).

### The per-attribute constraint hook is collapsed into one method

Filament splits the work in two: `applyGlobalSearchAttributeConstraints()` walks the words and `applyGlobalSearchAttributeConstraint()` — a protected hook taking a by-reference `$isFirst` flag to pick `where` vs `orWhere` — walks one attribute group.
We keep only the plural method: every predicate goes into one `Orx` per word, so there is no first-versus-rest distinction to carry, and the per-attribute seam a subclass would want is [`SearchConstraint::forColumn()`](../../../packages/tables/src/Query/SearchConstraint.php), which is also what resolves a dot-path into a correlated `EXISTS` subselect rather than a join.
It also refuses a dotted globally searchable attribute whose head is an alias the resource's global-search query fetch-joins as a collection: the first global search throws the `LogicException` a table search throws, naming the attribute and the alias ([has-query.md](../tables/has-query.md#a-searchable-dotted-path-and-a-fetch-join-alias-may-not-share-a-head-segment)).
That message is worded for both its callers: it speaks of a *searchable path* and *the query*, leads with the way out that exists here — alias that join something the attribute does not begin with — and offers `searchable(query:)` only as what a **table column** can also do, since a globally searchable attribute has none.
The message is pinned one tier down, in tables' own search cases: global search reaches the same `SearchConstraint::forColumn()` a table search does, and no panels test quotes the message.

### The provider is resolved through a tagged registry rather than `app()`

Filament resolves a provider with `app($panel->getGlobalSearchProvider())`, its container answering any class-string — so the panel's getter answers an **instance**.
Ours answers the class: `getGlobalSearchProviderClass()` (`false` → `null`, `true` → `DefaultGlobalSearchProvider::class`, a validated class-string straight through), and the caller resolves it.
Symfony's container does not answer an arbitrary class-string, so the seam is a tag: every `GlobalSearchProvider` implementation is autoconfigured with `sylament.panels.global_search_provider`, [`GlobalSearchProviderPass`](../../../packages/panels/src/DependencyInjection/Compiler/GlobalSearchProviderPass.php) collects the tagged definitions into a class-keyed `ServiceLocator`, and [`GlobalSearchProviderRegistry`](../../../packages/panels/src/GlobalSearch/GlobalSearchProviderRegistry.php) reads that locator — the same three-piece shape [`ResourceRegistry`](../../../packages/panels/src/Resources/ResourceRegistry.php) has, down to the `LogicException` a miss throws.
The registry name has no Filament source; the [renames trail](../renames.md) carries it.
A custom provider therefore has to be a registered service, which is also what lets it take constructor dependencies — the default one takes three.
`isGlobalSearchEnabled()` asks the registry for the provider, which `Panel` takes through a `#[Required]` setter as it takes the `ResourceRegistry`, so a class no service registers fails on the first render that draws the field, where Filament resolves its provider.

### The default provider narrows the contract's nullable return

The contract keeps Filament's `?GlobalSearchResults`: `null` is a custom provider saying it answered nothing at all, which is not the same as a result set with no categories in it.
`DefaultGlobalSearchProvider::getResults()` always hands back the builder, so its own signature narrows to `GlobalSearchResults` — level max rejects a nullable return a method never returns, and the covariant narrowing states the guarantee rather than hiding it.

### A result action with neither a url nor a dispatch is refused

Filament renders such an action as a `wire:click="mountAction"` button the search component cannot answer, so the click does nothing.
`GlobalSearchResult::__construct()` throws a `LogicException` naming the action when it has no `url()`, no `dispatch()`, no client click handler and no `close()`, and its live click handler is on, which covers a custom provider too.
The `url()` is tested for having been set (`hasUrl()`), never evaluated, so the check depends on no record.

### Resources sharing a plural label merge into one category

Filament's `category()` replaces a category of the same name, so two resources with one plural label leave only the later resource's hits.
`DefaultGlobalSearchProvider` appends the hits of a resource to the category its label already holds, in the panel's order, since two resources sharing a label is a legitimate setup.
`GlobalSearchResults::category()` keeps its replace for a custom provider, which names its categories itself.

### The panel's position, platform-suffix and opt-in arms are not ported

Three arms of Filament's panel concern stay out, so `globalSearch()` takes the provider alone; the first, `$position`, [waits](#the-search-sits-in-the-topbar-or-without-one-in-the-sidebar-and-takes-no-position).
`globalSearchFieldKeyBindingSuffix()` — which renders the first key binding as a platform glyph (`⌘K` on a Mac, `CTRL+K` elsewhere) — rides on `Support\Enums\Platform`, a User-Agent sniff with no port; `globalSearchFieldSuffix()` **is** ported, so a panel spells the hint out itself.
And `globalSearchResourceOptIn()` is the panel half of the resource opt-in mode dropped [below](#the-resource-opt-in-mode-and-the-globalsearchsort-setter-are-not-ported) — with no `ReflectionProperty` dance on the resource side there is no switch for it to flip.

### The resource opt-in mode and the `globalSearchSort()` setter are not ported

Two arms of Filament's resource concern stay out.
`globalSearchResourceOptIn()` — a panel-level switch that makes `canGloballySearch()` reflect on **which class** declared `$isGloballySearchable`, so only resources that redeclare it are searchable — buys an opt-in mode a resource can already express by redeclaring the property as `false` on the base it shares.
And the static `globalSearchSort(?int $sort): void` setter is dropped: a Sylament resource configures its sort by redeclaring `$globalSearchSort`, the same way it redeclares every other static on this concern.
The `getGlobalSearchSort()` getter **is** ported, and the provider sorts by it.

### The searched term is trimmed

`GlobalSearch::getResults()` trims once and searches the trimmed term.
Filament trims too — but only for the guard: `$search = trim($this->search)` decides whether to bail, and the line after it hands the provider **`$this->search`**, the untrimmed prop.
So typing `"  ada "` there searches for `"  ada "`, and what that costs depends on the term splitter: with `shouldSplitGlobalSearchTerms()` on, the splitter drops the blank words and the query is the same; switch it off and the padded string is the `LIKE` pattern, matching nothing.
Ours cannot disagree with itself that way, and the shape is [`CanSearchRecords::getTableSearch()`](../../../packages/tables/src/Concerns/CanSearchRecords.php)'s — `mb_trim()`, blank treated as nothing searched for — already the port's answer for the table search field one package down.
Two search inputs in the same shell answering the same keystrokes differently would be the stranger result.

### The key binding is suppressed while a modal is open

Filament binds ⌘K through `x-mousetrap.global`, which fires wherever focus is — including inside an open modal, where the shortcut pulls focus out of a dialog the user is still answering and past the modal's own focus trap.
The `sylament--panels--global-search` controller takes the first displayed match of `dialog:modal, [aria-modal="true"]` before it takes the keystroke, and does nothing when that one does not contain the search field.
That is a deliberate behavior difference rather than a mechanism translation, and it is the reason the binding is a bare `keydown` listener with a hand-written modifier test rather than Stimulus' own key filters: those demand an exact modifier match, so one `mod+k` binding covering both platforms cannot be expressed as a descriptor — the same call [`sidebar_controller.ts`](../../../packages/panels/assets/src/controllers/sidebar_controller.ts) already makes for its Escape handler.
A binding is modifiers plus one key, which is the part of Filament's mousetrap-style combos the controller reads: a sequence (`g s`) and a Mousetrap name that is no `event.key` value (`space`, `up`, `esc`, `del`) never match, since the key is compared with the pressed key's lowercased `event.key`.
A symbol such as `?` matches the press that types it whatever Shift, because the key already spells it and a browser reports `shiftKey` for it; letters, named keys and a binding with an explicit `shift+` part keep the exact test.

### The panel opens and closes with no fade

Filament's results container is Alpine-driven: `x-show="isOpen"` plus `x-transition:enter-start="fi-transition-enter-start"` and `x-transition:leave-end="fi-transition-leave-end"`, a pair of opacity classes that fade the panel in and out.
Ours is the bare `hidden` attribute, which the controller sets to close and clears after the first response to a keystroke, so both directions are instant.
`hidden` is `display: none`, which a plain CSS transition does not animate in or out of, so keeping the fade would mean re-introducing the two state classes and the timing that sequences them against the attribute, for an affordance a server-driven open/close already makes unambiguous.
The two `fi-transition-*` rules are therefore not ported either.

### A render answers the search by a keystroke counter, not by its query

Filament's results container carries `data-query` and `data-has-results`, and `synchronizeResults()` treats a response as current when its query matches the field's and its revision is the latest.
The port's controller bumps a counter on every keystroke, stamps it on each request as UX starts it, and treats a render as current when its request carried the latest count, which is enough because UX sends one request at a time and holds the next one back.
The container therefore carries only `data-message`, and the status paragraph a fixed `id` beside the field's others, so the morph pairs the ignored node with its server copy by id.
Filament arms its 30 s failure timeout on the keystroke as well as when the request starts; the port arms it only when a search request starts, because UX sends no request for a keystroke that leaves the value unchanged, so a timeout armed by it would report a search that was never sent.
A keystroke leaves a running timeout armed, so a request that never answers is still reported while the next one waits behind it.
Filament also closes the panel on a failure; the port announces it and leaves the panel as the last response drew it.

### The keyboard instructions say the arrows stop on result actions

Filament's `field.instructions` reads "Use Up and Down arrows to move between results, and Tab to reach result actions", because its arrow handler moves through the result links alone.
The port's controller moves Up and Down through every link and enabled button in the panel, a result's actions included, so our English under Filament's key says so: "Use Up and Down arrows to move between results and their actions."
Its other two sentences, Down from the field to browse and Escape to close, are Filament's, and Tab still reaches a result's actions in document order.

### The search field is permanent under `spa()`, and the rest of the topbar end is not

Filament wraps its whole `fi-topbar-end` in `x-persist="topbar.end.panel-{id}"`, so a Livewire SPA navigation re-uses the existing topbar DOM instead of re-rendering it and a half-typed query survives the page change.
A Turbo Drive visit replaces `<body>`, so the global search would come back empty; in a [`spa()`](spa-mode.md) panel the field's live root carries `data-turbo-permanent` and the explicit id `sy-pa-global-search`, in the topbar and in the sidebar placement alike, and Turbo keeps that node, its query and its results across the visit.
The kept node keeps the live URL and the stamp it was first drawn with, and both name its panel's home path, never the page that drew it, so a search after a visit [posts where the field drawn by the current page would](#the-field-posts-under-its-panels-home-path).
The id is explicit because a permanent element is matched by id across the swap and a live root's generated id is derived from the template and line that render it, so it would change with the placement or an upgrade.
The user menu and the other topbar-end content stay re-rendered with each page: only the field is persisted, where Filament persists the whole band, and nothing else in it holds state a visit would lose.
Result links from the earlier page stay in the results panel after a visit, hidden once following a result, a press outside the search or Escape has closed the panel, and still shown when the visit came from a result action's `url()`, whose click closes nothing, or from a link the user tabbed to, because [focus leaving the search does not close it](#focus-leaving-the-search-does-not-close-the-results-panel).
A panel that is not `spa()` prints neither attribute, since every visit there is a full load, and neither does the static shell of a panel the request is not served by, since the templates read the panel through `sy_current_panel()`.
The two attributes are decided at the field's tag, mid-template, by `sy_current_panel()?.hasSpaMode` in `Topbar` and in `Sidebar` alike, which departs from [the threaded flag](#the-topbar-mount-is-a-threaded-flag-rather-than-a-facade-call) that decides whether the field exists: the mode is read from the request's current panel, not handed down as a prop, and a shell outside a panel reads none and prints neither attribute.
