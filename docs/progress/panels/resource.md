---
description: 'The abstract resource base a user extends once per record type, the registry resolving its class-string, its page registrations and the pass collecting it.'
ports:
  - vendor/filament/filament/src/Resources/Resource.php
  - vendor/filament/filament/src/Resources/Resource/Concerns/HasLabels.php
  - vendor/filament/filament/src/Resources/Resource/Concerns/HasPages.php
  - vendor/filament/filament/src/Resources/Resource/Concerns/HasRoutes.php
  - vendor/filament/filament/src/Resources/Resource/Concerns/HasNavigation.php
  - vendor/filament/filament/src/Resources/Resource/Concerns/CanGenerateUrls.php
  - vendor/filament/filament/src/Resources/Resource/Concerns/HasAuthorization.php
  - vendor/filament/filament/src/Resources/Resource/Concerns/HasConfiguration.php
  - vendor/filament/filament/src/Resources/Resource/Concerns/BelongsToTenant.php
  - vendor/filament/filament/src/Resources/Resource/Concerns/BelongsToCluster.php
  - vendor/filament/filament/src/Resources/Pages/PageRegistration.php
owns:
  - packages/panels/src/DependencyInjection/Compiler/ResourcePass.php
  - packages/panels/src/Resources/Pages/PageRegistration.php
  - packages/panels/src/Resources/Resource.php
  - packages/panels/src/Resources/Concerns/HonorsAuthorizationMethodOverrides.php
  - packages/panels/src/Resources/Resource/Concerns/HasAuthorization.php
  - packages/panels/src/Resources/ResourceRegistry.php
---
# Resource (panels)

`Sylament\Panels\Resources\Resource` is the abstract base a user extends once per record type: a container service, named by its class-string everywhere a user names it and resolved to the instance through `ResourceRegistry` ([why](#resource-is-a-service-not-a-static-class-string-registry)).
Its global search is [global-search.md](global-search.md), its parent nesting and breadcrumb label [nested-resources.md](nested-resources.md), its relation managers [has-relation-managers.md](has-relation-managers.md), its record sub-navigation [has-sub-navigation.md](has-sub-navigation.md) and the pages it registers [resource-pages.md](resource-pages.md).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`form()` / `infolist()` / `table()`](../../../packages/panels/src/Resources/Resource.php) | [`Resource.php`](../../../vendor/filament/filament/src/Resources/Resource.php) | done | — | [diverges](#resource-is-a-service-not-a-static-class-string-registry) · [diverges](#a-new-built-resource-fails-fast-rather-than-degrading) |
| `configureTable()` | [`Resource.php`](../../../vendor/filament/filament/src/Resources/Resource.php) | done | — | [list-records.md](list-records.md#the-list-pages-table-is-stamped-query-first-and-resource-last) |
| [`$recordClass` / `getRecordClass()`](../../../packages/panels/src/Resources/Resource.php) | `Resource.php` `$model` / `getModel()` | done | — | [diverges](#the-record-class-is-declared-never-derived-from-an-application-namespace) · [renames.md](../renames.md#the-model-vocabulary-collapses-onto-record) |
| [`$recordLabel` / `$pluralRecordLabel` and their four getters](../../../packages/panels/src/Resources/Resource.php) | [`HasLabels.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasLabels.php) | done | — | [diverges](#pluralization-takes-the-inflectors-last-candidate) · [diverges](#a-resources-navigation-getters-return-messages-and-its-labels-stay-strings) · [renames.md](../renames.md#the-model-vocabulary-collapses-onto-record) · [translations.md](../translations.md#symfonys-kebab-and-title-differ-from-laravels-on-acronyms-a-leading-separator-and-hyphens) |
| `$label` / `getLabel()` / `$pluralLabel` / `getPluralLabel()` (deprecated) | [`HasLabels.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasLabels.php) | skipped | — | [diverges](#the-deprecated-label-pair-is-not-ported) |
| `$hasTitleCaseModelLabel` / `titleCaseModelLabel()` / `hasTitleCaseModelLabel()` | [`HasLabels.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasLabels.php) | todo | — | [detail](#the-title-case-toggle-is-unported-so-a-record-label-always-title-cases) |
| [`$recordTitleAttribute` / `getRecordTitleAttribute()` / `hasRecordTitle()` / `getRecordTitle()`](../../../packages/panels/src/Resources/Resource.php) | [`HasLabels.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasLabels.php) | done | — | [diverges](#getrecordtitle-returns-a-plain-string) |
| [`$slug` / `getSlug()`](../../../packages/panels/src/Resources/Resource.php) | [`HasRoutes.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasRoutes.php) | done | — | [diverges](#the-slug-has-no-namespace-path-arm) · [diverges](#nothing-is-memoized-in-a-static) |
| [`getPages()` / `hasPage()`](../../../packages/panels/src/Resources/Resource.php) | [`HasPages.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasPages.php) | done | — | [diverges](#resource-keeps-its-ported-concerns-in-one-class-body) |
| [`getRecordQuery()`](../../../packages/panels/src/Resources/Resource.php) | `Resource.php` `getEloquentQuery()` | done | — | [renames.md](../renames.md#renames) · [diverges](#a-record-is-resolved-through-the-resources-own-query) · [semantics](#the-entity-manager-is-the-one-that-maps-the-record-class) |
| `getRecordRouteBindingEloquentQuery()` | [`HasRoutes.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasRoutes.php) | skipped | — | [renames.md](../renames.md#renames) |
| [`resolveRecordRouteBinding()`](../../../packages/panels/src/Resources/Resource.php) | [`HasRoutes.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasRoutes.php) | done | — | [diverges](#a-record-is-resolved-through-the-resources-own-query) · [semantics](#the-modifier-may-answer-with-a-different-query-and-refuses-anything-else) |
| [`$recordRouteKeyName` / `getRecordRouteKeyName()` / `getRecordRouteKey()`](../../../packages/panels/src/Resources/Resource.php) | [`HasRoutes.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasRoutes.php) | done | — | [diverges](#a-custom-recordroutekeyname-names-one-column-and-the-codec-never-sees-it) |
| [`getRouteBaseName(Panel)`](../../../packages/panels/src/Resources/Resource.php) | [`HasRoutes.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasRoutes.php) | done | — | [diverges](#the-route-base-name-is-composed-in-one-place) · [nested-resources.md](nested-resources.md#a-nested-route-name-lights-the-parents-sidebar-item-for-free) · [routing.md](routing.md#a-panel-on-two-or-more-domains-mounts-one-route-set-per-domain-named-after-it) |
| `routes()` / `registerRoutes()` / `getRelativeRouteName()` / `getRoutePrefix()` | [`HasRoutes.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasRoutes.php) | skipped | — | [diverges](#the-route-base-name-is-composed-in-one-place) · [routing.md](routing.md) |
| `$routeMiddleware` / `$withoutRouteMiddleware` and their getters | [`HasRoutes.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasRoutes.php) | skipped | — | [diverges](#route-middleware-is-the-applications-firewall-and-path-rules) |
| [`isEmailVerificationRequired()`](../../../packages/panels/src/Resources/Resource.php) | [`Resource.php`](../../../vendor/filament/filament/src/Resources/Resource.php) | done | — | [email-verification.md](email-verification.md#an-unverified-user-is-held-on-a-page-load-and-on-every-live-request-under-its-path) |
| `getEmailVerifiedMiddleware()` | [`HasRoutes.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasRoutes.php) | skipped | — | [email-verification.md](email-verification.md#the-gate-is-a-request-listener-and-takes-no-middleware-name) |
| [`getUrl()`](../../../packages/panels/src/Resources/Resource.php) | [`CanGenerateUrls.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/CanGenerateUrls.php) | done | — | [diverges](#geturl-drops-two-parameters-and-widens-a-third) · [diverges](#url-generation-inside-a-live-action-resolves-the-panel-the-page-was-opened-in) |
| [`getPanel()`](../../../packages/panels/src/Resources/Resource.php) | `Filament::getCurrentOrDefaultPanel()` through the facade | done | — | [semantics](#getpanel-answers-the-current-panel-else-the-default-one) |
| [`getIndexUrl()`](../../../packages/panels/src/Resources/Resource.php) | [`CanGenerateUrls.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/CanGenerateUrls.php) | done | — | [semantics](#a-parentless-resource-with-no-index-page-throws-from-its-first-breadcrumb) · [nested-resources.md](nested-resources.md#the-parent-arms-carry-no-relation-parameter) |
| [`getNavigationItems(Panel)`](../../../packages/panels/src/Resources/Resource.php) with the label, icon, active-icon, group, sort, badge and badge-color getters and `shouldRegisterNavigation()` | [`HasNavigation.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasNavigation.php) | done | — | [diverges](#active-state-is-a-route-name-prefix-match) · [diverges](#a-resources-navigation-getters-return-messages-and-its-labels-stay-strings) · [panel-navigation.md](panel-navigation.md#resource-navigation-is-pulled-through-the-registry-not-pushed-by-the-resource) · [panel-navigation.md](panel-navigation.md#getnavigation-merges-every-source-before-it-sorts-and-buckets) |
| `getNavigationItemActiveRoutePattern()` | [`HasNavigation.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasNavigation.php) | skipped | — | [diverges](#active-state-is-a-route-name-prefix-match) |
| `registerNavigationItems()` | [`HasNavigation.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasNavigation.php) | skipped | — | [panel-navigation.md](panel-navigation.md#resource-navigation-is-pulled-through-the-registry-not-pushed-by-the-resource) |
| [The static setters `navigationGroup()` / `navigationParentItem()` / `navigationIcon()` / `navigationLabel()` / `navigationSort()`](../../../packages/panels/src/Resources/Resource.php) | [`HasNavigation.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasNavigation.php) | done | — | [semantics](#a-navigation-setter-is-static-and-writes-the-statics-the-instance-getters-read) · [diverges](page.md#a-navigation-setter-refuses-a-page-that-does-not-declare-its-static) · [panel-navigation.md](panel-navigation.md#a-page-or-resource-you-do-not-own-is-tweaked-by-its-setters-the-builder-or-a-decorator) |
| `getNavigationUrl()` | [`HasNavigation.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasNavigation.php) | todo | — | — |
| [`$navigationParentItem` / `getNavigationParentItem()`](../../../packages/panels/src/Resources/Resource.php) and the item's `key()` | [`HasNavigation.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasNavigation.php) | done | — | [semantics](navigation-item.md#an-item-is-keyed-by-its-label-unless-it-names-a-key-and-a-page-or-resource-item-by-its-class) |
| [`$navigationBadgeTooltip` / `getNavigationBadgeTooltip()`](../../../packages/panels/src/Resources/Resource.php) | [`HasNavigation.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasNavigation.php) | done | — | [layout-templates.md](layout-templates.md#a-navigation-badge-tooltip-is-the-badges-native-title) |
| [`$subNavigationPosition` / `getSubNavigationPosition()` / `getRecordSubNavigation(Page)`](../../../packages/panels/src/Resources/Resource.php) | [`HasNavigation.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasNavigation.php) | done | — | [has-sub-navigation.md](has-sub-navigation.md) |
| [`getRelations()`](../../../packages/panels/src/Resources/Resource.php) | [`Resource.php`](../../../vendor/filament/filament/src/Resources/Resource.php) | done | — | [has-relation-managers.md](has-relation-managers.md#getrelations-is-an-instance-method-like-every-other-resource-hook) |
| `getWidgets()` | [`Resource.php`](../../../vendor/filament/filament/src/Resources/Resource.php) | blocked | the widgets package's `Widget` | — |
| [`$isDiscovered` / `isDiscovered()`](../../../packages/panels/src/Resources/Resource.php) | [`Resource.php`](../../../vendor/filament/filament/src/Resources/Resource.php) | done | — | [semantics](discovery.md#an-abstract-class-an-opted-out-class-and-a-simple-page-are-left-out-of-the-list) |
| [`HasAuthorization`](../../../packages/panels/src/Resources/Resource/Concerns/HasAuthorization.php) — `canAccess()`, `can()`, `authorize()`, `getAuthorizationResponse()`, each ability's `can*()` and `get*AuthorizationResponse()`, `authorizeViewAny()` / `authorizeCreate()` / `authorizeEdit()` / `authorizeView()`, `checkPolicyExistence()` / `skipAuthorization()` and their getters | [`HasAuthorization.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasAuthorization.php) | done | — | [semantics](#a-resource-allows-an-ability-no-voter-has-an-opinion-on-unless-it-asks-to-be-answered) · [semantics](#strict-authorization-throws-for-each-question-no-voter-answers) · [diverges](#a-resources-authorization-methods-are-instance-methods) · [semantics](#a-resource-page-asks-the-voters-many-times-per-render) |
| [`getAuthorizationResponseUsingMethodOverride()`](../../../packages/panels/src/Resources/Concerns/HonorsAuthorizationMethodOverrides.php) (`@internal`), a `can*()` override answering on the response methods' path | [`HasAuthorization.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasAuthorization.php) | done | — | [diverges](#every-can-override-denies-on-the-response-methods-path) |
| [`getRecordAccessResponse()` / `authorizeRecordChain()`](../../../packages/panels/src/Resources/Resource/Concerns/HasAuthorization.php) — the record ladder (Sylament-only, `@internal`) | — | done | — | [diverges](#the-record-ladder-asks-view-and-update-on-the-record-others-hang-under) |
| [`getSubjectAuthorizationResponse()` / `answerAuthorization()` / `getAuthorizationAbility()`](../../../packages/panels/src/Resources/Resource/Concerns/HasAuthorization.php) — an ability asked of another subject, and the abstain reading and default the [relationship table](interacts-with-relationship-table.md#a-related-resource-answers-for-its-own-records-and-the-table-for-the-rest) answers through (Sylament-only, `@internal`) | — | done | — | [semantics](#a-resource-allows-an-ability-no-voter-has-an-opinion-on-unless-it-asks-to-be-answered) |
| `HasConfiguration` — `make()`, `getConfiguration()`, `withConfiguration()`, and `getDefaultSlug()` beside `getSlug()` | [`HasConfiguration.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasConfiguration.php) | todo | — | [diverges](#geturl-drops-two-parameters-and-widens-a-third) |
| `BelongsToTenant` — the tenant scope, ownership relationship and subscription middleware | [`BelongsToTenant.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/BelongsToTenant.php) | blocked | panel tenancy | — |
| `BelongsToCluster` — `$cluster` / `getCluster()` and the cluster arms of the route base name, sub-navigation position and navigation | [`BelongsToCluster.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/BelongsToCluster.php) | blocked | a `Cluster` page class | — |
| [`Resources\ResourceRegistry`](../../../packages/panels/src/Resources/ResourceRegistry.php) | — | done | — | [diverges](#resource-is-a-service-not-a-static-class-string-registry) |
| [`Resources\Pages\PageRegistration`](../../../packages/panels/src/Resources/Pages/PageRegistration.php) | [`PageRegistration.php`](../../../vendor/filament/filament/src/Resources/Pages/PageRegistration.php) | done | — | [resource-pages.md](resource-pages.md#route-returns-a-registration-rather-than-registering-a-route) |
| [`DependencyInjection\Compiler\ResourcePass`](../../../packages/panels/src/DependencyInjection/Compiler/ResourcePass.php) | — | done | — | [diverges](#resources-are-collected-from-a-tag-not-discovered-on-the-filesystem) · [semantics](discovery.md#discovery-filters-the-classes-the-container-tags-from-a-list-built-at-compile-time) · [semantics](#a-resource-decorator-keeps-the-resources-slug-unless-it-declares-one) |

## Details

### The title-case toggle is unported, so a record label always title-cases

Filament's `$hasTitleCaseModelLabel` (default `true`) with `titleCaseModelLabel()` and `hasTitleCaseModelLabel()` lets a resource keep its labels in their own case.
Here `getTitleCaseRecordLabel()` and `getTitleCasePluralRecordLabel()` title-case unconditionally through `u($label)->title(allWords: true)`, so a subclass declaring the static declares a property nothing reads.
The toggle's setter, a static, can return with the flag the two getters read, called from a [`ConfiguresDefaults`](../../../packages/support/src/Contracts/ConfiguresDefaults.php) service as every static setter is ([where a default lives](../../internals/php.md#where-a-default-lives)).

## Semantics

### `getPanel()` answers the current panel, else the default one

`getPanel()` is a Sylament addition beside [`Page::getPanel()`](custom-pages.md#getpanel-reads-the-sub-navigation-traits-private-context), the replacement for Filament's `Filament::getCurrentOrDefaultPanel()`, which a static resource reaches through the facade.
It answers the panel the request carries, as `getUrl()` does without a panel, else the default panel: in a console command that is the default panel even for a resource the default panel does not register, because nothing there names another.
A resource hands it to code that needs its panel explicitly, such as `BlogPlugin::get($this->getPanel())` ([plugins.md](plugins.md#get-without-a-panel-finds-one-only-in-a-panels-own-requests)).
It reads the panels, so a provider's `panel()` or a plugin's `register()` calling it throws ([plugins.md](plugins.md#the-panels-refuse-to-be-read-while-they-are-built)).

### A parentless resource with no `index` page throws from its first breadcrumb

Every resource page heads its trail with the resource's `getIndexUrl()` ([the trail](resource-pages.md)), and `getIndexUrl()` throws Filament's verbatim `LogicException` — *The resource [X] does not have an [index] page. Define [getIndexUrl()] for alternative routing.* — when the resource has no `index` page and no parent arm answers.
So such a resource throws the moment any of its pages renders, where its only other symptom is contributing no navigation item.
That is Filament's behavior too: its trail reaches the same throw through `getResourceUrl()` → `getUrl(null)` → `getIndexUrl()` ([`CanGenerateUrls.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/CanGenerateUrls.php)).
A **nested** resource's index is its parent's page, so `getIndexUrl()` answers from [the parent arms](nested-resources.md#the-parent-arms-carry-no-relation-parameter) before it tests `hasPage('index')`, and a nested resource registering only `create` and `edit` never reaches the throw.

### The modifier may answer with a different query, and refuses anything else

`resolveRecordRouteBinding(int|string $key, ?Closure $modifyQuery = null)` hands the closure the cloned record query and keys against **what it returns**, falling back to the query it passed when the closure returns null, so a modifier may replace the builder wholesale rather than add a predicate to it.
A closure returning anything else throws a `LogicException` naming the resource and the type it answered with, rather than being silently ignored: a `Closure` carries no return type, so the wrong shape is only detectable here.
The decode keys against the **declared** `getRecordClass()`, never the builder's root entity, so a modifier that re-roots the query still decodes against the class the resource speaks for.
Filament's only caller of the parameter is the parent scope, and here it is [the page's parent scope](nested-resources.md#one-scope-serves-the-route-key) too, which answers the resource's own record query narrowed to the parent.

### The entity manager is the one that maps the record class

`getEntityManager()` is public and asks the registry for the manager that maps `getRecordClass()` on every call, through [`RecordManager`](../schemas/association-reader.md#the-lookup-answers-the-manager-that-maps-a-class-or-none), and stores none, so no caller holds a manager Doctrine has since reset.
`getRecordQuery()`, the route-key reads and the create and edit pages all go through it, so a resource over a class only a second manager maps lists, opens, creates and saves through that manager, where the container's default manager would refuse the class.
It stays overridable for a class several managers map, where the registry's first match is not the one the resource wants.
An override reaches the resource's list, its record binding, and its create and edit pages with both pages' form readers; relation managers, and fields and tables outside the create and edit forms, ask the registry by class and do not follow it, so the promise stays narrow rather than adding a pinning step to every panels host.
A `$recordClass` that is an interface resolved through `resolve_target_entities` is not found, and the resource throws.
The registry's `getManagerForClass()` asks each manager's mapping driver whether the class is transient, and an interface carries no mapping, so every manager answers yes and none claims it.
The resolve listener's `onClassMetadataNotFound` hook fires only inside `getMetadataFor()`, which `getClassMetadata($interface)` reaches and the registry lookup never calls.
An override of `getEntityManager()` must be declared `public`: one declared `protected` fatals when its class loads.
Nothing visible changes for an application with one manager.

### A navigation setter is static, and writes the statics the instance getters read

A resource's navigation getters are instance methods, as the rest of `Resource` is, but its setters are Filament's statics (`ArticleResource::navigationGroup(MyGroup::Content)`), each assigning the `static::$…` property its getter reads, so a setter called once per boot from a `ConfiguresDefaults` service reaches the resource the registry builds.
As on a page ([page.md](page.md#a-navigation-setter-refuses-a-page-that-does-not-declare-its-static)), PHP resolves `static::$…` to the nearest class declaring the property: a setter on a resource that redeclares the static changes that resource alone, `Resource::navigationIcon()` and its siblings are the base-wide call, and one on a resource that does not redeclare the static throws a `LogicException` naming the static to declare.
A getter the resource overrides wins over the static its setter writes.

### A resource decorator keeps the resource's slug unless it declares one

An application replaces a resource everywhere by decorating its service id, `#[AsDecorator(decorates: PostResource::class)]` on a subclass, and the registry then answers the decorator for the original's class, so the route loader, `getUrl()` and the `sy-pa-resource-<slug>` page class all read the slug off the decorator.
The slug derives from the class name unless `$slug` is declared, so a decorator that declares none would move every route, route name and URL of the resource to a slug of its own name, silently, since every reader agrees on it.
`ResourcePass` refuses such a decorator while the container compiles, naming the slug to declare: it reads `getSlug()` off an instance of the decorator and of the original built without their constructors, because the slug is an instance method no compiler pass otherwise reaches, and refuses only when the two differ while the decorator's `$slug` is blank and neither class overrides `getSlug()`, since an override may read a service such an instance lacks.
A decorator that declares a `$slug` or overrides `getSlug()` moves the resource on purpose, and keeps the slug it names; one that extends `Resource` rather than the original is checked like a subclass, since the registry answers it all the same.
A [page decorator](page.md#a-decorated-page-swaps-the-behavior-and-keeps-the-originals-name-route-and-props) is refused for any slug that differs, because the panel routes a page by the class `pages()` names, so a page decorator's own slug would name a route that does not exist.

### A resource allows an ability no voter has an opinion on, unless it asks to be answered

`HasAuthorization` asks the application's checker each of Filament's abilities (`viewAny`, `create`, `update` for edit, `view`, `delete`, `deleteAny`, `forceDelete`, `forceDeleteAny`, `reorder`, `replicate`, `restore`, `restoreAny`), on the record, else on the record class as a string ([the subject](../actions/can-be-authorized.md#the-voters-subject-is-the-record-else-its-class-and-explicit-arguments-replace-it)), an enum reduced to its value or its name, and stands by the decision when a voter answered it.
When no voter had an opinion ([how that reads](../support/deny-response.md#an-abstention-is-read-off-the-votes-of-a-decision-symfonys-manager-filled)), the answer is Filament's for a resource with no policy or policy method: allowed, as an `AllowedByDefault` that keeps Symfony's decision untouched, so the profiler's security panel shows the question denied while the resource allows it ([semantics](../support/deny-response.md#a-default-allowance-holds-symfonys-decision-untouched)).
That is the default only: a resource that declares `protected static bool $shouldCheckPolicyExistence = false;`, or calls `checkPolicyExistence(false)`, takes Symfony's decision as it is, denied unless the application sets `allow_if_all_abstain`; `skipAuthorization()` allows every ability before any voter is asked, save what a `can*()` override refuses; and the panel's `strictAuthorization()` throws ([semantics](#strict-authorization-throws-for-each-question-no-voter-answers)).
On a kernel without SecurityBundle the checker is `null`, so every question allows, as a resource with no voter does, and the two opt-ins that cannot be answered there, `strictAuthorization()` and `checkPolicyExistence(false)`, throw a `LogicException` naming `symfony/security-bundle` rather than allowing.
A resource built with `new` holds neither the checker nor its panel, and throws before it asks, rather than reading as a kernel without SecurityBundle and allowing ([diverges](#a-new-built-resource-fails-fast-rather-than-degrading)).
`getSubjectAuthorizationResponse()` (`@internal`) asks the same of any other subject, a record class or a record of another class, under the resource's own switches, and the [relationship table](interacts-with-relationship-table.md#a-related-resource-answers-for-its-own-records-and-the-table-for-the-rest) asks the questions it asks itself through the same reading and default, `answerAuthorization()` (`@internal`).
That static takes the current panel and the panel registry beside the checker, which a caller built with `new` cannot hand it, so no caller reaches the allowance of a kernel without SecurityBundle unwired.
An application's `can*()` override answers on the response methods' path too, and only to deny ([diverges](#every-can-override-denies-on-the-response-methods-path)).

### Strict authorization throws for each question no voter answers

Filament's `strictAuthorization()` throws when a model has no policy, or its policy no method for the ability; a voter is bound to no model, so here the switch throws per question: an ability a resource asks on a subject no voter votes on throws a `LogicException` naming the ability and the subject's class, whatever `allow_if_all_abstain` says, and on a resource that calls `checkPolicyExistence(false)` too, as Filament throws under strict inside its arm that skips the policy check.
A voter whose `supports()` takes only `$subject instanceof Post` therefore makes strict throw on `viewAny` and `create`, which a resource asks on `Post::class`; that is the gap the switch exists to show.
The resource reads the switch off the current panel, else the default one, as `getPanel()` answers it, so a resource two panels serve is strict in the strict one alone.

### A resource page asks the voters many times per render

Every gate a page draws asks the voters again, and the port keeps no per-render cache of the answers, as Filament keeps none for a resource: the resource's `canAccess()` for the sidebar and the page's check, each record action's `isHidden()`, `isDisabled()` and `getUrl()`, a list row's link ladder, the crumbs and the band.
Measured on the demo's review panel through the profiler's security panel, one request each, a list of five rows: 93 access decisions on the article list signed in as the admin (`view` 25 and `update` 20, five and four per row; `replicate` and `delete` 15 each, three per row; `deleteAny` 8 for its one bulk action; `viewAny` 4) and 63 as the viewer, whose refused record actions are asked once per row instead of three times; 52 on an article's edit page as the admin, 15 of them `update` on its three sections; 13 on a published article's preview as the viewer.
Each decision is one call into the voters, so a voter that queries a database runs its query that often.

## Divergences

### `Resource` is a service, not a static class-string registry

Filament's `Resource` is entirely static — `OrderResource::form($schema)`, `::table($table)`, `::getUrl()` — which works because Laravel's `app()` global lets a static method reach any service.
Symfony has no such global, so a static method cannot reach a dependency at all.
If `form()` and `table()` stayed static they could hold no dependency, and neither could any aggregator class they delegate to, which would leave a per-field or per-column leaf class as the only place a dependency can live.

So `Resource` is a service, autoconfigured with the `sylament.panels.resource` tag, and `form()`, `infolist()`, `table()` and every other hook are instance methods.
The services it needs arrive through `#[Required]` setters, so a subclass declaring its own constructor dependencies never repeats them: Doctrine's `ManagerRegistry`, the URL generator, `CurrentPanel`, `PanelRegistry`, schemas' `PropertyAccessor` and `AssociationReader`, and `ResourceRegistry` through `setResourceServices()`, the authorization checker through `HasAuthorization`'s setter and the translator through `HasTranslator`'s.

The user-facing API stays a class-string: `protected static string $resource = ArticleResource::class;` on a page, `->resources([ArticleResource::class])` on a panel.
`ResourceRegistry::get()` turns that class-string into the container-built instance through a class-keyed `ServiceLocator`, as `createForm(OrderType::class)` resolves a form type through Symfony Form's registry.
It throws a `LogicException` naming the fix for a class-string no service answers, and another when the locator answers with something that is not a `Resource`.
The slug stays what it is in Filament, a URL segment derived from the class name and overridable per resource; it identifies a resource in a URL, never in code.

The cost is on the framework side only: Filament's own `static::getResource()::…` calls become a registry lookup, and none of them is user code.

### A resource's authorization methods are instance methods

Filament's `canAccess()`, `can()`, `authorize()`, `getAuthorizationResponse()` and each ability's `can*()`, `authorize*()` and `get*AuthorizationResponse()` are statics reaching the Gate through a facade; here they are instance methods asking the checker a `#[Required]` setter wires, `null` without SecurityBundle, since a static method cannot reach a service ([why](#resource-is-a-service-not-a-static-class-string-registry)).
`checkPolicyExistence()`, `skipAuthorization()` and their getters stay Filament's statics over redeclarable statics, each setter refusing a resource that does not declare its static ([semantics](#a-navigation-setter-is-static-and-writes-the-statics-the-instance-getters-read)).
The map that keeps an override calling its parent `can*()` from asking again, a static in Filament, is an instance property, since a static written on the request path outlives the request in a worker ([diverges](#nothing-is-memoized-in-a-static)).
An answer is Symfony's `AccessDecision` ([diverges](../support/deny-response.md#a-denial-is-symfonys-accessdecision-not-laravels-response)), and `authorize()` and `authorize*()` throw the firewall's denial ([semantics](../support/deny-response.md#a-refusal-wraps-security-cores-accessdeniedexception-and-carries-no-voters-reason)) where Filament's throw `AuthorizationException`.
Filament's `helpers.php` functions `authorize()` and `get_authorization_response()` are not ported: a free function reaches the checker only through a global, and the resource's `authorize()` and `getAuthorizationResponse()` answer the same question.

### Every `can*()` override denies on the response methods' path

The page checks, the prebuilt actions and the relation managers ask a resource's `get*AuthorizationResponse()` methods, so an override of a `can*()` method counts there only when the response method asks it.
Filament asks it for `canCreate()`, `canEdit()` and `canView()` alone, a compatibility path for resources written before its pages read responses, so a `canDelete()` or `canReplicate()` that refuses leaves the action working and nothing says so.
Here all twelve response methods go through `getAuthorizationResponseUsingMethodOverride()`: each asks the override after a granted answer, and keeps a denial whatever the override answers, so an override closes what the voters open and never opens what they close.
The override runs under `skipAuthorization()` too, whose answer is a granted one.
The [relationship table](interacts-with-relationship-table.md#a-hosts-can-override-denies-as-a-resources-does) answers its own `can*()` overrides through the same path, so the mechanism is a trait both compose, `HonorsAuthorizationMethodOverrides`, where Filament declares it on `HasAuthorization`.
A list page's reordering asks the response as well, where Filament's calls `canReorder()`, because an override that answers `true` would otherwise write an order the voters deny.
What calls a `can*()` method itself takes the override's answer alone, as in Filament: `canAccess()` asks `canViewAny()`, and the crumbs, the row links, the redirects and global search ask `canView()` and `canEdit()`.
An override is asked about whatever record the action holds, a record of another class included, as Filament's `canEdit()` is: leaving such a record out would open an action that a refusing override closes.
An override that asks the response method about another record than its own gets the voters' answer alone, as in Filament, so it calls the `can*()` method for that record instead.

### The record class is declared, never derived from an application namespace

Filament's `getModel()` falls back to `class_basename(static::class)->beforeLast('Resource')->prepend(app()->getNamespace() . 'Models\\')`, so `ArticleResource` finds `App\Models\Article` with nothing declared.
`app()->getNamespace()` reads the application's PSR-4 root out of its `composer.json`, a Laravel-container concept with no Symfony equivalent, and it assumes every entity lives in one flat namespace, which Doctrine applications routinely do not.
So the arm is dropped rather than approximated: `$recordClass` must be declared, and `getRecordClass()` throws a `LogicException` naming the resource and the property when it is not.

### The slug has no namespace-path arm

Filament's `resolveDefaultSlug()` has a second branch: when the resource's parent namespace segment equals the pluralized basename (`App\Filament\Resources\Articles\ArticleResource`), the slug is built from the namespace path after `\Resources\`, so nested directories become nested URL segments.
Ours derives only from the class basename: the basename minus a trailing `Resource`, pluralized and kebab-cased (`BlogPostResource` → `blog-posts`), and the suffix is stripped only when the name ends with it.
The convention the branch keys on is Filament's generator layout, which a Sylament application does not follow, and [nested resources](nested-resources.md#the-recursion-lives-in-the-loader-and-the-child-must-be-registered-on-the-panel) carry their nesting in the route path and name rather than in the slug.
`getRouteBaseName()` still turns a `/` in the slug into `.`, so a `$slug` containing a slash works and the branch can return without disturbing anything downstream.

### A resource's navigation getters return messages, and its labels stay strings

`getNavigationLabel()` returns `string|Markup|TranslatableInterface`, `getNavigationGroup()` returns `string|UnitEnum|TranslatableInterface|null`, `getNavigationBadge()` returns `string|TranslatableInterface|null` and `getNavigationBadgeTooltip()` `string|Markup|TranslatableInterface|null`, read by [`NavigationItem`](navigation-item.md#a-label-a-badge-or-a-group-may-be-a-message-translated-in-its-getter), which translates them.
`getRecordLabel()`, `getPluralRecordLabel()`, `getBreadcrumb()` and `getRecordTitle()` keep returning `string`, because `plural()`, title-casing and every `{label}` message argument read them as text.
`Resource` composes `HasTranslator` so an override of one of those getters translates a message with `translateText()`.
A page's [static getters follow the same split](page.md#a-static-getter-returns-a-message-and-the-item-that-reads-it-translates-it).

### Pluralization takes the inflector's last candidate

The slug and the plural record label pluralize through support's [`plural()`](../support/helpers.md#wrap-and-the-laravel-globals-are-reimplemented-not-forwarded), which takes the last of `EnglishInflector`'s candidates and has no locale gate, so `StatusResource` slugs to `statuses` and a `Person` record's plural label is `people`.
The two inflectors are different engines and their candidate sets diverge for exotic nouns; `$slug` and `$pluralRecordLabel` are the overrides when one does.
A record label a user translates is not pluralized for them: `getPluralRecordLabel()` is the override that supplies the plural, because `plural()` inflects English only.
Symfony's inflector also pluralizes an already-plural word (`Articles` → `Articless`), so a resource class whose basename is already plural and does not end with `Resource` needs an explicit `$slug`.

### The route base name is composed in one place

Filament prepends the literal `resources.` in `getRouteBaseName()` and again in `registerRoutes()`'s `Route::name('resources.')`, so the name a URL is generated from and the name a route is registered under are built by two pieces of code that must agree.
Ours composes `$panel->generateRouteName('resources.' . …)` once, in `getRouteBaseName(Panel)`, and the [route loader](routing.md) reads it, so a resource's routes carry [the panel's domain](routing.md#a-panel-on-two-or-more-domains-mounts-one-route-set-per-domain-named-after-it) when it has two or more.
So `routes()`, `registerRoutes()`, `getRelativeRouteName()` and `getRoutePrefix()` have no member: the loader builds every resource route from `getRouteBaseName()`, `getSlug()` and `getPages()`, because a Symfony loader returns a route collection rather than registering into an ambient router.
The `Panel $panel` parameter is explicit rather than defaulted from a facade, matching [`Page::getRouteName()`](page.md#getnavigationitems-takes-the-panel-rather-than-reaching-a-facade).

### Nothing is memoized in a static

Filament caches two pure derivations in `protected static` arrays keyed by class-string, `HasRoutes::$cachedDefaultSlugs` and `Resources\Pages\Page::$cachedResourcePageNames`.
Under a long-lived worker (FrankenPHP, Swoole, RoadRunner) such an array lives for the worker's whole life, which is safe only because the derivations are deterministic.
The port keeps no such state: every derivation recomputes, which keeps the [worker-safe](layout-templates.md#the-shell-is-turbo-indifferent-and-worker-safe) constraint the shell is built under.

### A record is resolved through the resource's own query

`resolveRecordRouteBinding()` clones `getRecordQuery()` and adds the identifier constraint, rather than calling `EntityManager::find()`.
This is the security property Filament's `getEloquentQuery()` comment describes: a resource that scopes its base query to the current user's rows must yield a **404** for a row outside that scope, not the row.
Going through `find()` would bypass the scope and leak by primary key, invisibly: the list page would look correctly filtered while the edit URL served anything.
The clone is there for the override: the shipped `getRecordQuery()` mints a fresh builder every call, but a subclass may return a memoized one, and adding a `WHERE` to a builder the list page also reads would poison it.
Under a parent every nested read starts from the same clone and only narrows it ([the composition](nested-resources.md#the-parent-scope-is-the-readers-narrowing-of-the-resources-own-query-not-a-predicate-we-write)), so an override hides its rows on every nested page at every depth.

The root alias is read off the builder (`getRootAliases()[0]`, a `LogicException` when there is none), so an override naming its own alias still works, and the predicate is [`IdentifierConstraint::equals()`](../schemas/record-key-contract.md#the-operations-and-their-dql), so an identifier of any width narrows the same query in the same place.
The decode runs **before** anything is bound, so a key the record class could never mint — the wrong arity, a lower-case escape, a component its field's DBAL type refuses, or one it would print back differently — is a 404 that issues no statement rather than a database error; [a type refusing its printed form on read only](../schemas/record-key.md#a-type-that-refuses-its-printed-form-on-read-only-decodes-it-through-its-own-writer) is decoded through its own writer.
The column's width is no part of that question: a canonical integer the column cannot hold still decodes, binds, and raises the platform's own range error ([the residual](../schemas/record-key.md#an-integer-beyond-the-columns-width-still-raises-the-platforms-range-error)).

`getRecordRouteKey()` is the generation side of the same pair, replacing what Laravel gets from `UrlRoutable`; both sides read `$recordRouteKeyName`, so they cannot disagree.
It refuses a record that is not an instance of the declared record class, reading `getRecordClass()` first, so a resource declaring `$recordRouteKeyName` without `$recordClass` throws the record-class `LogicException` rather than a key one.
On the default arm the key is [`RecordKey::of()`](../schemas/record-key-contract.md#the-api), so a record that cannot be keyed is refused by the codec in its own words.

### A custom `$recordRouteKeyName` names one column, and the codec never sees it

`$recordRouteKeyName` is Filament's own static with Filament's meaning: the URL segment is one property of the record, read through schemas' `PropertyAccessor` on the way out and bound as one untyped parameter on the way back.
The key codec is consulted on neither side, so three things hold on this arm that the default arm rules out.
The bind is **untyped**, so a non-numeric segment against a numeric column reaches the database as the client sent it and the platform decides: for `abc`, SQLite and MySQL match no row, a 404, and PostgreSQL refuses the comparison with a `DriverException`, a 500, because `PageController` converts only an `HttpExceptionInterface`; the default arm answers a 404 without querying on every platform.
The named column need not be **unique**, so `getOneOrNullResult()` may raise `NonUniqueResultException`, a 500 for the same reason.
And the value reaches the `sy-pa-resource-record-<key>` class token raw, so a property holding whitespace [splits that token in two](custom-pages.md#getpageclasses-is-the-only-source-of-a-per-page-root-class).
A value that is blank or not scalar is refused on the way out with *The route key of [X] is not a printable value.*

Three shapes are refused on first use, from the record class's metadata alone and before any statement runs: a name that is an **association** (which would bind, resolve, and then mint nothing), a name the class maps as **no field** (which would be a `QueryException`), and a name that is **one field of a several-field identifier**, which is never unique on its own.
Each `LogicException` names the resource, the name and the way out — name a mapped field or leave the static unset, or override `getRecordRouteKey()` and `resolveRecordRouteBinding()` together; a resource that overrides the pair is never refused, since only the two default arms run the check.
The untyped bind and a non-unique column stay open, because the metadata cannot see them.
Closing them means converting the value through the field's own DBAL type and comparing it back to what the client sent, which needs an addition to the frozen key contract; typing the bind alone is worse than the gap, trading the 500 for `5abc` silently resolving record 5.

### `getRecordTitle()` returns a plain string

Filament types it `string | Htmlable | null`, which under the project's escaping contract would be `string|Markup|null`; ours returns `string`.
The null arm is unreachable in Filament, since every path falls back to `getModelLabel()`, and a `Markup` arm buys nothing because record titles compose into sentences, a breadcrumb or a heading, where raw HTML would either be escaped anyway or smuggle markup into a heading.
A record title is text: an override may only narrow the `string` return type, so no resource returns a `Markup` from it.
The fallback follows Filament: the un-title-cased `getRecordLabel()`, not `getTitleCaseRecordLabel()`.

The read needs a `catch` Filament does not: `$record?->getAttribute($attr)` answers `null` for an attribute an Eloquent model does not have, while schemas' `PropertyAccessor::getFromRecord()` propagates Symfony's `AccessException` for a property with no accessor or an uninitialized one.
Catching it and falling back to the label reproduces Filament's behavior, so a mis-declared `$recordTitleAttribute` degrades to the label rather than fataling a list page.
It is the only swallowed exception on the class; `getRecordRouteKey()` lets the same failure through, because a route key that cannot be read is a broken URL, not a cosmetic default.

The value is tested where Filament tests only an enum: a `Stringable` is cast, a `Markup` to its markup ([table.md](../tables/table.md#a-markup-record-title-reaches-its-readers-as-its-markup)), anything else non-scalar becomes `null`, a scalar is cast to a string, and a result that is not `filled()` falls back to the label.
Filament's enum arms are not ported: it titles a record by a `HasLabel` enum's `getLabel()` (falling back to the label when that is `null`) and by a backed enum's value, where an enum title here is neither `Stringable` nor scalar, so the record is titled by the resource's record label.
So a title column holding `''`, `false` or whitespace titles the record with its label instead of a heading that reads `Edit `, while `0` and `'0'` stay titles.
The cast comes before the test because `blank()` mirrors Laravel in calling `false` filled.

### `getUrl()` drops two parameters and widens a third

Filament's signature carries seven parameters; ours carries five.
`$tenant` and `$configuration` belong to unported features (tenancy and resource configurations) and are the whole of what is missing; `$shouldGuessMissingParameters` keeps Filament's name with [a different mechanism](nested-resources.md#guessing-walks-the-records-own-associations-never-the-request).
`$panel` is widened from `?string` (a panel id) to `Panel|string|null`, because a caller already holding the panel object — `getNavigationItems()`, the route loader, a page — should not round-trip through the registry by id.
`getIndexUrl()` carries the same `$panel` widening and lacks `$tenant`, the only one of the two it had.

### URL generation inside a live action resolves the panel the page was opened in

`Resource::getUrl()` picks the panel through `CurrentPanel::get() ?? PanelRegistry::getDefault()`, and `CurrentPanel` reads the `_sylament_panel` request attribute the [route loader](routing.md) puts on every panel route.
A live request goes to the panels' live route, `sylament_live`, which carries no such attribute, so without help every URL minted inside a `#[LiveAction]` or a live re-render — a post-create redirect, a `getDefaultActionUrl()` answer, a crumb — would answer for the **default** panel, and a resource mounted only in another panel would throw `RouteNotFoundException`.
Filament solves the same problem by re-running `SetUpPanel`, which sets the current panel, on every Livewire update as persistent middleware ([`FilamentServiceProvider.php`](../../../vendor/filament/filament/src/FilamentServiceProvider.php)), and `ValidatePanelOrigin` answers 404 to an update whose snapshot was rendered in another panel ([`Livewire/ValidatePanelOrigin.php`](../../../vendor/filament/filament/src/Livewire/ValidatePanelOrigin.php)).
Here a panel page, a relation manager, the global search, the user menu and the live [sidebar and topbar](layout-templates.md#the-topbar-and-the-sidebar-are-live-on-a-page-of-the-panel-serving-them) carry the panel id as a `LiveProp` whose hydration writes it back onto the live request and boots the panel before anything resolves ([semantics](page.md#the-panel-prop-names-and-boots-the-panel-while-it-hydrates)), so every URL their live requests mint answers for the panel they were rendered in.
An application's own live component inside a panel page carries no such prop, and its attributes carry the panel instead, so its own live requests answer for the panel it was rendered in, from the controller on, while what its hydration builds answers for the default panel ([panel.md](panel.md#an-applications-own-live-component-in-a-panel-page-carries-the-panel-through-its-live-requests)).

### Active state is a route-name prefix match

Filament matches with `original_request()->routeIs(static::getNavigationItemActiveRoutePattern())`, a route-name glob of `getRouteBaseName() . '.*'`, so the item stays lit on the resource's create and edit pages.
Symfony's router has no `routeIs()`, so the item's `activeWhen()` closure tests `str_starts_with($route, $routeBaseName . '.')` on the current request's `_route`, taking `RequestStack` from [the item's own injected services](navigation-item.md#the-item-hands-its-own-services-to-evaluated-closures).
The trailing dot keeps `…resources.articles` from also matching `…resources.articles-archive`.
With no glob to hand over, there is no `getNavigationItemActiveRoutePattern()` hook; a resource that wants another rule overrides `getNavigationItems()`.

### A `new`-built resource fails fast rather than degrading

The services arrive through `#[Required]` setters, so a resource built with `new` — a unit test, a hand-built instance — holds none of them.
Every method that needs one throws a `LogicException` naming the resource and saying it was built outside the container, rather than returning null or an empty result.
Degrading to a container-less fallback, the way [`EvaluatesClosures`](../support/component.md) does for its `Invoker`, is wrong here: there is no meaningful entity manager or URL generator to fall back to, and a silently empty query is the failure a reader will not think to question.
Pure derivations — the slug, the labels once `$recordClass` is declared, `getPages()`, `hasPage()`, and `getRouteBaseName()` for a resource with no parent — need no service and keep working.

### The record ladder asks `view` and `update` on the record others hang under

Filament asks an ancestor resource's `canAccess()` alone, so a user who may list posts and comments reaches any post's comments by URL, and no voter can refuse it, since `viewAny` carries the class, not the post.
Here the record a nested page or a manage-related page hangs under, and a relation manager's owner, also passes the record ladder, `getRecordAccessResponse()`: it asks `view` and then `update` on the record, whatever pages its resource has, without strict's throw.
The ladder passes when a voter grants either, fails when neither is granted and a voter denies either, and when both abstain answers as the resource's default does: allowed, denied under `checkPolicyExistence(false)`, or a throw under `strictAuthorization()` naming both abilities.
Asking only the rungs whose pages exist would pass a non-owner of a resource edited in a modal, whose voter answers `update` alone, on an abstained `view`, so both rungs are always asked.
Each rung then passes through the resource's deny-only `canView()` or `canEdit()` override, as the response methods do, so an override that refuses the record denies its rung even where the voters abstain, and the ladder fails without strict's throw; an override never lifts a voter's denial.
Under `skipAuthorization()` no voter is asked and both rungs start granted, so the ladder fails only where the overrides refuse both, as the response methods still let an override deny under it.
`authorizeRecordChain()` walks a nested page's resolved ancestors nearest first, asking each ancestor resource's `canAccess()` and then the ladder on its record, and throws the firewall's denial at the first that refuses.
The crumb and search ladders keep Filament's `hasPage() && can*()` form, so a crumb may link a page whose gate allows by default under a record the ladder refuses, where one rung abstains and the other is denied.

### Route middleware is the application's firewall and path rules

Filament's resource and page `$routeMiddleware` / `$withoutRouteMiddleware` and the panel's `authenticatedRoutes()` put Laravel middleware on a route group.
Symfony gates a route by its firewall and the `access_control` rule its path matches, which reach a resource's pages and their live requests by path ([live-route.md](live-route.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules)), and a route an application registers under a panel's path through `routes()` meets that path's rule too, so none of the three is ported.
What a signed-in user may do beyond the path's rule is the resource's `HasAuthorization`.

### Resources are collected from a tag, not discovered on the filesystem

Filament finds resources two ways: `->resources([X::class])` listed on the panel, and `->discoverResources(in: …, for: …)`, which globs a directory and reflects every class it finds, skipping one whose `$isDiscovered` is false.
The port keeps both calls and finds no class on the filesystem: `SylamentPanelsBundle::build()` autoconfigures `sylament.panels.resource` onto every `Resource` service, and `ResourcePass` collects the tagged definitions that are not abstract and are `Resource` subclasses into the class-keyed `ServiceLocator` `ResourceRegistry` reads, and writes the ones whose `isDiscovered()` is true as the list `discoverResources()` [filters by namespace](discovery.md#discovery-filters-the-classes-the-container-tags-from-a-list-built-at-compile-time).
A resource must be a service to hold dependencies, and a Symfony application already declares its services with a PSR-4 glob, so a filesystem scan on top would be a second discovery mechanism disagreeing with the first; [pages make the same move](page.md#pages-register-as-live-components-through-a-compiler-pass-over-a-per-class-attribute).
The locator has no stable service id (`ServiceLocatorTagPass::register()` mints one), so `ResourceRegistry` is the only way in.
What the pass collects is every registered `Resource` service, not the resources a panel lists: the registry can resolve a class-string no panel mentions, while the panel list stays authoritative for routing and navigation.

### `Resource` keeps its ported concerns in one class body

Filament splits its `Resource` across traits in [`Resources/Resource/Concerns`](../../../vendor/filament/filament/src/Resources/Resource/Concerns), and ours holds the members of `HasLabels`, `HasPages`, `HasRoutes`, `HasNavigation` and `CanGenerateUrls` in `Resource.php` itself.
Only self-contained clusters arrive as traits under Filament's names — `HasAuthorization`, `HasGlobalSearch`, `BelongsToParent` and `HasBreadcrumbs` — because nothing of the five is entangled in them.
Splitting the five would file each trait against a guess at where the unported members land, and a trait whose contents are guessed is harder to move than a method; the names stay available.

### The deprecated label pair is not ported

Filament's `$label` / `getLabel()` and `$pluralLabel` / `getPluralLabel()` are `@deprecated` in favor of `getModelLabel()` and `getPluralModelLabel()`, which are `getRecordLabel()` and `getPluralRecordLabel()` here ([renames.md](../renames.md#the-model-vocabulary-collapses-onto-record)).
The replacements read `$recordLabel` and `$pluralRecordLabel`, so a migrating resource renames the static.
