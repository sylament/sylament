---
title: Coming from Filament
description: What a Filament developer keeps in Sylament, what Symfony provides in Laravel's place, and the names that differ.
---

Sylament keeps most class, method and argument names of Filament's components and panels, and builds them on Symfony in place of Laravel.

## What carries over

Class names, method names and closure parameters carry over from Filament, with the changes each item names.

- **Most components** keep Filament's class names, and their namespaces start with `Sylament\` where Filament's start with `Filament\`: `Filament\Forms\Components\TextInput` is `Sylament\Forms\Components\TextInput`.
- **The panel classes** sit under `Sylament\Panels\`: `Filament\Panel` is `Sylament\Panels\Panel`, and `Filament\Resources\Resource` is `Sylament\Panels\Resources\Resource`.
- **A few namespaces change** beyond the prefix:
  - `View\` is `Twig\`, as in `Sylament\Support\Twig\`;
  - the color policies sit under `Colors\`: `View\Components\` is `Colors\Components\`, its `ColorMaps\` is `Colors\Maps\` and its `Contracts\` is `Colors\Contracts\`, as [Color policies](../customization/color-policies.md) explains;
  - the tables package's `View\Components\Columns\` is `Colors\Components\` too;
  - the render-hook classes keep their names under `Twig\`, so `Filament\View\PanelsRenderHook` is `Sylament\Panels\Twig\PanelsRenderHook`, which [Render hooks](../customization/render-hooks.md#panel-positions) lists;
  - `Get` and `Set`, which [Utility injection](../support/utility-injection.md#getting-another-fields-state) explains, are in `Sylament\Schemas\State\`, and the state casts in `Sylament\Schemas\State\Casts\`, which [Field lifecycle](../forms/field-lifecycle.md#casting-the-state) explains;
  - `FusedGroup` belongs to the forms package, as `Sylament\Forms\Components\FusedGroup`, which [Fused group](../forms/fused-group.md) explains.
- **`make()` and most fluent methods** keep Filament's names and arguments.
- **Closure parameters** such as `$state`, `$get`, `$set`, `$record`, `$component` and `$operation` keep their names, and `$livewire` is `$liveComponent`, as [Utility injection](../support/utility-injection.md) lists them.
- **A panel** is configured in the `panel()` method of a `PanelProvider` subclass, and lists its resources and pages with `resources()` and `pages()`.
  [Resources](../panels/resources.md#adding-the-resource-to-a-panel) and [Pages](../panels/pages.md#adding-the-page-to-a-panel) explain the two methods.
- **A plugin** extends `Sylament\Panels\Plugin`, where a Filament plugin implements `Filament\Contracts\Plugin`, as [Plugins](../panels/plugins.md) explains.
  The base class provides `make()` and `get()`, so a ported plugin deletes its own.
- **Route names** start with `sylament.` where Filament's start with `filament.`, as in `sylament.admin.pages.dashboard`, and follow the patterns that [Panel](../panels/panel.md#linking-to-the-panels-routes) lists.
- **CSS classes** start with `sy-` where Filament's start with `fi-`, and follow the scheme [CSS classes and tokens](../customization/css.md#how-the-classes-are-named) explains.
- **CSS custom properties** start with `--sy-` where Filament's carry no prefix, so `--primary-600` is `--sy-primary-600`, as [Colors](../styling/colors.md#overriding-a-shade-in-css) explains.
- **Icon aliases** drop Filament's package prefix, so `tables::search-field` is `search-field` and `forms::components.repeater.actions.delete` is `components.repeater.actions.delete`, as [Icons](../styling/icons.md) lists them.
  An alias constant keeps Filament's name, such as `TablesIconAlias::SEARCH_FIELD`.
- **Browser events** take the `sy:` prefix, so `open-modal` is `sy:open-modal`, as [Controllers and events](../customization/javascript.md) explains.
  An action that dispatches an event on a click writes `data-sy-action-*` attributes where Filament writes a `wire:click` expression.
- **Translation keys** keep Filament's key paths in a domain that starts with `sylament` where Filament's start with `filament`.
  So `filament-actions::create.single.label` is `create.single.label` in the `sylament-actions` domain, and [Translations](../customization/translations.md#domains-of-sylaments-texts) lists the domains.
  A `/` or a `-` in a key becomes `.` or `_`, so `filament-panels::resources/pages/edit-record.breadcrumb` is `resources.pages.edit_record.breadcrumb`.

## What Symfony provides instead

Where Filament uses a Laravel package, Sylament uses its Symfony, Twig or Doctrine counterpart, a PHP type, or a class of its own.

| Filament | Sylament |
| --- | --- |
| Eloquent models and their query `Builder` | Entities of the [Doctrine ORM](https://www.doctrine-project.org/projects/doctrine-orm/en/current/index.html): `query()` takes a Doctrine `QueryBuilder`. A table's `modifyQueryUsing()`, which [Records](../tables/records.md#modifying-the-query) explains, and the `modifyQueryUsing:` closure of `unique()`, `exists()` and `Select::relationship()` receive one. A field bound to an entity is required without `required()` when the PHP type of the entity's property does not accept `null`, as [Validation](../forms/validation.md#requiring-a-value) explains. `nullable()` makes such a field optional, as [Validation](../forms/validation.md#accepting-a-null-value) explains. |
| Livewire components | [Symfony UX Live Components](https://symfony.com/bundles/ux-live-component): a panel page is a live component marked `#[AsLiveComponent]`, which [Pages](../panels/pages.md) explains. `getLivewire()` is `getLiveComponent()`, and the `Livewire` schema component is `LiveComponent`, which [Live component](../schemas/live-component.md) explains. `getSubmitFormLivewireMethodName()` is `getSubmitFormLiveComponentMethodName()`, as [Create record](../panels/create-record.md#changing-the-forms-buttons) explains. The `livewireProperty()` of `Tabs` is `liveComponentProperty()`, which [Tabs](../schemas/tabs.md#binding-the-active-tab-to-a-live-component-property) explains. The `notifications` component is the `<twig:SylamentNotifications:Notifications />` Twig component, which its `alignment` and `verticalAlignment` props place, and whose `Notifications::alignment()` and `verticalAlignment()` statics set the default of every stack, as [Notification](../notifications/notification.md#showing-notifications-on-a-page) explains. |
| Blade views | [Twig](https://twig.symfony.com/doc/3.x/) templates: `view()` is `template()` and `viewData()` is `templateData()`, which [Custom fields](../forms/custom-fields.md#rendering-a-template-as-a-field) explains, and `safeViews()` is `safeTemplates()`. `modalContent()`, which [Modals](../actions/modals.md#adding-content-to-the-modal) explains, takes `template('posts/preview.html.twig')` from `Sylament\Support` in place of `view()`, as [Text](../support/text.md#rendering-a-template-as-a-text) explains. |
| `$get('title')` in a field's Blade view | `get.value('title')` in the field's Twig template, as [Custom fields](../forms/custom-fields.md#reading-the-form-in-the-template) explains. |
| Publishing Filament's Blade views to edit them | A template in your application's `templates/bundles/` folder that extends the shipped one and overrides one of its blocks, as [Templates](../customization/templates.md#overriding-one-block-of-a-template) explains. A file at the same path without `{% extends %}` replaces the template whole, as [Templates](../customization/templates.md#replacing-a-whole-template) explains. |
| Alpine.js | [Stimulus](https://stimulus.hotwired.dev/) controllers in place of `x-data` and `x-on:`. A custom field's template wires up its controller with [StimulusBundle](https://symfony.com/bundles/StimulusBundle)'s Twig helpers, as [Custom fields](../forms/custom-fields.md#building-the-inputs-attributes) shows. |
| Laravel validation rules | Constraints of the Symfony [Validation](https://symfony.com/doc/current/validation.html) component: `constraints([new Length(max: 255)])` in place of `rules(['max:255'])`. |
| `__()` and the `lang/` files | Symfony [Translations](https://symfony.com/doc/current/translation.html): `t()` in place of `__()`, returning the `TranslatableMessage` a label takes, as [Text](../support/text.md#translating-a-text) explains. A language file is a `translations/<domain>+intl-icu.<locale>.yaml` catalogue, as [Translations](../customization/translations.md#changing-a-text) explains. Its messages are ICU: `{label}` in place of `:label`, and `{count, plural, …}` in place of `trans_choice()`. |
| Service providers and `app()` | The [Service Container](https://symfony.com/doc/current/service_container.html): panel providers, resources, pages and relation managers, which [Relation managers](../panels/relation-managers.md) explains, are services that autoconfiguration registers. A resource's `form()`, `table()`, `getUrl()` and `getRecordQuery()` are instance methods, so they can use what its constructor receives. |
| A plugin's service provider, which extends Spatie's `PackageServiceProvider` | A bundle class that extends Symfony's `AbstractBundle`, as [Plugins](../panels/plugins.md#packaging-the-plugin-as-a-bundle) explains. |
| `configureUsing()` in a service provider's `boot()` | A service implementing `ConfiguresDefaults`, whose `configureDefaults()` runs once per kernel boot, as [Global settings](../support/global-settings.md) explains. |
| `app()->bind()` of a component class, and a macro on it | `#[AsDecorator(decorates: Action::class)]` on a subclass, which every `Action::make()` then returns, as [Overriding a component](../customization/components.md#replacing-a-component-everywhere) explains. A macro becomes a method of that subclass. |
| Rebinding the `LoadingIndicator` contract | `#[AsAlias(LoadingIndicator::class)]` on a class of your own that implements it, as [Overriding a component](../customization/components.md#replacing-the-loading-indicator) explains. |
| The `FilamentColor`, `FilamentIcon` and `FilamentAsset` facades | Configuration: `sylament.colors`, `sylament.icons` and `sylament.stylesheets`, or the `ColorManager` and `IconManager` services, as [Colors](../styling/colors.md#changing-the-colors), [Icons](../styling/icons.md#replacing-sylaments-icons) and [Themes](../styling/themes.md#adding-a-stylesheet) explain. |
| `Filament::getCurrentPanel()` | The `CurrentPanel` service, whose `get()` returns the panel serving the request, and `sy_current_panel()` in a Twig template, as [Panel](../panels/panel.md#reading-the-current-panel) explains. |
| `authGuard()` and the guard of `config/auth.php` | A firewall of `config/packages/security.yaml`, with its user provider and `form_login`, as [Authentication](../panels/authentication.md#configuring-the-firewall) explains. A panel calls `login()` for its login page and names no guard. |
| `authMiddleware()` and `FilamentUser::canAccessPanel()` | `access_control` rules and voters of Symfony's [Security](https://symfony.com/doc/current/security.html): the rule that gates the panel's path decides who enters, and holds for the panel's live requests, as [Authentication](../panels/authentication.md#ordering-the-access-rules) explains. |
| `Gate`, policies and `authorize()` on an action, a column or a bulk action's records | Symfony voters, which `isGranted()` asks: the voters decide on the action's record, or its record class as a string, and a denial carries no message for a user, so `authorizationMessage()` sets one, as [Action features](../actions/actions.md#authorizing-an-action) explains. A second argument to `authorize()` replaces the record as the subject, where Filament passes the record besides it. |
| A resource's policy | A voter per record class, as [Authorization](../panels/authorization.md#authorizing-the-records-of-a-resource) explains: it answers Filament's ability names, such as `viewAny`, `update` and `delete`, on the record or on the record class as a string. Where Filament allows an ability its policy lacks, a resource allows one that every voter abstains on. `checkPolicyExistence(false)` takes Symfony's answer instead, and the panel's `strictAuthorization()` throws. |
| A resource's static gates (`canAccess()`, `can*()`, `authorize*()`, `shouldRegisterNavigation()`) | Instance methods of the resource service, which reaches its services through its constructor. A page's `canAccess()` and a relation manager's `canViewForRecord()` are instance methods too, so declare an override without `static`. A page's `shouldRegisterNavigation()` stays static. |
| Laravel's `Response` of a policy | Symfony's `AccessDecision`, which a closure answers and the votes of the voters fill; `DenyResponse` extends it with a key and a message, as [Action features](../actions/actions.md#showing-the-authorization-message) explains. |
| `TooManyRequestsException` of an action's `rateLimit()` | Symfony's `RateLimitExceededException`, which the action turns into its rate-limited notification, as [Action features](../actions/actions.md#rate-limiting-an-action) explains. `rateLimit()` needs `symfony/rate-limiter`. |
| `FilamentUser` on the user model | Nothing: the user class implements `UserInterface` and nothing of Sylament's to sign in. `HasName` and `HasAvatar` are optional, as [User menu](../panels/user-menu.md#naming-the-signed-in-user) explains, and `emailVerification()` asks for `MustVerifyEmail`, as [Account pages](../panels/account-pages.md#verifying-an-email-address) explains. |
| `LoginResponse`, `RegistrationResponse` and `LogoutResponse` | The firewall's `default_target_path` and the saved target path for the page after a sign-in or a registration, and its `logout.target` or a `LogoutEvent` listener for the page after a sign-out, as Symfony's [Security](https://symfony.com/doc/current/security.html) explains. |
| Queued mail notifications of the account pages | Symfony [Mailer](https://symfony.com/doc/current/mailer.html): each email is a `TemplatedEmail` sent after the response, its templates overridable as [Templates](../customization/templates.md#overriding-an-account-email) explains. Route `SendEmailMessage` through [Messenger](https://symfony.com/doc/current/messenger.html) to send it asynchronously. |
| `Timebox` around the password reset request | The request does the work for an account after the response has gone out, so the time of the answer does not tell whether an account exists. [Account pages](../panels/account-pages.md#installing-what-the-account-pages-need) explains what PHP needs for it. |
| The password broker and its `password_reset_tokens` table | Signed, expiring links of Symfony's `UriSigner`: there is no table, and a reset link stops working once the password changes. |
| The `verified` middleware | The panel's own gate, which `emailVerification()` turns on: an unverified user who opens a page of the panel, or sends one of its live requests, is sent to the prompt. A route added through [`routes()`](../panels/panel.md#adding-routes-of-your-own-to-the-panel) and a Live Component that keeps UX's route are outside the gate. A page or a resource opts out through `isEmailVerificationRequired()`. |
| `FilamentView::registerRenderHook()` in a service provider | A class that extends `RenderHookProvider`, whose `renderHooks()` registers each hook, as [Render hooks](../customization/render-hooks.md#registering-a-hook-on-every-page) explains, or a panel's `renderHook()` for that panel alone. |
| `FilamentView::renderHook()` in a Blade view | `sy_render_hook()` in a Twig template, as [Render hooks](../customization/render-hooks.md#rendering-a-hook-position-in-your-own-template) explains. |
| Vite | [AssetMapper](https://symfony.com/doc/current/frontend/asset_mapper.html) and a Tailwind CLI: `theme()` takes the compiled theme's AssetMapper path, as [Themes](../styling/themes.md) explains. |
| `wire:navigate` in SPA mode | Turbo Drive of [Symfony UX Turbo](https://symfony.com/bundles/ux-turbo), which `spa()` turns on for the whole panel, so a link of your own needs no attribute, as [SPA mode](../panels/spa-mode.md) explains. |
| Blade components such as `<x-filament::button>` | [Twig components](https://symfony.com/bundles/ux-twig-component/current/index.html) of the support package, such as `<twig:SylamentSupport:Button>`, as [Button](../support/button.md) shows. A prop is written in camelCase (`iconPosition`), and a nested name becomes one name: `<x-filament::input.wrapper>` is `<twig:SylamentSupport:InputWrapper>`, the [Input wrapper](../support/input-wrapper.md), and `<x-filament::dropdown.list.item>` is `<twig:SylamentSupport:DropdownItem>`. |
| `<x-filament-actions::modals />` and an action echoed in Blade, such as `{{ $this->deleteAction }}` | `<twig:SylamentActions:Modals />` and `{{ sy_render_action('delete') }}` in the Live Component's Twig template, as [Rendering actions in a Live Component](../live-components/actions.md#rendering-an-action-in-the-template) explains. |
| A table or a form echoed in Blade, such as `{{ $this->table }}` or `{{ $this->form }}` | `{{ sy_render_table() }}` or `{{ sy_render_schema('form') }}` in the Live Component's template, as [Rendering a table in a Live Component](../live-components/tables.md#rendering-the-table-in-the-template) and [Rendering a schema in a Live Component](../live-components/schemas.md#rendering-the-schema-in-the-template) explain. |
| `$wire.mountAction('publish')` in an Alpine expression, and Livewire's `gotoPage()`, `nextPage()` and `previousPage()` | `live_action('mountAction', {name: 'publish'})` of Symfony UX Live Components on an element of your markup, as [Controllers and events](../customization/javascript.md#calling-sylaments-live-actions-from-your-markup) explains. `gotoPage()`, `nextPage()` and `previousPage()` of a table are one live action, `gotoTablePage()`, which takes the page as `page`. |
| `Livewire::test()`, and `Filament::setCurrentPanel()` before it | The `createLiveComponent()` test helper of Symfony UX Live Components, in a `KernelTestCase` that uses the actions package's `InteractsWithLiveComponents` trait. The actions package's [Testing](../actions/testing.md#creating-a-live-component-in-a-test) page explains the helper. A test of a page of another panel passes `panelId` with the page's data, as the panels package's [Testing](../panels/testing.md#testing-a-page-of-another-panel) page explains. |
| Blade Icons | [Symfony UX Icons](https://symfony.com/bundles/ux-icons): an icon is an Iconify name, such as `heroicons:envelope`, as [Icons](../styling/icons.md#naming-an-icon) explains. `heroicon-o-<name>` is `heroicons:<name>`, `heroicon-s-<name>` is `heroicons:<name>-solid`, `heroicon-m-<name>` is `heroicons:<name>-20-solid` and `heroicon-c-<name>` is `heroicons:<name>-16-solid`. |
| `HtmlString` and other `Htmlable` values | Twig's `Markup`: `label()` takes a `Twig\Markup` for a label that holds HTML, as [Text](../support/text.md#writing-html-in-a-text) explains. |
| Carbon dates | PHP's `DateTimeInterface`: `minDate()` takes a `DateTimeInterface` or a string, as [Date-time picker](../forms/date-time-picker.md#setting-the-minimum-and-maximum-date) explains. |
| Filesystem disks | Flysystem storages from `league/flysystem-bundle`: `disk()` takes a storage name from `flysystem.storages`, and `sylament.default_filesystem_disk` names the default one, as [File upload](../forms/file-upload.md#choosing-the-disk) explains. |
| Laravel's `LengthAwarePaginator`, returned by a table's `records()` closure | Sylament's `Paginator`, built from one page of rows and the count across every page, as [Records](../tables/records.md#paginating-records-from-outside-doctrine) explains. |

## Names that differ

Each Sylament name replaces Filament's name on the class, component or context beside it.

### Record names in place of model names

Filament's model names become record names, as `model()` becomes `record()`, and `Eloquent` in a method name becomes `Record`.

| Filament | Sylament | On |
| --- | --- | --- |
| `$model`, `getModel()` | `$recordClass`, `getRecordClass()` | `Resource`, as [Resources](../panels/resources.md) explains |
| `$modelLabel`, `$pluralModelLabel`, `getModelLabel()`, `getPluralModelLabel()` | `$recordLabel`, `$pluralRecordLabel`, `getRecordLabel()`, `getPluralRecordLabel()` | `Resource`, as [Resources](../panels/resources.md#labeling-the-records) explains |
| `getEloquentQuery()` | `getRecordQuery()` | `Resource`, as [Resources](../panels/resources.md#scoping-the-record-query) explains |
| `getGlobalSearchEloquentQuery()` | `getGlobalSearchRecordQuery()` | `Resource`, as [Global search](../panels/global-search.md#modifying-the-search-query) explains |
| `associateRecordWithParent()` on `CreateRecord` | `attachRecordToParent()` | `Resource`, as [Nested resources](../panels/nested-resources.md#reading-the-parent-record) explains |
| `handleRecordCreation()`, which builds the record from `$data` and saves it | `makeRecord()`, which receives `$data` and builds the record the form is then mapped onto, and `handleRecordCreation()`, which saves the record it receives | `CreateRecord`, as [Create record](../panels/create-record.md#making-the-new-record) explains for `makeRecord()` and [Create record](../panels/create-record.md#handling-the-record-creation) for `handleRecordCreation()` |
| `handleRecordUpdate()`, which writes `$data` onto the record | `handleRecordUpdate()`, which saves the record the form was mapped onto | `EditRecord`, as [Edit record](../panels/edit-record.md#handling-the-record-update) explains |
| `model()` | `record()` | `Schema` and its components, as [Rendering a schema in a Live Component](../live-components/schemas.md#binding-the-schema-to-a-record) and [Component features](../schemas/components.md#binding-a-component-to-another-record) explain |
| `model()` | `recordClass()` | `Action`, as [Action features](../actions/actions.md#binding-an-action-to-a-record) explains |
| `modelLabel()`, `pluralModelLabel()` | `recordLabel()`, `pluralRecordLabel()` | `Action` and `Table`, as [Action features](../actions/actions.md#labeling-the-records) and [Table](../tables/table.md#labeling-the-records) explain |
| the `$model` closure parameter | `$recordClass` | `Action` and `ActionGroup`, as [Utility injection](../support/utility-injection.md#what-each-context-passes) lists it |
| `getDefaultActionModel()`, `getDefaultActionModelLabel()` | `getDefaultActionRecordClass()`, `getDefaultActionRecordLabel()` | a live component that hosts actions, as [Rendering actions in a Live Component](../live-components/actions.md#binding-a-record-to-the-components-actions) explains |

### Constraint names in place of rule names

Laravel's validation rules become Symfony constraints, and each name or value tied to a rule changes with them.

| Filament | Sylament | On |
| --- | --- | --- |
| `rule()`, `rules()` | `constraint()`, `constraints()` | fields, as [Validation](../forms/validation.md#adding-symfony-constraints) explains |
| `rules()` | `constraint()`, `constraints()` | editable table columns, as [Column features](../tables/columns.md#validating-an-editable-column) explains |
| `nestedRecursiveRule()`, `nestedRecursiveRules()` | `nestedRecursiveConstraint()`, `nestedRecursiveConstraints()` | fields that hold a list, as [Validation](../forms/validation.md#validating-each-value) names them |
| `validationMessages()` keys such as `'required'` and `'max'` | constraint classes such as `RequiredValue::class` and `Length::class` | fields and editable table columns, as [Validation](../forms/validation.md#changing-the-messages) explains |
| a rule name as a value of `assertHasFormErrors()` and `assertHasNoFormErrors()`, such as `['email' => 'required']` | a constraint class, such as `['email' => RequiredValue::class]`, or the message | a test of a form, as the forms package's [Testing](../forms/testing.md#asserting-validation-errors) page explains |
| `unique()` and `exists()` arguments `table:`, `column:` and `modifyRuleUsing:` | `entity:`, `property:` and `modifyQueryUsing:` | fields, as [Validation](../forms/validation.md#checking-the-database) explains |

### Names of components

A few components take the name Filament uses for the same thing elsewhere, or name an argument after what it now receives.

| Filament | Sylament | On |
| --- | --- | --- |
| `schema()` on a component that holds others, and on `Schema` | `components()` | `Section`, `Grid`, `Fieldset`, `Group`, `Flex`, a tab, a wizard step and `Repeater`, while an action's modal form keeps `schema()` |
| the `$data` closure parameter | `$state` | `Repeater`'s `mutateRelationshipDataBeforeFillUsing()`, `mutateRelationshipDataBeforeCreateUsing()` and `mutateRelationshipDataBeforeSaveUsing()`, as [Repeater](../forms/repeater.md#saving-the-items-to-a-relationship) explains |
| the `livewireComponents:` argument of `hiddenOn()` and `visibleOn()` | `hosts:` | table columns, filters and summarizers, as [Column features](../tables/columns.md#hiding-a-column), [Filters](../tables/filters.md#hiding-a-filter) and [Summaries](../tables/summaries.md#hiding-a-summary) explain |

### Names on an entry of your own

An entry of your own composes Sylament's traits where Filament has its own.

| Filament | Sylament | On |
| --- | --- | --- |
| `Filament\Infolists\Components\Concerns\HasAffixes` | `Sylament\Infolists\Components\Concerns\HasAffixActions` | an entry with actions beside its value |
| `HasColor`, `HasIcon`, `HasIconColor` and `HasTooltip` of `Filament\Infolists\Components\Concerns` | `HasStateColor`, `HasStateIcon`, `HasStateIconColor` and `HasStateTooltip` of `Sylament\Support\Components\Concerns` | an entry that decorates each of its values |

### Names on a Live Component of your own

A Live Component of your own swaps Filament's trait and interface names, and keeps a mounted action's form state in a prop of its own.

| Filament | Sylament | On |
| --- | --- | --- |
| `InteractsWithActions` (trait), `HasActions` (interface) | `HasActions` (trait), `InteractsWithActions` (interface) | a live component that hosts actions, as [Rendering actions in a Live Component](../live-components/actions.md) explains |
| `InteractsWithSchemas` (trait), `HasSchemas` (interface) | `HasSchemas` (trait), `InteractsWithSchemas` (interface) | a live component that hosts schemas, as [Rendering a schema in a Live Component](../live-components/schemas.md) explains |
| `InteractsWithTable` (trait), `HasTable` (interface) | `HasTable` (trait), `InteractsWithTable` (interface) | a live component that hosts a table, as [Rendering a table in a Live Component](../live-components/tables.md) explains |
| `mountedActions.{i}.data` | `mountedActionsData.{i}` | the live prop a mounted action's modal form binds, as [Controllers and events](../customization/javascript.md#binding-your-markup-to-sylaments-live-props) explains |

### Names on your user class

Filament's two contracts for a user keep their roles and take the toolkit's name in their method.
Laravel's contract for email verification becomes Sylament's, whose `markEmailAsVerified()` changes the object and saves nothing.

| Filament | Sylament | On |
| --- | --- | --- |
| `getFilamentName()` | `getSylamentName()` | `HasName`, as [User menu](../panels/user-menu.md#naming-the-signed-in-user) explains |
| `getFilamentAvatarUrl()` | `getSylamentAvatarUrl()` | `HasAvatar`, as [User menu](../panels/user-menu.md#setting-the-avatar) explains |
| `Illuminate\Contracts\Auth\MustVerifyEmail` | `Sylament\Panels\Models\Contracts\MustVerifyEmail` | the user class of a panel that calls `emailVerification()` |

### Names on the account pages

The account pages take Filament's names, and change the arguments where a token, an array of data or a rate-limiting exception has no counterpart.
[Account pages](../panels/account-pages.md) explains each page and the names an application writes.

| Filament | Sylament | On |
| --- | --- | --- |
| `$userModel`, `getUserModel()` | `$userClass`, `getUserClass()` | `Register` and the two password reset pages |
| `handleRegistration()`, which creates the user from `$data` | `makeUser()`, which receives `$data` and builds the user, and `handleRegistration()`, which saves the user it receives | `Register` |
| `handleRecordUpdate()`, which writes `$data` onto the user | `handleRecordUpdate()`, which saves the user the form was mapped onto | `EditProfile` |
| `getResetPasswordUrl($token, $user)` | `getResetPasswordUrl($user)` | `Panel` |
| the `$verificationSignature` argument | `$verification`, a hash of the change link's signature | `getBlockEmailChangeVerificationUrl()` on `Panel` |
| `getRateLimitedNotification($exception)` | `getRateLimitedNotification($seconds)` | the registration, password reset, email verification prompt and profile pages |
| `getSentNotification($status)` | `getSentNotification()` | `RequestPasswordReset` |

### Names in templates, stylesheets and icons

Names in templates, stylesheets and icons change where Sylament draws the thing in its own way.

| Filament | Sylament | On |
| --- | --- | --- |
| `$view` | `$template` | a component class of your own, as [Custom fields](../forms/custom-fields.md) shows, and a panel page, as [Pages](../panels/pages.md#rendering-the-page-from-a-template) explains |
| the `labelTag` argument of `wrapEmbeddedHtml()` | the `labelAsHeading` prop | the field wrapper a custom field's template opens, as [Custom fields](../forms/custom-fields.md#labeling-a-group-of-inputs) explains |
| the `restoresFocus`, `extraModalWindowAttributeBag` and `extraModalOverlayAttributeBag` props | `returnsFocus`, `extraWindowAttributes` and `extraOverlayAttributes` | the [Modal](../support/modal.md) Twig component |
| `fi-fo-field-wrp-error-list`, `fi-fo-field-wrp-error-message` | `sy-fo-field-error-list`, `sy-fo-field-error-message` | the classes of a field's validation messages, listed in [CSS classes and tokens](../customization/css.md#classes-of-the-forms-package) |
| `fi-dropdown-list-item`, `fi-dropdown-list-item-label` | `sy-dropdown-item`, `sy-dropdown-item-label` | the classes of a dropdown's item, listed in [CSS classes and tokens](../customization/css.md#classes-of-the-support-components) |
| `--font-family`, `--font-family-mono`, `--font-family-serif` | `--sy-font`, `--sy-font-mono`, `--sy-font-serif` | the CSS custom properties of the fonts, as [CSS classes and tokens](../customization/css.md#changing-the-font-families) explains |
| the `tables::empty-state` icon alias | `table.empty-state` | `TablesIconAlias::EMPTY_STATE`, as [Icons](../styling/icons.md#aliases-of-the-tables-package) lists it |
| the `x-sortable` Alpine directive, with `x-sortable-item`, `x-sortable-handle`, `x-sortable-group` and `data-sortable-animation-duration` | the `sylament--support--sortable` Stimulus controller, written with `stimulus_controller()`, with the `data-sortable-item` and `data-sortable-handle` markers and the `group` and `animationDuration` values | a sortable list of your own, as [Controllers and events](../customization/javascript.md#making-a-list-of-your-own-sortable) explains |
