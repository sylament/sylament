---
description: The notifications bundle class, the session and live delivery pair it wires, its asset registration and the package manifest.
ports:
  - vendor/filament/notifications/src/NotificationsServiceProvider.php
  - vendor/filament/notifications/src/NotificationMailbox.php
  - vendor/filament/notifications/src/Http/Middleware/
  - vendor/filament/notifications/resources/lang/en/notification.php
  - vendor/filament/notifications/composer.json
  - vendor/filament/notifications/resources/css/index.css
  - vendor/filament/notifications/resources/js/index.js
owns:
  - packages/notifications/assets/src/styles/index.css
  - packages/notifications/src/Delivery/
  - packages/notifications/src/SylamentNotificationsBundle.php
---
# SylamentNotificationsBundle (notifications)

[`Sylament\Notifications\SylamentNotificationsBundle`](../../../packages/notifications/src/SylamentNotificationsBundle.php) is the notifications bundle class, documented here with the delivery pair it wires and the session factory that registers the bag, [`SessionNotifications`](../../../packages/notifications/src/Delivery/SessionNotifications.php) (the flash bag of its own, with `push()` / `pull()`) and [`LiveDeliverySubscriber`](../../../packages/notifications/src/Delivery/LiveDeliverySubscriber.php) (the live arm), and with the package manifest it ships behind.
It ports Filament's [`NotificationsServiceProvider`](../../../vendor/filament/notifications/src/NotificationsServiceProvider.php), Spatie's `PackageServiceProvider` lifecycle becoming a Symfony `AbstractBundle` via [`SylamentBundle`](../../../packages/support/src/SylamentBundle.php).
What the port adds on top of the provider's responsibilities is container wiring, which Filament needs none of.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Notification`, the delivery pair, the color policies and the Twig component as services](../../../packages/notifications/src/SylamentNotificationsBundle.php) | — (Sylament-only; Filament's provider binds no services) | done | — | [diverges](#the-bundle-registers-container-services-which-filaments-provider-has-no-counterpart-for) |
| [`SessionNotifications` — the `sylament_notifications` flash bag](../../../packages/notifications/src/Delivery/SessionNotifications.php) | [`NotificationMailbox::push()` / `pull()`](../../../vendor/filament/notifications/src/NotificationMailbox.php) | done | — | [diverges](#a-flash-bag-of-its-own-replaces-filaments-notification-mailbox-and-owns-the-key) · [semantics](#reading-skips-a-new-session-as-appflashes-does) · [semantics](#a-stateless-route-renders-an-empty-stack) |
| [`NotificationsSessionFactory` — registers the bag on every session](../../../packages/notifications/src/Delivery/NotificationsSessionFactory.php) | — (Sylament-only; Filament's mailbox needs no session bag) | done | — | [diverges](#a-flash-bag-of-its-own-replaces-filaments-notification-mailbox-and-owns-the-key) |
| [`LiveDeliverySubscriber` — the live arm](../../../packages/notifications/src/Delivery/LiveDeliverySubscriber.php) | [`PublishNotifications`](../../../vendor/filament/notifications/src/Http/Middleware/PublishNotifications.php) | done | — | [diverges](#the-live-delivery-decision-point-is-a-prerenderevent-subscriber-not-a-publishing-middleware) · [diverges](#there-is-no-follow-up-pull-because-the-toast-travels-in-the-same-response) · [diverges](#a-send-during-the-acting-components-own-render-waits-for-the-next-request) · [semantics](#a-redirecting-live-action-keeps-its-toast-for-the-destination-page-for-free) · [semantics](#the-subscriber-is-a-scoped-listener-so-only-a-live-components-render-dispatches-to-it) · [semantics](#a-live-notification-on-a-page-without-the-stack-is-lost) |
| [AssetMapper prepend — `@sylament/notifications`](../../../packages/notifications/src/SylamentNotificationsBundle.php) | [`FilamentAsset::register([Js::make('notifications', …)])`](../../../vendor/filament/notifications/src/NotificationsServiceProvider.php), [`resources/js/index.js`](../../../vendor/filament/notifications/resources/js/index.js) | done | — | [diverges](#asset-registration-is-an-assetmapper-prepend-and-the-css-rides-supports-build) |
| [Stylesheet entry point](../../../packages/notifications/assets/src/styles/index.css) | [`resources/css/index.css`](../../../vendor/filament/notifications/resources/css/index.css) | done | — | [diverges](#asset-registration-is-an-assetmapper-prepend-and-the-css-rides-supports-build) |
| [`@SylamentNotifications` template namespace](../../../packages/notifications/templates) | [`->hasViews()`](../../../vendor/filament/notifications/src/NotificationsServiceProvider.php) | done | — | [diverges](../schemas/schemas-bundle.md#the-view-namespace-is-registered-by-symfony-convention-not-by-an-explicit-provider-call) |
| [The package manifest's `symfony/*` requires](../../../packages/notifications/composer.json) | [`notifications/composer.json`](../../../vendor/filament/notifications/composer.json) | in progress | — | [detail](#no-test-pins-the-manifests-symfony-requires) · [diverges](#the-manifest-declares-every-symfony-package-src-imports) |
| `Livewire::component('notifications', …)` | [`packageBooted()`](../../../vendor/filament/notifications/src/NotificationsServiceProvider.php) | done | — | [diverges](#the-stack-is-registered-as-a-twig-component-not-a-live-one) |
| `Livewire::component('database-notifications', …)` | [`packageBooted()`](../../../vendor/filament/notifications/src/NotificationsServiceProvider.php) | blocked | the database-notifications panel | [detail](#the-database-notifications-registration-waits-on-its-panel) |
| [Translations (`->hasTranslations()`) — the `sylament-notifications` catalogue](../../../packages/notifications/translations/sylament-notifications+intl-icu.en.yaml) | [`configurePackage()`](../../../vendor/filament/notifications/src/NotificationsServiceProvider.php), [`resources/lang/en/notification.php`](../../../vendor/filament/notifications/resources/lang/en/notification.php) | done | — | [semantics](#the-catalogue-is-found-by-the-bundles-translations-directory-and-holds-the-close-label-alone) |
| `Testable::mixin(new TestsNotifications)` | [`packageBooted()`](../../../vendor/filament/notifications/src/NotificationsServiceProvider.php) | skipped | — | [diverges](#livewire-specific-provider-responsibilities-are-dropped-not-ported) |
| [The tester's `NotificationRecorder`, registered only in test mode](../../../packages/notifications/src/SylamentNotificationsBundle.php) (`configureTesting()`) | — | done | — | [tests-notifications.md](tests-notifications.md#the-recorder-exists-only-when-frameworktest-is-on-and-answers-for-one-request) |
| `$this->app->scoped(NotificationMailbox::class)` | [`packageRegistered()`](../../../vendor/filament/notifications/src/NotificationsServiceProvider.php), [`NotificationMailbox`](../../../vendor/filament/notifications/src/NotificationMailbox.php) | skipped | — | [diverges](#a-flash-bag-of-its-own-replaces-filaments-notification-mailbox-and-owns-the-key) |
| The `PublishNotifications` middleware, prepended to the HTTP kernel | [`packageBooted()`](../../../vendor/filament/notifications/src/NotificationsServiceProvider.php), [`PublishNotifications`](../../../vendor/filament/notifications/src/Http/Middleware/PublishNotifications.php) | skipped | — | [diverges](#the-live-delivery-decision-point-is-a-prerenderevent-subscriber-not-a-publishing-middleware) |
| The `InitializeNotificationMailbox` middleware and the `RouteMatched` listener that adds it to every route | [`packageBooted()`](../../../vendor/filament/notifications/src/NotificationsServiceProvider.php), [`InitializeNotificationMailbox`](../../../vendor/filament/notifications/src/Http/Middleware/InitializeNotificationMailbox.php) | skipped | — | [diverges](#a-flash-bag-of-its-own-replaces-filaments-notification-mailbox-and-owns-the-key) |
| The `Login` / `Logout` listeners' `rotateScope()` | [`packageBooted()`](../../../vendor/filament/notifications/src/NotificationsServiceProvider.php) | blocked | auth | [detail](#carrying-a-pending-toast-across-a-logout-waits-on-auth) · [diverges](#a-flash-bag-of-its-own-replaces-filaments-notification-mailbox-and-owns-the-key) |

## Details

### No test pins the manifest's `symfony/*` requires

The monorepo resolves every package out of one root `vendor/`, so a require dropped from [`composer.json`](../../../packages/notifications/composer.json) fails nothing in this suite and breaks only the split repository.
A manifest entry is assertable all the same: a manifest scan decodes a package's `composer.json` and pins the requires and suggests no other check sees, tables' `symfony/html-sanitizer` require among them.
No test reads this manifest.
What is missing is a case of that scan pinning each `symfony/*` key the [divergence below](#the-manifest-declares-every-symfony-package-src-imports) names, the catalogue's four requires among them, and `sylament/actions` as a require rather than a suggest.

### The database-notifications registration waits on its panel

`Livewire::component('database-notifications', DatabaseNotifications::class)` registers the panel that lists a user's stored notifications, a separate Livewire component with its own actions host, its own pagination and its own polling interval.
Nothing of it is ported, so there is nothing to register.

**Next step:** build the database-notifications panel.
Unlike the toast stack, that component is free to be a UX **live** component: it holds stored server-side state by nature, which is what the toast stack deliberately [does not](notifications.md#the-stack-holds-no-server-side-collection-so-filaments-collection-is-not-ported).

### Carrying a pending toast across a logout waits on auth

Filament carries a pending toast across a logout, which the port's flash bag does not ([why](#a-flash-bag-of-its-own-replaces-filaments-notification-mailbox-and-owns-the-key)).
The port waits because a carrier imports `LogoutEvent` from `symfony/security-http` and is tested against a firewall in the test kernel, both of which the auth work brings.

**Next step:** with auth, add a `LogoutEvent` subscriber that takes the pending toasts before the invalidation (priority above 0) and puts them back after it (priority below 0), or record why not.

## Semantics

### A redirecting live action keeps its toast for the destination page, for free

Filament's `PublishNotifications` middleware publishes a redirecting component's notifications to the session-scoped mailbox like any other and flags the response with `X-Filament-Notifications-Redirect`, so the page the user lands on pulls them from its `mount()`.
The port needs no equivalent check: a redirecting live action returns a `Response`, so UX's `onKernelView()` never renders the component, no `PreRenderEvent` fires, the subscriber never runs, and the flash survives to the next request untouched.
Same semantics, arrived at by not having a code path rather than by adding a guard, which is why a reader looking for the redirect check finds nothing.

### A live notification on a page without the stack is lost

The subscriber drains the flash and dispatches `sy:notification` whether or not a stack listens, since a live request does not render the page; with no stack the event goes unheard and the notification is gone, as in Filament, whose stack-less page never pulls the batch.

### Reading skips a new session, as `app.flashes` does

`SessionNotifications::pull()` returns at once on a request that has no session, or whose session is new: no cookie, so no previous session, and no id yet.
That is the guard of Symfony's `AppVariable::getFlashes()`, so a cookieless first visit stays sessionless, and a visitor who holds a session cookie still has the session started.
A notification sent earlier in the same request has started the session, so it has an id and still renders.
`push()` has no such guard, so `send()` outside a request still fails fast.

### A stateless route renders an empty stack

`pull()` also returns at once on a route marked `_stateless`, so the tag reads no session there and one layout serves stateless and stateful routes.
A pending notification is not read, so it waits for the next stateful page that renders the tag.

### The subscriber is a scoped listener, so only a live component's render dispatches to it

The bundle tags [`LiveDeliverySubscriber`](../../../packages/notifications/src/Delivery/LiveDeliverySubscriber.php) with `ux.twig_component.scoped_listener` and `metadata: live`, so ux-twig-component dispatches `PreRenderEvent` only for a component whose metadata carries `live`, the components the subscriber's own metadata guard lets through.
With `kernel.debug` off, a panel page's 31 `PreRenderEvent` dispatches fall to the 2 of its live components.
With `kernel.debug` on, ux-twig-component's own component logger listener subscribes to `PreRenderEvent` unscoped, so every render still dispatches, and the subscriber's guard still returns early for a component that is not live.
An application's own `PreRenderEvent` listener without the tag turns the scope off the same way, which loses the saving and changes no behavior.
No test pins the tag: a pin needs a kernel booted with debug off, which the suite's "leave debug on" rule ([test-infrastructure.md](../../internals/test-infrastructure.md)) keeps out, for a saving no rendered output shows.

### The catalogue is found by the bundle's translations directory and holds the close label alone

`->hasTranslations()` registers Filament's `filament-notifications` namespace from [`resources/lang/`](../../../vendor/filament/notifications/resources/lang).
The port registers nothing: [no wiring](../../internals/i18n.md#every-package-ships-its-catalogue-in-translations-which-loads-with-no-wiring) is needed, and [`translations/sylament-notifications+intl-icu.en.yaml`](../../../packages/notifications/translations/sylament-notifications+intl-icu.en.yaml) is the `sylament-notifications` domain.
It holds `notification.actions.close.label`, the one text the toast ships; the title, the body and the actions' labels belong to the application.

Filament's `database.php` keys (`database.modal.*`) have no site, because the database-notifications modal is [unported](#the-database-notifications-registration-waits-on-its-panel).
They join the catalogue under Filament's key paths when that panel lands.

## Divergences

### The bundle registers container services, which Filament's provider has no counterpart for

`NotificationsServiceProvider` binds nothing into the Laravel container: a Filament `Notification` is built by `app(static::class, …)` and any dependency is filled reflectively without a registration.
Symfony's container cannot do that, so [`loadExtension()`](../../../packages/notifications/src/SylamentNotificationsBundle.php) registers four groups explicitly: `->set(Notification::class)` (at `src/` root, so it takes the same explicit `set()` actions' `Action` does rather than a `Components/` glob), the three `Delivery\` services (`SessionNotifications`, `NotificationsSessionFactory` decorating `session.factory`, and `LiveDeliverySubscriber`), the two `Colors\Components\` globs, and the `Twig\Components\` glob for the stack.

Each one is load-bearing.
The `Notification` registration is what makes `make()` return a container-built, non-shared instance, which is in turn what lets the `#[Required]` `setSessionNotifications()` setter reach the real service; without it `send()` throws by design rather than writing nowhere.
The color globs carry `->public()`, because `ColorManager` resolves a policy from the container **by class-string** and a private service is unreachable through `Container::get()`.
The `Delivery\` services are `autoconfigure()`d, which is what tags `LiveDeliverySubscriber` as an event subscriber; the bundle nowhere mentions `kernel.event_subscriber`, and the subscriber's one explicit tag is `ux.twig_component.scoped_listener` ([semantics](#the-subscriber-is-a-scoped-listener-so-only-a-live-components-render-dispatches-to-it)).

Permanent: the registration is the Symfony-idiom replacement for Laravel's reflective container, filed as a provider row because the provider is where the responsibility would sit if Laravel needed one, which is why the row's _Ports_ cell names no Filament source.

### A flash bag of its own replaces Filament's notification mailbox, and owns the key

Filament's `send()` pushes onto a request-scoped `NotificationMailbox`, which holds the pending list in memory, publishes it into a cache store under a key derived from a per-session scope (`filament.notifications.mailbox`, set up by the `InitializeNotificationMailbox` middleware that a `RouteMatched` listener adds to every route), and answers `pull()` and `tryPull()` from there; a login or a logout rotates the scope, carrying the published notifications over.
Sylament routes the write and the read through one class, [`SessionNotifications`](../../../packages/notifications/src/Delivery/SessionNotifications.php), whose `BAG_NAME` (`sylament_notifications`) names the session bag and whose consumers are `send()`, the subscriber and the stack component.
[`NotificationsSessionFactory`](../../../packages/notifications/src/Delivery/NotificationsSessionFactory.php) decorates `session.factory`, so every session the application creates carries a second `FlashBag`, registered under that name, and the notifications live under its `notifications` key.

The store is a **flash bag**, not a cache store, and that is the substantive part: a flash entry is read-once by definition, so `pull()` is a `get()` and the "drain on read" behavior both readers rely on is the bag's, not ours.
The bag is one of its own because `app.flashes` reads only the default bag: kept there, an untyped `{% for type, messages in app.flashes %}` loop before the tag drained the notifications and, in debug, failed the page with an array-to-string conversion.
The bag lives in the session, so the port keeps no scope of its own to initialize or rotate.
Symfony Security's default `session_fixation_strategy: migrate` (`SessionAuthenticationStrategy`) regenerates the session id and keeps its data, so a pending toast survives a login.
Its default `logout.invalidate_session: true` (`SessionLogoutListener`) clears every bag, so a toast sent before a logout is lost where Filament's `rotateScope(shouldPreservePublishedNotifications: true)` carries it over.
An application keeps it by setting `invalidate_session: false`.
That keeps every other session value as well.
Two hardenings come with owning the accessor.
`pull()` filters the bag: an entry that is not an array, or is an array with a non-string key, is dropped rather than handed to `fromArray()`, because session contents are attacker-adjacent input by the time they are read.
And a bag that is not a `FlashBagInterface` raises a `LogicException` naming its type, a session the decorated factory did not create raises Symfony's own `InvalidArgumentException` for the unregistered bag, and no session at all raises Symfony's own `SessionNotFoundException` on `push()`, the fail-fast an out-of-request `send()` (console, worker) hits.
Reading without a session renders nothing, as Filament's `mount()` and Symfony's `app.flashes` do: the fail-fast applies to `send()`, not to `pull()`.

### The live-delivery decision point is a `PreRenderEvent` subscriber, not a publishing middleware

Filament decides late, in its `PublishNotifications` middleware, which the provider prepends to the HTTP kernel so it wraps the whole request: once the response is built it publishes anything pending and, on a Livewire response, tags the payload with the batch the stack then pulls.
The port keeps "decide late" and moves the point earlier in the lifecycle, because the event it needs is ux-twig-component's [`PreRenderEvent`](../../../packages/notifications/src/Delivery/LiveDeliverySubscriber.php), subscribed at **priority 20**.

The priority is the whole reason the shape works, and it is not tunable: UX's own `AddLiveAttributesSubscriber` listens to the same event at priority 0 and drains `LiveResponder`'s queues into the component's root attributes (`LiveControllerAttributesCreator::attributesForRendering()` drains **and** resets).
A browser event queued after that point would be written into no response at all.
Two guards keep the subscriber to live components on live requests: the render metadata's `live` flag (so a plain Twig component rendered mid-request is ignored) and the `_live_component` request attribute on the **main** request (so full page loads no-op and the stack's own flash read stays the page-load path).

### A `send()` during the acting component's own render waits for the next request

The subscriber drains the flash at the start of a live component's render, on `PreRenderEvent`.
A `send()` that runs **after** that point, inside the acting component's own template rendering, finds the flash already read for this response, so the toast stays in the bag and appears on the next request that reads it (the next live round trip or page load) instead of the current one.
Every legitimate call site runs before render: live actions, `afterStateUpdated`, and the hooks around them.

Filament delivers that toast with the same response: its middleware publishes after the whole response is rendered ([`PublishNotifications.php`](../../../vendor/filament/notifications/src/Http/Middleware/PublishNotifications.php)), so a render-time `send()` is already pending when it publishes, and the batch it tags names it.
The port cannot follow, because the [priority-20 `PreRenderEvent`](#the-live-delivery-decision-point-is-a-prerenderevent-subscriber-not-a-publishing-middleware) is the last point at which a queued browser event still reaches the response.

### There is no follow-up pull, because the toast travels in the same response

Filament publishes the pending notifications into its mailbox under a batch id, marks the Livewire payload with it (and an `X-Filament-Notifications` header), and lets the stack's client call `pullNotifications()` with the batch in a second request, which takes that batch's entries and leaves the others for their own requests.

The port has no second request to coordinate.
The subscriber renders each notification to HTML and queues it as a `sy:notification` browser event on the response already in flight, so the content never waits in the session for a second request to come and fetch it.
A notification whose template resolves to nothing fails that request with a `LogicException` rather than dispatching an event with no toast in it, since the pull has already drained the flash.
One key, one response, and the "multiple sends in one request" case is simply multiple events.
This is [the same decision](notifications.md#live-delivery-appends-server-rendered-html-instead-of-re-requesting-the-stack) seen from the delivery side rather than the stack's.

### Asset registration is an AssetMapper prepend, and the CSS rides support's build

Filament registers one built bundle, `Js::make('notifications', __DIR__ . '/../dist/index.js')`, through `FilamentAsset`, and that bundle's `index.js` registers the `notificationComponent` Alpine plugin on `alpine:init`; its CSS reaches the page through the app's compiled theme.
Sylament's translation is a [`prependExtension()`](../../../packages/notifications/src/SylamentNotificationsBundle.php) calling the inherited [`SylamentBundle::prependAssetMapper()`](../../../packages/support/src/SylamentBundle.php), which maps `packages/notifications/assets/dist` to `@sylament/notifications` ([support-bundle.md](../support/support-bundle.md#the-asset-prepend-is-unconditional-and-the-built-directory-imports-every-library-through-the-importmap)).

The asset workspace behind it is **JS-only**: two Stimulus controllers declared in its `package.json` under `symfony.controllers`, so StimulusBundle picks them up with no consumer wiring.
Both import only `@hotwired/stimulus`, the one runtime and peer dependency the workspace declares and the one entry its `symfony.importmap` block names, because it is a remote entry no PHP package of ours installs.
The toast controller handles auto-dismiss, hover-pause and a [close-only click handler](notification.md#the-toast-root-owns-the-click-and-the-dispatch-arm-carries-only-payload); a toast action's dispatch is delivered by actions' page-wide controller.

That puts a prerequisite on the consumer, and it is one a notifications reader will not otherwise go looking for: **a toast action's dispatch needs `@sylament/actions` enabled in the app's `assets/controllers.json`.**
Enabling `@sylament/notifications` alone buys auto-dismiss, hover-pause and close; the event itself is delivered by the other package's page-wide controller, which StimulusBundle never registers for an app that does not list it, with no error anywhere, since the close arm keeps working while the event goes nowhere.
What the entry looks like, how Flex writes it, and why the failure is silent: [actions-bundle.md](../actions/actions-bundle.md#the-dispatch-controller-is-page-wide-and-filament-has-no-counterpart-for-it).

Its stylesheet is *not* built here: support's `assets/src/styles/index.css` imports this package's [`src/styles/index.css`](../../../packages/notifications/assets/src/styles/index.css), which imports `components/notification.css` into `layer(components)`, so the `sy-no-*` rules compile into support's single built stylesheet, which `sylament_styles()` links.
The same `index.css` is the source entry a custom theme compiles, so a theme an application compiles carries the toast rules too ([support-bundle.md](../support/support-bundle.md#the-source-entry-is-the-precompiled-sheets-entry-and-compiles-from-a-panels-install)).
One stylesheet for the toolkit, one build to keep byte-stable, and notifications ships no CSS dist of its own.

### The stack is registered as a Twig component, not a live one

`Livewire::component('notifications', Notifications::class)` names the stack for `@livewire('notifications')`.
The port's equivalent registration is the `Twig\Components\` glob, which autoconfigures the class as a `#[AsTwigComponent]`: a plain class-backed Twig component, invoked as `<twig:SylamentNotifications:Notifications />`.
The reasoning for **not** making it a live component is the stack's own [architecture note](notifications.md#the-stack-holds-no-server-side-collection-so-filaments-collection-is-not-ported); what belongs here is only that the bundle needs one glob rather than a named component registration, and that the same glob registers any later class in `Twig\Components\`, the database-notifications panel's live component included.

### The manifest declares every `symfony/*` package `src/` imports

Filament's notifications manifest requires `php`, `filament/actions` and `filament/support`.
The port's [manifest](../../../packages/notifications/composer.json) requires `sylament/actions`, `sylament/support`, `twig/twig` (`Twig\Markup`, `Twig\Environment`) and one Symfony package per thing `src/` or `templates/` cannot work without: `symfony/dependency-injection` (the bundle class's `ContainerBuilder` and `ContainerConfigurator`), `symfony/ux-twig-component` (the stack's `AsTwigComponent`, the subscriber's `PreRenderEvent`), `symfony/ux-live-component` (`LiveResponder`), `symfony/http-foundation` (`RequestStack`, the flash-bag interfaces), `symfony/event-dispatcher` (`EventSubscriberInterface`), `symfony/service-contracts` (the `#[Required]` attribute), `symfony/uid` (the v7 id), `symfony/twig-bridge` (the `sanitize_html` filter the toast template pipes its title and body through; a template that cannot resolve the filter does not render) and `symfony/html-sanitizer` (the sanitizer that filter calls).
The [split-repo dependency rule](../../../CLAUDE.md) is why each is named rather than inherited through a sibling that already pulls it in.

`sylament/actions` is a `require` rather than a `suggest` because [`Concerns\HasActions`](../../../packages/notifications/src/Concerns/HasActions.php) and `Notification`'s two array methods import `Action` and `ActionGroup` unconditionally, for [toast actions](notification.md#toast-actions-are-re-viewed-as-small-links-and-the-actions-key-restores-them).

The package ships a catalogue, so it also requires `ext-intl`, `symfony/translation`, `symfony/translation-contracts` and `symfony/yaml`, the four [every catalogue brings](../../../.claude/rules/repository/manifests.md).

### Livewire-specific provider responsibilities are dropped, not ported

`packageBooted()` ends with `Testable::mixin(new TestsNotifications)`, which grafts `assertNotified()` / `assertNotNotified()` onto Livewire's fluent test object.
The registration is not ported, because there is no Livewire `Testable` to attach to, as actions' [is not](../actions/actions-bundle.md#livewire-specific-provider-responsibilities-are-dropped-not-ported).
The helpers are: actions' [`Testable`](../actions/testable.md) carries `assertNotified()` and `assertNotNotified()` as real methods, which match through [`TestsNotifications`](tests-notifications.md) against what the bundle's test-mode recorder kept.
