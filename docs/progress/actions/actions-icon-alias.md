---
description: The overridable icon aliases the actions package exposes, ported from Filament's `View\ActionsIconAlias`, and where each one resolves.
ports:
  - vendor/filament/actions/src/View/ActionsIconAlias.php
owns:
  - packages/actions/src/Twig/ActionsIconAlias.php
---
# ActionsIconAlias (actions)

[`Sylament\Actions\Twig\ActionsIconAlias`](../../../packages/actions/src/Twig/ActionsIconAlias.php) holds the overridable icon slots the actions package exposes, ported from Filament's [`View\ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) (the `View\` → `Twig\` segment is the systematic Blade → Twig translation, recorded in [translations.md](../translations.md#namespace-segments)).

An alias is a name an application registers an icon for under [`sylament.icons`](../support/icon-manager.md), or a panel registers through `Panel::icons()`; the panel's icon wins for the alias while its pages render.
It does nothing until something resolves it, which here is each action's `setUp()` and two render-time reads, through the `resolveIcon()` of support's [`HasIconManager`](../support/icon-manager.md#a-component-resolves-its-icons-through-one-trait-and-fails-loudly-without-the-manager), so each constant lands with the code that reads it.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`ACTION_GROUP`](../../../packages/actions/src/Twig/ActionsIconAlias.php) | [`ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) | done | — | [renames](../renames.md#icon-alias-values-drop-filaments-package-prefix) · [semantics](#the-group-trigger-and-the-confirmation-modal-resolve-their-alias-at-render) |
| [`CREATE_ACTION_GROUPED`](../../../packages/actions/src/Twig/ActionsIconAlias.php) | [`ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) | done | — | [renames](../renames.md#icon-alias-values-drop-filaments-package-prefix) · [semantics](#an-action-resolves-its-aliases-when-it-is-built) |
| [`DELETE_ACTION`](../../../packages/actions/src/Twig/ActionsIconAlias.php) | [`ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) | done | — | [renames](../renames.md#icon-alias-values-drop-filaments-package-prefix) · [semantics](#an-action-resolves-its-aliases-when-it-is-built) |
| [`DETACH_ACTION`](../../../packages/actions/src/Twig/ActionsIconAlias.php) | [`ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) | done | — | [renames](../renames.md#icon-alias-values-drop-filaments-package-prefix) · [semantics](#an-action-resolves-its-aliases-when-it-is-built) |
| [`DETACH_ACTION_MODAL`](../../../packages/actions/src/Twig/ActionsIconAlias.php) | [`ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) | done | — | [renames](../renames.md#icon-alias-values-drop-filaments-package-prefix) · [semantics](#an-action-resolves-its-aliases-when-it-is-built) |
| [`DISSOCIATE_ACTION`](../../../packages/actions/src/Twig/ActionsIconAlias.php) | [`ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) | done | — | [renames](../renames.md#icon-alias-values-drop-filaments-package-prefix) · [semantics](#an-action-resolves-its-aliases-when-it-is-built) |
| [`DISSOCIATE_ACTION_MODAL`](../../../packages/actions/src/Twig/ActionsIconAlias.php) | [`ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) | done | — | [renames](../renames.md#icon-alias-values-drop-filaments-package-prefix) · [semantics](#an-action-resolves-its-aliases-when-it-is-built) |
| [`EDIT_ACTION`](../../../packages/actions/src/Twig/ActionsIconAlias.php) | [`ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) | done | — | [renames](../renames.md#icon-alias-values-drop-filaments-package-prefix) · [semantics](#an-action-resolves-its-aliases-when-it-is-built) |
| [`MODAL_CONFIRMATION`](../../../packages/actions/src/Twig/ActionsIconAlias.php) | [`ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) | done | — | [renames](../renames.md#icon-alias-values-drop-filaments-package-prefix) · [semantics](#the-group-trigger-and-the-confirmation-modal-resolve-their-alias-at-render) |
| [`REPLICATE_ACTION`](../../../packages/actions/src/Twig/ActionsIconAlias.php) | [`ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) | done | — | [renames](../renames.md#icon-alias-values-drop-filaments-package-prefix) · [semantics](#an-action-resolves-its-aliases-when-it-is-built) |
| [`REPLICATE_ACTION_GROUPED`](../../../packages/actions/src/Twig/ActionsIconAlias.php) | [`ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) | done | — | [renames](../renames.md#icon-alias-values-drop-filaments-package-prefix) · [semantics](#an-action-resolves-its-aliases-when-it-is-built) · [diverges](#the-grouped-aliases-of-the-view-and-replicate-actions-draw-only-while-the-plain-icon-is-null) |
| [`VIEW_ACTION`](../../../packages/actions/src/Twig/ActionsIconAlias.php) | [`ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) | done | — | [renames](../renames.md#icon-alias-values-drop-filaments-package-prefix) · [semantics](#an-action-resolves-its-aliases-when-it-is-built) |
| [`VIEW_ACTION_GROUPED`](../../../packages/actions/src/Twig/ActionsIconAlias.php) | [`ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) | done | — | [renames](../renames.md#icon-alias-values-drop-filaments-package-prefix) · [semantics](#an-action-resolves-its-aliases-when-it-is-built) · [diverges](#the-grouped-aliases-of-the-view-and-replicate-actions-draw-only-while-the-plain-icon-is-null) |
| `DELETE_ACTION_GROUPED`, `EDIT_ACTION_GROUPED` | [`ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) | todo | — | [detail](#the-eleven-constants-nothing-reads-wait-for-their-readers) |
| `DELETE_ACTION_MODAL` | [`ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) | todo | — | [detail](#the-eleven-constants-nothing-reads-wait-for-their-readers) · [delete-action.md](delete-action.md#the-confirmation-chrome-is-left-to-the-defaults) |
| `EXPORT_ACTION_GROUPED`, `IMPORT_ACTION_GROUPED` | [`ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) | todo | — | [detail](#the-eleven-constants-nothing-reads-wait-for-their-readers) |
| `FORCE_DELETE_ACTION`, `FORCE_DELETE_ACTION_GROUPED`, `FORCE_DELETE_ACTION_MODAL`, `RESTORE_ACTION`, `RESTORE_ACTION_GROUPED`, `RESTORE_ACTION_MODAL` | [`ActionsIconAlias`](../../../vendor/filament/actions/src/View/ActionsIconAlias.php) | skipped | — | [diverges](delete-action.md#there-is-no-soft-delete-arm-to-hide-behind) |

## Details

### The eleven constants nothing reads wait for their readers

`DELETE_ACTION_GROUPED`, `EDIT_ACTION_GROUPED`, `DELETE_ACTION_MODAL`, `EXPORT_ACTION_GROUPED` and `IMPORT_ACTION_GROUPED` name icons of Filament slots the port has no reader for.
The delete and edit actions carry [one plain icon](edit-action.md#one-plain-icon-replaces-filaments-table-and-grouped-pair) where Filament sets a table and a grouped one, the delete action's modal takes the [confirmation icon](delete-action.md#the-confirmation-chrome-is-left-to-the-defaults), and the export and import actions are not ported.
Each constant lands in the change that adds its reader, with the de-prefixed value the shipped ones use, because [an alias constant lands with the code that reads it](../support/support-icon-alias.md#an-alias-constant-lands-with-the-template-that-reads-it): an unread constant would advertise an override that does nothing.
The six force-delete and restore constants wait on nothing, because [those actions are skipped](delete-action.md#there-is-no-soft-delete-arm-to-hide-behind).

## Semantics

### An action resolves its aliases when it is built

Each prebuilt action reads its alias in `setUp()`, Filament's eager resolution, as `$this->resolveIcon(ActionsIconAlias::EDIT_ACTION, 'heroicons:pencil-square-20-solid')`: the current scope's icon, else the registered one, else the literal.
An override therefore reaches an action made after it: `sylament.icons` is registered while the kernel boots, and `Panel::icons()` is in force from the moment the panel boots, before any page builds its actions, so both reach every action a request builds.
An action built before the override, such as one kept in a static, keeps the icon it resolved.
An action built with `new` has no icon manager and throws a `LogicException`, the [loud failure](../support/icon-manager.md#a-component-resolves-its-icons-through-one-trait-and-fails-loudly-without-the-manager) every icon-resolving component shares.
An icon an application gives the action itself, `icon()` after construction, replaces the resolved one.

The icons are the alias's `string|BackedEnum|Markup`, so `groupedIcon()` and `modalIcon()` take Filament's wider types (`Htmlable` as `Markup`).

### The group trigger and the confirmation modal resolve their alias at render

Two slots read at render rather than in `setUp()`, as Filament's do.
`MODAL_CONFIRMATION` is read by `getModalIcon()` when the action requires confirmation and has no `modalIcon()` of its own, with `heroicons:exclamation-triangle` as the default.
`ACTION_GROUP` is read by `ActionGroup::getDefaultIcon()`, which only the [icon-button trigger](action-group.md#trigger-defaults-diverge-from-filament-gray-over-primary-and-the-ellipsis-icon-is-per-template) passes to `getIcon()` as its fallback: a group with an icon of its own keeps it, and a button, link or grouped trigger with none still renders no icon, because the alias does not add one.
`getDefaultIcon()` has no Filament counterpart, where Filament's `getIcon()` applies the alias to every trigger.
`BulkActionGroup` sets `ActionGroup::DEFAULT_ICON` as its own icon, so its trigger never reads `ACTION_GROUP`; Filament reads `TablesIconAlias::ACTIONS_OPEN_BULK_ACTIONS` there, which [this port does not](action-group.md#bulkactiongroup-sets-its-icon-explicitly-and-re-homes-its-label-key).

## Divergences

### The grouped aliases of the view and replicate actions draw only while the plain icon is null

A dropdown row draws `getIcon(default: getGroupedIcon())`, so `VIEW_ACTION_GROUPED` and `REPLICATE_ACTION_GROUPED` reach a row only while the action's plain icon evaluates to null, which a closure returning `null` makes it; `icon(null)` means no icon and draws none.
Both actions set a plain `icon()` in `setUp()`, because [a plain `icon()` stands in for `tableIcon()`](edit-action.md#one-plain-icon-replaces-filaments-table-and-grouped-pair) here ([view](view-action.md#the-icon-is-a-literal-name-and-a-plain-icon-stands-in-for-tableicon), [replicate](replicate-action.md#the-icon-is-a-literal-name-and-a-plain-icon-stands-in-for-tableicon)), so by default `VIEW_ACTION` and `REPLICATE_ACTION` draw the row and the grouped alias is shadowed, where Filament's row reads the grouped alias.
`CREATE_ACTION_GROUPED` has no plain icon to shadow it, so it always reaches its row.
