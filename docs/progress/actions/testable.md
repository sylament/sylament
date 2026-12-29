---
description: The fluent tester a test drives a live component through, the test-case trait that creates it, the mount preparers that trait runs first, and the test-mode recorder that hands the tester the exception a request threw.
ports: []
owns:
  - packages/actions/src/Testing/Contracts/PreparesLiveComponentMount.php
  - packages/actions/src/Testing/ExceptionRecorder.php
  - packages/actions/src/Testing/InteractsWithLiveComponents.php
  - packages/actions/src/Testing/LiveComponentMountPreparers.php
  - packages/actions/src/Testing/Testable.php
---
# Testable (actions)

[`Sylament\Actions\Testing\Testable`](../../../packages/actions/src/Testing/Testable.php) has **no Filament source**.
Filament attaches its testing helpers to Livewire's `Testable` as mixins reached through `__call()`, which hides them from PHPStan ([principles](../../internals/principles.md)); here they are real methods on a tester wrapping UX LiveComponent's `TestLiveComponent`, so a test chains them as Filament's do.
[`TestsActions`](tests-actions.md), [`TestsSchemas`](../schemas/tests-schemas.md) and [`TestsForms`](../forms/tests-forms.md) all compose onto this one class, because actions, schemas and forms require one another; tables' tester [extends it](../tables/testable.md) with tables' helpers.

A test case creates one through [`InteractsWithLiveComponents::createLiveComponent()`](../../../packages/actions/src/Testing/InteractsWithLiveComponents.php), which keeps UX's signature, `createLiveComponent(string $name, array $data = [], ?KernelBrowser $client = null)`, and like UX's requires a `KernelTestCase`.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`call()` / `set()` / `refresh()`, fluent, and `component()` / `response()` / `render()`](../../../packages/actions/src/Testing/Testable.php) | — (no Filament source) | done | — | [semantics](#the-kernel-catches-exceptions-and-the-tester-rethrows-the-original) · [semantics](#after-a-redirect-only-the-response-and-the-notifications-can-be-read) |
| [`submitForm()`](../../../packages/actions/src/Testing/Testable.php) | — (no Filament source) | done | — | — |
| [`emit()`](../../../packages/actions/src/Testing/Testable.php) | — (no Filament source) | done | — | — |
| [`setRouteLocale()`](../../../packages/actions/src/Testing/Testable.php) | — (no Filament source) | done | — | [semantics](#the-kernel-catches-exceptions-and-the-tester-rethrows-the-original) |
| [`actingAs()`](../../../packages/actions/src/Testing/Testable.php) | — (Livewire's `Testable::actingAs()`) | done | — | [semantics](#the-tester-forwards-uxs-signed-in-user-and-event-readers-and-the-event-assertions-take-either-tester) |
| [`getEmittedEvent()` / `getEmittedEvents()` / `getDispatchedBrowserEvent()` / `getDispatchedBrowserEvents()` / `getName()`](../../../packages/actions/src/Testing/Testable.php) | — (Livewire's `TestsEvents::assertDispatched()`) | done | — | [semantics](#the-tester-forwards-uxs-signed-in-user-and-event-readers-and-the-event-assertions-take-either-tester) |
| [`InteractsWithLiveComponents::assertComponentEmitEvent()` / `assertComponentNotEmitEvent()` / `assertComponentDispatchBrowserEvent()` / `assertComponentNotDispatchBrowserEvent()`](../../../packages/actions/src/Testing/InteractsWithLiveComponents.php) | — (Livewire's `TestsEvents::assertDispatched()`) | done | — | [semantics](#the-tester-forwards-uxs-signed-in-user-and-event-readers-and-the-event-assertions-take-either-tester) |
| [`assertRedirect()` / `assertNoRedirect()`](../../../packages/actions/src/Testing/Testable.php) | — (Livewire's `TestsRedirects`) | done | — | [semantics](#a-redirect-is-a-3xx-response-and-its-location-is-compared-as-a-full-url) · [diverges](#assertnoredirect-names-the-location-it-failed-on) |
| [`assertNotified()` / `assertNotNotified()`, a guarded optional over `sylament/notifications`](../../../packages/actions/src/Testing/Testable.php) | [`TestsNotifications.php`](../../../vendor/filament/notifications/src/Testing/TestsNotifications.php) | done | — | [semantics](#the-notification-assertions-read-what-the-testers-requests-sent) · [tests-notifications.md](../notifications/tests-notifications.md#a-title-matches-the-sent-title-and-a-notification-everything-but-the-id) |
| [`InteractsWithLiveComponents::createLiveComponent()`](../../../packages/actions/src/Testing/InteractsWithLiveComponents.php) | — (no Filament source) | done | — | [semantics](#createlivecomponent-builds-uxs-tester-through-uxs-own-method) · [diverges](#the-tester-mounts-its-component-outside-any-request) |
| [`InteractsWithLiveComponents::getTestableClass()`, the tester class `createLiveComponent()` builds, and the trait's `TTestable` template](../../../packages/actions/src/Testing/InteractsWithLiveComponents.php) | — (no Filament source) | done | — | [semantics](#an-application-names-its-own-tester-class-through-gettestableclass) |
| [`PreparesLiveComponentMount`](../../../packages/actions/src/Testing/Contracts/PreparesLiveComponentMount.php) and [`LiveComponentMountPreparers`](../../../packages/actions/src/Testing/LiveComponentMountPreparers.php): the mount preparers `createLiveComponent()` runs, and the router parameters they set, which the tester puts on the context for each request | — (no Filament source) | done | — | [semantics](#createlivecomponent-runs-the-mount-preparers-and-the-tester-keeps-the-router-parameters-they-set) |
| [`ExceptionRecorder`](../../../packages/actions/src/Testing/ExceptionRecorder.php), a public `kernel.exception` listener | — (no Filament source) | done | — | [semantics](#the-recorder-exists-only-when-frameworktest-is-on) |
| [`getRespondingComponent()`](../../../packages/actions/src/Testing/Testable.php), the host that answered the last request | — (Livewire's `Testable::instance()`) | done | — | [semantics](#the-error-assertions-read-the-component-that-answered-the-last-request) · [semantics](#two-of-the-testers-protected-readers-use-ux-internals) |

## Semantics

### The kernel catches exceptions, and the tester rethrows the original

UX's `TestLiveComponent` turns exception catching off on its client, so a failed validation surfaces as a thrown `ValidationException` and the 422 re-render a browser receives never happens.
The tester turns it back on, so a failed validation answers as the browser sees it: UX re-renders the component with status 422, the error is in the render, and the re-hydrated host still knows it through the sticky `validatedSchemas` prop.
Every other failure rethrows the exception the host threw, never an error page: after each request the tester takes what the [recorder](#the-recorder-exists-only-when-frameworktest-is-on) kept and throws it unless the response is a success, a redirect, or that 422.
The 422 counts only when it is UX's re-render (`application/vnd.live-component+html`), because an `UnprocessableEntityHttpException` thrown before UX mounted the component reaches the framework's error page with the same status.
A failing response with nothing recorded throws a `LogicException` naming the status.
A failure leaves no component behind either, so once the tester has rethrown its exception, or thrown for a failure that had none, anything that reads or drives the component throws a `LogicException` naming the status, `The live component answered [<status>] to the last request, which failed, so no component is left to read or drive.`, where UX's own props read would report a redirect; `response()` still answers the failure.
UX sends the mount request on the tester's first use, so the tester makes it before anything reads a response or builds the next request from its props, and `setRouteLocale()` makes it again on a host whose live route carries `{_locale}`, so the component can be read afresh even after a redirect.

### `createLiveComponent()` builds UX's tester through UX's own method

The trait uses UX's `InteractsWithLiveComponents` with its `createLiveComponent()` aliased as `createTestLiveComponent()`, and defines its own `createLiveComponent()` returning the tester, so UX's construction is reused rather than copied.
The tester it returns is an instance of the class [`getTestableClass()`](#an-application-names-its-own-tester-class-through-gettestableclass) names, actions' `Testable` unless a trait or test case overrides it.
It resolves `test.client` itself and hands the same client to UX and to the tester, because the service is not shared and the tester must turn catching back on for the client UX's tester sends through.

### `createLiveComponent()` runs the mount preparers, and the tester keeps the router parameters they set

UX's tester mounts its component in the test process, outside any request, so a mount misses what the request of a browser's page load would give it, such as the prefix a panel page's live URL takes from the router context.
Before it builds UX's tester, `createLiveComponent()` hands the name or class it was given and the mount data to every service tagged `SylamentActionsBundle::LIVE_COMPONENT_MOUNT_PREPARER_TAG` (`sylament.live_component_mount_preparer`), a [`PreparesLiveComponentMount`](../../../packages/actions/src/Testing/Contracts/PreparesLiveComponentMount.php) each, in the order the container collects them and each on the data the one before it returned, and mounts what the last one returns.
Actions knows the contract alone; panels' [preparer](../panels/live-route.md#a-test-drives-a-panel-components-live-requests-under-the-page-it-belongs-to) is the one Sylament registers.
The preparers run through [`LiveComponentMountPreparers`](../../../packages/actions/src/Testing/LiveComponentMountPreparers.php), a public service tagged `sylament.test_only` as the [recorder](#the-recorder-exists-only-when-frameworktest-is-on) is, so a kernel outside test mode has none and the trait mounts the data as it was given.
A preparer may also set parameters on the router context UX's tester generates every URL from; the trait keeps those whose value the preparers changed, puts the context back as it found it, and hands them to the tester with the context.
That context is the test process's, which every tester of a test shares and which a request its kernel serves without a reboot resets, so the tester puts its parameters on it for each request it sends, the mount request included, and puts back what the context held for them once the request returns: two testers on two pages each post under their own, and nothing the test does between their requests sees either's.

### The tester forwards UX's signed-in user and event readers, and the event assertions take either tester

UX's `TestLiveComponent` has `actingAs()`, which calls `loginUser()` on the client, and four readers of the events a response carries, `getEmittedEvent()`, `getEmittedEvents()`, `getDispatchedBrowserEvent()` and `getDispatchedBrowserEvents()`, each reading the `RenderedComponent` it is given.
The tester forwards each under UX's name and signature, and `getName()` besides, which the assertions word their failures with.
`actingAs()` sends no request, so a test calls it before the first one when the component needs a signed-in user to mount, and it returns the tester.
The readers take `render()`, as UX's do: an emitted event is `['event' => …, 'data' => …]` and a dispatched browser event `['event' => …, 'payload' => …]`, an emitted event also holding keys UX adds, which its own docblock leaves out, and the tester's docblock typing a browser event by `payload`, where UX's types it by `data`.
UX's trait gives every test case `assertComponentEmitEvent()`, `assertComponentNotEmitEvent()`, `assertComponentDispatchBrowserEvent()` and `assertComponentNotDispatchBrowserEvent()`, which UX types on its own tester alone.
[`InteractsWithLiveComponents`](../../../packages/actions/src/Testing/InteractsWithLiveComponents.php) redeclares the four with `Testable|TestLiveComponent`, so each takes the tester `createLiveComponent()` builds and UX's own, which [`createTestLiveComponent()`](#createlivecomponent-builds-uxs-tester-through-uxs-own-method) builds.
Their bodies are UX's, failure messages included, read through the tester's methods: UX's cannot be called with the tester, and calling it on the tester's inner UX tester would skip the mount request the tester makes and the exception it rethrows.

### An application names its own tester class through `getTestableClass()`

The trait is generic over the tester it builds, `@template TTestable of Testable = Testable`: `createLiveComponent()` is documented `@return TTestable` and keeps actions' `Testable` as its native return type, and the protected `getTestableClass()`, documented `@return class-string<TTestable>`, names the class it builds.
An application whose tests drive its plugins' helpers composes their `Tests*` traits into a tester of its own and names that tester in its base test case, with two lines and one method:

```php
final class AppTestable extends \Sylament\Tables\Testing\Testable
{
    use \Acme\Blog\Testing\TestsBlog;
    use \Acme\Charts\Testing\TestsCharts;
}

abstract class AppTestCase extends KernelTestCase
{
    /** @use \Sylament\Tables\Testing\InteractsWithLiveComponents<AppTestable> */
    use \Sylament\Tables\Testing\InteractsWithLiveComponents;

    /**
     * @return class-string<AppTestable>
     */
    protected function getTestableClass(): string
    {
        return AppTestable::class;
    }
}
```

PHPStan then types `$this->createLiveComponent(…)` as `AppTestable`, so both plugins' helpers and the shipped ones chain at the call site, and a method none of them declares is reported there.
The override is documented `@return class-string<AppTestable>` in every project: without it an application's PHPStan passes an override that names the wrong tester, and a project whose PHPStan also analyzes Sylament's trait files, as this repository's does, needs it besides, because PHPStan reads the override's native `string` when it checks the trait's body in the test case's context.
A forgotten `@use` tag falls back to the `= Testable` default, which keeps a test case without the tag clean, as the suite's own `TestCase` is, so the mistake shows as an undefined method at the first plugin helper's call site rather than at the `use`.
A forgotten `getTestableClass()` override is silent in an application's PHPStan, which does not analyze the trait in `vendor/`, and the test fails at runtime on the first plugin helper it calls, because the shipped tester lacks it.
An application's tester keeps `Testable`'s constructor, because the trait builds the class it names as `new $class($testLiveComponent, $client, $routerContext, $routerParameters)`.
Two plugins' traits combine on one tester unless both declare a method of one name, which PHP reports when the tester class loads, and a plugin helper that shares a name and a compatible signature with a helper the tester inherits silently replaces that helper for every test, as a later Sylament helper that takes a plugin helper's name would be replaced, so a plugin prefixes its helpers with its own name (`assertStarRatingSet()`, never `assertSet()`).
The application names a class rather than overriding `createLiveComponent()`, because a copy of its body repeats the client lookup and depends on `createTestLiveComponent()`, the trait's alias of UX's method, and a factory hook returning `Testable` would narrow nothing at the call site.
Tables' trait is the [first override](../tables/testable.md): it names tables' tester and nothing else.

### The recorder exists only when `framework.test` is on

[`SylamentActionsBundle`](actions-bundle.md) registers `ExceptionRecorder` as a public `kernel.exception` listener at priority 128, ahead of UX's 422 re-render (20) and the framework's error page (-128), and tags it `sylament.test_only`, so support's [`RemoveTestOnlyServicesPass`](../support/support-bundle.md#a-test-only-service-is-removed-unless-frameworktest-is-on) removes it outside test mode before the listeners are collected.
The recorder keeps the first exception since the tester last took one, because an exception thrown while the error page renders would otherwise replace the one the host threw.
The recorder is tagged `kernel.reset`, so a client that keeps one kernel (`disableReboot()`) clears a kept exception as the next request starts, and the tester never rethrows one from a request it did not send.

### The error assertions read the component that answered the last request

`component()` builds a fresh host from the last response's props, so it holds only what hydration rebuilds: the sticky pass re-runs a schema's state constraints, but nothing re-runs the record check a save ran, and a record's refusal lives only on the instance that rendered the 422 ([why](../schemas/can-be-validated.md#record-errors-are-sticky-but-the-silent-pass-cannot-reproduce-them)).
The protected `getRespondingComponent()` returns that instance, which UX keeps on the request as its `_mounted_component` attribute, and forms' [error assertions](../forms/tests-forms.md#the-errors-are-the-ones-the-last-response-showed) read their bag from it, as Livewire's tester reads the error bag its last request left.
It is read before the next request reboots the kernel, and it throws the redirect's or the failure's `LogicException` after either, as `component()` does.

### Two of the tester's protected readers use UX internals

`getRespondingComponent()` takes the component off `MountedComponent`, the `@internal` class UX keeps in the request's `_mounted_component` attribute.
UX's public `PreRenderEvent` names the component too, but reading it takes a second test-only listener beside `ExceptionRecorder`, more machinery than the one call.
`getWritableLivePropNames()` asks UX's `@internal` live-component metadata factory, because the readers on the `#[LiveProp]` attribute itself (`isIdentityWritable()`, `writablePaths()`, `calculateFieldName()`) are `@internal` too, and without it forms' `fillForm()` could not refuse a key UX drops in silence.
Each is a single method, so a change in UX has one repair site.

### After a redirect, only the response and the notifications can be read

A redirect answers a raw 302 in test mode, with no component to re-hydrate, so after one `response()`, `assertRedirect()`, `assertNoRedirect()`, `assertNotified()` and `assertNotNotified()` keep working, and forms' error assertions [decide from the redirect](../forms/tests-forms.md#the-errors-are-the-ones-the-last-response-showed).
Anything else that reads or drives the component, `render()` and `component()` included, throws a `LogicException` naming the `Location`: `A live component action has redirected to [<location>] and you can no longer access the component.`, where UX's own message stops before the location.
`callAction()` reads the response, so a redirecting action ends the call without the exception.

### A redirect is a 3xx response, and its `Location` is compared as a full URL

`assertRedirect()` fails with Livewire's `Component did not perform a redirect.` unless the last response is a redirect, and with a URI it compares the `Location` through HttpFoundation's `ResponseHeaderLocationSame`, which resolves a relative URL against the request as Livewire's `url()` does, so `/products/1` and `http://localhost/products/1` match.
Livewire also takes a component class, resolved to its route; a live component here has no route of its own, so that arm is not ported.

### The notification assertions read what the tester's requests sent

After each of its requests the tester reads [`NotificationRecorder`](../notifications/tests-notifications.md#the-recorder-exists-only-when-frameworktest-is-on-and-answers-for-one-request) through the client's container and keeps what it found, and `assertNotified()` and `assertNotNotified()` hand that list to [`TestsNotifications`](../notifications/tests-notifications.md) and empty it.
Both make the mount request first, so a notification sent on mount counts.
`sylament/notifications` is a `suggest` of actions, so both are a guarded optional: without the package they throw a `LogicException` naming it, and with the package but no recorder in the kernel they throw one naming `SylamentNotificationsBundle` and `framework.test`, rather than pass on a list nothing recorded.
Each takes the list before it names `TestsNotifications`, because PHP resolves a static call's class before evaluating its arguments, so a guard inside the argument would surface as a class-not-found `Error` instead.
The suite's one kernel has both the package and its bundle, so neither refusal runs there; the guard's condition is pinned by use instead, since a renamed recorder or matcher dead-ends every `assertNotified()`, which every toast the suite asserts then fails.

## Divergences

### The tester mounts its component outside any request

Filament's `Livewire::test()` mounts the component during a GET it sends to a route it registers, so a mount that reads the session reaches the test's session store.
UX's `TestLiveComponent`, which `createLiveComponent()` builds, creates the component through the `ComponentFactory` in the test process before its first request, and every later request hydrates it without mounting it again.
A mount-time read of the session or the request therefore sees none, so a host's mount through the tester never restores what an earlier request remembered, such as tables' [remembered state](../tables/can-persist-table-state.md#the-session-read-is-a-post-mount-hook-and-its-priority-is-the-precedence-rule), and a second tester's mount on the same client reads none either, though its later live requests carry the client's session.
A test reads what a host's mount takes from the session by opening a page that renders the host with a GET on the tester's own client, which carries the session cookie the tester's requests left.
A [mount preparer](#createlivecomponent-runs-the-mount-preparers-and-the-tester-keeps-the-router-parameters-they-set) gives the mount what a package knows the page request would have given it, as panels' gives a component on its live route the page it posts under; the session is not among it.
Its reads between requests, `component()` and every helper that reads the host through it, hydrate the host in the test process too, where a hook that reads or writes the current request finds none: a panel page's [panel prop](../panels/page.md#the-panel-prop-names-and-boots-the-panel-while-it-hydrates) writes nothing there, so a URL the page mints during such a read answers for the default panel, and a helper that resolves a non-default panel page's action there (`callAction()`, `callMountedAction()`, `fillForm()`, `assertActionMounted()`) fails on a route only that panel registers, as `EditRecord`'s Cancel link does.

### `assertNoRedirect()` names the location it failed on

Livewire's `assertNoRedirect()` asserts with no message, so it fails as `Failed asserting that false is true.`; here it fails as `Component performed a redirect to [<location>].`
