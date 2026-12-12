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
  - `View\` is `Twig\`, as in `Sylament\Support\Twig\`, except for the color policies, which sit under `Colors\` (`Sylament\Support\Colors\Contracts\HasColor` is the `HasColor` of a color policy);
  - the render-hook classes keep their names under `Twig\`, so `Filament\View\PanelsRenderHook` is `Sylament\Panels\Twig\PanelsRenderHook`, which [Render hooks](../customization/render-hooks.md#panel-positions) lists;
  - `Get` and `Set`, which [Utility injection](../support/utility-injection.md#getting-another-fields-state) explains, are in `Sylament\Schemas\State\`, and the state casts in `Sylament\Schemas\State\Casts\`;
  - `ComponentManager` is in `Sylament\Support\Configuration\`;
  - `FusedGroup` belongs to the forms package, as `Sylament\Forms\Components\FusedGroup`, which [Fused group](../forms/fused-group.md) explains.
- **`make()` and most fluent methods** keep Filament's names and arguments.
- **Closure parameters** such as `$state`, `$get`, `$set`, `$record`, `$component` and `$operation` keep their names, and `$livewire` is `$liveComponent`, as [Utility injection](../support/utility-injection.md) lists them.
- **A panel** is configured in the `panel()` method of a `PanelProvider` subclass, and lists its resources and pages with `resources()` and `pages()`.
  [Resources](../panels/resources.md#adding-the-resource-to-a-panel) and [Pages](../panels/pages.md#adding-the-page-to-a-panel) explain the two methods.
- **A plugin** extends `Sylament\Panels\Plugin`, where a Filament plugin implements the interface, as [Plugins](../panels/plugins.md) explains.
  The base class provides `make()` and `get()`, so a ported plugin deletes its own.
- **Route names** start with `sylament.` where Filament's start with `filament.`, as in `sylament.admin.pages.dashboard`.
- **CSS classes** start with `sy-` where Filament's start with `fi-`, and follow the scheme [CSS classes and tokens](../customization/css.md#how-the-classes-are-named) explains.
- **CSS custom properties** start with `--sy-` where Filament's carry no prefix, so `--primary-600` is `--sy-primary-600`.
- **Browser events** take the `sy:` prefix, so `open-modal` is `sy:open-modal`, as [Controllers and events](../customization/javascript.md) explains.
  An action that dispatches an event on a click writes `data-sy-action-*` attributes where Filament writes a `wire:click` expression.

## What Symfony provides instead

Where Filament uses a Laravel package, Sylament uses its Symfony, Twig or Doctrine counterpart, or a PHP type.

| Filament | Sylament |
| --- | --- |
| Eloquent models and their query `Builder` | Entities of the [Doctrine ORM](https://www.doctrine-project.org/projects/doctrine-orm/en/current/index.html): `query()` takes a Doctrine `QueryBuilder`. A table's `modifyQueryUsing()`, which [Records](../tables/records.md#modifying-the-query) explains, and the `modifyQueryUsing:` closure of `unique()`, `exists()` and `Select::relationship()` receive one. |
| Livewire components | [Symfony UX Live Components](https://symfony.com/bundles/ux-live-component): a panel page is a live component marked `#[AsLiveComponent]`, which [Pages](../panels/pages.md) explains. `getLivewire()` is `getLiveComponent()`, and the `Livewire` schema component is `LiveComponent`, which [Live component](../schemas/live-component.md) explains. `getSubmitFormLivewireMethodName()` is `getSubmitFormLiveComponentMethodName()`, as [Create record](../panels/create-record.md#changing-the-forms-buttons) explains. The `livewireProperty()` of `Tabs` is `liveComponentProperty()`, which [Tabs](../schemas/tabs.md#binding-the-active-tab-to-a-live-component-property) explains. The `notifications` component is the `<twig:SylamentNotifications:Notifications />` Twig component, which its `alignment` and `verticalAlignment` props place, as [Notification](../notifications/notification.md#showing-notifications-on-a-page) explains. |
| Blade views | [Twig](https://twig.symfony.com/doc/3.x/) templates: `view()` is `template()` and `viewData()` is `templateData()`, which [Custom fields](../forms/custom-fields.md#rendering-a-template-as-a-field) explains, and `modalContent()`, which [Modals](../actions/modals.md#adding-content-to-the-modal) explains, takes `template('posts/preview.html.twig')` from `Sylament\Support` in place of `view()`, which [Text](../support/text.md#rendering-a-template-as-a-text) explains. |
| Publishing Filament's Blade views to edit them | A template in your application's `templates/bundles/` folder that extends the shipped one and overrides one of its blocks, as [Templates](../customization/templates.md#overriding-one-block-of-a-template) explains. |
| Alpine.js | [Stimulus](https://stimulus.hotwired.dev/) controllers in place of `x-data` and `x-on:`. A custom field's template wires up its controller with [StimulusBundle](https://symfony.com/bundles/StimulusBundle)'s Twig helpers, as [Custom fields](../forms/custom-fields.md#building-the-inputs-attributes) shows. |
| Laravel validation rules | Constraints of the Symfony [Validation](https://symfony.com/doc/current/validation.html) component: `constraints([new Length(max: 255)])` in place of `rules(['max:255'])`. |
| `__()` and the `lang/` files | Symfony [Translations](https://symfony.com/doc/current/translation.html): `t()` in place of `__()`, returning the `TranslatableMessage` a label takes, as [Text](../support/text.md#translating-a-text) explains. Each package keeps its messages in a domain of its own (`sylament-actions`), keyed as Filament's language files nest them, as [Translations](../customization/translations.md#domains-of-sylaments-texts) lists. |
| Service providers and `app()` | The [Service Container](https://symfony.com/doc/current/service_container.html): panel providers, resources, pages and relation managers, which [Relation managers](../panels/relation-managers.md) explains, are services that autoconfiguration registers. A resource's `form()` and `table()` are instance methods, so they can use what its constructor receives. |
| `configureUsing()` in a service provider's `boot()` | A service implementing `ConfiguresDefaults`, whose `configureDefaults()` runs once per kernel boot, as [Global settings](../support/global-settings.md) explains. |
| `app()->bind()` of a component class, and a macro on it | `#[AsDecorator(decorates: Action::class)]` on a subclass, which every `Action::make()` then returns, as [Overriding a component](../customization/components.md#replacing-a-component-everywhere) explains. A macro becomes a method of that subclass. |
| Rebinding the `LoadingIndicator` contract | `#[AsAlias(LoadingIndicator::class)]` on a class of your own that implements it, as [Overriding a component](../customization/components.md#replacing-the-loading-indicator) explains. |
| The `FilamentColor`, `FilamentIcon` and `FilamentAsset` facades | Configuration: `sylament.colors`, `sylament.icons` and `sylament.stylesheets`, or the `ColorManager` and `IconManager` services, as [Colors](../styling/colors.md#changing-the-colors), [Icons](../styling/icons.md#replacing-sylaments-icons) and [Themes](../styling/themes.md#adding-a-stylesheet) explain. |
| `FilamentView::registerRenderHook()` in a service provider | A class that extends `RenderHookProvider`, whose `renderHooks()` registers each hook, as [Render hooks](../customization/render-hooks.md#registering-a-hook-on-every-page) explains, or a panel's `renderHook()` for that panel alone. |
| `FilamentView::renderHook()` in a Blade view | `sy_render_hook()` in a Twig template, as [Render hooks](../customization/render-hooks.md#rendering-a-hook-position-in-your-own-template) explains. |
| Vite | [AssetMapper](https://symfony.com/doc/current/frontend/asset_mapper.html) and a Tailwind CLI: `theme()` takes the compiled theme's AssetMapper path, as [Themes](../styling/themes.md) explains. |
| Blade components such as `<x-filament::button>` | [Twig components](https://symfony.com/bundles/ux-twig-component/current/index.html) of the support package, such as `<twig:SylamentSupport:Button>`, as [Button](../support/button.md) shows: a prop is written in camelCase (`iconPosition`), and a nested name becomes one name: `<x-filament::input.wrapper>` is `<twig:SylamentSupport:InputWrapper>`, the [Input wrapper](../support/input-wrapper.md), and `<x-filament::dropdown.list.item>` is `<twig:SylamentSupport:DropdownItem>`. |
| `<x-filament-actions::modals />` and an action echoed in Blade, such as `{{ $this->deleteAction }}` | `<twig:SylamentActions:Modals />` and `{{ sy_render_action('delete') }}` in the Live Component's Twig template, as [Rendering actions in a Live Component](../live-components/actions.md#rendering-an-action-in-the-template) explains. |
| `$wire.mountAction('publish')` in an Alpine expression | `live_action('mountAction', {name: 'publish'})` of Symfony UX Live Components on an element of your markup, as [Controllers and events](../customization/javascript.md#calling-sylaments-live-actions-from-your-markup) explains. |
| Blade Icons | [Symfony UX Icons](https://symfony.com/bundles/ux-icons): an icon is an Iconify name, such as `heroicons:envelope`, as [Icons](../styling/icons.md#naming-an-icon) explains. |
| `HtmlString` and other `Htmlable` values | Twig's `Markup`: `label()` takes a `Twig\Markup` for a label that holds HTML, as [Text](../support/text.md#writing-html-in-a-text) explains. |
| Carbon dates | PHP's `DateTimeInterface`: `minDate()` takes a `DateTimeInterface` or a string, as [Date-time picker](../forms/date-time-picker.md#setting-the-minimum-and-maximum-date) explains. |
| Filesystem disks | Flysystem storages from `league/flysystem-bundle`: `disk()` takes a storage name from `flysystem.storages`, and `sylament.default_filesystem_disk` names the default one, as [File upload](../forms/file-upload.md#choosing-the-disk) explains. |

## Names that differ

Each name in the table replaces Filament's name on the classes it lists.

| Filament | Sylament | On |
| --- | --- | --- |
| `InteractsWithActions` (trait), `HasActions` (interface) | `HasActions` (trait), `InteractsWithActions` (interface) | a live component that hosts actions, as [Rendering actions in a Live Component](../live-components/actions.md) explains |
| `InteractsWithSchemas` (trait), `HasSchemas` (interface) | `HasSchemas` (trait), `InteractsWithSchemas` (interface) | a live component that hosts schemas |
| `InteractsWithTable` (trait), `HasTable` (interface) | `HasTable` (trait), `InteractsWithTable` (interface) | a live component that hosts a table, as [Rendering a table in a Live Component](../live-components/tables.md) explains |
| `rule()`, `rules()` | `constraint()`, `constraints()` | fields |
| `rules()` | `constraints()` | editable table columns, as [Column features](../tables/columns.md#validating-an-editable-column) explains |
| `nestedRecursiveRule()`, `nestedRecursiveRules()` | `nestedRecursiveConstraint()`, `nestedRecursiveConstraints()` | fields that hold a list, as [Validation](../forms/validation.md#validating-each-value) names them |
| `validationMessages()` keys such as `'required'` and `'max'` | constraint classes such as `RequiredValue::class` and `Length::class` | fields and editable table columns |
| `unique()` and `exists()` arguments `table:`, `column:` and `modifyRuleUsing:` | `entity:`, `property:` and `modifyQueryUsing:` | fields |
| `model()` | `record()` | `Schema` and its components, as [Rendering a schema in a Live Component](../live-components/schemas.md#binding-the-schema-to-a-record) and [Component features](../schemas/components.md#binding-a-component-to-another-record) explain |
| `model()` | `recordClass()` | `Action`, as [Action features](../actions/actions.md#binding-an-action-to-a-record) explains |
| `modelLabel()`, `pluralModelLabel()` | `recordLabel()`, `pluralRecordLabel()` | `Action` and `Table`, as [Action features](../actions/actions.md#labeling-the-records) and [Table](../tables/table.md#labeling-the-records) explain |
| the `$model` closure parameter | `$recordClass` | `Action` and `ActionGroup` |
| the `$data` closure parameter | `$state` | `Repeater`'s `mutateRelationshipDataBeforeFillUsing()`, `mutateRelationshipDataBeforeCreateUsing()` and `mutateRelationshipDataBeforeSaveUsing()`, as [Repeater](../forms/repeater.md#saving-the-items-to-a-relationship) explains |
| `$model`, `$modelLabel`, `$pluralModelLabel` | `$recordClass`, `$recordLabel`, `$pluralRecordLabel` | `Resource`, as [Resources](../panels/resources.md) explains for the record class and [Resources](../panels/resources.md#labeling-the-records) for the labels |
| `getModelLabel()`, `getPluralModelLabel()` | `getRecordLabel()`, `getPluralRecordLabel()` | `Resource` |
| `getEloquentQuery()` | `getRecordQuery()` | `Resource`, as [Resources](../panels/resources.md#scoping-the-record-query) explains |
| `getGlobalSearchEloquentQuery()` | `getGlobalSearchRecordQuery()` | `Resource`, as [Global search](../panels/global-search.md#modifying-the-search-query) explains |
| `associateRecordWithParent()` on `CreateRecord` | `attachRecordToParent()` | `Resource`, as [Nested resources](../panels/nested-resources.md#reading-the-parent-record) explains |
| `handleRecordCreation()`, which builds the record from `$data` and saves it | `makeRecord()`, which receives `$data` and builds the record the form is then mapped onto, and `handleRecordCreation()`, which saves the record it receives | `CreateRecord`, as [Create record](../panels/create-record.md#making-the-new-record) explains |
| the `livewireComponents:` argument of `hiddenOn()` and `visibleOn()` | `hosts:` | table columns, filters and summarizers, as [Column features](../tables/columns.md#hiding-a-column), [Filters](../tables/filters.md#hiding-a-filter) and [Summaries](../tables/summaries.md#hiding-a-summary) explain |
| `formBefore()` | `contentBefore()` | `Section`, as [Section](../schemas/section.md#making-an-aside-section) explains |
| the `restoresFocus`, `extraModalWindowAttributeBag` and `extraModalOverlayAttributeBag` props | `returnsFocus`, `extraWindowAttributes` and `extraOverlayAttributes` | the [Modal](../support/modal.md) Twig component |
| `$view`, `$defaultView` | `$template`, `$defaultTemplate` | a component class, while a panel page has `$template` alone, as [Pages](../panels/pages.md#rendering-the-page-from-a-template) explains |
| the `labelTag` argument of `wrapEmbeddedHtml()` | the `labelAsHeading` prop | the field wrapper a custom field's template opens, as [Custom fields](../forms/custom-fields.md#labeling-a-group-of-inputs) explains |
| `--font-family`, `--font-family-mono`, `--font-family-serif` | `--sy-font`, `--sy-font-mono`, `--sy-font-serif` | the CSS custom properties of the fonts, as [CSS classes and tokens](../customization/css.md#changing-the-font-families) explains |
| `fi-fo-field-wrp-error-list`, `fi-fo-field-wrp-error-message` | `sy-fo-field-error-list`, `sy-fo-field-error-message` | the classes of a field's validation messages |
| `fi-dropdown-list-item`, `fi-dropdown-list-item-label` | `sy-dropdown-item`, `sy-dropdown-item-label` | the classes of a dropdown's item |
| `mountedActions.{i}.data` | `mountedActionsData.{i}` | the live prop a mounted action's modal form binds, as [Controllers and events](../customization/javascript.md#binding-your-markup-to-sylaments-live-props) explains |
