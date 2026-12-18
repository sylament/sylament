---
description: 'The table''s filters surface: `HasFilters`, the filter indicators, the layouts and the filters chrome.'
ports:
  - vendor/filament/tables/src/Table/Concerns/HasFilters.php
  - vendor/filament/tables/src/Table/Concerns/HasFilterIndicators.php
  - vendor/filament/tables/src/Enums/FiltersLayout.php
  - vendor/filament/tables/src/Enums/FiltersResetActionPosition.php
  - vendor/filament/tables/resources/views/components/filters.blade.php
owns:
  - packages/tables/assets/src/styles/components/filters.css
  - packages/tables/src/Enums/FiltersLayout.php
  - packages/tables/src/Enums/FiltersResetActionPosition.php
  - packages/tables/src/Table/Concerns/HasFilterIndicators.php
  - packages/tables/src/Table/Concerns/HasFilters.php
  - packages/tables/templates/components/Filters/index.html.twig
---
# HasFilters (tables)

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [The filters trigger — the toolbar dropdown, the funnel icon button and the active-count badge](../../../packages/tables/templates/partials/Table/index.html.twig) | [`HasFilters.php`'s `FiltersLayout::Dropdown` branch](../../../vendor/filament/tables/src/Table/Concerns/HasFilters.php) | done | — | [diverges](#the-trigger-badge-is-composed-in-the-table-partial-because-iconbutton-has-no-slot) · [diverges](#the-filters-panel-teleports-because-the-table-container-clips-the-toolbar-too) |
| [The above- and below-content layouts, the collapsible `<details>` and the filters modal](../../../packages/tables/templates/partials/Table/index.html.twig) | [`HasFilters.php`'s `AboveContent`, `BelowContent` and `Modal` branches](../../../vendor/filament/tables/src/Table/Concerns/HasFilters.php) | done | — | [diverges](#the-collapsible-panel-is-a-details-element-and-the-modal-opens-through-an-invoker-command) |
| [The filters panel — `<twig:SylamentTables:Filters>`](../../../packages/tables/templates/components/Filters/index.html.twig) | [`views/components/filters.blade.php`](../../../vendor/filament/tables/resources/views/components/filters.blade.php) | done | — | [diverges](#the-panel-takes-the-apply-actions-visibility-as-a-prop-and-its-groups-stay-keyed) · [detail](#the-resets-are-hand-built-because-getfiltersresetaction-is-not-ported) |
| [The indicators row — the active-filters label, the chips and the remove-all button](../../../packages/tables/templates/partials/Table/index.html.twig) | [`HasFilterIndicators.php`'s `fi-ta-filter-indicators` block](../../../vendor/filament/tables/src/Table/Concerns/HasFilterIndicators.php) | in progress | — | [detail](#the-indicator-chips-are-not-a-list) · [diverges](#the-chip-is-one-badge-and-the-delete-affordance-is-supports) |
| [`filters()` / `pushFilters()` / `getFilters()` / `getFilter()` / `getFiltersFormSchema()`](../../../packages/tables/src/Table/Concerns/HasFilters.php) | [`Table\Concerns\HasFilters`](../../../vendor/filament/tables/src/Table/Concerns/HasFilters.php) | done | — | [diverges](#the-panel-takes-the-apply-actions-visibility-as-a-prop-and-its-groups-stay-keyed) · [diverges](#one-call-that-lists-two-filters-of-one-name-is-refused) · [semantics](#filters-also-replaces-the-filters-a-configureusing-pushed) |
| [`deferFilters()` / `hasDeferredFilters()`](../../../packages/tables/src/Table/Concerns/HasFilters.php) | [`Table\Concerns\HasFilters`](../../../vendor/filament/tables/src/Table/Concerns/HasFilters.php) | done | — | — |
| [`filtersLayout()` / `getFiltersLayout()` and the `hasFilters*()` / `hasCollapsibleFilters()` layout probes](../../../packages/tables/src/Table/Concerns/HasFilters.php) + [`FiltersLayout`](../../../packages/tables/src/Enums/FiltersLayout.php) | [`Table\Concerns\HasFilters`](../../../vendor/filament/tables/src/Table/Concerns/HasFilters.php), [`Enums/FiltersLayout`](../../../vendor/filament/tables/src/Enums/FiltersLayout.php) | in progress | — | [detail](#an-unshipped-filters-layout-is-refused-where-the-chrome-reads-it) · [semantics](#under-the-hidden-layout-a-removed-chip-cannot-be-applied-again) · [diverges](#filterslayout-declares-its-shipped-cases-first) |
| [`getFiltersModalId()`](../../../packages/tables/src/Table/Concerns/HasFilters.php) | — | done | — | [diverges](#the-collapsible-panel-is-a-details-element-and-the-modal-opens-through-an-invoker-command) |
| [`filtersFormColumns()` / `getFiltersFormColumns()` / `filtersFormMaxHeight()` / `getFiltersFormMaxHeight()`](../../../packages/tables/src/Table/Concerns/HasFilters.php) | [`Table\Concerns\HasFilters`](../../../vendor/filament/tables/src/Table/Concerns/HasFilters.php) | done | — | [semantics](#filtersformmaxheight-caps-the-dropdown-panel-only) |
| [`filtersFormWidth()` / `getFiltersFormWidth()`](../../../packages/tables/src/Table/Concerns/HasFilters.php) | [`Table\Concerns\HasFilters`](../../../vendor/filament/tables/src/Table/Concerns/HasFilters.php) | in progress | — | [detail](#the-filters-form-columns-follow-the-layout-the-width-does-not) |
| [`filtersResetActionPosition()` / `getFiltersResetActionPosition()`](../../../packages/tables/src/Table/Concerns/HasFilters.php) + [`FiltersResetActionPosition`](../../../packages/tables/src/Enums/FiltersResetActionPosition.php) | [`Table\Concerns\HasFilters`](../../../vendor/filament/tables/src/Table/Concerns/HasFilters.php), [`Enums/FiltersResetActionPosition`](../../../vendor/filament/tables/src/Enums/FiltersResetActionPosition.php) | done | — | — |
| [`isFilterable()` / `getActiveFiltersCount()` / `isFiltered()`](../../../packages/tables/src/Table/Concerns/HasFilters.php) | [`Table\Concerns\HasFilters`](../../../vendor/filament/tables/src/Table/Concerns/HasFilters.php) | done | — | — |
| [`hiddenFilterIndicators()` / `getFilterIndicators()`](../../../packages/tables/src/Table/Concerns/HasFilterIndicators.php) | [`Table\Concerns\HasFilterIndicators`](../../../vendor/filament/tables/src/Table/Concerns/HasFilterIndicators.php) | done | — | [semantics](#hiddenfilterindicators-removes-the-whole-indicators-row-search-chips-and-remove-all-filters-included) · [indicator.md](indicator.md#removal-is-structured-not-a-click-handler-string) · [host-can-search-records.md](host-can-search-records.md#search-is-the-global-term-and-one-term-per-column) |
| [The trigger, apply and remove-all actions — `filtersTriggerAction()` / `getFiltersTriggerAction()` / `filtersApplyAction()` / `getFiltersApplyAction()` / `filtersRemoveAllAction()` / `getFiltersRemoveAllAction()`](../../../packages/tables/src/Table/Concerns/HasFilters.php) | [`Table\Concerns\HasFilters`](../../../vendor/filament/tables/src/Table/Concerns/HasFilters.php) | done | — | [diverges](#the-trigger-opens-its-chrome-from-the-client-and-the-count-stays-a-template-chip) · [diverges](#the-trigger-drops-vendors-force-enabled-stamp) · [semantics](column-manager.md#a-tables-own-actions-answer-authorizetrue-whatever-the-hosts-default) |
| `filtersResetAction()` / `getFiltersResetAction()` | [`Table\Concerns\HasFilters`](../../../vendor/filament/tables/src/Table/Concerns/HasFilters.php) | todo | — | [detail](#the-resets-are-hand-built-because-getfiltersresetaction-is-not-ported) |
| The filters form seam — `getFiltersForm()` / `filtersFormSchema()` | [`Table\Concerns\HasFilters`](../../../vendor/filament/tables/src/Table/Concerns/HasFilters.php) | todo | — | — |
| `withAppliedFiltersFormState()` | [`Table\Concerns\HasFilters`](../../../vendor/filament/tables/src/Table/Concerns/HasFilters.php) | blocked | the `QueryBuilder` filter | [detail](#withappliedfiltersformstate-waits-on-the-querybuilder-filter) |
| [`persistFiltersInSession()` / `persistsFiltersInSession()`](../../../packages/tables/src/Table/Concerns/HasFilters.php) | [`Table\Concerns\HasFilters`](../../../vendor/filament/tables/src/Table/Concerns/HasFilters.php) | done | — | [can-persist-table-state.md](can-persist-table-state.md#the-session-key-is-the-host-class-so-two-instances-of-one-page-share-it) |
| [`deselectAllRecordsWhenFiltered()` / `shouldDeselectAllRecordsWhenFiltered()`](../../../packages/tables/src/Table/Concerns/HasFilters.php) | [`Table\Concerns\HasFilters`](../../../vendor/filament/tables/src/Table/Concerns/HasFilters.php) | done | — | [semantics](#one-filter-setting-drives-three-selection-behaviors) |

## Blocks

Each block wraps its region inside the region's condition.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `filters_header` | [`Filters`](../../../packages/tables/templates/components/Filters/index.html.twig) | The heading with the reset link, the link unless the reset action sits in the footer | `<div class="sy-ta-filters-header">` | no |
| `filters_content` | [`Filters`](../../../packages/tables/templates/components/Filters/index.html.twig) | The filters form | the `schema` prop's render | no |
| `filters_footer` | [`Filters`](../../../packages/tables/templates/components/Filters/index.html.twig) | The apply action and the footer reset button, while either renders | `<div class="sy-ta-filters-actions-ctn">` | no |

## Details

### An unshipped filters layout is refused where the chrome reads it

[`FiltersLayout`](../../../packages/tables/src/Enums/FiltersLayout.php) ships all ten of Filament's cases, and the chrome consumes six.
`Dropdown` puts the filters form behind the toolbar's trigger; `Modal` behind a trigger that opens support's `Modal`; `AboveContent` and `AboveContentCollapsible` render a panel between the indicator row and the table, the collapsible one inside a `<details>`; `BelowContent` renders it after the table and before the pagination; and `Hidden` renders no filter chrome at all while the filters themselves still constrain the query, nothing in the application path consulting the layout.
The other four — `BeforeContent`, `BeforeContentCollapsible`, `AfterContent`, `AfterContentCollapsible` — need chrome the toolkit has not built: vendor's is a sidebar from `lg` up and a floating-ui dropdown below it, one hybrid over two behaviors.

The enum ships whole rather than trimmed, because the case *names* are the API a migrating user greps for and a missing case is a fatal `Error: undefined constant` at the call site with nothing to explain it.
What the port refuses instead is the *consumption*, and it does so in `getConsumableFiltersLayout()` — the private probe every layout question in `HasFilters` runs through, and the toolbar reaches at least one of them for any filterable table — with a `LogicException` naming the case and the six that work.
`getFiltersLayout()` stays total: it evaluates the closure arm and returns whatever was set, so a reader, a test or `getFiltersFormColumns()`'s fallback can ask what the table wants without tripping the refusal.

That split is [`PaginationMode::Cursor`'s](can-paginate-records.md#cursor-pagination-waits-on-a-keyset-carrier) precedent applied a second time — refuse where the value is consumed, not where it is set — and the reason is the same: a `Closure` layout has no value at set time, so a setter-side check would be unenforceable for exactly the callers most likely to need it.
Each refused case lifts as its chrome lands; nothing about the enum changes when it does.

### The filters form columns follow the layout, the width does not

`getFiltersFormColumns()` carries Filament's match whole: a configured count wins, and the fallback is `['sm' => 2, 'lg' => 3, 'xl' => 4, '2xl' => 5]` for `AboveContent`, `AboveContentCollapsible` and `BelowContent`, `1` for everything else.
The match runs over `getFiltersLayout()` rather than the consumable probe, so a refused layout still answers `1` instead of throwing from a sizing getter.

`getFiltersFormWidth()` lacks the match that follows it.
Filament's falls back to a `Width` case derived from the column count — `2` to `TwoExtraLarge`, `3` to `FourExtraLarge`, `4` to `SixExtraLarge` — and `filtersFormWidth()` takes a `Width` or a string.
Ours is the plain evaluated string with a `null` default, a width the caller states or does not, so the dropdown falls back to its `20rem` stylesheet width and the modal to `'md'` in the template.
The string reaches each layout as [the column manager's width does](column-manager.md#the-width-is-a-css-length-or-a-width-value-and-the-columns-to-width-match-is-not-ported): the dropdown takes it as its panel's width, and the modal takes a `Width` value as its size token, [a step of its width ladder](../support/modal.md#the-width-ladder-steps-only-3xs-to-7xl-and-screen) where it has one, and caps its window with any other string, a CSS length, as an inline `max-width`.
[`Sylament\Support\Enums\Width`](../../../packages/support/src/Enums/Width.php) exists, so nothing blocks the back-fill: it is retyping the property and the setter and porting the column-count match.
The same deferral is recorded on [the modal's own ladder](../support/modal.md#the-default-width-is-md-not-sm).

### The resets are hand-built because `getFiltersResetAction()` is not ported

Filament renders both resets from one action object: `getFiltersResetAction()` builds a `resetFilters` action (`->action('resetTableFiltersForm')`, color `danger`) behind a `filtersResetAction(?Closure)` seam, and `HasFilters::generateFiltersHtml()` takes it as `resetAction`, rendering it as a link in the header and as a button in the footer, each only when it `isVisible()` ([`HasFilters.php`](../../../vendor/filament/tables/src/Table/Concerns/HasFilters.php), in `generateFiltersHtml()`), as the published-override copy `filters.blade.php` does.
The port has neither method: the panel's header `Link`, its footer `Button` and the modal footer's `Button` are each wired by hand to `stimulus_action('live', 'action', parameters: {action: 'resetTableFiltersForm'})` ([`Filters/index.html.twig`](../../../packages/tables/templates/components/Filters/index.html.twig), [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig)).
So a caller cannot relabel, recolor or hide the reset: it renders wherever `getFiltersResetActionPosition()` puts it.

### `withAppliedFiltersFormState()` waits on the `QueryBuilder` filter

Filament's host applies the filters inside `withAppliedFiltersFormState()`, which points the filters form at the applied bag for the length of a callback.
The port's host reads each filter's applied slice directly through `getTableFilterState()` ([`Concerns/HasFilters.php`](../../../packages/tables/src/Concerns/HasFilters.php), called from its base-query and filter-apply loops), so nothing it does needs the switch.
Filament's other caller is the `QueryBuilder` filter ([`QueryBuilder.php`](../../../vendor/filament/tables/src/Filters/QueryBuilder.php), in its `indicateUsing()` closure and `getActiveCount()`), which reads its rule summaries through the form and is not ported.

### The indicator chips are not a list

Filament's chip container carries `role="list"` and each chip badge `role="listitem"` ([`HasFilterIndicators.php`](../../../vendor/filament/tables/src/Table/Concerns/HasFilterIndicators.php), in `generateFilterIndicatorsHtml()`), so a screen reader announces the active filters as a list and counts them.
The port's `sy-ta-filter-indicators-badges-ctn` and its `Badge` chips carry no role ([table partial](../../../packages/tables/templates/partials/Table/index.html.twig), its filter-indicators block).
Next step: add `role="list"` to the container and pass `role="listitem"` through each `Badge`'s attributes, and assert both in the indicators render test.

## Semantics

### One filter setting drives three selection behaviors

`deselectAllRecordsWhenFiltered()` reads as a filter setting and files with the filters, Filament's placement kept — but nothing in filtering consults it.
Its three readers are all selection, and only the first is the one the name suggests: the host clears the selection from the filter and search [update tails](host-has-bulk-actions.md#the-selection-is-server-canonical-and-re-derived-on-every-read); `getSelectedTableRecordsQuery()` re-applies the filters and the search to the selected-records query **only while it is on**; and `canTrackDeselectedRecords()` returns false outright when it is off.

The three hang together.
Under the default, any selection that survives is inside the current filters by construction, so constraining the query is safe and closes the select-a-row, filter-it-away, bulk-delete-it hole.
Turn it off and the selection deliberately outlives the filters, so constraining would silently drop records the user still has selected — and an inverted "everything except these" selection has no meaning at all once the set it inverts can drift underneath it, which is why tracking goes with it.

### `filtersFormMaxHeight()` caps the dropdown panel only

The cap is read where the toolbar builds the dropdown, as in Filament.
The modal scrolls its own body, and the above- and below-content layouts sit in the page flow, so none of them takes the height.

### Under the Hidden layout a removed chip cannot be applied again

The `Hidden` layout still shows the chip of every active filter, with the remove button every layout gives it, as in Filament.
The layout draws no form, so a filter the user removes there has no field left to apply it again.
An indicator made with `removable(false)` keeps its filter, and that is the remedy for a filter that must stay applied.

### `hiddenFilterIndicators()` removes the whole indicators row, search chips and Remove all filters included

The setting hides the Active filters row as one piece, so the chips of the global search and of the column searches go with the filter chips and the Remove all filters button, as in Filament.
The search inputs still show their terms.

### `filters()` also replaces the filters a `configureUsing()` pushed

`filters()` is a replacing setter, like `columns()`, `groups()` and the action lists.
`Table::configureUsing()` runs when the table is made, before the host's `table()`, so a filter pushed there survives only on a table that adds its own with `pushFilters()`.

## Divergences

### The trigger badge is composed in the table partial, because `IconButton` has no slot

Filament badges its trigger by calling `->badge((string) $this->getActiveFiltersCount())` on the `openFilters` **action**, which the action's own view renders inside the button.
Our `Action::badge()` takes no value ([the count stays a template chip](#the-trigger-opens-its-chrome-from-the-client-and-the-count-stays-a-template-chip)), and support's `IconButton` renders exactly one thing, `sy_generate_icon_html()`, with no slot and no children.
So the count is composed one level out: a `.sy-ta-filters-trigger` wrapper holds the icon button and, when the count is above zero, a `.sy-ta-filters-trigger-badge-ctn` span holding an `xs` `Badge`.

That container is [`fi-icon-btn-badge-ctn`](../../../vendor/filament/support/resources/css/components/icon-button.css) ported metric for metric — `absolute z-[1] flex w-max -translate-x-1/2 -translate-y-1/2 rounded-md bg-white dark:bg-gray-900`, and the badge inside it at Filament's `badgeSize` default of extra-small, which is what keeps a two-digit count off the 1.25rem funnel underneath it.
Only the two anchor offsets are re-derived, and the composition is why: vendor's container is a child of the icon button, so `start-full top-1` measures against the painted 2.25rem box, while ours is a sibling inside a wrapper that is the button's **margin** box — `.sy-icon-btn`'s `-m-2` insets it 0.5rem on every edge — so the same two points are `start-full` + `ms-2` and `-top-1`.
The badge container also carries `pointer-events-none`, which vendor needs no equivalent of: a click on a badge nested *inside* the button is a click on the button already.

### The trigger opens its chrome from the client, and the count stays a template chip

`getFiltersTriggerAction()`, `getFiltersApplyAction()` and `getFiltersRemoveAllAction()` are Filament's, each with its `filters*Action(?Closure)` seam taking the single `action` injection and falling back to the untouched action — and, on two of the three, the port's own chrome is stamped **after** that seam runs, exactly where Filament stamps its own.
That ordering is not incidental: `extraAttributes()` replaces unless told to merge, so a closure setting attributes of its own would otherwise wipe the `command`/`commandfor` pair the modal layout is opened by, leaving a trigger that silently does nothing, and would drop the indicator row's `sy-ta-filter-indicators-remove-all-btn` styling hook from the remove-all button.

The trigger wires **no click of its own** — `liveComponentClickHandlerEnabled(false)`, vendor's `livewireClickHandlerEnabled(false)` — because the surrounding chrome owns the opening: support's `Dropdown` for the dropdown layout, and for the modal layout an `command="show-modal"` / `commandfor` pair the builder stamps on through `extraAttributes(…, merge: true)` once the customization closure has had the action.
Vendor reaches the same place through Alpine, and carries `modalSubmitAction(false)` plus an `extraModalFooterActions()` pair besides, because its modal *is* the action's own modal; ours is a plain `<twig:SylamentSupport:Modal>` the template renders, so the modal-customization settings vendor hand-copies off the trigger have nothing to copy onto and are **not** ported.
A caller wanting a different filters modal changes the layout, not the trigger.

The **active-count badge stays a template chip**.
Vendor calls `$filtersTriggerAction->badge((string) $this->getActiveFiltersCount())` at each render site; our `Action::badge()` takes no value — it selects the badge *template variant* — and the `badge($value)` family is unported, so porting it here would mean smuggling a whole actions feature into a tables change.
The chip therefore keeps its [composition](#the-trigger-badge-is-composed-in-the-table-partial-because-iconbutton-has-no-slot) one level out from the trigger, and the actions trail keeps the row.

The **apply action is sized**, and vendor's is not.
`defaultSize(Size::Small)` is stamped on both the apply and the remove-all buttons here, where Filament sizes the remove-all alone and leaves apply at the default; the modal footer's hand-built Reset `Button` takes an explicit `size="sm"` for the same reason.
That is an addition rather than a port: the three sit two to a footer, and one rendering a size larger than its neighbor read as a mistake in the panel.
`defaultSize()` is the [non-destructive setter](../actions/action.md), so a caller's own `size()` through `filtersApplyAction()` still wins — which is what keeps an addition from being a restriction.

The icons resolve through the table's `resolveIcon()`, as the [column manager's trigger](column-manager.md#the-tables-icon-manager-arrives-through-the-shared-icon-trait) does, so the current panel's `icons()` and `sylament.icons` reach them, and a table built outside the container throws rather than answering the fallback glyph.

### The trigger drops vendor's force-enabled stamp

Vendor stamps `extraAttributes(['class' => 'fi-force-enabled'], merge: true)` onto the filters trigger after the modifier closure.
The trigger here carries no such stamp, for the reason [the column manager's records](column-manager.md#the-trigger-drops-vendors-modal-footer-machinery-because-the-chrome-is-the-partials): nothing here disables an action from the outside, so there is nothing for the class to re-enable.

### The collapsible panel is a `<details>` element, and the modal opens through an invoker command

Vendor's `AboveContentCollapsible` is an Alpine `areFiltersOpen` flag toggled by a trigger rendered *below* the form, inside the same container.
Ours is a native `<details>`, the panel its content and the toggle its `<summary>` — zero JavaScript.

The server-rendered `open` is a **seed, not the state**: it is `activeFiltersCount > 0`, and being server-rendered is what makes it survive a morph *the user has not toggled through*.
What carries a manual toggle across one is UX Live's `ExternalMutationTracker`, the same mechanism [the searchable select's id handoff](../forms/select.md#the-hidden-select-lends-its-id-to-the-combobox-button) and [Tabs' active-class writes](../schemas/tabs.md#the-active-tab-is-server-rendered-and-then-owned-by-the-controller) already ride.
The browser's own write of `open` is an attribute mutation on a node inside the host, so it is recorded (`handleAttributeMutation()`, [`live_controller.js`](../../../vendor/symfony/ux-live-component/assets/dist/live_controller.js)) and replayed onto the *incoming* node before idiomorph syncs attributes off it (`getChangedElement()`, applied by the same hook) — a user's collapse therefore outlives every later round trip, the `deferFilters(false)` re-render fired by each field edit included, and a re-toggle back to the seeded value cancels the record rather than pinning it (`ChangingItemsTracker::setItem()`).
Without that replay the seed would be a defect rather than a default: idiomorph's own `beforeAttributeUpdated` is a no-op (`noOp`), so `morphAttributes()` would copy the server's opinion straight back over the user's.

The record is durable for the **component's** lifetime, not for one round trip, and the seed is a value rather than a live reference — so a user who collapses the panel while no filter is active keeps it collapsed even after the active count rises and the server starts rendering `open` again.
That is the intended reading of "seed": it decides the first paint and loses to the user from then on, and only a fresh mount (a full page load) hands the decision back to the server.

The residue is support's [accepted gap](../support/dropdown.md#the-open-state-is-a-controller-field-re-asserted-through-a-mutationobserver), inherited on the same terms: an element idiomorph *replaces* rather than morphs carries no record forward, and the `<details>` has no id forcing a match.
No belt is added here — the dropdown could afford one because its controller owned the open state anyway, while a disclosure whose whole point is zero JavaScript would have to grow a controller to hold it.

The `<summary>` carries a Sylament-only `sy-ta-filters-summary` class, styled in `filters.css`, which Filament has no counterpart for.
The summary's funnel is not the trigger action rendered as it is: a `<button>` inside a `<summary>` becomes the event's activation target, so the `<details>` would never toggle — the disclosure is the summary's job and nothing interactive may sit inside it.
The collapsible summary takes its icon, color and label from `getFiltersTriggerAction()`, rendered as a span by `IconButton` with `tag="span"`, so a `filtersTriggerAction()` closure that restyles the funnel reaches every layout that draws one.
What the closure sets beyond those three, such as extra attributes, a size or a tooltip, reaches the dropdown and modal triggers only.

The `Modal` layout opens the same way — from the client, with no server round trip — through the HTML invoker command pair `command="show-modal"` / `commandfor`, pointing at the dialog id `getFiltersModalId()` mints under the table host id.
The dialog is support's `Modal` rendered inline in the partial; `showModal()` puts it in the top layer, so the modal controller's open-attribute observer finds it already `:modal` and returns, and Escape, click-away and focus restoration are the platform's.
That keeps the whole layout inside this lane's templates with no controller of its own.
Vendor's body is the **raw** filters form rather than the `Filters` component, and ours follows it: the component would put a second "Filters" heading and a second reset under the modal's own, so apply and reset sit in the modal footer instead.

**`command`/`commandfor` is Baseline newly-available** — Chrome 135, Firefox 141, Safari 26, September 2025 — and it degrades **silently**: on anything older the trigger is an ordinary `<button>` that does nothing, with no error and no fallback path.
That is the price of a layout with no JavaScript of its own; the alternative is one line in the table controller dispatching support's `sy:open-modal` window event, which is where this goes if the supported floor ever has to drop below that.

The dialog itself is rendered **inside** the morphed tree, so its open state rides the same `ExternalMutationTracker` replay the `<details>` above does: `showModal()` sets the `open` content attribute, that write is recorded, and the morph re-applies it — the dialog is never de-rendered mid-edit, which is what a `deferFilters(false)` modal (a live request per field change) and the Reset button (a live action fired from inside the open dialog) both depend on.
It does **not** inherit the `<details>`' replacement gap: `getFiltersModalId()` gives it a stable `id`, and idiomorph matches on the id set first, so the dialog is always morphed in place.

Were the attribute ever lost anyway, the controller's own attribute observer could not put it back: it fires on any change to `open` and calls `#normalizeModality()`, which returns on `!this.element.open` — the observer **promotes** a dialog that is already open into the top layer, it does not open a closed one.
That is the half-closed state [that controller's docblock](../support/modal.md) describes.
Two paths would reopen it, and neither is wired here: the `open` `LiveProp`, which this template never sets, and the `sy:open-modal` window event — the same one-line escape the Baseline paragraph above names, which is why that escape covers both failure modes rather than only the old-browser one.

### The filters panel teleports, because the table container clips the toolbar too

The mount passes `:teleport="true"`; Filament's does not.
The reason is one level below the markup, in which element clips.
Filament's horizontal scroll is on `fi-ta-content-ctn` — the wrapper around the table *content*, a sibling **below** the toolbar (`content.css`'s `.fi-ta-content-ctn`, `@apply relative divide-y … overflow-x-auto`) — and its outer `fi-ta-ctn` clips only when the table has no header at all (`container.css`'s `.fi-ta-ctn`, `&:not(.fi-ta-ctn-with-header) { @apply overflow-hidden; }`), which a filtered table never is: `$hasHeader` is computed with `|| $hasFilters` (`Table/Concerns/HasHeader.php`, `hasRenderHeader()`, which includes `isFilterable()`).
So no ancestor of Filament's filters panel clips it, and its dropdown needs no escape.
Ours scrolls on `.sy-ta-content-ctn` too, but clips the outer `.sy-ta-ctn` on every table, for its rounded corners ([table.md](table.md#the-partial-emits-no-header-scaffolding-and-only-its-content-wrapper-scrolls)), and that container holds toolbar, indicators, table and footer alike — so without an escape the panel of a short or narrow table is clipped by the card it opens from.

The fix is the remedy Filament applies to the dropdowns that *are* inside its clipping container: `HasRecordActions` stamps every record `ActionGroup` with `->defaultDropdownTeleport(true)` ([`HasRecordActions.php`](../../../vendor/filament/tables/src/Table/Concerns/HasRecordActions.php)).
Teleport is [a positioning strategy, not a DOM move](../actions/action-group.md#dropdownteleport-is-a-positioning-strategy-not-a-dom-move-in-either-codebase) in both codebases — the panel stays exactly where it was rendered and switches to `position: fixed`, which no `overflow` ancestor can clip — so the open-state machinery that survives a live morph (the `hidden` `MutationObserver` and `panelTargetConnected`, [dropdown.md](../support/dropdown.md#the-open-state-is-a-controller-field-re-asserted-through-a-mutationobserver)) is untouched by it, and nothing about the panel's contents or its live wiring changes.

Two things bound the claim.
A fixed element is still clipped by an ancestor that creates a containing block for it — a `transform`, `filter`, `backdrop-filter`, `perspective`, `will-change` or `contain` — and of everything Sylament ships only `.sy-modal-window` has one, so the panel of a filtered table rendered *inside a modal* can still be clipped.
Filament inherits exactly that caveat, its teleport being the same strategy.
And the structural alternative stays open: clipping `.sy-ta-ctn` only while nothing sits above the content, as vendor does, would remove the reason for teleporting at all, at the cost of the header and footer markers [the partial does not compute](table.md#the-partial-emits-no-header-scaffolding-and-only-its-content-wrapper-scrolls).

### The panel takes the apply action's visibility as a prop, and its groups stay keyed

Filament's `HasFilters::generateFiltersHtml()`, like the `filters.blade.php` copy it renders when that view is published, takes an `applyAction` object and reads `isVisible()` off it.
Ours takes both an `applyAction` and the `applyVisible` boolean that gates the footer, computed once in the table partial, and renders the action through `sy_render_component()`.
The resets beside it are [hand-built](#the-resets-are-hand-built-because-getfiltersresetaction-is-not-ported), and `filtersFormSchema()` — the whole-form override closure — is not ported.

`getFiltersFormSchema()` returns its `Group`s **keyed** by filter name where Filament ends on `array_values()` — the keys are what Filament hands its `filtersFormSchema()` override, they survive into `Schema::getComponents()` untouched, and they make one filter's group a direct read rather than a scan.
And the header's `.sy-ta-filters-header-actions` wrapper is a named hook carrying no rule of its own, matching the bare `<div>` Filament has at that spot.

### The chip is one `Badge`, and the delete affordance is support's

Each chip is a single `<twig:SylamentSupport:Badge>` carrying the indicator's label and color, with the remove control rendered **inside** it through support's `Badge` [delete button](../support/badge.md#the-delete-button-is-three-props-not-an-attribute-carrying-slot) — Filament's shape exactly.
The one translation is where the payload rides: Blade's `<x-slot name="deleteButton" :wire:click="…">` carries its attributes on the slot, a Twig block carries none, so the chip passes `:deletable`, `deleteLabel` and `:deleteAttributes` instead — and what it puts in that bag is `stimulus_action('live', 'action', parameters: …)` built from the [`FilterIndicator` carrier](indicator.md#removal-is-structured-not-a-click-handler-string), where Filament interpolates a `removeLivewireClickHandler()` expression string.
The X is Filament's mask-painted `sy-badge-delete-btn-icon` span, restyled through that class rather than swapped through an icon alias ([badge.md](../support/badge.md#the-delete-button-is-three-props-not-an-attribute-carrying-slot)).

The remove-all button follows Filament exactly — the `removeAllFilters` action, an x-mark icon button under the `FILTERS_REMOVE_ALL_BUTTON` alias, rendered only when at least one chip is removable, and the row's one icon button.
Its `.sy-ta-filter-indicators-remove-all-btn` hook rides on the action's `extraAttributes()` rather than a template class, since `sy_render_component()` takes no attributes from its call site.
The row is gated on the indicator list being non-empty and on nothing else, so a `Hidden` filters layout still shows its chips.

No chip class carries a CSS rule: `.sy-ta-filter-indicator` rides on the badge as a named hook a consuming stylesheet can reach — the same shape as the panel's `-header-actions` wrapper — and the chip's whole look is the badge's own, its delete control included (support's `.sy-badge-delete-btn`).
`.sy-ta-filter-indicators-remove-all-btn` carries no rule either, taking its whole appearance from `IconButton`.

`filters.css` re-derives the vendor rules it ports ([`container.css`](../../../vendor/filament/tables/resources/css/container.css) under `.fi-ta-filters-dropdown` and `.fi-ta-filter-indicators`) rather than copying them: the header gains `gap-x-3`, the actions row `flex-wrap items-center`, and the dropdown panel a `20rem` base width vendor expresses one level up, as `$this->getRenderFiltersFormWidth() ?? Width::ExtraSmall` handed to the dropdown's `width` argument (`Table/Concerns/HasFilters.php`, `generateFiltersTriggerHtml()`).
The indicators row loosens with it — `px-3 py-1.5` to `px-4 py-3`, `gap-x-3` to a wrapping `gap-3`, `items-start` to `items-center`, and a label without `leading-6 whitespace-nowrap` — but its tint is vendor's (`bg-gray-50 dark:bg-white/5`).

### One call that lists two filters of one name is refused

`pushFilters()`, and with it `filters()`, throws when a single list holds two filters of one name, because Filament's `filters[$name]` assignment would keep the last one silently.
A later call that names a filter again still replaces it by name, since that is how a table overrides a filter another configuration set.

### `FiltersLayout` declares its shipped cases first

Ours leads with the six cases the chrome consumes; Filament leads with `AboveContent` and declares `Dropdown` eighth.
The cases are pure — no backing values, no interface — so only `FiltersLayout::cases()` can observe the order, and nothing in the port reads it.
