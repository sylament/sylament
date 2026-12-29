---
description: The relation manager, one owner record's association as an embedded live component with its scoped table, its actions and their modals.
ports:
  - vendor/filament/filament/src/Resources/RelationManagers/RelationManager.php
  - vendor/filament/filament/src/Resources/RelationManagers/Concerns/CanAuthorizeAccess.php
owns:
  - packages/panels/assets/src/styles/components/relation-manager.css
  - packages/panels/src/DependencyInjection/Compiler/RelationManagerComponentPass.php
  - packages/panels/src/DependencyInjection/RelationManagerResolver.php
  - packages/panels/src/Resources/RelationManagers/Concerns/CanAuthorizeAccess.php
  - packages/panels/src/Resources/RelationManagers/RelationManager.php
  - packages/panels/templates/partials/RelationManager/
---
# RelationManager (panels)

[`Sylament\Panels\Resources\RelationManagers\RelationManager`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) is one owner record's association as a live component of its own: a table scoped to that association, the actions that write it, and the modals those actions open.
The members it shares with [`ManageRelatedRecords`](manage-related-records.md) sit on [`InteractsWithRelationshipTable`](interacts-with-relationship-table.md), which both compose.
A manager is never routed to: the page that owns the record embeds it through schemas' [`LiveComponent`](../schemas/live-component.md) embed, which is what keeps its sort, page and selection across the page's own re-renders.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| The host union — `InteractsWithActions` + `InteractsWithSchemas` + `InteractsWithTable`, `DefaultActionTrait` | `Component implements HasActions, HasSchemas, HasTable` | done | — | [diverges](#the-manager-stands-beside-the-resource-page-base-rather-than-under-it) · [semantics](#a-delete-on-a-manager-redirects-nowhere) · [semantics](#there-is-no-refresh-after-save-eventing-and-that-is-parity) |
| [`$ownerRecord` / `getOwnerRecord()`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) | `#[Locked] public Model $ownerRecord` | done | — | [diverges](#the-owner-rides-the-wire-as-a-route-key-behind-a-dehydration-bridge) |
| [`$pageClass` / `getPageClass()`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) | `#[Locked] public ?string $pageClass` | done | — | [diverges](#the-owner-rides-the-wire-as-a-route-key-behind-a-dehydration-bridge) |
| [`$parentRecords` / `getResolvedParentRecords()`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php), the owner page's parent chain | no counterpart: Filament's `#[Locked] Model $ownerRecord` holds no ancestor | done | — | [diverges](nested-resources.md#a-relation-manager-on-a-nested-page-carries-the-pages-parent-chain-and-resolves-its-owner-within-it) · [semantics](live-route.md#the-tester-mounts-a-manager-on-a-nested-owner-page-with-the-parent-keys-read-off-its-owner-record) |
| [`getTitle()`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) + `$title` | `getTitle()` | done | — | [diverges](#a-title-a-badge-and-a-badge-tooltip-are-static-getters-that-may-return-messages) · [semantics](#the-title-fallback-humanizes-the-relationship-name-without-pluralizing-it) · [diverges](interacts-with-relationship-table.md#the-title-is-an-instance-method-and-the-static-title-chain-never-reaches-the-related-resource) · [translations.md](../translations.md#symfonys-kebab-and-title-differ-from-laravels-on-acronyms-a-leading-separator-and-hyphens) |
| [`getIcon()` / `getIconPosition()` / `getBadge()` / `getBadgeColor()` / `getBadgeTooltip()`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) + their statics | the same five and their statics | done | — | [diverges](#a-title-a-badge-and-a-badge-tooltip-are-static-getters-that-may-return-messages) |
| [`getTabComponent()`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) | `getTabComponent()` | done | — | [detail](#lazy-loaded-tab-badges-are-not-ported-yet) |
| [`make()` → `RelationManagerConfiguration`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) | `make()` | done | — | [relation-group.md](relation-group.md) |
| [`getDefaultProperties()`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) | `getDefaultProperties()` | done | — | [diverges](#lazy-loading-does-not-port-so-the-default-properties-are-empty) |
| [`getComponentName()` / `getTemplate()`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) | `$view` + Livewire's component-name registration | done | — | [diverges](#the-manager-stands-beside-the-resource-page-base-rather-than-under-it) |
| [`DependencyInjection\Compiler\RelationManagerComponentPass`](../../../packages/panels/src/DependencyInjection/Compiler/RelationManagerComponentPass.php) | [`Panel/Concerns/HasComponents.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasComponents.php)'s Livewire registration | done | — | [diverges](#a-manager-must-carry-aslivecomponent-and-the-pass-enforces-it) · [semantics](page.md#a-decorated-page-swaps-the-behavior-and-keeps-the-originals-name-route-and-props) |
| [`DependencyInjection\RelationManagerResolver`](../../../packages/panels/src/DependencyInjection/RelationManagerResolver.php): the unmounted manager whose gate the tabs and a relation group ask | no counterpart: Filament calls the static `canViewForRecord()` on the manager's class | done | — | [diverges](page.md#a-pages-and-a-relation-managers-gate-is-an-instance-method-asked-on-an-unmounted-instance-from-the-panels-locators) |
| [`makeTable()`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) — the heading over the aliased `makeBaseRelationshipTable()` | `makeTable()` | done | — | [semantics](#the-relationship-is-seeded-in-maketable-and-table-is-never-redeclared) · [diverges](#the-deprecated-label-statics-do-not-port) |
| [`getDefaultActionSchemaResolver()`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) | the same | done | — | [diverges](#the-defaultform-two-column-wrapper-does-not-port) · [manage-related-records.md](manage-related-records.md#the-schema-resolver-is-the-hosts-not-the-tiers) |
| [`getDefaultActionRelationship()`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) | [`Concerns/InteractsWithActions::getDefaultActionRelationship()`](../../../vendor/filament/actions/src/Concerns/InteractsWithActions.php), inherited as `null` | done | — | [diverges](#the-manager-answers-the-hosts-relationship-hook-where-filaments-leaves-it-null) |
| [`schemas()`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) | no counterpart — Livewire has no schema-discovery list | done | — | — |
| [`getDefaultTestingSchemaName()`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) | [`schemas/Concerns/InteractsWithSchemas::getDefaultTestingSchemaName()`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php), inherited | done | — | [diverges](#the-managers-testing-helpers-default-to-its-form-where-filaments-default-to-its-table-filters-form) |
| `mount()` — `loadDefaultActiveTab()` | `mount()` | done | — | [diverges](#the-default-active-tab-loads-at-post-mount-and-the-manager-keeps-no-mount-of-its-own) |
| [`getTableUrlMapping()`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) and `seedTablePageFromLiveUrl()` — the page in the URL | `use WithPagination` in [`InteractsWithTable`](../../../vendor/filament/tables/src/Concerns/InteractsWithTable.php), bound by [`HandlesPagination::queryStringHandlesPagination()`](../../../vendor/livewire/livewire/src/Features/SupportPagination/HandlesPagination.php) | done | — | [semantics](#a-managers-page-is-in-the-url-and-a-manager-a-live-request-mounts-reads-it-from-the-live-url-header) |
| [`$panelId`](../../../packages/panels/src/Concerns/BelongsToPanel.php), the panel a manager's own live request answers for | `SetUpPanel` as Livewire persistent middleware, bound by [`Livewire/ValidatePanelOrigin.php`](../../../vendor/filament/filament/src/Livewire/ValidatePanelOrigin.php) | done | — | [semantics](page.md#the-panel-prop-names-and-boots-the-panel-while-it-hydrates) |
| [`canViewForRecord()`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) | `canViewForRecord()` | done | — | [semantics](#canviewforrecord-asks-filaments-three-arms-reading-the-related-class-off-the-owners-association) · [diverges](page.md#a-pages-and-a-relation-managers-gate-is-an-instance-method-asked-on-an-unmounted-instance-from-the-panels-locators) |
| `isReadOnly()` / `canReorder()`'s read-only arm | `isReadOnly()`, `canReorder()` | blocked | `ViewRecord` | [detail](#a-manager-is-writable-on-every-owner-page-until-isreadonly-lands-with-viewrecord) |
| [`CanAuthorizeAccess::bootCanAuthorizeAccess()`](../../../packages/panels/src/Resources/RelationManagers/Concerns/CanAuthorizeAccess.php) | [`Concerns/CanAuthorizeAccess::bootCanAuthorizeAccess()`](../../../vendor/filament/filament/src/Resources/RelationManagers/Concerns/CanAuthorizeAccess.php) | done | — | [semantics](#the-access-hook-runs-at-post-mount-and-post-hydrate-above-every-other-hook) · [diverges](#the-access-check-also-asks-what-the-owner-page-asks-of-its-record) · [diverges](#a-clients-write-to-a-managers-own-prop-reaches-its-hydrate-callback-before-the-access-check) · [semantics](../support/deny-response.md#a-refusal-wraps-security-cores-accessdeniedexception-and-carries-no-voters-reason) |
| [`CanAuthorizeAccess::canAccessOwnerRecord()`](../../../packages/panels/src/Resources/RelationManagers/Concerns/CanAuthorizeAccess.php), the owner checks the tabs and a relation group ask | no counterpart: Filament's tabs and relation group ask `canViewForRecord()` alone | done | — | [diverges](#the-access-check-also-asks-what-the-owner-page-asks-of-its-record) · [semantics](has-relation-managers.md#the-registrations-are-read-once-per-request-and-filtered-by-the-record) |
| [`getDefaultActionAuthorizationResponse()` / `getDefaultActionIndividualRecordAuthorizationResponseResolver()`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) | [`RelationManager.php`](../../../vendor/filament/filament/src/Resources/RelationManagers/RelationManager.php) | done | — | [diverges](#the-default-action-hooks-ask-nothing-of-an-action-outside-the-table-that-holds-no-record-save-a-create) · [diverges](interacts-with-relationship-table.md#the-relation-map-is-hoisted-once-and-judges-an-action-holding-no-record-on-its-class) |
| `content()` — the manager's own tabs + `EmbeddedTable` | `content()` | blocked | `EmbeddedTable` | [diverges](#the-manager-renders-a-template-not-a-content-schema) |
| The table's render-hook positions (`RESOURCE_RELATION_MANAGER_BEFORE`, `_AFTER`) | the `RenderHook` pair in `content()` | done | — | [semantics](#the-manager-renders-filaments-positions-around-its-table-with-its-scopes) |
| [`getRenderHookScopes()`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php), through `HasRenderHookScopes` | [`RelationManager.php`](../../../vendor/filament/filament/src/Resources/RelationManagers/RelationManager.php) | done | — | [custom-pages.md](custom-pages.md#a-page-scopes-its-render-hooks-to-its-class) |
| `render()` / `getViewData()` | [`RelationManager.php`](../../../vendor/filament/filament/src/Resources/RelationManagers/RelationManager.php) | skipped | — | [custom-pages.md](custom-pages.md#getview-and-getviewdata-have-no-counterpart-because-a-page-names-a-template) |
| `$isBadgeLazyLoaded` / `isBadgeLazyLoaded()` | [`RelationManager.php`](../../../vendor/filament/filament/src/Resources/RelationManagers/RelationManager.php) | todo | — | [detail](#lazy-loaded-tab-badges-are-not-ported-yet) |
| The deprecated `$isBadgeDeferred` / `isBadgeDeferred()` | [`RelationManager.php`](../../../vendor/filament/filament/src/Resources/RelationManagers/RelationManager.php) | skipped | — | [renames.md](../renames.md#a-deprecated-filament-member-is-not-ported) |
| `CanBeLazyLoaded` — `$isLazyLoaded` / `isLazyLoaded()`, the deprecated `$isLazy` / `isLazy()` and the deprecated `CanBeLazy` wrapper | [`support/src/Concerns/CanBeLazyLoaded.php`](../../../vendor/filament/support/src/Concerns/CanBeLazyLoaded.php) | skipped | — | [diverges](#lazy-loading-does-not-port-so-the-default-properties-are-empty) |
| The `@deprecated` label statics and getters, `$inverseRelationship` / `getInverseRelationshipName()`, and their `makeTable()` `when()` arms | [`RelationManager.php`](../../../vendor/filament/filament/src/Resources/RelationManagers/RelationManager.php) | skipped | — | [diverges](#the-deprecated-label-statics-do-not-port) |

## Blocks

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `relation_manager_tabs` | [`partials/RelationManager/index.html.twig`](../../../packages/panels/templates/partials/RelationManager/index.html.twig) | the tabs strip | `sy_render_component(this.getTabsSchema)` inside `{% if tabs is not empty %}` | no |
| `relation_manager_table` | [`partials/RelationManager/index.html.twig`](../../../packages/panels/templates/partials/RelationManager/index.html.twig) | the table | `sy_render_table()` | no |

## Details

### A manager is writable on every owner page until isReadOnly() lands with ViewRecord

What stays open is `isReadOnly()` and the arm of `canReorder()` that consults it, which wait on `ViewRecord`.
Filament's `isReadOnly()` answers true for a manager on a page extending `ViewRecord` while the panel's `readOnlyRelationManagersOnResourceViewPagesByDefault()` holds, its default, and the manager's default action hook then denies every write action and `canReorder()` refuses reordering.
The port has neither `ViewRecord` nor that panel setting, so a manager is writable on every owner page, to whoever its voters allow ([diverges](#the-default-action-hooks-ask-nothing-of-an-action-outside-the-table-that-holds-no-record-save-a-create)), a custom record page registered under `view` included.
`canReorder()` is the relationship table's own, which asks `reorder` ([semantics](interacts-with-relationship-table.md#the-reorder-gate-joins-the-condition-the-table-already-holds)); the manager overrides it only once `isReadOnly()` lands.

### Lazy-loaded tab badges are not ported yet

`$isBadgeLazyLoaded` and `isBadgeLazyLoaded()` are not ported yet, so `getTabComponent()` reads the badge eagerly; the deprecated `$isBadgeDeferred` and `isBadgeDeferred()` they fall back to stay out.
Our [`Tabs`](../schemas/tabs.md) computes `isLazyLoaded` as `not isServerDriven and …`, and a manager's tab bar is server-driven by construction, so a lazy-loaded badge is structurally unreachable there.
The badge statics run on every live request of the owning page until the opt-in lands, so keep them O(1); it needs [tabs.md's server-mode badge controller](../schemas/tabs.md#a-lazy-loaded-badge-renders-eagerly-in-server-mode) first.

## Semantics

### The access hook runs at post-mount and post-hydrate, above every other hook

`bootCanAuthorizeAccess()` resolves the owner, so an owner it cannot find is a 404 before any gate is asked, then asks `canViewForRecord()` for that owner and the manager's page and then what the owner page asks of its record ([diverges](#the-access-check-also-asks-what-the-owner-page-asks-of-its-record)), and throws the firewall's denial at the first that refuses ([semantics](../support/deny-response.md#a-refusal-wraps-security-cores-accessdeniedexception-and-carries-no-voters-reason)): a signed-in user meets 403, a guest the firewall's entry point.
Filament runs its check before `mount()` and `hydrate()`, and so before every updated hook.
A mount hydrates nothing, so there the check runs from `#[PostMount]` at priority 100, which UX runs before every hook a manager composes, the highest being `HasTabs::loadDefaultActiveTab()` at 30.
A live request runs it while the props hydrate, because UX runs every `onUpdated` hook inside `LiveComponentHydrator::hydrate()` once the last prop has hydrated and before any `#[PostHydrate]`: tables' `updatedTableRecordsPerPage()`, which writes the page size to the session, `updatedTableSearch()` and `updatedTableFilters()`, which run the developer's `table()`, `HasTabs::updatedActiveTab()`, and any hook the application adds.
The hydrate callbacks of the four props the check reads, `hydrateParentRecords()`, `hydrateOwnerRecord()`, `hydratePageClass()` and `hydratePanelId()`, each set their prop and report it to `authorizeAccessOnceHydrated()`, and the last of the four to arrive runs the check, the owner resolving within the parent chain ([diverges](nested-resources.md#a-relation-manager-on-a-nested-page-carries-the-pages-parent-chain-and-resolves-its-owner-within-it)).
None of them can be relied on to come last, because UX hydrates props in reflection order (`LiveComponentMetadataFactory::propertiesFor()`), which lists a class's own props before its parent's, so a subclass that redeclares one of the four moves it first.
Each callback sets its prop before reporting it, because UX assigns a prop only once its callback returns, and `hydratePanelId()` reports only after the panel is restored and booted, so the owner resolves inside the manager's own panel.
UX calls each callback for `null` too, after its checksum check, which covers every prop the server sent, so a request cannot drop one of the four to skip the check; marking one updated fails with a `HydrationException`, a 400, since none is writable.
`#[PostHydrate]` at priority 100 stays for a hydration that reported fewer than four, as a subclass redeclaring one of the props without its `hydrateWith:` would; Filament's `$hasAuthorizedAccess`, set once the check passes, turns that run and any later one into a no-op, so a request runs the check once.
The denial is an `AccessDeniedHttpException`, an `HttpExceptionInterface`, so a mount inside a page render answers the same way, through the page controller's unwrap ([routing.md](routing.md)).
A request resolves the owner once through `getOwnerRecord()`, which the table reads anyway.
A prop the application declares on its own manager hydrates before the four, since reflection lists it first ([diverges](#a-clients-write-to-a-managers-own-prop-reaches-its-hydrate-callback-before-the-access-check)).

### `canViewForRecord()` asks Filament's three arms, reading the related class off the owner's association

`canViewForRecord($ownerRecord, $pageClass)` answers true under the manager's `skipAuthorization()`, else its related resource's `canAccess()`, `viewAny` on that resource's record class under the resource's own switches, else `viewAny` on the class the owner's association holds, under the manager's own `checkPolicyExistence()` and its panel's `strictAuthorization()`, as Filament's three arms do.
The class is read off the owner's Doctrine mapping (`AssociationReader::describeRelationship()`), where Filament reads it off the relation's query: the tabs and a relation group ask an unmounted manager, which can build no table to read a record class from, so the hook never builds one, and an association that is no to-many collection throws the reader's `LogicException`, as the table would.
The question reaches the voters through the relationship table's own entry for an unmounted host ([semantics](interacts-with-relationship-table.md#the-tables-own-questions-reach-the-checker-through-its-own-setter)).
The manager's own `canViewAny()` override may refuse what any of the arms allows, `skipAuthorization()` included, where Filament asks it nowhere ([diverges](interacts-with-relationship-table.md#a-hosts-can-override-denies-as-a-resources-does)).
None of the three asks about the owner record, as in Filament; the manager's check asks about it after the hook ([diverges](#the-access-check-also-asks-what-the-owner-page-asks-of-its-record)).

### The title fallback humanizes the relationship name without pluralizing it

`getTitle()` answers `$title`, else `$relationshipTitle`, else the relationship name kebab-cased, dashes spaced, then title-cased word by word (`blogPosts` → `Blog Posts`), the same steps as Filament's [`InteractsWithRelationshipTable::getRelationshipTitle()`](../../../vendor/filament/filament/src/Resources/Concerns/InteractsWithRelationshipTable.php) last arm.
There is **no** pluralization step: the association name is already plural in every idiomatic mapping, so a manager over `tasks` is titled `Tasks` because that is what the property is called, not because anything inflected it.
A singular association name titles singular, and that is Filament's behavior too.
A `$relationshipTitle` comes first, as in Filament; only the related resource's plural label is skipped ([why the related arm](interacts-with-relationship-table.md#the-title-is-an-instance-method-and-the-static-title-chain-never-reaches-the-related-resource)).

The idiom is the one [`Pages\Page::getHumanizedClassBasename()`](page.md) uses on a class basename, duplicated rather than shared: the manager does not extend that class, and the two humanize different things.

### A manager's page is in the URL, and a manager a live request mounts reads it from the live-URL header

A manager maps its page, and its page alone, onto `<identifier>Page` (`seedlingsRelationManagerPage`), the identifier being [`getTableQueryStringIdentifier()`](interacts-with-relationship-table.md#the-table-side-querystringidentifier-is-deliberately-not-stamped), as Filament's pagination binding does; sort, search, filters, grouping and the tab stay transient ([has-tabs.md](has-tabs.md)).
UX seeds a mapped prop at mount from the **main** request's query, which is right for a manager the page mounts on a plain GET and wrong for one mounted during the page's own live request, such as a tab switch: that request's query is the live endpoint's, not the browser's, so the manager would start on page 1 while the browser's URL kept its earlier page, and a reload would jump to it.
Livewire seeds a nested component from the Referer for the same reason.
A post-mount step on the manager does the counterpart, for whatever name `getTableUrlMapping('page')` answers (nothing when an override answers null): when the main request is a live request whose query lacks the parameter, it reads it from the `X-Live-Url` header UX's client sends on every live request, and a value of digits only becomes `$tablePage`.
`getTablePage()` already floors and caps the page, so the header, which a client writes, can name no page the table cannot compute.
The header's reader in UX, `LiveUrlSubscriber`, is `@internal`, so a UX change could rename it; the post-mount step is the one place to follow.
A manager's own live request reaches none of this: it hydrates its props from the wire, mounts nothing, and UX writes its page into the response's `X-Live-Url` as it does a page's.

### The relationship is seeded in `makeTable()` and `table()` is never redeclared

`HasTable::getTable()` is `$this->table($this->makeTable())`: the subclass hook is applied by the *caller*, once.
So the relationship seed goes in `makeTable()`, which is what the base overrides; redeclaring `table()` on the base to wrap `makeTable()` would run a subclass's hook twice and duplicate every query scope, column and action it adds.
Subclasses override `table()` exactly as on every other table host, and the single application is pinned.

### A delete on a manager redirects nowhere

`HasActions::getDefaultActionSuccessRedirectUrl()` answers `null`, and the delete-to-index redirect is `EditRecord`'s own override of it, which the manager never inherits, so there is no override to write.
A deleted row just leaves the manager's table.
It is pinned, because the obvious reading (a `DeleteAction` on a resource-shaped host sends you to the index) is what the edit page does and what a reader would expect here.

### There is no refresh-after-save eventing, and that is parity

Filament defines no relation-manager listener, no emitted event and no parent-saved refresh signal: a preserved child does not re-render on the parent page's save, and this port matches it.
A consumer who wants one wires it themselves with `emitUp()` + a `#[LiveListener]` on the manager, never a bare `emit()`, which is a page-wide broadcast costing one HTTP request per receiving listener.

### The manager renders Filament's positions around its table, with its scopes

The manager's partial renders `panels::resource.relation-manager.before` and `.after` around the `relation_manager_table` block, after the tabs strip, where `content()` places its `RenderHook` pair, each passing `this.getRenderHookScopes`, the manager's class and its page's.
The manager is its own live component, so the positions render on the record page and again on each of the manager's own live re-renders, with the panel its `panelId` prop restores.

## Divergences

### The access check also asks what the owner page asks of its record

Filament's check asks `canViewForRecord()` alone, which never looks at the owner record, so a user who may list comments reaches the comments manager of any post whose snapshot they hold.
Here, once the hook passes, the check asks what the owner page asks of the record it shows, on the mount and on every live request, each answer from the voters of that request:
- the owner page's own gate, `canAccess(['record' => $owner])` on an unmounted instance from `PageResolver` ([diverges](page.md#a-pages-and-a-relation-managers-gate-is-an-instance-method-asked-on-an-unmounted-instance-from-the-panels-locators)), so an edit page that asks `update` refuses the manager of a user who lost it;
- the owner page's resource's `canAccess()`;
- the record ladder on the owner, whatever the owner page is, since a custom record page's own gate may answer true ([diverges](resource.md#the-record-ladder-asks-view-and-update-on-the-record-others-hang-under));
- on a nested owner page, `authorizeRecordChain()` over the ancestors the manager carries ([diverges](nested-resources.md#a-relation-manager-on-a-nested-page-carries-the-pages-parent-chain-and-resolves-its-owner-within-it)), each ancestor's resource's `canAccess()` and then its ladder, nearest first.

None of it sits in `canViewForRecord()`, so an application that overrides the hook to widen or narrow who sees a manager keeps every one of these.
The page's tabs and a relation group ask the same questions, where Filament's ask the hook alone, through the `@internal` `canAccessOwnerRecord()`, which runs the very questions the check throws on, so the two cannot drift.
It takes the owner, its page class and the page's resolved ancestors as arguments, because the tabs ask an unmounted manager whose props are unset, and it turns only the denial into `false`: strict's `LogicException` and a not-found error surface from the page's render as they would from the manager's mount.
The questions name no manager, so each filter asks them once, through the first manager that passes its hook, and leaves every manager out when they refuse ([semantics](has-relation-managers.md#the-registrations-are-read-once-per-request-and-filtered-by-the-record)).
So an owner page whose own gate admits a user that the ladder on its owner refuses, such as an edit page asking `update` of an owner whose voter answers `view` alone, renders without its managers rather than meeting a manager's denial inside its render, which would refuse the whole page.

### A client's write to a manager's own prop reaches its hydrate callback before the access check

UX hydrates a class's own props before its parent's, so a prop an application declares on its manager hydrates before the four the check reads: its `hydrateWith:` callback, a setter the property accessor writes it through, and a Doctrine lookup of an entity-typed prop run on a refused user's snapshot before the check refuses it.
That much is Livewire's order too, which hydrates every property of a snapshot before Filament's `hydrate` check.
What differs is a client's update: Livewire applies it after the check, while UX writes an update to a writable prop in the loop that hydrates it, so a refused user's new value reaches that prop's `hydrateWith:` callback or setter before the check runs.
Such a callback or setter therefore stores the value and acts on nothing: it writes no record, sends nothing and reads nothing the snapshot did not already hold.
The check still runs before every `onUpdated` hook, every action and every render, so an `onUpdated` hook may act.

### The default action hooks ask nothing of an action outside the table that holds no record, save a create

Filament's manager passes every action it holds through its relation map ([diverges](interacts-with-relationship-table.md#the-relation-map-is-hoisted-once-and-judges-an-action-holding-no-record-on-its-class)), and its actions are its table's, since its content is the table.
A manager here may also offer an action outside its table, through an action method it declares (`sowAction()`), and hands such an action no default record, so it holds one only through its own `record()`, its group or the schema it sits in ([action.md](../actions/action.md#the-record-chain-reaches-the-schema-the-component-and-the-host)).
`getDefaultActionAuthorizationResponse()` maps an action whose `getTable()` is a table, a `CreateAction` wherever it sits, which the map judges on the action's own record class, as `ManageRelatedRecords` maps them, and an action outside the table that holds a record object, which the map judges on that record, as Filament's manager would.
It answers `null` for an action outside the table that holds no record, which then asks nothing unless the developer authorizes it on the action itself, where Filament's map would judge an edit, view or delete holding none on the table's record class under the manager's switches, for an action the table never offered.
So a delete outside the table whose `record(fn (array $arguments) => …)` resolves a row from its arguments asks `delete` on the row they name when it mounts, and again when it is called, on the row the call's merged arguments name ([has-actions.md](../actions/has-actions.md#a-root-or-schema-component-frames-record-key-is-compared-with-the-key-its-action-mints-and-binds-nothing)), while before any argument arrives, as when it is drawn, it holds none and asks nothing.
When its closure finds no row for the arguments, the delete holds no record, asks nothing and runs, and its body, which takes an `object $record`, answers the call with a 500 and deletes nothing, as Filament's does, whose body takes a `Model $record`.
An action nested in a table action's modal takes its parent's table ([semantics](../actions/can-open-modal.md#a-modals-actions-take-their-parents-table)), so the map judges it too, on the row it inherits.
`getDefaultActionIndividualRecordAuthorizationResponseResolver()` answers for a table's bulk delete alone, since a bulk action outside the table holds no single record for it to judge.
The read-only arm that denies every write on a view page waits with [`isReadOnly()`](#a-manager-is-writable-on-every-owner-page-until-isreadonly-lands-with-viewrecord).

### A title, a badge and a badge tooltip are static getters that may return messages

`getTitle()`, `getBadge()` and `getBadgeTooltip()` are static, so no translator sits on the object that supplies them, and each return type widens to take a `TranslatableInterface`.
The tab built by `getTabComponent()` translates them through its own getters, and `makeTable()` hands the title to the table's heading as it is, which the table's heading getter translates, so the tab, the heading and every other reader receive text.
`$title` and `$badge` stay `?string` and `$badgeTooltip` `string|Markup|null`, and a manager supplies a message by overriding the getter ([i18n.md](../../internals/i18n.md#where-no-translator-sits-on-the-source-the-reader-translates)).
[`RelationGroup`](relation-group.md#the-label-may-be-a-message-translated-in-its-getter) takes a message label through its setter.

### The manager stands beside the resource page base rather than under it

Filament's `RelationManager` extends `Livewire\Component`; ours implements the three host contracts directly and composes `BelongsToPanel` + `CanAuthorizeAccess` + `DefaultActionTrait` + `HasActions` + `HasSchemas` + `HasTable` + `HasTranslator` beside the shared trait.
It deliberately does **not** extend [`Resources\Pages\Page`](resource-pages.md): that base answers route and navigation statics for a route a manager does not have.
The cost is a few duplicated members (`getComponentName()`, `getTemplate()`, the `#[Required]` registry and translator setters), and it is the same trade Filament makes.

### The owner rides the wire as a route key behind a dehydration bridge

Filament's `ownerRecord` is a `#[Locked] Model`: Livewire serializes an Eloquent model by class and key.
UX LiveComponent cannot: a generic base cannot declare the concrete entity type, and a `?object` prop hands the hydrator the useless class-string `object`.
So the prop is the owner's **route key** (`?string`) plus a `?string $pageClass`, and `getOwnerRecord()` resolves it through `pageClass::getResource()` → the resource registry → `resolveRecordRouteBinding()`, memoized for the request, `NotFoundHttpException` on a miss.
The key is the resource's own route key at any identifier width, so the prop, its checksum and the bridge carry `1~A=2FB=20C` exactly as they carry `7`; and the query underneath carries such an owner too ([how the scope reaches an owner of any width](../schemas/relationship.md#an-owner-of-any-width-is-scoped-through-its-own-collection-rather-than-through-a-mapped-by-path)).
`is_subclass_of($pageClass, Resources\Pages\Page::class)` gates the client-supplied class-string against the **resource**-page base, so the shell `Pages\Page` (and `Dashboard` with it) cannot get past it.

Both props carry `dehydrateWith:`, and that is mandatory rather than defensive.
`LiveComponentHydrator::dehydrate()` reads every prop through the `PropertyAccessor`, which prefers a same-named getter, so `getOwnerRecord()` would hand the resolved **entity** to a `?string` wire prop and every render would throw.
The bridges return the raw props.
This is the [`EditRecord::dehydrateRecord()`](edit-record.md) pattern, and the same trap [the PHP notes](../../internals/php.md) record for writable props.
Both also carry `hydrateWith:`, whose callbacks run the access check ([semantics](#the-access-hook-runs-at-post-mount-and-post-hydrate-above-every-other-hook)).

`#[Locked]` needs no port: a non-writable `LiveProp` is checksummed by default.

Under a nested page, that resolution is scoped to the last record of the parent chain the manager carries in a third prop, `parentRecords`, the page's own ancestor keys, so an owner outside its parent is a 404 on the manager's mount and on every live request, as the page's own record is ([diverges](nested-resources.md#a-relation-manager-on-a-nested-page-carries-the-pages-parent-chain-and-resolves-its-owner-within-it)); Filament's `#[Locked] Model $ownerRecord` carries no scope.
Both keys are checksummed props the host page stamps, so a tampered value fails the checksum before any query runs; mounting a manager with either from anywhere else (a `#[LiveArg]`, a URL) is the thing to check before widening how a manager is mounted.

### The default active tab loads at post-mount, and the manager keeps no `mount()` of its own

Filament loads it from `mount()` (`RelationManager::mount()`), which is safe there because Livewire populates a nested component's matching properties *before* `mount()` runs.
ux-twig-component is the other way round: [`ComponentFactory::mountFromObject()`](../../../vendor/symfony/ux-twig-component/src/ComponentFactory.php) invokes `mount()` first and only then assigns the mount data `mount()` did not consume, so anything the hook reads is still at its declared default.
That matters for a manager: loading the default active tab **memoizes the tab set**, so a `getTabs()` reading the owner key, or a registration property such as a `$tag` its registration sets, would build its tabs (and, through `modifyQueryWithActiveTab()`, scope the table) against values nobody set yet.

So the hook is a `#[PostMount(priority: 30)]` on [`HasTabs`](../../../packages/panels/src/Resources/Concerns/HasTabs.php) shared by all three tabbed hosts, and no host calls it from `mount()`.
Post-mount runs after every property is assigned, and after UX's own query-string seeding (`RequestInitializeSubscriber` listens on `PostMountEvent` at priority 256, and every listener runs before the first `#[PostMount]` method), which buys a second thing: a blank `?tab=` is healed while the props can still be dehydrated with the healed value.
The manager is therefore left with no `mount()` at all: its two keys are assigned by the property loop like any other prop.

### Lazy loading does not port, so the default properties are empty

Filament's `getDefaultProperties()` carries exactly one entry, `lazy`, set when `isLazyLoaded()` from `CanBeLazyLoaded` answers true ([`RelationManager.php`](../../../vendor/filament/filament/src/Resources/RelationManagers/RelationManager.php)).
UX ships `loading: 'lazy'|'defer'`, but it defers the *render*, not the mount: the component is still created, mounted, dehydrated and checksummed on the first paint, and a not-yet-arrived child is absent from the client registry, so a dispatch aimed at it is dropped.
The server-driven tab bar mounts exactly one manager at a time, so the arm buys nothing.
The method ships answering `[]` because it is the seam a subclass overrides.
Revisit for single-manager pages with heavy tables: adopt UX's `loading: 'lazy'`, don't rebuild Livewire's semantics.
Corollary invariant: **no expensive work on a manager's mount path**, which, with no `mount()` of its own, means the `#[PostMount]` hooks its traits carry.

### The manager answers the host's relationship hook where Filament's leaves it null

The hook is not ours: it is declared on Filament's host contract ([`Contracts/HasActions.php`](../../../vendor/filament/actions/src/Contracts/HasActions.php)), defaulted to `null` in [`Concerns/InteractsWithActions.php`](../../../vendor/filament/actions/src/Concerns/InteractsWithActions.php), and read by [`CreateAction::getRelationship()`](../../../vendor/filament/actions/src/CreateAction.php) as the third fallback (own closure, then the table's relationship, then the host's), which the shipped [`CreateAction`](../actions/create-action.md) mirrors exactly.
What is ours is the **override**: Filament's `RelationManager` inherits the null default, and only [`Resources/Pages/Page`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) and [`Resources/Pages/ManageRelatedRecords`](../../../vendor/filament/filament/src/Resources/Pages/ManageRelatedRecords.php) answer it.

We answer it because `Action::getTable()` is null for an action the table never configured, so a `CreateAction` mounted straight on the manager (through a schema, or a group outside the table) would otherwise reach no relationship at all and create a record attached to nothing.
The gate is Filament's own (both of its implementations answer for a `CreateAction` and `null` for everything else), and it is the house rule for the whole hook cluster: a host answering one of them [must discriminate by action](../actions/interacts-with-actions.md#a-host-answering-the-url-hook-must-discriminate-by-action).
A manager's table always carries the relationship, so this arm is unreachable from the shipped table path and a create action outside the table pins it directly.

### The `defaultForm()` two-column wrapper does not port

Filament's `defaultForm()` gives an unconfigured action schema `columns(2)`, so relation-manager modals are two-column by default.
Ours does not: modal schemas stay single-column, matching every other action modal in the toolkit.
A manager that wants two columns says `->columns(2)` in its own `form()`.

### The `@deprecated` label statics do not port

`$recordTitleAttribute`, `$inverseRelationship`, `$label`, `$pluralLabel`, `$modelLabel` and `$pluralModelLabel`, with their getters, are all `@deprecated` in Filament, with "override the `table()` method" as the replacement, and the four `when()` arms of `makeTable()` exist only to apply them.
The port ships no deprecated surface, so only the heading arm of Filament's `makeTable()` survives, minus Filament's `@deprecated` `getTableHeading()` override: the seed is `->heading(fn () => static::getTitle(...))`, rendered by the table's own header band.

### The manager renders a template, not a content schema

Filament's `content()` returns a schema holding the manager's own record-filter tabs, two render hooks and an `EmbeddedTable`.
`EmbeddedTable` is unported, which would leave a content schema wrapping one table and two render hooks.
So the manager renders a partial instead: the tab strip when it has one, the table between its [two render-hook positions](#the-manager-renders-filaments-positions-around-its-table-with-its-scopes), and its own `<twig:SylamentActions:Modals />`, nothing more.

The tabs do **not** move the decision: [`HasTabs`](has-tabs.md) ships on [the shared tier](interacts-with-relationship-table.md), so a manager declaring `getTabs()` renders a strip above its table, but as a [schema the partial renders](has-tabs.md#the-strip-is-a-schema-a-partial-renders-not-a-component-a-content-schema-holds), by the same guard `ListRecords` uses, rather than as a component placed in a `content()` that does not exist.
The heading needs no chrome of the manager's: `makeTable()` seeds `Table::heading()` with `static::getTitle()` as Filament's does, and the table's `sy-ta-header` band renders it inside the container, so the tab label and the table heading stay one string by construction.

The `Modals` outlet is not optional decoration: without it every action a manager mounts renders **nothing at all**, with no error anywhere.
It is pinned inside the root for that reason.

### The manager's testing helpers default to its form, where Filament's default to its table filters form

Filament's manager inherits the schemas trait's default, the first schema its cache holds, which is `tableFiltersForm`: its table caches that schema as every request boots, before the view caches `content`.
The port's manager answers `form` from `getDefaultTestingSchemaName()`, the schema its create, edit and view actions build on.
So a bare form helper after a completed action, such as `assertHasNoFormErrors()`, passes here as it does in Filament, testing another schema under another name.

### A manager must carry `#[AsLiveComponent]`, and the pass enforces it

Concrete manager classes carry a bare `#[AsLiveComponent]`, exactly as concrete pages do: UX recognizes a live component by reflecting for the attribute, and without it a manager nested in a page is silently re-created on every parent re-render, losing its sort, page and selection with no error anywhere.
[`RelationManagerComponentPass`](../../../packages/panels/src/DependencyInjection/Compiler/RelationManagerComponentPass.php) turns that into a compile-time `LogicException`: it walks the `sylament.panels.relation_manager` tag, skips abstract definitions, refuses a class without the attribute, a class whose attribute carries an argument, which the re-added tag would drop, and two managers deriving one component name, then clears the keyless `twig.component` tag the attribute autoconfiguration materialized and re-adds the full eight-key live one keyed by `getComponentName()`.
That tag names the live route, `SylamentPanelsBundle::LIVE_ROUTE`, so a manager is stamped with its owner page's path and posts under it ([live-route.md](live-route.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules)), a child mounted by the page's own live request included.
It then hands each `#[AsDecorator]` of a manager to `LiveComponentDecorators`, which requires the decorator's own bare `#[AsLiveComponent]` as well ([semantics](page.md#a-decorated-page-swaps-the-behavior-and-keeps-the-originals-name-route-and-props)).
It is [`PageComponentPass`](page.md#pages-register-as-live-components-through-a-compiler-pass-over-a-per-class-attribute) minus the `PageController` locator: a manager has no route and no controller.
The authoring-surface cost (one attribute line Filament does not ask for) is the deliberate trade recorded there.
