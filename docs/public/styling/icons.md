---
title: Icons
description: Give components icons from any icon set, and replace the icons Sylament draws.
---

A component that shows an icon takes the icon's name through `icon()`.
The support package (`sylament/support`) draws it with [Symfony UX Icons](https://symfony.com/bundles/ux-icons/current/index.html).

The name joins an icon set's prefix and the icon's name in that set, as UX Icons spells it.
The example gives an edit action Heroicons' pencil icon.

<Example name="styling/icons/action" />

## Naming an icon

`icon()` gives an icon to an action, an [Action group](../actions/action-group.md), a [Notification](../notifications/notification.md#changing-the-icon) and a [Section](../schemas/section.md).
It also gives one to a tab of [Tabs](../schemas/tabs.md#adding-an-icon-to-a-tab), and to a relation manager group, as [Relation managers](../panels/relation-managers.md#grouping-relation-managers-in-one-tab) explains.
A panel's navigation item takes one, as [Navigation](../panels/navigation.md#adding-links-to-the-navigation) explains, and so does a navigation group, as [Navigation](../panels/navigation.md#ordering-and-labeling-the-groups) explains.
[Action features](../actions/actions.md#drawing-the-action-as-a-button-or-a-link) explains the icon button, an action that draws only its icon.
An action can also draw an icon only in a table, as [Action features](../actions/actions.md#drawing-an-icon-only-in-a-table) explains.

An icon name is `<set>:<icon>`, such as `heroicons:calendar`, from any set [Iconify](https://icon-sets.iconify.design/) publishes.
Heroicons, the set Sylament draws its own icons from, names each icon in four variants.
`heroicons:calendar` is the 24-pixel outline and `heroicons:calendar-solid` the 24-pixel solid, `heroicons:calendar-20-solid` the 20-pixel solid and `heroicons:calendar-16-solid` the 16-pixel solid.
A name holding a `/`, such as `/images/logo.svg`, is read as the path of an image, which the icon draws in its place.
The image is marked decorative unless it is given an `alt`, `aria-label` or `aria-labelledby` attribute.
The example gives a section's heading a calendar icon.

<Example name="styling/icons/section" />

`icon()` also takes a case of a backed enum, whose value is then the name, and a Twig `Markup` holding an SVG.
A `Template` renders a Twig template into the icon, as [Text](../support/text.md#rendering-a-template-as-a-text) explains.

## Using icons from another set

UX Icons draws an icon from your application's `assets/icons/` directory, and by default fetches one it lacks from Iconify when the page renders.

Import an icon into `assets/icons/` and commit it, so production draws it without a request to Iconify:

```console
php bin/console ux:icons:import lucide:archive
```

Run `ux:icons:lock` to import at once every icon your Twig templates name that `assets/icons/` lacks.
It also imports the icons Sylament's own components draw, and those `sylament.icons` and a panel's `icons()` name:

```console
php bin/console ux:icons:lock
```

An icon that only your PHP code names is one `ux:icons:lock` does not find, so import it with `ux:icons:import`.

The example draws an archive action's icon from the Lucide set.

<Example name="styling/icons/other-set" />

## Sizing an icon

`iconSize()` sets the size of the icon of an action and a section.

It takes a case of `Sylament\Support\Enums\IconSize`: `ExtraSmall`, `Small`, `Medium`, `Large`, `ExtraLarge` and `TwoExtraLarge`, or their values `'xs'` to `'2xl'`.
A section draws its icon large by default, and the example draws it small.

<Example name="styling/icons/size" />

## Coloring an icon

`iconColor()` colors the icon of a notification and a section, with a color name, a palette constant or a shade map, as [Colors](colors.md#what-a-color-can-be) describes.
The example paints a section's icon amber, the palette named `warning`.

<Example name="styling/icons/color" />

## Positioning an icon

`iconPosition()` puts the icon of an action, a tab or a relation manager group before or after its label.
It takes `IconPosition::Before`, the default, or `IconPosition::After`, from `Sylament\Support\Enums\IconPosition`.
The example puts a next action's arrow after its label.

<Example name="styling/icons/position" />

## Replacing Sylament's icons

Most icons Sylament draws by default have an alias, such as `modal.close-button`, and naming another icon for the alias replaces it.

Set the aliases you want to change under `sylament.icons`, and every page of the application draws the new icons:

```yaml
# config/packages/sylament.yaml
sylament:
    icons:
        modal.close-button: 'lucide:x'
        section.collapse-button: 'lucide:chevron-up'
```

`icons()` in the `panel()` method of a panel provider, which [Panel](../panels/panel.md) explains, replaces aliases for that panel's pages, and wins over `sylament.icons` there.
The example gives the studio panel's modals a Lucide close icon.

<Example name="styling/icons/panel" no-preview />

Each package declares its aliases as constants of a class named after it, so PHP code can name an alias by its constant.

| Method | What it does |
| --- | --- |
| `register()` | Replaces aliases from code, as `sylament.icons` does from configuration, on the `IconManager` service your class takes in its constructor, a later registration of an alias winning |

### Aliases of the panels package

`Sylament\Panels\Twig\PanelsIconAlias` holds the panels package's aliases.

| Alias | Constant |
| --- | --- |
| `global-search.field` | `PanelsIconAlias::GLOBAL_SEARCH_FIELD` |
| `pages.dashboard.navigation-item` | `PanelsIconAlias::PAGES_DASHBOARD_NAVIGATION_ITEM` |
| `pages.password-reset.request-password-reset.actions.login` | `PanelsIconAlias::AUTH_PASSWORD_RESET_REQUEST_ACTIONS_LOGIN` |
| `pages.password-reset.request-password-reset.actions.login.rtl` | `PanelsIconAlias::AUTH_PASSWORD_RESET_REQUEST_ACTIONS_LOGIN_RTL` |
| `resources.pages.edit-record.navigation-item` | `PanelsIconAlias::RESOURCES_PAGES_EDIT_RECORD_NAVIGATION_ITEM` |
| `resources.pages.manage-related-records.navigation-item` | `PanelsIconAlias::RESOURCES_PAGES_MANAGE_RELATED_RECORDS_NAVIGATION_ITEM` |
| `sidebar.collapse-button` | `PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON` |
| `sidebar.expand-button` | `PanelsIconAlias::SIDEBAR_EXPAND_BUTTON` |
| `sidebar.group.collapse-button` | `PanelsIconAlias::SIDEBAR_GROUP_COLLAPSE_BUTTON` |
| `sub-navigation.mobile-menu.button` | `PanelsIconAlias::SUB_NAVIGATION_MOBILE_MENU_BUTTON` |
| `theme-switcher.dark-button` | `PanelsIconAlias::THEME_SWITCHER_DARK_BUTTON` |
| `theme-switcher.light-button` | `PanelsIconAlias::THEME_SWITCHER_LIGHT_BUTTON` |
| `theme-switcher.system-button` | `PanelsIconAlias::THEME_SWITCHER_SYSTEM_BUTTON` |
| `topbar.group.toggle-button` | `PanelsIconAlias::TOPBAR_GROUP_TOGGLE_BUTTON` |
| `topbar.open-sidebar-button` | `PanelsIconAlias::TOPBAR_OPEN_SIDEBAR_BUTTON` |
| `user-menu.logout-button` | `PanelsIconAlias::USER_MENU_LOGOUT_BUTTON` |
| `user-menu.profile-item` | `PanelsIconAlias::USER_MENU_PROFILE_ITEM` |
| `user-menu.trigger` | `PanelsIconAlias::USER_MENU_TRIGGER` |

### Aliases of the forms package

`Sylament\Forms\Twig\FormsIconAlias` holds the forms package's aliases.

| Alias | Constant |
| --- | --- |
| `components.checkbox-list.search-field` | `FormsIconAlias::COMPONENTS_CHECKBOX_LIST_SEARCH_FIELD` |
| `components.file-upload.editor.actions.drag-crop` | `FormsIconAlias::COMPONENTS_FILE_UPLOAD_EDITOR_ACTIONS_DRAG_CROP` |
| `components.file-upload.editor.actions.drag-move` | `FormsIconAlias::COMPONENTS_FILE_UPLOAD_EDITOR_ACTIONS_DRAG_MOVE` |
| `components.file-upload.editor.actions.flip-horizontal` | `FormsIconAlias::COMPONENTS_FILE_UPLOAD_EDITOR_ACTIONS_FLIP_HORIZONTAL` |
| `components.file-upload.editor.actions.flip-vertical` | `FormsIconAlias::COMPONENTS_FILE_UPLOAD_EDITOR_ACTIONS_FLIP_VERTICAL` |
| `components.file-upload.editor.actions.move-down` | `FormsIconAlias::COMPONENTS_FILE_UPLOAD_EDITOR_ACTIONS_MOVE_DOWN` |
| `components.file-upload.editor.actions.move-left` | `FormsIconAlias::COMPONENTS_FILE_UPLOAD_EDITOR_ACTIONS_MOVE_LEFT` |
| `components.file-upload.editor.actions.move-right` | `FormsIconAlias::COMPONENTS_FILE_UPLOAD_EDITOR_ACTIONS_MOVE_RIGHT` |
| `components.file-upload.editor.actions.move-up` | `FormsIconAlias::COMPONENTS_FILE_UPLOAD_EDITOR_ACTIONS_MOVE_UP` |
| `components.file-upload.editor.actions.rotate-left` | `FormsIconAlias::COMPONENTS_FILE_UPLOAD_EDITOR_ACTIONS_ROTATE_LEFT` |
| `components.file-upload.editor.actions.rotate-right` | `FormsIconAlias::COMPONENTS_FILE_UPLOAD_EDITOR_ACTIONS_ROTATE_RIGHT` |
| `components.file-upload.editor.actions.zoom-100` | `FormsIconAlias::COMPONENTS_FILE_UPLOAD_EDITOR_ACTIONS_ZOOM_100` |
| `components.file-upload.editor.actions.zoom-in` | `FormsIconAlias::COMPONENTS_FILE_UPLOAD_EDITOR_ACTIONS_ZOOM_IN` |
| `components.file-upload.editor.actions.zoom-out` | `FormsIconAlias::COMPONENTS_FILE_UPLOAD_EDITOR_ACTIONS_ZOOM_OUT` |
| `components.key-value.actions.delete` | `FormsIconAlias::COMPONENTS_KEY_VALUE_ACTIONS_DELETE` |
| `components.key-value.actions.reorder` | `FormsIconAlias::COMPONENTS_KEY_VALUE_ACTIONS_REORDER` |
| `components.repeater.actions.clone` | `FormsIconAlias::COMPONENTS_REPEATER_ACTIONS_CLONE` |
| `components.repeater.actions.collapse` | `FormsIconAlias::COMPONENTS_REPEATER_ACTIONS_COLLAPSE` |
| `components.repeater.actions.delete` | `FormsIconAlias::COMPONENTS_REPEATER_ACTIONS_DELETE` |
| `components.repeater.actions.expand` | `FormsIconAlias::COMPONENTS_REPEATER_ACTIONS_EXPAND` |
| `components.repeater.actions.move-down` | `FormsIconAlias::COMPONENTS_REPEATER_ACTIONS_MOVE_DOWN` |
| `components.repeater.actions.move-up` | `FormsIconAlias::COMPONENTS_REPEATER_ACTIONS_MOVE_UP` |
| `components.repeater.actions.reorder` | `FormsIconAlias::COMPONENTS_REPEATER_ACTIONS_REORDER` |
| `components.select.actions.create-option` | `FormsIconAlias::COMPONENTS_SELECT_ACTIONS_CREATE_OPTION` |
| `components.select.actions.edit-option` | `FormsIconAlias::COMPONENTS_SELECT_ACTIONS_EDIT_OPTION` |
| `components.text-input.actions.copy` | `FormsIconAlias::COMPONENTS_TEXT_INPUT_ACTIONS_COPY` |
| `components.text-input.actions.hide-password` | `FormsIconAlias::COMPONENTS_TEXT_INPUT_ACTIONS_HIDE_PASSWORD` |
| `components.text-input.actions.show-password` | `FormsIconAlias::COMPONENTS_TEXT_INPUT_ACTIONS_SHOW_PASSWORD` |
| `components.toggle-buttons.boolean.false` | `FormsIconAlias::COMPONENTS_TOGGLE_BUTTONS_BOOLEAN_FALSE` |
| `components.toggle-buttons.boolean.true` | `FormsIconAlias::COMPONENTS_TOGGLE_BUTTONS_BOOLEAN_TRUE` |

### Aliases of the tables package

`Sylament\Tables\Twig\TablesIconAlias` holds the tables package's aliases.

| Alias | Constant |
| --- | --- |
| `actions.column-manager` | `TablesIconAlias::ACTIONS_COLUMN_MANAGER` |
| `actions.disable-reordering` | `TablesIconAlias::ACTIONS_DISABLE_REORDERING` |
| `actions.enable-reordering` | `TablesIconAlias::ACTIONS_ENABLE_REORDERING` |
| `actions.filter` | `TablesIconAlias::ACTIONS_FILTER` |
| `actions.group` | `TablesIconAlias::ACTIONS_GROUP` |
| `columns.icon-column.false` | `TablesIconAlias::COLUMNS_ICON_COLUMN_FALSE` |
| `columns.icon-column.true` | `TablesIconAlias::COLUMNS_ICON_COLUMN_TRUE` |
| `table.empty-state` | `TablesIconAlias::EMPTY_STATE` |
| `filters.remove-all-button` | `TablesIconAlias::FILTERS_REMOVE_ALL_BUTTON` |
| `grouping.collapse-button` | `TablesIconAlias::GROUPING_COLLAPSE_BUTTON` |
| `header-cell.sort-asc-button` | `TablesIconAlias::HEADER_CELL_SORT_ASC_BUTTON` |
| `header-cell.sort-button` | `TablesIconAlias::HEADER_CELL_SORT_BUTTON` |
| `header-cell.sort-desc-button` | `TablesIconAlias::HEADER_CELL_SORT_DESC_BUTTON` |
| `reorder.handle` | `TablesIconAlias::REORDER_HANDLE` |
| `search-field` | `TablesIconAlias::SEARCH_FIELD` |

### Aliases of the infolists package

`Sylament\Infolists\Twig\InfolistsIconAlias` holds the infolists package's aliases.

| Alias | Constant |
| --- | --- |
| `components.icon-entry.false` | `InfolistsIconAlias::COMPONENTS_ICON_ENTRY_FALSE` |
| `components.icon-entry.true` | `InfolistsIconAlias::COMPONENTS_ICON_ENTRY_TRUE` |

### Aliases of the schemas package

`Sylament\Schemas\Twig\SchemasIconAlias` holds the schemas package's aliases.

| Alias | Constant |
| --- | --- |
| `components.tabs.dropdown-trigger-button` | `SchemasIconAlias::COMPONENTS_TABS_DROPDOWN_TRIGGER_BUTTON` |
| `components.tabs.more-tabs-button` | `SchemasIconAlias::COMPONENTS_TABS_MORE_TABS_BUTTON` |
| `components.wizard.completed-step` | `SchemasIconAlias::COMPONENTS_WIZARD_COMPLETED_STEP` |

### Aliases of the actions package

`Sylament\Actions\Twig\ActionsIconAlias` holds the actions package's aliases.

| Alias | Constant |
| --- | --- |
| `action-group` | `ActionsIconAlias::ACTION_GROUP` |
| `create-action.grouped` | `ActionsIconAlias::CREATE_ACTION_GROUPED` |
| `delete-action` | `ActionsIconAlias::DELETE_ACTION` |
| `delete-action.grouped` | `ActionsIconAlias::DELETE_ACTION_GROUPED` |
| `detach-action` | `ActionsIconAlias::DETACH_ACTION` |
| `detach-action.modal` | `ActionsIconAlias::DETACH_ACTION_MODAL` |
| `dissociate-action` | `ActionsIconAlias::DISSOCIATE_ACTION` |
| `dissociate-action.modal` | `ActionsIconAlias::DISSOCIATE_ACTION_MODAL` |
| `edit-action` | `ActionsIconAlias::EDIT_ACTION` |
| `edit-action.grouped` | `ActionsIconAlias::EDIT_ACTION_GROUPED` |
| `modal.confirmation` | `ActionsIconAlias::MODAL_CONFIRMATION` |
| `replicate-action` | `ActionsIconAlias::REPLICATE_ACTION` |
| `replicate-action.grouped` | `ActionsIconAlias::REPLICATE_ACTION_GROUPED` |
| `view-action` | `ActionsIconAlias::VIEW_ACTION` |
| `view-action.grouped` | `ActionsIconAlias::VIEW_ACTION_GROUPED` |

### Aliases of the notifications package

`Sylament\Notifications\Twig\NotificationsIconAlias` holds the notifications package's aliases.

| Alias | Constant |
| --- | --- |
| `notification.close-button` | `NotificationsIconAlias::NOTIFICATION_CLOSE_BUTTON` |
| `notification.danger` | `NotificationsIconAlias::NOTIFICATION_DANGER` |
| `notification.info` | `NotificationsIconAlias::NOTIFICATION_INFO` |
| `notification.success` | `NotificationsIconAlias::NOTIFICATION_SUCCESS` |
| `notification.warning` | `NotificationsIconAlias::NOTIFICATION_WARNING` |

### Aliases of the support package

`Sylament\Support\Twig\SupportIconAlias` holds the support package's aliases.

| Alias | Constant |
| --- | --- |
| `breadcrumbs.separator` | `SupportIconAlias::BREADCRUMBS_SEPARATOR` |
| `breadcrumbs.separator.rtl` | `SupportIconAlias::BREADCRUMBS_SEPARATOR_RTL` |
| `modal.close-button` | `SupportIconAlias::MODAL_CLOSE_BUTTON` |
| `pagination.first-button` | `SupportIconAlias::PAGINATION_FIRST_BUTTON` |
| `pagination.last-button` | `SupportIconAlias::PAGINATION_LAST_BUTTON` |
| `pagination.next-button` | `SupportIconAlias::PAGINATION_NEXT_BUTTON` |
| `pagination.previous-button` | `SupportIconAlias::PAGINATION_PREVIOUS_BUTTON` |
| `section.collapse-button` | `SupportIconAlias::SECTION_COLLAPSE_BUTTON` |
| `theme-switcher.dark-button` | `SupportIconAlias::THEME_SWITCHER_DARK_BUTTON` |
| `theme-switcher.light-button` | `SupportIconAlias::THEME_SWITCHER_LIGHT_BUTTON` |
| `theme-switcher.system-button` | `SupportIconAlias::THEME_SWITCHER_SYSTEM_BUTTON` |

## Drawing an icon in a template

`<twig:SylamentSupport:Icon>` draws an icon in a Twig template of your own, by its name in `icon` and at the size in `size`, from `'xs'` to `'2xl'`.

With `alias`, the tag draws the icon replacing that alias, and the icon in `icon` when nothing replaces it.
Every other attribute you give the tag lands on the icon's element.
The example draws a large calendar icon, then the icon of the modals' close button.

<Example name="styling/icons/template" />

`sy_generate_icon_html()` returns the HTML that the tag prints, as a value a template can keep in a variable and test before it prints it.
It takes `icon`, `alias`, `attributes` and `size`, in that order: the tag's props, and a map of the attributes the icon's element takes.
It returns `null` when `icon` is blank and nothing replaces `alias`.
The example draws the large calendar icon with the function.

<Example name="styling/icons/generate-icon-html" />

## Giving an icon enum a glyph per size

An enum whose cases name icons can implement `ScalableIcon`, and its `getIconForSize()` then returns the icon name for the size a component draws it at.

Every component that draws an icon asks a `ScalableIcon` case for the name at the size it draws the icon.
The example draws an edit action's small icon from Heroicons' 16-pixel set, and every larger size from the outline set.

<Example name="styling/icons/scalable" />
