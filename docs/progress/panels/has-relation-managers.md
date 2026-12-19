---
description: 'The page half of relation managers: the registrations a resource declares, filtered for the record, and the one component that mounts them.'
ports:
  - vendor/filament/filament/src/Resources/Pages/Concerns/HasRelationManagers.php
owns:
  - packages/panels/src/Resources/Pages/Concerns/HasRelationManagers.php
---
# HasRelationManagers (panels)

[`HasRelationManagers`](../../../packages/panels/src/Resources/Pages/Concerns/HasRelationManagers.php) is the page half of relation managers: the registrations [`Resource::getRelations()`](../../../packages/panels/src/Resources/Resource.php) declares, filtered to the ones this record shows, and the single component that mounts them.
It is composed by [`EditRecord`](edit-record.md), whose `content()` schema is where the component it builds lands.

Each manager is mounted through schemas' [`LiveComponent`](../schemas/live-component.md) embed, so it is a live component of its own — a table, its actions and its modals — rather than a fragment of the page.
What the page hands it is a record **key** and its own class-string; the [`RelationManager`](relation-manager.md) resolves the owner from those.

The embedded manager is one of **two** ways a record page shows an association.
The other is [`ManageRelatedRecords`](manage-related-records.md), a routed page of its own reached through the record's [sub-navigation](has-sub-navigation.md) rather than a tab, which lists the same records and — with a `$relatedResource` — turns its Create/Edit actions into links into that resource's own [nested pages](nested-resources.md) instead of modals.
Both hosts compose one tier, [`InteractsWithRelationshipTable`](interacts-with-relationship-table.md); what this trait owns is the **embedded** arm alone.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Resource::getRelations()`](../../../packages/panels/src/Resources/Resource.php) | [`Resource::getRelations()`](../../../vendor/filament/filament/src/Resources/Resource.php) | done | — | [diverges](#getrelations-is-an-instance-method-like-every-other-resource-hook) |
| [`$activeRelationManager`](../../../packages/panels/src/Resources/Pages/Concerns/HasRelationManagers.php) | `#[Url(as: 'relation')] public ?string $activeRelationManager` | done | — | [semantics](#the-relation-binding-is-the-toolkits-only-static-url-mapping) |
| [`getCachedRelationManagers()` / `getRelationManagers()` / `getAllRelationManagers()`](../../../packages/panels/src/Resources/Pages/Concerns/HasRelationManagers.php) | the same three | done | — | [semantics](#the-registrations-are-read-once-per-request-and-filtered-by-the-record) · [diverges](page.md#a-pages-and-a-relation-managers-gate-is-an-instance-method-asked-on-an-unmounted-instance-from-the-panels-locators) · [diverges](relation-manager.md#the-access-check-also-asks-what-the-owner-page-asks-of-its-record) |
| [`normalizeRelationManagerClass()`](../../../packages/panels/src/Resources/Pages/Concerns/HasRelationManagers.php) | `normalizeRelationManagerClass()` | done | — | — |
| [`getRelationManagersContentComponent()`](../../../packages/panels/src/Resources/Pages/Concerns/HasRelationManagers.php) | `getRelationManagersContentComponent()` | done | — | [semantics](#four-arms-one-component-and-the-registration-keys-are-the-identities) · [semantics](#each-tabs-key-joins-its-embeds-keys) · [diverges](#the-server-mode-tab-bar-has-no-overflow-dropdown) · [semantics](#the-group-arms-are-not-browser-tested-for-child-preservation) |
| The active-manager defaulting | [`renderingHasRelationManagers()`](../../../vendor/filament/filament/src/Resources/Pages/Concerns/HasRelationManagers.php) | done | — | [diverges](#the-defaulting-is-folded-into-the-builder-and-casts-the-key-to-a-string) |
| [`EditRecord::content()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) + [`schemas()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | [`EditRecord::content()`](../../../vendor/filament/filament/src/Resources/Pages/EditRecord.php) | in progress | — | [detail](#content-ships-in-a-narrow-shape) · [semantics](#the-content-schema-is-built-on-every-live-request) |
| `hasCombinedRelationManagerTabsWithContent()` / `getContentTabComponent()` / `getContentTabLabel()` / `getContentTabIcon()` / `getContentTabPosition()` / `Enums\ContentTabPosition` | the same five plus the enum | skipped | — | [diverges](#the-combined-content-tab-does-not-port) |
| The `activeLocale` passthrough to every embed | [`getRelationManagersContentComponent()`](../../../vendor/filament/filament/src/Resources/Pages/Concerns/HasRelationManagers.php) | todo | — | — |
| The trait on `ViewRecord` | Filament composes it on the shared record page | blocked | `ViewRecord` | — |

## Details

### `content()` ships in a narrow shape

Filament's `content()` owns the whole edit-page body: the `Form` component, the form-level `Actions` (Save/Cancel), and the relation managers, with `ContentTabPosition` deciding whether the form itself is a tab beside them.
Ours holds **only** the relation-manager component; the `<form>` element, the record-level error outlet, the Save button and the `Modals` outlet stay in the template — the shared [form variant](form-actions.md) and the base page chrome above it, with [`partials/EditRecord/index.html.twig`](../../../packages/panels/templates/partials/EditRecord/index.html.twig) a child of the variant whose only content is a `page_after_form` block holding `{{ sy_render_schema('content') }}`.
`EditRecord::content()` is an **override of the base's** identity [`Pages\Page::content()`](custom-pages.md#content-is-always-hydrated-though-schemas-does-not-list-it) rather than the only `content()` in the hierarchy — which is what makes the narrowing below a narrowing of Filament's method rather than a different method with the same name.

The reduction is deliberate: the faithful shape needs `Form` and form-level `Actions` — neither ported — plus a rewrite of all three record-page templates, which is work the size of the view page and infolists.
What ships is a strict subset, so the faithful shape is an addition rather than a rewrite.
The one thing the narrow shape fixes in place is placement: the managers render **after** the form element, never inside it, because a manager hosts forms of its own and a nested `<form>` is invalid HTML the browser silently unnests.

`content()` is on `EditRecord` alone.
`CreateRecord` has no record and so no managers to show, and `ListRecords`' faithful `content()` wants `EmbeddedTable` ([relation-manager.md](relation-manager.md#the-manager-renders-a-template-not-a-content-schema)); both keep their deferrals.

## Semantics

### The registrations are read once per request and filtered by the record

`getAllRelationManagers()` reads the resource's `getRelations()`; `getRelationManagers()` filters it, asking an unmounted instance of each manager class `canViewForRecord($record, static::class)` ([diverges](page.md#a-pages-and-a-relation-managers-gate-is-an-instance-method-asked-on-an-unmounted-instance-from-the-panels-locators)) and each `RelationGroup` whether it still names any manager once the owner, the page and the page's resolved ancestors are set on it; `getCachedRelationManagers()` memoizes the filtered list for the request and answers `[]` outright while the page holds no record.
That is Filament's shape — including the `array_filter()` that **preserves keys**, which the builder below depends on — and one question Filament's filter does not ask follows it.

`canViewForRecord()` answers Filament's arms ([semantics](relation-manager.md#canviewforrecord-asks-filaments-three-arms-reading-the-related-class-off-the-owners-association)), so a manager whose related records the user may not list leaves the tabs, and a group naming only such managers leaves with them.
Then the first manager the filter kept outside any group answers `canAccessOwnerRecord()` for the record, the page class and the page's resolved ancestors: the owner checks the manager's own access check asks after the hook ([diverges](relation-manager.md#the-access-check-also-asks-what-the-owner-page-asks-of-its-record)), and a refusal leaves every manager out, groups included.
A group asks the same in its own filter, through the first of its managers that passes the hook, and names no manager on a refusal, so a page holding groups alone asks through them.
The questions name no manager, so one answer stands for all of them, and a filter asks them only once a manager would show, so a page whose managers all fail their hook asks nothing of its owner.
A manager still re-asks the hook and the owner checks on its mount and on every live request ([semantics](relation-manager.md#the-access-hook-runs-at-post-mount-and-post-hydrate-above-every-other-hook)), which is what refuses a snapshot replayed once the user lost the owner.

### Four arms, one component, and the registration keys are the identities

`getRelationManagersContentComponent()` answers exactly one component, so the page template needs no emptiness branch:

- **more than one registration** — a `Tabs` keyed `relationManagerTabs`, carrying `liveComponentProperty('activeRelationManager')` and `contained(false)`.
  Each entry becomes a tab: a manager class through its own `getTabComponent($record, static::class)` (label, icon, badge, badge color and tooltip, all off the manager's statics), a `RelationGroup` through the group's `getTabComponent()`.
- **no registrations** — a hidden `Group`.
- **one `RelationGroup`** — a plain `Group` holding one embed per manager the group names.
- **one manager** — the embed alone, with no tab bar around it.

The tabs array **keeps the keys `getRelations()` used**.
That is load-bearing twice over: [`Tabs::configureChildSchema()`](../schemas/tabs.md) re-keys every tab from the array key it sits under, and the tab bar decides which tab is active by comparing those keys against the host property.
An `array_values()` anywhere in the builder would leave the tabs keyed `0`, `1`, … while `$activeRelationManager` still held `sections` — the bar would render, no tab would ever light up, and nothing would report an error.

Every embed is keyed too, because an unkeyed embed cannot keep a stable child id across renders ([live-component.md](../schemas/live-component.md)): the bare single-manager arm keys by the manager class, a tab's embed by `"{class}-{tabKey}"`, and a group's embeds by `"{class}-{groupKey}"` in the lone-group arm and `"{class}-{tabKey}-{groupKey}"` inside a tab, so the same manager registered twice, in one group or under two tabs, still keeps two identities ([why the tab key](#each-tabs-key-joins-its-embeds-keys)).

A **group's** embed array is the one place the keys are dropped rather than kept: Filament maps its group's managers through `collect()->map()->all()`, which preserves the registration keys, and ours builds a plain `list`.
Nothing reads them — `HasComponents::components()` does not treat an array key as an identity, and the group key, with the tab key inside a tab, is already on every embed's explicit `->key()` — so this is a recorded departure rather than a defect.
It is called out because the sibling array two arms up (the tabs) preserves its keys *on purpose*, and a reader who knows that will wonder why this one does not.

The mount props are `ownerRecord` (the page's record **key**), `pageClass` (`static::class`) and `parentRecords` (the page's own ancestor keys, [which scope the owner](nested-resources.md#a-relation-manager-on-a-nested-page-carries-the-pages-parent-chain-and-resolves-its-owner-within-it)), then the manager's own `getDefaultProperties()`, then a `RelationManagerConfiguration`'s `getProperties()` spread last — Filament's order, so a registration's properties win over the manager's defaults.

### Each tab's key joins its embeds' keys

Filament re-keys each tab with an inheritable key, so the tab's key is part of every embed's key beneath it, and one manager class registered under two tab keys, or held by two groups under one in-group key, gets one live identity per tab.
Schemas' server-mode `Tabs` re-keys its tabs non-inheritably, because that keeps every descendant's absolute key stable ([why](../schemas/tabs.md#the-re-keying-hook-must-run-before-any-key-is-read)), so a relation-manager tab's key joins none of its embeds' keys by itself.
The panels builder adds the tab key that Filament's inheritable key contributes: a tab's manager embed is keyed `"{class}-{tabKey}"`, and a group's embeds inside a tab `"{class}-{tabKey}-{groupKey}"`.
An embed's id is what keeps a manager's state across the page's re-renders ([live-component.md](../schemas/live-component.md)), and what the browser's re-render protocol matches a child by, so without the tab key a second tab would keep the first registration's props.
The tab's own id (`content.relationManagerTabs.<key>-tab`) and the manager's live name, which a test selects by, are unaffected.

### The content schema is built on every live request

Every page's hydrated names include `content` ([why](custom-pages.md#content-is-always-hydrated-though-schemas-does-not-list-it)), so `getCachedSchemas()` holds it, and `HasSchemas`' `#[PreDehydrate]` old-state pass walks it on **every** live request of the edit page — so the whole builder runs each time: the resource's `getRelations()`, each manager's `canViewForRecord()`, which asks its voters on each of those requests as Filament's does, the owner checks once for the page's filter and once for each group's, which the builder runs again for the group's embeds, and every tab's `getTitle()` / `getIcon()` / `getBadge()` / `getBadgeColor()` / `getBadgeTooltip()`.

Those statics must therefore stay O(1).
A counting badge is one query per live request of the page, the accepted ceiling: lazy-loaded badges, Filament's answer for anything heavier, [are a recorded gap](relation-manager.md#lazy-loaded-tab-badges-are-not-ported-yet), and nothing here memoizes a badge in a static.

### The `relation` binding is the toolkit's only static `url:` mapping

Filament binds the property with `#[Url(as: 'relation')]`, so a tab switch is linkable; ours ships the same binding, and it is the only place in the toolkit that reaches UX's `url:` argument **directly** rather than through a [`modifier:`](../tables/has-table.md#the-url-binding-is-a-per-prop-liveprop-modifier-opted-into-by-the-page).
The reason is that the name is fixed.
A table's `?page=` has to be disambiguated per host, so its mapping can only be computed at runtime; `?relation=` names one property on one trait that only routed record pages compose, so a `new UrlMapping(as: 'relation')` in the attribute says everything a modifier would and costs no method.
The binding also works on a nested live component: UX's [`RequestInitializeSubscriber`](../../../vendor/symfony/ux-live-component/src/EventListener/RequestInitializeSubscriber.php) hooks `PostMountEvent` for every live component, nested included, so the binding works on a manager embedded in a page as it does on the page itself.
It is a routed page's prop either way, which is why it is bound here and a manager's own [`?tab=`](has-tabs.md) is not.

[`Resource::getIndexUrl()`'s parent arms](nested-resources.md#the-parent-arms-carry-no-relation-parameter) omit the `relation` parameter Filament appends, and [a nested breadcrumb renders unlinked](nested-resources.md#a-crumb-whose-url-the-trail-already-spends-renders-unlinked) because two trail URLs coincide without it.
That omission is a decision rather than a dependency: appending `?relation=<name>` to a breadcrumb URL is a real cost (it is noise in a URL a user copies, and it pins a tab the reader did not ask for) against a real benefit (the crumb links), and it is the one piece of `?relation=` left open.

### The group arms are not browser-tested for child preservation

The `RelationGroup` arms are covered through the rendered page, which renders every child in full; whether a group's embeds keep their state across a parent re-render is only observable in a browser.
The demo registers the single-manager and tabs arms, so those are what a browser pass covers, and the group arms are not.

## Divergences

### `getRelations()` is an instance method, like every other resource hook

Filament's is `public static function getRelations(): array` on the resource class-string.
Ours is an instance method on the [registered resource service](resource.md#resource-is-a-service-not-a-static-class-string-registry), for the reason every other resource hook is: a resource is a container service here, and a static could reach none of its injected dependencies.
The trait reaches it through `getResourceInstance()` rather than `static::getResource()::`.

The signature is otherwise Filament's, including the union of what an entry may be — a manager class-string, a `RelationGroup`, or a `RelationManagerConfiguration`.

### The defaulting is folded into the builder, and casts the key to a string

Filament defaults the active manager in `renderingHasRelationManagers()`, a Livewire lifecycle hook that runs before every render.
UX Live Components has no `rendering*` counterpart, so the same two lines sit at the top of `getRelationManagersContentComponent()` instead — which is called once per render, from `content()`, and therefore keeps the property's **self-healing** property: an `activeRelationManager` the registrations do not name falls back to the first key on every render rather than leaving the page with no active tab.

The move narrows the visibility with it: Filament's `renderingHasRelationManagers()` is `public` because Livewire dispatches lifecycle hooks by name and a `private` one would never be called, whereas ours is a `private` helper of the builder that calls it.
The cost is that a subclass cannot override the defaulting on its own: it overrides `getRelationManagersContentComponent()` instead, which is public and is where the defaulting runs.

One correction rides with the move.
Filament writes `array_key_first($managers)` straight into a `?string` property, so a list-shaped `getRelations()` puts an `int` in it; that only survives because Filament has no `strict_types`.
We cast (`(string) $firstKey`), and an empty registration list still leaves the property `null` rather than `''`.

### The combined content tab does not port

`hasCombinedRelationManagerTabsWithContent()`, the four `getContentTab*()` hooks and the `ContentTabPosition` enum are skipped whole.
They exist to put the page's own form in the tab bar beside the managers, which needs the faithful `content()` above; and Filament ships them behind a hook that returns `false` with no override anywhere in its own source, so a default install never reaches them.

### The server-mode tab bar has no overflow dropdown

`Tabs` renders its overflow dropdown from the client controller, which `liveComponentProperty()` mode deliberately does not load ([tabs.md](../schemas/tabs.md)).
A page registering more managers than fit the bar therefore scrolls rather than collapsing them into a dropdown.
Recorded here rather than fixed, because the fix belongs to `Tabs`' server mode, not to relation managers.
