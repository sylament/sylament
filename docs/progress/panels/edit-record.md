---
description: 'The resource''s edit page: the resource form bound to a resolved record and saved in place.'
ports:
  - vendor/filament/filament/src/Resources/Pages/EditRecord.php
owns:
  - packages/panels/src/Resources/Pages/EditRecord.php
---
# EditRecord (panels)

`Sylament\Panels\Resources\Pages\EditRecord` extends [`Resources\Pages\Page`](resource-pages.md) and composes [`InteractsWithRecord`](interacts-with-record.md) (the route-key prop, the record, its title and crumb), [`HasRelationManagers`](has-relation-managers.md) and [`HasUnsavedDataChangesAlert`](unsaved-changes-alert.md).
Its form actions and the form variant its template extends are [form-actions.md](form-actions.md)'s.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`$data`](../../../packages/panels/src/Resources/Pages/EditRecord.php) — the writable `LiveProp` every field binds into | `public ?array $data` | done | — | — |
| [`getEntityManager()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) — its resource's manager | no counterpart — an Eloquent model saves itself | done | — | [create-record.md](create-record.md#the-page-holds-its-record-in-a-plain-property-and-writes-through-its-resources-entity-manager) |
| [`mount()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | `mount(int \| string $record)` | done | — | [interacts-with-record.md](interacts-with-record.md#mountrecord-is-the-one-place-the-assignment-order-lives) · [resource-pages.md](resource-pages.md#a-resource-pages-check-asks-the-404s-the-resource-the-parents-the-gate-and-the-hook-in-one-order) |
| [`fillForm()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) + [`mutateFormDataBeforeFill()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | `fillForm()` + `fillFormWithDataAndCallHooks()` + `mutateFormDataBeforeFill()` | done | — | — |
| `refreshFormData()` | the same | blocked | a partial fill on `Schema` (`fillPartially()`) | — |
| [`form()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | `form()` + `defaultForm()` | done | — | [list-records.md](list-records.md#a-modals-schema-keeps-the-resource-forms-own-column-count) |
| [`content()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) + [`schemas()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | `content()` | done | — | [has-relation-managers.md](has-relation-managers.md#content-ships-in-a-narrow-shape) · [create-record.md](create-record.md#the-record-pages-schema-is-named-form-and-schemas-is-narrowed-to-it) |
| `getFormContentComponent()` | the same | skipped | — | [form-actions.md](form-actions.md#the-form-element-stays-in-twig-because-the-schemas-form-component-is-unported) |
| `getContentTabComponent()` / `getContentTabLabel()` | the same two | skipped | — | [has-relation-managers.md](has-relation-managers.md#the-combined-content-tab-does-not-port) |
| [`save()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | `save()` | done | — | [semantics](#the-save-ladder-runs-filaments-hooks-in-filaments-order) · [semantics](#getdata-writes-onto-the-managed-entity-before-it-can-refuse) |
| `save()`'s `$shouldRedirect` / `$shouldSendSavedNotification` flags | the same two parameters | todo | — | — |
| `saveFormComponentOnly()` | the same | todo | — | — |
| Database transactions around `save()` | `CanUseDatabaseTransactions` | todo | — | — |
| `RecordUpdated` / `RecordSaved` events | the two `Event::dispatch()` calls | todo | — | — |
| [`mutateFormDataBeforeSave()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | the same | done | — | [create-record.md](create-record.md#a-value-a-mutate-hook-adds-that-no-field-maps-is-refused-where-filaments-fill-keeps-or-drops-it) |
| [`handleRecordUpdate()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | `handleRecordUpdate(Model $record, array $data)` | done | — | [diverges](#handlerecordupdate-takes-the-mapped-record-not-the-record-and-an-array) |
| [`getSavedNotification()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) + [`getSavedNotificationTitle()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | the same two | done | — | [create-record.md](create-record.md#the-pages-texts-are-read-from-the-sylament-panels-catalogue-under-filaments-key-paths) · [diverges](#the-notification-title-hook-may-return-a-translatable-message) |
| `getSavedNotificationMessage()` | the `@deprecated` alias of `getSavedNotificationTitle()` | skipped | — | [renames.md](../renames.md#renames) |
| [`getRedirectUrl()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | `getRedirectUrl()` | done | — | [semantics](#a-save-stays-on-the-page-while-authorizeaccess-still-passes-and-a-save-that-revoked-it-leaves) |
| `getRedirectUrl()`'s panel arm — `resourceEditPageRedirect()` — and `getRedirectUrlParameters()` | the same | todo | — | — |
| [`authorizeAccess()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) — `update` on the load, on every live request and before every save | `authorizeAccess()` + `hydrate()` | done | — | [semantics](#the-edit-page-asks-update-on-its-load-on-every-live-request-and-again-before-a-save) · [resource-pages.md](resource-pages.md#a-resource-pages-check-asks-the-404s-the-resource-the-parents-the-gate-and-the-hook-in-one-order) |
| [`canAccess($parameters)`](../../../packages/panels/src/Resources/Pages/EditRecord.php) — the edit response on the record object, `false` without one | `shouldRegisterNavigation($parameters)`'s `canEdit()` term | done | — | [diverges](#the-canedit-term-answers-in-canaccessparameters-not-in-shouldregisternavigation) |
| [`getNavigationLabel()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) / [`getNavigationIcon()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | the same two | done | — | [semantics](#the-edit-pages-band-item-reads-edit-and-its-icon-is-an-overridable-alias) |
| [`getTitle()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | the same | done | — | [diverges](#the-document-title-of-an-edit-page-carries-the-record-label-not-the-record-title) · [semantics](create-record.md#the-pages-texts-are-read-from-the-sylament-panels-catalogue-under-filaments-key-paths) |
| [`getBreadcrumb()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | the same | done | — | — |
| [`getPageClasses()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | the same | done | — | — |
| `getSubmitFormAction()` | the same, read only by the resource `HasWizard` concern | todo | — | — |
| [`getDefaultActionRecord()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | `InteractsWithRecord::getDefaultActionRecord()` | done | — | [diverges](#a-create-modal-on-a-record-page-is-anonymous) |
| [`getDefaultActionRecordTitle()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | `InteractsWithRecord::getDefaultActionRecordTitle()` | done | — | — |
| [`getDefaultActionSuccessRedirectUrl()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | `InteractsWithRecord::getDefaultActionSuccessRedirectUrl()` | done | — | [resource.md](resource.md#url-generation-inside-a-live-action-resolves-the-panel-the-page-was-opened-in) |
| The success redirect's `ForceDeleteAction` arm | the same `match` arm | skipped | — | [delete-action.md](../actions/delete-action.md#there-is-no-soft-delete-arm-to-hide-behind) |
| [`getDefaultActionSchemaResolver()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | the same | done | — | [semantics](#the-edit-pages-own-edit-modal-is-the-page-form-itself) · [list-records.md](list-records.md#a-modals-schema-keeps-the-resource-forms-own-column-count) |
| [`getMountedActionSchemaRecord()`](../../../packages/panels/src/Resources/Pages/EditRecord.php) | `InteractsWithRecord::getMountedActionSchemaModel()` | done | — | [create-record.md](create-record.md#the-mounted-schemas-record-answers-for-the-top-frame-and-depends-on-the-seeds-laziness) |
| `afterActionCalled()` | `InteractsWithRecord::afterActionCalled()` | skipped | — | [interacts-with-record.md](interacts-with-record.md#afteractioncalled-is-not-ported-because-the-delete-redirect-ends-the-request-first) |

## Semantics

### The edit page's band item reads Edit and its icon is an overridable alias

Filament's `EditRecord` answers *Edit* from `getNavigationLabel()` and a pencil-square from `getNavigationIcon()`, both read only by the [sub-navigation band](has-sub-navigation.md), and ours answer the same.
The label is `$navigationLabel` when it is filled, else the `resources.pages.edit_record.navigation_label` message, so `$title` does not relabel the item: a page titled *Revise* still reads *Edit* in the band.
The icon is `$navigationIcon`, else the alias registered under `PanelsIconAlias::RESOURCES_PAGES_EDIT_RECORD_NAVIGATION_ITEM` = `resources.pages.edit-record.navigation-item` — Filament's constant name with [the `panels::` prefix dropped](../renames.md#renames), like every other alias here — falling back to `heroicons:pencil-square`, the outline glyph Filament's `Heroicon::OutlinedPencilSquare` names.
The icon is a closure that resolves the alias through an injected `IconManager` at render time, as [`ManageRelatedRecords`](manage-related-records.md#the-navigation-label-and-icon-drop-their-related-resource-arms) does, so an alias registered after the page class loads still wins.
`CreateRecord` declares neither, and `PanelsIconAlias` ships no `create-record` navigation-item constant, because Filament has none.

### The save ladder runs Filament's hooks in Filament's order

`save()` is the `#[LiveAction]` the form's submit posts, and its steps against Filament's:

| Step | Filament `save()` | Ours |
| --- | --- | --- |
| authorization | `authorizeAccess()` | same, outside the `Halt` catch ([why](#the-edit-page-asks-update-on-its-load-on-every-live-request-and-again-before-a-save)) |
| validate | `callHook('beforeValidate')` → `$this->form->getState(afterValidate: …)` | same, and the callback is Filament's pair: `callHook('afterValidate')` then `callHook('beforeSave')` |
| mutate | `mutateFormDataBeforeSave($data)` | same — **after** `beforeSave`, which fired inside the state read — then a path it adds that no component maps is refused by name |
| write | `handleRecordUpdate($record, $data)` → `callHook('afterSave')` | the form's reader bound to the page's manager → `handleRecordUpdate($schema->getData($data))` → `$schema->loadStateFromRelationships()` → `callHook('afterSave')` |
| remember | `rememberData()` | same |
| notify | `getSavedNotification()?->send()` | same |
| redirect | `redirect($url)` when `getRedirectUrl()` is filled | a `RedirectResponse` when `getRedirectUrl()` is non-null, else `null` |

Re-deriving the order from the method body invites normalizing `beforeSave` to sit after the mutator; it fires inside the state read, before it, as in Filament.
A `Halt` thrown anywhere in the ladder returns `null` and skips every step after it: on a halt in `beforeSave` the hooks that ran are `beforeValidate`, `afterValidate`, `beforeSave`, and the row is untouched.

Before the mapping, `save()` binds the form's association reader to the manager the page writes through — a [`withEntityManager()`](../schemas/association-reader.md) clone of whatever reader the form holds — so the changed-, blank- and taken-key passes that end `getData()` read the unit of work and the database the flush writes to, and a resource that overrides `getEntityManager()` with another manager is checked against that manager.
After the flush, `$schema->loadStateFromRelationships()` — Filament's post-save step, [ported as the host's](../schemas/belongs-to-record.md#loadstatefromrelationships-is-the-hosts-reload-after-its-flush-and-takes-no-parameter) — keys a relationship repeater's added items by the identifiers the flush gave them, so the next save updates what this one created.

A save that stays on the page answers `null` from the live action, so the response is the re-rendered component: notifications' `LiveDeliverySubscriber` drains the flash bag during that re-render and dispatches `sy:notification` as a browser event, which the document outlet's controller shows.

### `getData()` writes onto the managed entity before it can refuse

`getData($data)` is where the state reaches the record, and it **mutates before it can refuse**: a record-level violation (`UniqueEntity`) is raised after the state has been written onto the managed entity, so the unit of work holds a dirty entity that is never flushed.
Nothing else in the request may flush, which is why `handleRecordUpdate()` is the only write and why the demo's `testInvalidEditSubmitLeavesTheRowUntouched` pins it.

The record's **key** is the one field that does not stay mutated: the record check refuses an edited identifier field and puts the stored value back, so even a flush later in the request has no key to write ([the rule](../schemas/can-be-validated.md#a-changed-key-is-refused-and-put-back-not-handed-to-doctrine)).
Without that, a composite or assigned key would re-key the row and strand the page's record prop until the next request 404ed, a taken one would close the entity manager, and an IDENTITY one would report *Saved* while Doctrine dropped the edit.
Pinned on the page over both composite flavors, and one tier down at the record check.

### The edit page asks `update` on its load, on every live request and again before a save

`authorizeAccess()` is Filament's `authorizeEdit()` on the page's record, the hook [the page's check](resource-pages.md#a-resource-pages-check-asks-the-404s-the-resource-the-parents-the-gate-and-the-hook-in-one-order) asks last on the load, which `mount()` runs before the form fills, and on every live request, and `save()` asks it again as its first step, as Filament's does.
The second ask is what catches a change between the two: a writable prop's `onUpdated` hook runs after the request's check and before the action, so a hook that changes what a voter reads, as handing the record to another owner does, is refused before the write rather than after it.
`saveFormComponentOnly()`, not ported, asks it first too when it lands, as Filament's does.
The check also asks the page's own [`canAccess()`](#the-canedit-term-answers-in-canaccessparameters-not-in-shouldregisternavigation) with the record, which is the edit response here, so `update` is asked twice on every request, a third time in `save()` before the write and a fourth in [`getRedirectUrl()`](#a-save-stays-on-the-page-while-authorizeaccess-still-passes-and-a-save-that-revoked-it-leaves) after it, where Filament asks it once per request and again before and after the write; no answer is kept between them, so each is the voters' answer at that moment.
Each refusal is [the firewall's denial](../support/deny-response.md#a-refusal-wraps-security-cores-accessdeniedexception-and-carries-no-voters-reason).

### A save stays on the page while `authorizeAccess()` still passes, and a save that revoked it leaves

`getRedirectUrl()` is Filament's: it asks the page's `authorizeAccess()` again after the write and answers `null`, staying on the page, when it passes; when it throws an `HttpExceptionInterface`, [the firewall's denial](../support/deny-response.md#a-refusal-wraps-security-cores-accessdeniedexception-and-carries-no-voters-reason) among them, or security-core's own `AccessDeniedException`, which an application's override may throw, as Filament's catches its `AuthorizationException` or an `HttpExceptionInterface`, the save has just revoked the user's own access, and the page answers the view page when the resource has one whose `canView()` allows the record, else the index.
So a save that hands the record to another owner leaves for the index rather than staying on a page whose next live request [refuses its user](#the-edit-page-asks-update-on-its-load-on-every-live-request-and-again-before-a-save), and the question after the write is asked fresh, never answered from the check before it.
Filament's first arm, the panel's `resourceEditPageRedirect()`, is the todo row beside it.
`save()` reads `null` as "stay":

```php
$redirectUrl = $this->getRedirectUrl();

return $redirectUrl === null ? null : new RedirectResponse($redirectUrl);
```

The nullable return type is Filament's, and the override point is unchanged — a user returning a URL gets a redirect.
The create page's `getRedirectUrl(): string` is **not** nullable, matching Filament: a create always goes somewhere.

The visible half of this is that a save that stays returns `null` from the `#[LiveAction]`, so the response is the re-rendered component rather than a redirect — which is what lets notifications' `LiveDeliverySubscriber` dispatch the toast as a browser event on the same round trip.
The create page's redirect takes the other delivery path, the flash bag drained by the document's outlet.

### The edit page's own edit modal is the page form itself

`EditRecord::getDefaultActionSchemaResolver()` gives an `EditAction` `fn (Schema $schema): Schema => $schema->components([EmbeddedSchema::make('form')])` — Filament's own body, one line for one line.
The modal renders the page's **own** `form` schema: the same object the page beneath it is bound to, on the same state path, with the same error bag.
One tree cannot drift from itself, which is why `afterActionCalled()` is not overridden to re-fill the page form after a modal edit: a re-fill would discard what the user just typed.

The cost, and it is Filament's too: **the modal's own submit writes nothing.**
An embed carries no state of its own, so the action's schema — bound to `mountedActionsData.0` — is empty, and `EditAction`'s write maps that empty array onto the record before reporting success.
The typing is real, because it went straight into the page's `data`; it is the page's own **Save** that persists it.
A header `EditAction` on an edit page is therefore a magnified view of the form already on the page rather than a second way to save it, which is what Filament's resolver makes it.
That sequence is pinned, so the day the behavior changes it changes visibly.

The second cost, also Filament's: **while the modal is open, the page carries the form's ids twice.**
One schema rendered in two places emits one set of ids in two places — on `EditArticle` with the modal mounted, the document holds `id="form.title"` and `id="form.slug"` twice each, and `label[for="form.title"]` twice.
That is invalid HTML, `document.getElementById()` collides, and clicking the modal's own label focuses the input *behind* the modal, because the browser matches the first element in document order.
It follows from what an embed is: the schema has one id path, not one per place it renders.
Closing it needs a render-time id scope on `EmbeddedSchema`, which Filament has no counterpart for either, so it is recorded rather than papered over — and "open the header Edit modal, then click a field label" belongs on the browser checklist of any change that touches this arm.

## Divergences

### The `canEdit()` term answers in `canAccess($parameters)`, not in `shouldRegisterNavigation()`

Filament's `EditRecord::shouldRegisterNavigation(array $parameters)` adds `canEdit($parameters['record'])` to the base's answer, which only the band asks, and leaves `canAccess()` the base's `true`, so the page itself is refused by `authorizeEdit()` alone.
Here `shouldRegisterNavigation()` stays the static flag and the term is the page's instance [`canAccess($parameters)`](page.md#a-pages-and-a-relation-managers-gate-is-an-instance-method-asked-on-an-unmounted-instance-from-the-panels-locators): `false` when `record` is missing or no object, as a band item naming another record by its key hands it, else the resource's edit response (`getEditAuthorizationResponse()`), which honors a `canEdit()` override only to deny, as the page's own `authorizeEdit()` does, so the band never offers an edit item the page refuses, though a `canEdit()` override that allows a record the voters refuse still lets the crumbs, search and the create redirect link it, as Filament's do.
It takes the place of [the base's record ladder](resource-pages.md#a-resource-pages-canaccess-is-asked-on-an-unmounted-instance-its-record-in-the-parameters), so the band hides the edit page from a user who may view the record but not update it, and opens it to one whose `update` is granted, or allowed by default, whatever `view` answers, as Filament's `authorizeEdit()` does.
Since the page's own check asks `canAccess()` too, an application that overrides `authorizeAccess()` alone to open the page to more users still meets the edit response there, where Filament's page would open; it overrides `canAccess()` as well.

### The save action reads `Save`, where Filament's catalogue says `Save changes`

The key is Filament's key path in the catalogue's shape, `resources.pages.edit_record.form.actions.save.label`, and the `sylament-panels` catalogue keeps the port's English `Save` under it.
A Filament locale file maps onto the key, so an imported translation of `Save changes` replaces the English as it stands.

### The document title of an edit page carries the record label, not the record title

Filament's edit page titles the document `Edit {getRecordTitle()}` — `Edit Alpha`.
Ours shows `Edit Article` in the browser tab while the page's own `<h1>` shows `Edit Alpha`, and the split is [`PageController`](routing.md)'s doing: it reads `$page->getTitle()` off the **locator instance** to build the document, before the page component is mounted and therefore before `$this->record` holds anything.
`InteractsWithRecord::getRecordTitle()` guards on exactly that and answers the resource's title-case record label instead; `getDefaultActionRecord()` and `getMountedActionSchemaRecord()` carry the same guard.

The guard is not cosmetic.
Without it, `getTitle()` on an un-mounted page calls `getRecord()`, which finds no key and throws a `LogicException` naming the page and the way to read the record — so **every** edit-page GET would fail, where a 404 would blame the visitor.

Revisit when `PageController` can mount the component before reading its title.
It cannot: mounting happens inside `{{ component(componentName, componentProps) }}` during the Twig render, and the title is needed to build the document that contains it.
A controller that resolved props and called the page's `mount()` itself would have both, at the cost of mounting twice or handing ux-twig-component a pre-mounted instance.

### A create modal on a record page is anonymous

`EditRecord::getDefaultActionRecord()` answers `null` for a `CreateAction` and the page's record for everything else.
Filament's record-page concern has no such arm — its `getDefaultActionRecord()` is `$this->hasRecord() ? $this->getRecord() : null`, so a `CreateAction` mounted on an edit page is handed the record that page is editing.

That is coherent in Filament because a create modal on a record page is nearly always a *relationship* create, where the page record is the parent the new row hangs off, and Eloquent's relationship arm reads it as exactly that.
Our relationship arm exists — `CreateAction::relationship()` ships and a relation manager answers `getDefaultActionRelationship()` — but it hangs off the *table* and the manager, never off an ambient page record, so on the page itself the same default would still be read the only other way it can be: as the record the create is *about*.
A `CreateAction` fills its modal blank and builds a new record on submit whatever it is handed, but its modal's schema is bound to the record it is handed.
Handed the page's record, a `unique()` field would skip it as its own, and the create modal would accept the value the page's record already holds.

Filament's own `ManageRelatedRecords` is the shape borrowed here, and ours ([manage-related-records.md](manage-related-records.md)) and the [relation manager](relation-manager.md) are that shape: each hands a create action the *parent*, deliberately and explicitly, through `getDefaultActionRelationship()`, rather than letting the ambient record stand in.
On the record page itself `null` stays the honest answer — a create modal there belongs to no record, and the resource's record class (the page's default record class, or `getMountedActionSchemaRecord()` for a form-row frame nothing else names) is all the schema needs to build a blank form.

### `handleRecordUpdate()` takes the mapped record, not the record and an array

Filament's `handleRecordUpdate(Model $record, array $data): Model` is `$record->update($data)`, because an Eloquent model mass-assigns an array.
Ours is `handleRecordUpdate(object $record): object`, handed the record `$schema->getData($data)` has already mapped the state onto, and its default only persists and flushes through the page's entity manager.
The mapping is the schema's, with the refusals that end it, so the hook receives a record that is ready to write rather than an array it would have to map again; a page that sets a value the form does not map sets it on the record here.
The create page makes the same move for `handleRecordCreation()` ([create-record.md](create-record.md#the-create-page-builds-its-record-in-makerecord-which-filaments-page-never-needs)).

### The notification title hook may return a translatable message

Filament types `getSavedNotificationTitle()` as `?string`; ours returns `string|TranslatableInterface|null`, and `getSavedNotification()` reads the answer through `translateText()` before the `blank()` check.
The create page does the same for `getCreatedNotificationTitle()`, and [its entry](create-record.md#the-notification-title-hook-may-return-a-translatable-message) holds the reasoning.
