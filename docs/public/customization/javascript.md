---
title: Controllers and events
description: "Call Sylament from your own Stimulus controllers and markup: the controllers, the sy: events, the live actions and the @sylament/support module."
---

Sylament's browser half is Stimulus controllers, `sy:` events, live actions and a JavaScript module, `@sylament/support`.
Your own controllers and markup call each of them.
`sylament/support` provides the module, and each package provides its own controllers.
[StimulusBundle: Symfony integration with Stimulus](https://symfony.com/bundles/StimulusBundle/current/index.html) registers each controller under an identifier.
[Live Components](https://symfony.com/bundles/ux-live-component/current/index.html) runs the components that the live actions and the `data-sy-action-*` attributes reach.
The `@sylament/support` entry of `importmap.php`, which [Installation](../getting-started/installation.md#loading-sylaments-javascript) explains, resolves the module in your own controllers.

Markup of your own can use Sylament without a controller.
An element with `data-sy-action-event` emits an event of a Live Component when the user clicks it, with the data in `data-sy-action-event-data`.
The example emits `postSaved` with the post's id, and every Live Component that listens for it receives the id.

<Example name="customization/javascript/post-saved-button" no-preview />

## Calling an exposed method from a controller

`resolveLiveHost()` takes an element and returns a promise of the Live Component that holds it, the `Component` object of Symfony UX Live Components.
The component is the element's closest live root, the element itself included.
The promise rejects at once when no live root holds the element.
It waits at most 2000 ms for a root whose controller has not connected yet.

`callSchemaComponentMethod()` calls a method that a schema component marks `#[Exposed]`, as [Custom schema components](../schemas/custom-components.md#exposing-a-method-to-the-browser) explains.
It takes the component that `resolveLiveHost()` returned, the key of the schema component and the method's name.
Its last argument is an object of the method's arguments keyed by parameter name.
It returns a promise of the method's result, which is `null` when the host refuses the call.
Calls to one component resolve in the order the controller made them.
The promise rejects when the request fails, and when the request ends with no result, as after a redirect.

The template of `SlugPreview` on Custom schema components passes the component's key as the `key` value.
The controller prints into an element that the template marks with `stimulus_target('slug-preview', 'slug')`.
The example is a controller that sends the title the user types to `slugify()`, and prints the slug the method returns in that element.

```js
// assets/controllers/slug-preview_controller.js
import { Controller } from '@hotwired/stimulus';
import { callSchemaComponentMethod, resolveLiveHost } from '@sylament/support';

export default class extends Controller {
    static values = { key: String };
    static targets = ['slug'];

    connect() {
        this.element.addEventListener('input', (event) => this.update(event));
    }

    async update(event) {
        const host = await resolveLiveHost(this.element);
        const slug = await callSchemaComponentMethod(
            host,
            this.keyValue,
            'slugify',
            { title: event.target.value },
        );

        this.slugTarget.textContent = slug;
    }
}
```

## Uploading a file from a controller

`uploadSchemaComponentFile()` sends one file to a schema component that implements `AcceptsUploadedFiles`, as [Custom schema components](../schemas/custom-components.md#accepting-an-uploaded-file) explains.
It takes the Live Component, the component's key, a file key of your own and the `File`.
It returns a promise of the array that `acceptUploadedFile()` returned.
The result is `null` when the component refuses the file outright.

The file key is one to 64 letters, digits or hyphens, and the host refuses any other.
Give each file its own key, because the key tells concurrent uploads to one component apart.
The promise rejects as the one of `callSchemaComponentMethod()` does.
The component's template writes the `input` and `status` targets with `stimulus_target()`, and binds the input's `change` to `upload`.
The example is a controller that uploads the file the user picks, with a UUID as the file key.
It prints the message the component answers when it refuses the file.

```js
// assets/controllers/resume-upload_controller.js
import { Controller } from '@hotwired/stimulus';
import { resolveLiveHost, uploadSchemaComponentFile } from '@sylament/support';

export default class extends Controller {
    static values = { key: String };
    static targets = ['input', 'status'];

    async upload() {
        const [file] = this.inputTarget.files;
        const host = await resolveLiveHost(this.element);
        const result = await uploadSchemaComponentFile(
            host,
            this.keyValue,
            crypto.randomUUID(),
            file,
        );

        this.statusTarget.textContent = result?.ok
            ? 'Uploaded'
            : (result?.message ?? 'The upload failed');
    }
}
```

## Configuring SortableJS and FilePond

Sylament's sortable lists run on SortableJS, and its file upload runs on FilePond.
Each controller dispatches an `init`, a `pre-connect` and a `connect` event from its own element, named `sy:sortable-init` and so on, and they bubble to `document`.
`init` carries the library and fires once per page, before the first instance.
`pre-connect` carries `options`, the object the controller passes to the library, which a listener changes in place.
`connect` carries the instance the controller has created.

Register a listener on `document` at the top level of the entry your page loads.
That is `assets/sylament.js` for a panel's pages, and the entry of your own pages, `assets/app.js` by default.
`event.target` is the controller's element, so a listener finds the field or list it concerns from there.
The file upload dispatches `pre-connect` each time it builds a FilePond instance, which is once the field is visible and again after the field reconnects.

A listener adds options and changes the ones it needs, and never replaces the options the controllers rely on.
For SortableJS these are `onEnd`, `draggable`, `handle` and `dataIdAttr`.
For FilePond these are `server`, `files`, `beforeAddFile`, `oninit`, `imageEditEditor`, `fileValidateTypeDetectType` and `disabled`.
A `connect` listener never calls `setOptions()` on one of them either.
The example waits 150 ms before a touch starts a drag in every sortable list of the page.

```js
// assets/sylament.js
import './stimulus_bootstrap.js';

document.addEventListener('sy:sortable-pre-connect', (event) => {
    event.detail.options.delay = 150;
    event.detail.options.delayOnTouchOnly = true;
});
```

The second example changes the idle label of the upload fields that carry the `data-contract-upload` attribute, which `extraAttributes()` adds, as [Component features](../schemas/components.md#adding-attributes-to-a-component) explains.
It then relabels the processing state of each instance it receives.

```js
// assets/sylament.js
document.addEventListener('sy:file-upload-pre-connect', (event) => {
    if (event.target.closest('[data-contract-upload]') !== null) {
        event.detail.options.labelIdle = 'Drop the contract here';
    }
});

document.addEventListener('sy:file-upload-connect', (event) => {
    event.detail.instance.setOptions({ labelFileProcessing: 'Sending' });
});
```

| Event | What it carries |
| --- | --- |
| `sy:sortable-init` | `{ Sortable }`, the SortableJS constructor, so a listener mounts a plugin on it |
| `sy:sortable-pre-connect` | `{ options }`, the options of `Sortable.create()` |
| `sy:sortable-connect` | `{ instance }`, the SortableJS instance of the list |
| `sy:file-upload-init` | `{ FilePond }`, FilePond's module, so a listener registers a plugin after the controller's own eight |
| `sy:file-upload-pre-connect` | `{ options }`, the options of `FilePond.create()` |
| `sy:file-upload-connect` | `{ instance }`, the FilePond instance of the field |

## Emitting a Live Component event from any element

`data-sy-action-event` makes a click on the element, or on one inside it, emit an event of Symfony UX Live Components.
The event is not a DOM event.
Each Live Component with a `#[LiveListener]` method for its name runs the method, as [Action features](../actions/actions.md#dispatching-a-live-component-event) explains for an action that dispatches.
The attributes are the ones that action writes, so markup of your own works the same without an action.

The click emits from the Live Component that holds the element, or from the first one of the page when none does.
It emits nothing on a page without one.
The data is a JSON object, and `{}` when `data-sy-action-event-data` is absent.
Malformed JSON throws a `SyntaxError` that names the event, and the click delivers nothing.
A Live Component that does not connect within 2000 ms leaves an uncaught error that names it.
The example is the Live Component that listens for the button of the opening and keeps the id it receives.

<Example name="customization/javascript/saved-post-counter" no-preview />

| Attribute | What it does |
| --- | --- |
| `data-sy-action-event` | Names the event; an empty name emits nothing |
| `data-sy-action-event-data` | Holds the event's data as a JSON object |
| `data-sy-action-dispatch-to` | Emits only to the Live Components of the name it holds, `SavedPostCounter` for the example's |
| `data-sy-action-dispatch-self` | Emits only to the Live Component that holds the element, or to every listener from the page's first one when none holds it; a valueless marker |
| `data-sy-action-close` | Closes the [Notification](../notifications/notification.md) that holds the element when the user clicks it, after the dispatch controller has read the element's own data |

## Calling Sylament's live actions from your markup

`live_action()` of Symfony UX Live Components writes the attributes that make a click call a live action, as [Button](../support/button.md#running-an-action-on-a-click) shows.
The live action belongs to the Live Component that holds the element.
The traits that host Sylament's actions and tables declare the live actions its templates call.
Markup of your own calls them by name too.

Every row but `register()`, `request()` and `resetPassword()` is a `#[LiveAction]` method of `HasActions` from `sylament/actions` or of the concerns that `HasTable` from `sylament/tables` composes.
A Live Component that uses the trait has it, and so does a panel page that uses it.
The other three are live actions of the pages that [Account pages](../panels/account-pages.md) explains: the registration page and the two password reset pages each declare one.
A call passes a row's arguments by name, as `live_action('sortTable', {column: 'title'})` passes `column`.

Each live action answers a request to the live route, also one no markup of yours calls, and the browser writes its arguments.
A Live Component of your own that keeps UX's route answers under `/_components`, and a panel's page under its own path.
[Rendering a table in a Live Component](../live-components/tables.md#declaring-the-table) warns that an `access_control` rule must cover that route.

`<twig:SylamentActions:Modals />` draws the modal of an action that opens one, as [Rendering actions in a Live Component](../live-components/actions.md#rendering-an-action-in-the-template) explains.
A component declares the action in a `publishAction()` method, as [Rendering actions in a Live Component](../live-components/actions.md#declaring-the-components-actions) explains.
The example is a button that mounts the `publish` action of such a component, and the tag draws its modal.

<Example name="customization/javascript/mount-action-button" no-preview />

| Live action | What it does |
| --- | --- |
| `mountAction()` | Mounts the action `name`, with `arguments` and `context`, where only a table row's `recordKey` binds a record. Opens its modal, or runs an action that has none. A missing or disabled action mounts nothing |
| `callMountedAction()` | Runs the mounted action with `arguments` merged in. Validates the modal's form first, then sends the notification and the redirect |
| `unmountAction()` | Closes the mounted action's modal. `cancelParentActions` set to `false` closes only it, `true` every mounted action, and a name every action down to and including the one of that name |
| `groupTable()` | Groups the records by the group `group` names, `direction` being `asc` or `desc`. A blank group clears the grouping, and an unknown one changes nothing |
| `loadTable()` | Loads the records of a table that has `lazyLoaded()`, as [Records](../tables/records.md#loading-the-records-lazily) explains |
| `toggleTableReordering()` | Turns the reordering of a `reorderable()` table on or off, as [Table](../tables/table.md#reordering-the-records) explains |
| `reorderTable()` | Gives the records of the keys in `order` the positions they already hold, in that order, reversed for a descending table, so the other records keep theirs. When one of those positions is null or two tie, it numbers the records from 1 instead |
| `moveTableRecord()` | Moves the record `recordKey` one step `up` or `down` while the table is reordering |
| `resetTableSearch()` | Clears the search and returns to page 1 |
| `resetTableColumnSearch()` | Clears the search of the column `column`, when that column is individually searchable |
| `resetTableColumnSearches()` | Clears the search of every column |
| `selectAllTableRecords()` | Selects every selectable record on all pages |
| `callTableColumnAction()` | Runs the `action()` closure of the column `name` for the record `recordKey`, as [Column features](../tables/columns.md#running-an-action-from-a-cell) explains. A hidden or unknown column, or record, does nothing |
| `updateTableColumnState()` | Writes `input` to the record `record` through the editable column `column`, after validating it. A hidden, disabled or non-editable column does nothing |
| `sortTable()` | Sorts by the sortable column `column`. Without `direction`, a call on the sorted column cycles ascending, descending and no sort |
| `applyTableColumnManager()` | Applies the column state `state`, or the draft the column manager wrote, and remembers it |
| `resetTableColumnManager()` | Restores the default columns |
| `applyTableFilters()` | Applies the filter values the user has set, as [Filters](../tables/filters.md#applying-filters-as-the-user-changes-them) explains for deferred filters |
| `removeTableFilter()` | Resets the filter `filterName`, or only its field `field` |
| `removeTableFilters()` | Resets every filter whose indicators the user can remove, the search and the column searches |
| `resetTableFiltersForm()` | Refills the filters form with its defaults |
| `gotoTablePage()` | Shows the page `page`, page 1 for a smaller number |
| `register()` | Submits the form of a panel's registration page, which registers the visitor and signs them in |
| `request()` | Submits the form of a panel's page that asks for a password reset link, which emails the link |
| `resetPassword()` | Submits the form of the page a password reset link opens, which stores the new password |

## Binding your markup to Sylament's live props

A Live Component binds an input to one of its writable props with `data-model`.
The modifiers `debounce()` and `on(change)` set when the input sends its value, as Symfony UX Live Components explains.
Sylament's templates bind its own props the same way, so an input of your own can bind them too.
The table searches its `searchable()` columns as the user types, as [Column features](../tables/columns.md#searching-a-column) explains, and keeps its own search field, bound to the same prop.
The example adds a search input to a table's Live Component, bound to `tableSearch` with a debounce of 300 ms.

<Example name="customization/javascript/table-search" no-preview />

| Live prop | What it holds |
| --- | --- |
| `tableSearch` | The search term of a table's search field |
| `tableColumnSearches` | The search terms of the individually searchable columns, bound as `tableColumnSearches.<column>` |
| `tableRecordsPerPage` | The number of records per page that the user picked |
| `tableFilters` | The applied value of each filter, bound as `tableFilters.<filter>.<field>` |
| `tableDeferredFilters` | The draft the user edits under `deferFilters()` before they apply it, bound as `tableDeferredFilters.<filter>.<field>` |
| `mountedActionsData` | The form data of the mounted actions' modals, bound as `mountedActionsData.<depth>.<field>` by the action's nesting depth |
| `activeRelationManager` | The key of the open relation manager tab on an edit page, which the `relation` query parameter carries, as [Relation managers](../panels/relation-managers.md#registering-relation-managers-on-a-resource) explains |

## Making a list of your own sortable

`sylament--support--sortable` makes the element a sortable list of SortableJS, the controller that Sylament's repeater, key-value field, tags input and tables use.
Write it on the list element with `stimulus_controller()` of StimulusBundle.
Mark each child that the user can drag with `data-sortable-item` and its key, and mark the part of it that starts a drag with `data-sortable-handle`.
A child without the item marker neither drags nor counts, so a list can hold other elements between its items.
An item without a handle cannot be dragged.

The controller never writes the new order, and your code stores it.
It dispatches `sy:sortable-end` after a real move, on the list element and without bubbling.
Its detail holds `items`, the keys of every draggable child in the new order, and `item`, the key of the dragged child.
`oldDraggableIndex` and `newDraggableIndex` count the draggable children only.
Bind the event on the list element, for example with `stimulus_action()` of StimulusBundle, as `sy:sortable-end->post-list#reordered`.

Two values set the list, and the controller reads them when it connects.
`animationDuration` is the animation in milliseconds, 300 unless you set it, and `group` names a group so that lists of the same group exchange items.
`stimulus_controller()` writes them as `data-sylament--support--sortable-animation-duration-value` and `data-sylament--support--sortable-group-value`.
The example is a list of three posts with a 150 ms animation, where the drag works and nothing is stored.

<Example name="customization/javascript/sortable-list" />

Write the controller `post-list` on the same list element, with its `url` value and `stimulus_action('post-list', 'reordered', 'sy:sortable-end')`.
It then sends the new order to your application.

```js
// assets/controllers/post-list_controller.js
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = { url: String };

    async reordered(event) {
        await fetch(this.urlValue, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ posts: event.detail.items }),
        });
    }
}
```

## Copying text to the clipboard from your own markup

`sylament--support--clipboard` is the controller of a copyable table cell and text entry.
It copies a text to the clipboard when the user clicks the element or presses Enter or Space on it.
Write `role="button"` and the class `sy-copyable` on the element, which gives it a pointer, a focus ring and the confirmation bubble.
Bind its action `sylament--support--clipboard#copy` to `click`, `keydown.enter` and `keydown.space`, since the element is not a button.
The controller sets `tabindex="0"` itself.
Give the element an accessible name, since the controller adds none.

Four values set the control.
`text` is the text to copy.
`message` is the confirmation and `failureMessage` the text shown when the browser refuses the copy, and neither has a default, so set both.
`duration` is how long the confirmation shows, 2000 milliseconds unless you set it.
`stimulus_controller()` writes the four as `data-sylament--support--clipboard-text-value`, `data-sylament--support--clipboard-message-value`, `data-sylament--support--clipboard-failure-message-value` and `data-sylament--support--clipboard-duration-value`.

For that long the element carries `data-copied` and `data-copy-message`, the message, and one element at the end of `<body>` announces it to screen readers.
A browser outside a secure context, a page that is neither HTTPS nor `localhost`, refuses the copy, and the element then shows `failureMessage`.
The example copies an email address, with the texts from Sylament's own catalogue, and a click shows the confirmation in a bubble over the text.

<Example name="customization/javascript/clipboard" />

## Overriding the theme switcher's markup

`<twig:SylamentSupport:ThemeSwitcher>` draws three buttons that pick the light mode, the dark mode or the operating system's, as [Dark mode](../styling/dark-mode.md#showing-a-theme-switcher) explains.
Replace its template to draw them your way, as [Templates](templates.md#replacing-a-whole-template) explains for a whole template, and keep the pieces of the controller `sylament--support--theme`.

Write the controller on the root, with its `defaultMode` value, which `stimulus_controller()` writes as `data-sylament--support--theme-default-mode-value`.
That value is the mode the controller presses on a page without the theme script when the user has stored no choice.
Write the target `button` on each button, as `data-sylament--support--theme-target="button"`.
Write the action `sylament--support--theme#select` on each button too, which reads the button's `data-theme`: `light`, `dark` or `system`.
The controller sets `aria-pressed` on the button of the current mode, so style that state.
A button with another `data-theme`, or the pressed one, does nothing on a click.

`select` dispatches `sy:theme-changed` on `window` with `detail: { mode }` when it changes the mode.
The theme script applies and stores the mode, so the page needs the script, as [Dark mode](../styling/dark-mode.md#adding-the-theme-script-to-your-own-page) explains.
The example draws a text button for each mode.

<Example name="customization/javascript/theme-switcher" no-preview />

## Turning off an action's click handler

`liveComponentClickHandlerEnabled(false)` makes an action draw its control with no click binding of its own.
The control then mounts nothing and emits no event, so the markup around it supplies the behavior.
An action with `url()` has no click binding either, as [Action features](../actions/actions.md#opening-a-url) explains.
Nor has one with `submit()`, as [Action features](../actions/actions.md#submitting-a-form) explains.
`close()` keeps its own binding, as [Action features](../actions/actions.md#closing-the-modal-or-the-notification) explains.
The example draws a Copy link button.
Its `data-action` hands the click to the `copy` method of a Stimulus controller of your own, `share-link`, on an element around the button.

<Example name="customization/javascript/copy-link-action" no-preview />

## Typing the events and the module in TypeScript

`@sylament/support` ships declarations for the module and for its events, and an application that checks types points TypeScript at them.
`paths` in your `tsconfig.json` maps the specifier to the declaration in `vendor/`.
`include` adds the events' declarations, which type `addEventListener()` for each `sy:` event on the target it is heard on: `window`, `document` or an element.
UX Live's declarations import `@hotwired/stimulus`, so install it as a development dependency to type `resolveLiveHost()` and the helpers.

```json
{
    "compilerOptions": {
        "paths": {
            "@sylament/support": [
                "./vendor/sylament/support/assets/dist/utils/index.d.ts"
            ],
            "@symfony/ux-live-component": [
                "./vendor/symfony/ux-live-component/assets/dist/live_controller.d.ts"
            ]
        }
    },
    "include": [
        "assets",
        "vendor/sylament/support/assets/dist/types/events.d.ts"
    ]
}
```

An application that only listens to the events includes the events' declaration and needs neither alias.
The example reads the mode of `sy:theme-changed` with its type, and imports a detail type by name.

```ts
import type { SortableEndDetail } from '@sylament/support';

window.addEventListener('sy:theme-changed', (event) => {
    console.log(event.detail.mode);
});

export function movedKeys(detail: SortableEndDetail): string[] {
    return detail.items;
}
```

`dist/types/events.d.ts` of `sylament/support` declares these types, and `@sylament/support` exports each of them.
A library type holds only the members an extender needs, so it needs no import from the library.

| Type | What it holds |
| --- | --- |
| `FilePondInstance` | A FilePond instance: its `element` and `setOptions()` |
| `FilePondLibrary` | The FilePond module: `create()` and `registerPlugin()` |
| `FileUploadConnectDetail` | The detail of `sy:file-upload-connect`: `{ instance }` |
| `FileUploadInitDetail` | The detail of `sy:file-upload-init`: `{ FilePond }` |
| `FileUploadPreConnectDetail` | The detail of `sy:file-upload-pre-connect`: `{ options }` |
| `ModalDetail` | `{ id }`, the id of the modal or the section the event targets: the detail of `sy:open-modal`, `sy:close-modal` and the four section events |
| `SortableConnectDetail` | The detail of `sy:sortable-connect`: `{ instance }` |
| `SortableEndDetail` | The detail of `sy:sortable-end`: `items`, `item`, `oldDraggableIndex` and `newDraggableIndex` |
| `SortableInitDetail` | The detail of `sy:sortable-init`: `{ Sortable }` |
| `SortableInstance` | A SortableJS instance: its `el`, `option()` and `toArray()` |
| `SortableLibrary` | The SortableJS constructor: `create()` and `mount()` |
| `SortablePreConnectDetail` | The detail of `sy:sortable-pre-connect`: `{ options }` |
| `ThemeChangedDetail` | The detail of `sy:theme-changed`: `{ mode }` |
| `ThemeMode` | `'light'`, `'dark'` or `'system'`, the modes of `sy:theme-changed` |

## Controller identifiers

StimulusBundle names each controller of a Sylament package `sylament--<package>--<key>`, from the package's entry in `assets/controllers.json` and the key under it.
Every controller loads with the page except `sylament--forms--file-upload`, which loads when a file upload field appears.
Only the sortable, clipboard and theme controllers, and the modal's `dismiss` action, take values, targets or actions from your markup.

| Identifier | Where it runs |
| --- | --- |
| `sylament--support--core` | No element; it keeps `@sylament/support` loaded |
| `sylament--support--section` | Each collapsible [Section](../support/section.md#collapsing-the-section) |
| `sylament--support--sortable` | Each sortable list, as [Making a list of your own sortable](#making-a-list-of-your-own-sortable) explains |
| `sylament--support--modal` | Each [Modal](../support/modal.md#opening-and-closing-the-modal) |
| `sylament--support--dropdown` | Each [Dropdown](../support/dropdown.md) |
| `sylament--support--clipboard` | Each copy control, as [Copying text to the clipboard from your own markup](#copying-text-to-the-clipboard-from-your-own-markup) explains |
| `sylament--support--theme` | The theme switcher, as [Overriding the theme switcher's markup](#overriding-the-theme-switchers-markup) explains |
| `sylament--support--limited-list` | Each [Text column](../tables/text-column.md) or text entry whose list the user expands |
| `sylament--forms--checkbox-list` | Each [Checkbox list](../forms/checkbox-list.md) with a search field or a select-all toggle |
| `sylament--forms--file-upload` | Each [File upload](../forms/file-upload.md) field, as [Configuring SortableJS and FilePond](#configuring-sortablejs-and-filepond) explains |
| `sylament--forms--key-value` | Each [Key-value](../forms/key-value.md) field |
| `sylament--forms--repeater` | Each [Repeater](../forms/repeater.md) that collapses or moves its items |
| `sylament--forms--select` | Each [Select](../forms/select.md) that is not native |
| `sylament--forms--tags-input` | Each [Tags input](../forms/tags-input.md) |
| `sylament--forms--text-input` | Each [Text input](../forms/text-input.md) that reveals a password or copies its value |
| `sylament--forms--textarea` | Each [Textarea](../forms/textarea.md) that autosizes |
| `sylament--schemas--schema` | The root schema of a Live Component |
| `sylament--schemas--tabs` | A [Tabs](../schemas/tabs.md) component that switches its tabs in the browser |
| `sylament--schemas--wizard` | Each [Wizard](../schemas/wizard.md) |
| `sylament--actions--dispatch` | No element; it listens to every click for `data-sy-action-event`, as [Emitting a Live Component event from any element](#emitting-a-live-component-event-from-any-element) explains |
| `sylament--tables--column-manager` | The content of the [Column manager](../tables/column-manager.md) |
| `sylament--tables--editable-cell` | Each cell of a [Text input column](../tables/text-input-column.md), a [Toggle column](../tables/toggle-column.md), a [Select column](../tables/select-column.md) and a [Checkbox column](../tables/checkbox-column.md) |
| `sylament--tables--table` | A [Table](../tables/table.md) that has selection, reordering, lazy loading, polling or grouping |
| `sylament--notifications--notifications` | The stack that shows the [Notification](../notifications/notification.md)s of a page |
| `sylament--notifications--notification` | Each toast, with `data-sy-action-close` as [Emitting a Live Component event from any element](#emitting-a-live-component-event-from-any-element) explains |
| `sylament--panels--global-search` | The panel's [Global search](../panels/global-search.md) field |
| `sylament--panels--sidebar` | The root of the panel's [Layout](../panels/layout.md) when the panel has navigation, which drives the sidebar's drawer and its groups' collapse |
| `sylament--panels--spa` | The `<body>` of each panel page, which turns [SPA mode](../panels/spa-mode.md) on or off |
| `sylament--panels--unsaved-changes` | Each page that warns about unsaved changes |
