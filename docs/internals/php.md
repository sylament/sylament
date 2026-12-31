# PHP internals

The reasoning behind `.claude/rules/shipped/php.md` and `.claude/rules/shipped/records.md`: how closures are evaluated and typed, how components are built, when a service becomes a static instance, where traits and contracts are filed, and why the helper, optional-package, DBAL, entity-manager and comment rules read as they do. Where a port-trail file already holds the reasoning, this file links it rather than repeating it.

## Closure evaluation

Almost every configurable value in the API is either a literal or a closure, as in Filament. Two `support` pieces implement it.

`Sylament\Support\Concerns\EvaluatesClosures` is the trait. `evaluate($value, $namedInjections, $typedInjections)` keeps Filament's parameter names. It returns `$value` unchanged unless it is a `Closure` instance, so a literal string that happens to name a function, such as `'date'` or `'strtoupper'`, is a value and is never invoked. A Closure goes to `getInvoker()->call()` with a resolver and the evaluating class's name, which the error message uses.

`Sylament\Support\Evaluation\Invoker::call()` reflects the callable and fills each parameter from the first source that answers:

1. `$namedInjections`, by parameter name.
2. `$typedInjections`, by class-string. A `self` or `parent` hint is normalized against the declaring class.
3. The resolver callback, which returns a `ClosureParameter` or `null` to pass.
4. The container, only when `has()` knows the type.
5. A refusal, when the type is the id of a private alias of a service or of a private service the container builds, never of a `Component` subclass, an entity, an enum or a class nothing uses: a `LogicException` naming the constructor route, whether the parameter is required, nullable or defaulted ([component.md](../progress/support/component.md#closure-resolution-lives-in-a-service)).
6. The declared default.
7. `null`, when the parameter is optional or nullable.

Otherwise it throws. A `Closure` given as a named or typed injection *value* is called with no arguments and its result is injected, which is Laravel's `value()` behavior.

A variadic parameter still takes an explicit named, typed or resolver injection. When none applies it is skipped, leaving `...$x = []`, instead of being filled from the container, a default or `null`. Filament passes a spurious `null` there.

There is no `app()->make()`-style construction of an unbound class, because Symfony's container cannot build a class it was not told about. Why the loop is a service rather than inline in the trait, and why `ClosureParameter` replaces Filament's array wrapping, is in [component.md](../progress/support/component.md#closure-resolution-lives-in-a-service).

The trait's resolver asks `resolveDefaultClosureDependencyForEvaluationByName()`, then `resolveDefaultClosureDependencyForEvaluationByType()`, and finally hands over the instance itself. It does that when the parameter is named after `$evaluationIdentifier`, or when its type is a class or interface the instance `is_a()`. A parameter that meets both conditions gets the instance before the resolver by type is asked ([component.md](../progress/support/component.md#a-closure-gets-its-own-component-before-the-resolver-by-type-is-asked)). Every class that Filament gives an identifier sets the same one: `component`, `schema`, `action`, `group`, `table`, `column`, `filter`, `indicator`, `summarizer`. So `fn ($component) => …`, `fn (Section $component) => …` and `fn ($schema) => …` all receive the object being configured.

## The closure-typing convention

Setters take native `Closure` unions and assign directly, with no `@param`, exactly as Filament writes them:

```php
public function heading(string|Markup|Template|TranslatableInterface|Closure|null $heading = null): static
{
    $this->heading = $heading;

    return $this;
}
```

An arity spec (`callable(): T`, `Closure(): T`) is never written for a closure whose parameters the `Invoker` fills. PHPStan cannot express parameters injected by reflection, so a published arity-zero spec makes every consumer's analysis reject `fn (Section $component) => …`.

### `evaluate()`'s generic

`evaluate()` is annotated `@template T @param T|Closure $value @return T`. PHPStan infers `T` by subtracting `Closure` from the property's union, so a `string|Closure|null` property evaluates to `?string`, and the property needs no docblock beyond its native type. An array-shaped property keeps a docblock with bare `Closure` entries, widened to include what the closures return where that differs (schemas' `HasColumns`).

A callback that the code invokes directly with fixed arguments is a different case: a spec is truthful there. The state casts' `normalize()` helpers carry one (`@param callable(mixed): ?TValue $castItem`).

## The component model

A component's `make()` calls `static::newInstance()`, which calls `ComponentResolver::resolve()->instantiate(static::class)`, and then `configure()`. The resolver asks its class-keyed service locator first; the bundle wiring that fills it is in `.claude/rules/shipped/bundles.md`. A class the container knows comes back autowired and non-shared, its constructor dependencies resolved, private services included, and its `#[Required]` setters run. A class the locator lacks makes `instantiate()` throw a `LogicException` that says to register it as a service, because that wiring puts every component definition in the locator, so a class it lacks can only be a wiring mistake. Only the instance `resolve()` creates outside a kernel carries no locator, and it builds `new $class()`. The details, including why the pass runs at default priority, are in [component.md](../progress/support/component.md#newinstance-routes-every-make-through-a-locator).

Services reach a component through a `#[Required]` setter rather than its constructor, since `make()` takes no dependencies. A `new`-built object never runs the setter, so each getter answers one of two ways:
- It builds a dependency-free fallback where one exists. `EvaluatesClosures::getInvoker()` builds an `Invoker` over an empty container, which evaluates closures but resolves no services into them. Schemas' `CanAccessProperties` does the same.
- It throws a `LogicException` naming the fix where no fallback could work, as `BaseFileUpload`'s upload store does.

### The template context

`ViewComponent::render()` passes `component`, then `getExtraTemplateData()`, then the user's `templateData()`, which wins on a key collision. `getExtraTemplateData()` is the Twig-side port of the local-variable preamble in Filament's `toEmbeddedHtml()`. It holds only what a template cannot get from one getter call: generated ids, fallback chains, cross-trait policy such as `Section`'s `collapsible`, and child schemas that need constants or mutations. A plain getter is read in the template as `component.x` and never mirrored into it. The one exception is Filament's own `getExtraViewData()` keys, `get`, `operation` and `record` on a schema component and `record` on a column, which every override merges from its parent because each is a promised context name.

### A `LiveProp`'s getter shadows it

UX LiveComponent de- and rehydrates a `LiveProp` through Symfony's property accessor (`LiveComponentHydrator::dehydrate()`), which prefers a same-named getter over the property. So `getFoo()` decides what `$foo` puts on the wire.

That is load-bearing where the getter mints the value. Tables' `getTableHostId()` fills `$tableHostId` lazily, precisely because the dehydration read is the minting read. It is a defect where the client writes the prop back: an element bound to a model the getter retyped is permanently dirty and fires its `onUpdated` hook on every request.

There are two bridges, and neither renames Filament's getter:
- `dehydrateWith:` returns the value the element speaks ([host-can-paginate-records.md](../progress/tables/host-can-paginate-records.md#the-writable-props-dehydrate-in-their-elements-wire-vocabulary)).
- Renaming the property removes the shadow, and `fieldName:` keeps Filament's wire name, as `$selectedTableRecordKeys` does ([renames.md](../progress/renames.md#renames)).

## Static instance pattern

A static instance is a service reachable from a static method or a free function, where no injected property is in scope. That is the whole test. An instance method takes a `#[Required]` setter instead, which is why `EvaluatesClosures` reaches its `Invoker` that way. The cost of the trade is that a `new`-built object gets a fallback dependency, or an exception, rather than the container's.

The mechanism:
- The class implements `Sylament\Support\DependencyInjection\Contracts\StaticInstance` and uses `DependencyInjection\Concerns\HasStaticInstance`.
- `StaticInstancePass` tags every definition whose class implements it.
- `StaticInstanceRegistry` takes the tagged services, and `SylamentSupportBundle::boot()` calls `setInstance()` on each.

Three classes use it, each pinned by a static call site: `ComponentManager`, by `Configurable::configureUsing()`, `ComponentResolver`, by `Component::newInstance()`, and panels' `PluginResolver`, by `Plugin::make()` and `Plugin::get()` ([semantics](../progress/panels/plugins.md#make-builds-a-new-plugin-per-call-through-the-container)).

Before accepting a free function as the reason, check whether it should be a free function at all: `IconManager` is a plain service that every consumer takes by injection, `IconExtension` through its constructor and a component through a `#[Required]` setter (`HasIconManager`'s on most), so no static call site reaches it ([icon-manager.md](../progress/support/icon-manager.md#the-facade-is-replaced-by-plain-injection)).

The three services are defined in two ways, on purpose:
- `ComponentManager` is `factory(ComponentManager::resolve(...))`, so the booted service and the lazily created outside-DI instance are the same object.
- `ComponentResolver` and panels' `PluginResolver` are each a plain `set()` whose locator argument (`$components`, `$plugins`) defaults to `null`, and `ComponentResolverPass` or `PluginResolverPass` replaces that argument with the locator. Only the container-built instance carries the locator, and `resolve()` is purely the fallback for code running outside a kernel.

Tests reset the instances between cases. The root suite's `TestCase::tearDown()` unsets every loaded class implementing `StaticInstance` after every test, booted or not, so a new static instance needs no test wiring ([test-infrastructure.md](test-infrastructure.md#why-does-teardown-reset-every-static-instance)). Why the pattern replaces Laravel's scoped container is in [support-bundle.md](../progress/support/support-bundle.md#static-instance-boot-replaces-laravels-container-scoping).

## Global configuration

`ComponentManager` is the port of Filament's `configureUsing()`. `X::configureUsing($closure)`, through the `Configurable` trait, registers a closure keyed by class. Every `make()` runs `configure()` (a `Panel`'s `id()` does, as Filament's, so a closure reads the id), which walks the class hierarchy root-first:
1. At each class, it calls `setUp()` if that is the class declaring it.
2. It then runs that class's registered closures.
3. After the walk, it runs every `isImportant` closure.

`during:` scopes a registration to one call of the given closure and returns that closure's result. Without it, `configureUsing()` returns a closure that removes the registration. See [component-manager.md](../progress/support/component-manager.md).

A registration made inside `ComponentManager::withinRequest()` lands in a second layer, which `kernel.reset` clears before a worker's next main request. At each class its closures run right after the base ones, and the important ones likewise, so a request default overrides an app-wide one and is gone by the next request ([diverges](../progress/support/component-manager.md#a-per-request-layer-replaces-the-scoped-clone)).

## Where a default lives

Filament sets kit-wide defaults through facades, static setters and `configureUsing()` calls in a service provider. Each of them keeps what the user types, under these rules:
1. A Filament facade call becomes container configuration or a service method, as `FilamentColor::register()` became the `sylament.colors` node and `ColorManager::register()`, because a facade is static reach into a service.
2. A Filament static setter stays a static setter, with Filament's name and call (`Page::alignFormActionsEnd()`, `ArrayRecord::keyName()`), because [the first principle](principles.md#1-symfony-idiom-not-laravel-idiom) keeps what the user types, and a static property is not a service.
3. An application calls a static setter or an app-wide `configureUsing()` once per kernel boot, from a service implementing [`ConfiguresDefaults`](../../packages/support/src/Contracts/ConfiguresDefaults.php), whose `configureDefaults()` support's `boot()` runs right after the static instances boot ([divergence](../progress/support/contracts.md#app-wide-defaults-run-from-a-configuresdefaults-service-not-a-service-provider)); a plugin may use its bundle's `boot()`. It never calls one from the kernel's `boot()`, because `handle()` calls it on every request, nor from `bootUsing()`, a listener, a controller or anything else in the request path, because a worker keeps the value for every later request in every panel.
4. A per-panel value lives on the `Panel`; a per-request component default is a `configureUsing()` inside `bootUsing()`, which lands in [the request layer](../progress/support/component-manager.md#a-per-request-layer-replaces-the-scoped-clone).
5. A static setter writes the nearest class that declares the property, as PHP resolves `static::$…`; the navigation setters of `Page` and `Resource` and the form-actions alignment setters refuse a class that does not declare it: called on a class that redeclares the static, it changes that class alone; called on the base that declares it (`Page::alignFormActionsEnd()`), it is the app-wide default; called on a subclass that inherits the static, it throws, because it would move every class sharing it, where Filament writes the ancestor's slot silently ([page navigation](../progress/panels/page.md#a-navigation-setter-refuses-a-page-that-does-not-declare-its-static)). A class meant to be tweaked one by one redeclares each static an application may set.
6. A static outlives the request, the kernel's `shutdown()` and every later kernel in the process, and `TestCase::tearDown()` resets none, so a test that calls a static setter restores the declared value in an `afterEach` (`InteractsWithFormActionsTest`), or the value leaks into every later test the process runs.

```php
// an autoconfigured application service: app-wide, once per kernel boot
final class AppDefaults implements ConfiguresDefaults
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function configureDefaults(): void
    {
        Page::alignFormActionsEnd();
        TextInput::configureUsing(fn (TextInput $input) => $input->maxLength(255));
    }
}

// a panel provider: one panel, each request in that panel
$panel->bootUsing(fn () => Table::configureUsing(fn (Table $table) => $table->paginationPageOptions([50])));

// never: a static written per request leaks into every later request of the worker
$panel->bootUsing(fn () => Page::alignFormActionsEnd());
```

Support's `boot()` runs every `ConfiguresDefaults` service again on each real boot, and the component manager is a static instance, so a surviving manager would collect their `configureUsing()` once more per reboot. `SylamentSupportBundle::shutdown()` therefore unsets its static instance as the kernel shuts it down (bundles registered after it have not shut down yet), and the next boot's container creates a fresh one, which the hook registers into exactly once; a kernel that warmed its cache while booting, which `KernelTestCase::bootKernel()` replaces at once, restores the manager to the registrations it held before that boot instead, so a `configureUsing()` made before the first boot survives a cold container ([semantics](../progress/support/component-manager.md#a-reboot-starts-from-an-empty-manager)). A `boot()` call on a booted kernel, which `handle()` makes for every request, boots no bundle, so it never runs the hook. Unsetting it while the kernel is up would split the container's manager from the static one, which is why it sits in `shutdown()`.

Production never reboots in one process; a functional test's client does, before every request after its first, which is the case this fixes. The cost is that a `configureUsing()` or `Repeater::fake()` a test makes after boot lasts until the client's next reboot, like any service state in a Symfony functional test, so a test whose premise spans several requests takes a `disableReboot()` client.

## Where traits and contracts go

Concerns and contracts sit one directory per object tier, placed by who uses them rather than by what they do:
- `src/Components/Concerns/` holds the nested-component tier's traits.
- `src/Concerns/` holds the root object's traits, the host traits and general plumbing.
- `schemas` has both tiers, because `Schema` is the root object and components nest inside it.
- `actions` has only the root tier: `Action` and `ActionGroup` *are* actions' root objects, and `HasActions`, the host trait, sits beside their traits.
- `tables` follows Filament's own split: `Table/Concerns/` for the `Table` object, `Columns/`, `Filters/`, `Grouping/` and `Columns/Summarizers/` for their tiers, and `src/Concerns/` for the host traits such as `HasTable`.
- `support` composes nearly everything into components, so `Configurable` lives in `Components/Concerns/` beside `HasIcon` and the rest.
- `support` keeps two traits at root. One is `EvaluatesClosures`, which `ColorManager`, a plain class, also composes ([translations.md](../progress/translations.md#namespace-segments)). The other is `HasDefaultDataFormattingSettings`, which the root objects `Tables\Table` and `Schemas\Schema` compose ([has-default-data-formatting-settings.md](../progress/support/has-default-data-formatting-settings.md)).

A trait any component uses lives under `Components/` even when the root object uses it too, as schemas' `CanAccessProperties`, `HasColumns` and `HasGap` do for `Schema`. The root `Concerns/` holds only what components never import.

### The by-import trap

The two tiers share trait names with different meanings. Schemas has `BelongsToRecord`, `CanBeDisabled`, `Cloneable`, `HasHeadings`, `HasKey` and `HasState` in both. `use HasState;` therefore means one trait in `Schema` and another in `Component`, and grepping the short form conflates them. Read the import.

The interface and trait names `Has*` and `InteractsWith*` are also swapped relative to Filament ([renames.md](../progress/renames.md#interface-and-trait-names-are-swapped)).

### Contracts

Contracts follow the same line:
- A contract the host implements is root: `InteractsWithActions`, `InteractsWithSchemas`.
- One a component implements is in `Components/Contracts/`: `CanEntangleWithSingularRelationships`.
- One that neither tier implements is filed under the capability directory that consults it. Schemas' `Validation\Contracts\ImplicitConstraint` is a marker that a consumer puts on a Symfony `Constraint`, so it sits beside `Validation\PresenceGate`.

No interface carries an `Interface` suffix, because `Contracts\` already says what it is.

### Why not feature directories

Filament sub-groups no `Concerns/` directory: actions alone ships fifty traits flat. Regrouping by feature (`Concerns/State/`, `Concerns/Layout/`) would break the namespace mapping that migrating users rely on, and it would force a placement judgment on every trait still to port. Revisit only at parity, when the categories can be read off the finished set instead of guessed.

### Engines

The engine a trait delegates to is filed by capability at `src/` level, never under `Concerns/` with its trait and never beside the class it operates on: `EvaluatesClosures` → `Evaluation/Invoker`, `Configurable` → `Configuration/ComponentManager`. Filament files `ComponentManager` under `Components/`, which is not where it belongs here ([component-manager.md](../progress/support/component-manager.md#the-manager-lives-in-configuration-not-components) says why).

## Helpers

Every function in either `helpers.php` is pure, and that is load-bearing. A helper that needs a service can only reach one globally, which is the shape that forces a static instance. When a Filament helper reaches a facade, as `get_component_color_classes()` does, its port goes onto the service or Twig extension that owns the dependency.

Placement is by source:
- A Laravel helper's port goes in support's file, in the `Sylament\Support` namespace.
- A Filament-forms helper's port goes in forms' file, in the `Sylament\Forms` namespace.

Each file is a Composer `files` autoload, imported with `use function`.

Where `docs/internals/principles.md` §1 maps a helper onto a Symfony mechanism, as it maps `data_get()`/`Arr::get()` onto `symfony/property-access`, use that mechanism. Never inline a helper's body at a call site: a hand-rolled `is_array` ternary once shipped five call sites away from `wrap()`.

`blank()` and `filled()` mirror Laravel's, except that a `Twig\Markup` is read as text, `blank()` trims with `mb_trim`, and there is no Eloquent-model short-circuit. Each delta is reasoned in [helpers.md](../progress/support/helpers.md#divergences).

## Optional packages fail loudly at the point of use

A guarded optional integration is code that is dead without a `suggest`ed package. It sits behind a `class_exists()` or `instanceof` guard, so the missing symbol is never resolved. When a developer explicitly opts into the feature, the else-branch throws a `LogicException` naming the package to install, and never falls through to a degraded result:
- `TextColumn::markdown()` without `league/commonmark` ([can-format-state.md](../progress/support/can-format-state.md#markdown-throws-for-the-package-it-suggests-rather-than-falling-through)).
- `TextInput::currentPassword()` without `symfony/security-bundle`, whose validator reaches the field through a nullable `#[Required]` setter, `null` without the bundle.

The exception is an integration that Filament itself treats as ambient. An action's success and failure notifications are sent by every action without being asked for, and `sylament/notifications` is only suggested by `actions`. So `CanNotify` returns early when the class is missing, rather than breaking every action in an install without toasts ([can-notify.md](../progress/actions/can-notify.md#the-notification-arm-is-a-guarded-soft-integration-not-a-require)). The manifest side of the pattern is in `docs/internals/dependencies.md`.

## Refuse what cannot work

A setting that can never take effect throws instead of being ignored, because an ignored setting reads as done: the call sits in the developer's code and nothing says it does nothing. The refusal is a `LogicException`, or the enum's `ValueError` where an enum's `from()` reads the value, and its message names the value and the fix.

All three of these must hold:

1. What was written can never take effect; "usually a mistake" is not enough.
2. The check sits at a point that already exists: the developer's own call, the container or route build, or the first render. No render-context flag is added only to carry a check.
3. Filament gives the input no meaning. Where Filament does give it one, such as an off switch (a `null` column), a precedence an application uses to override a prebuilt action, or a valid key, the port keeps that meaning.

Three refinements bound it:

- Where a valid value or a legitimate setup produces the shape, the port makes it work instead of refusing it: it styles a valid size, and merges the results of resources that share a label.
- A throw that depends on record data is allowed only where the silent alternative is a wrong result, such as wrong figures or a wrong selection; a control that would merely be dead gets a check on its configuration alone.
- A base-class setting that a broad `configureUsing()` legitimately spreads onto members that cannot honor it is never refused, because the global call is right for the members that can.

The makers apply the same line to console options: an unported option is refused, never accepted and ignored (`.claude/rules/shipped/makers.md`).

## DBAL types

A DBAL type is resolved through the connection that binds it, `$connection->getConfiguration()->getTypeProvider()->get($name)`, never through DBAL's global `Type::getType()`, which DBAL 4.6 deprecates. With ORM 3.8 or later and custom types registered, DoctrineBundle hands each connection a provider of its own, so a type registered for one connection, built by the container with its dependencies, is the instance the connection's own statements convert through; the global registry is the fallback a hand-built `Configuration` reads.
Before ORM 3.8, which `schemas` still admits (`doctrine/orm: ^3.7`), DoctrineBundle fills only the global registry and the connection's provider falls back to it, so the same call resolves the type and a `dbal.types` entry is one instance; with ORM 3.8 or later it exists twice, a global instance and a per-connection one.

`schemas` therefore requires `doctrine/dbal: ^4.6`, the first version with `Configuration::getTypeProvider()`, rather than carry a `method_exists()` fallback onto the deprecated call as ORM's internal `TypeProviderLocator` does. Which packages inherit that requirement, and why `ParameterType` and `ArrayParameterType` are DBAL 4's native enums wherever they appear, is in [dependencies.md](dependencies.md).

## A record's entity manager is resolved by its class

An Eloquent model carries its connection, so Filament reaches a record's database by asking the model (`static::getModel()::query()`, `$record->save()`) and never names one.
Doctrine's counterpart is the `ManagerRegistry`: `getManagerForClass()` answers the manager whose mapping claims the class, and `RecordManager::of()` wraps it, with `RecordManager::find()` for a class no manager may map.
So shipped code resolves a record's manager from its class, or takes the one its query or its caller already holds.
The container's `EntityManagerInterface`, `ObjectManager` and `Connection` services, and the registry's `getManager()`, `getConnection()` and `resetManager()` without a name, all answer the default manager or its connection.
In an application that maps its classes on several managers, the default then answers for another database: a query finds no mapping for the class, or a write runs outside the transaction opened for it.

Two escape hatches stay where the class cannot decide:
- **A class several managers map.** `Resource::getEntityManager()` is public and asks the registry on every call, so a resource overrides it to pick one ([resource.md](../progress/panels/resource.md#the-entity-manager-is-the-one-that-maps-the-record-class)).
- **No entity to follow.** An action's transaction opens on its table query's manager, else on its record class's, and only then on the default manager, named through `getDefaultManagerName()` ([can-use-database-transactions.md](../progress/actions/can-use-database-transactions.md#the-transaction-opens-on-the-records-manager-not-always-the-default-connection)).

Two architecture checks keep the default out, one per way code obtains it:
- **What the container injects.** `ManagerInjectionTest` reads the list `ManagerInjectionPass` exports of every shipped constructor, factory and method the container hands an `ObjectManager` or a DBAL `Connection`, and expects it empty.
  It follows every argument: a reference, one inside an array, a service closure, an iterator or a locator (the one `ServiceLocatorTagPass` registers included), and an inline definition, which counts by its class, or by its factory's return type when it names none, and is walked as a service of its own.
  It sees what autowiring resolved, which no source scan can, and it attributes each injection to the class or trait whose source declares the method, so a fixture subclass inheriting a shipped setter counts and a fixture's own constructor does not.
  It also reads the argument locator `RegisterControllerArgumentLocatorsPass` keys by `Class::method`, since every `#[AsLiveComponent]` is a `controller.service_arguments` service: a manager the container hands a controller's or a live component's public method when it calls it counts under the class or trait that declares the method, whatever attribute the method carries.
  An object built with `new` and handed a manager (`RecordReplicator`, `KeySelection`) is no definition and never appears; its caller resolved the manager.
  It does not see an injected property, which shipped code never takes, since a service arrives through the constructor or a `#[Required]` setter.
  Nor does it see an inline factory whose native return type names no class, as the registry's own `getConnection()` returns `object`.
- **What the source asks a registry.** PHPStan's `disallowedMethodCalls` (`spaze/phpstan-disallowed-calls`, configured in `phpstan.neon.dist`) refuses a `ManagerRegistry::getManager()` or `resetManager()` and a `ConnectionRegistry::getConnection()` called without its name argument, anywhere outside `tests/`.
  It goes by the receiver's type, so a registry under any name and a call chained onto a result are caught, while an entity manager's own `getConnection()` passes.
  A receiver PHPStan cannot type fails level max on its own (`method.nonObject`, `method.notFound`), so an untyped registry call never passes unseen.

In the root suite the second manager's connection reaches the same database as the default's, so a raw query over the wrong connection still finds its table; the two checks cover how code obtains that connection ([test-infrastructure.md](test-infrastructure.md#the-secondary-manager)).

## No inline PHPStan ignores

PHPStan runs at level max over every `src/`, with `trait.unused` as the only global ignore, and `reportUnmatchedIgnoredErrors` is on (its default), so a stale ignore fails the run.
It analyzes for the whole PHP range `composer.json` allows (`phpVersion` from 8.5 to 8.6), because PHPStan otherwise takes the version of the PHP running it, and a run on a newer local PHP would then check different code than CI's; a new PHP minor the constraint admits raises the range's `max`.
PHP-CS-Fixer may run on a PHP newer than the newest it supports (`setUnsupportedPhpVersionAllowed()`), because the code it reads keeps to the syntax of the constraint's floor, which it does support, and CI runs it on that floor.
The suite itself also runs on the newest minor the constraint admits (the `php` job's 8.6 leg, a gate like the rest), because what a new runtime changes shows only when code runs.
It also turns on the optional checks that level max leaves off where the code already meets them (benevolent unions, `@var` tags against native types, dynamic properties and the rest `phpstan.neon.dist` lists), and leaves off the ones that fight a deliberate choice: callable signatures, which the closure-typing convention forbids; uninitialized properties, which every `#[Required]` setter would trip; too-wide return types, which Filament's signatures are on purpose; `#[Override]` attributes, which neither Filament nor Symfony writes, and which Rector's PHP 8.5 set would add to overridden properties, so `rector.php` skips that rule; and possibly missing array offsets, which flag hundreds of reads that are not bugs.
Bleeding edge stays off too: CI resolves PHPStan fresh, and bleeding edge gains rules in minor releases, so a run could fail with no change on our side. An inline `@phpstan-ignore` hides a real defect at the one place a reader is least likely to question it. The three that once existed all masked the same unguarded nullable, and the fix was to make it throw: `BelongsToSchemaComponent::getSchemaComponentOrFail()`. An error that genuinely cannot be fixed belongs in a baseline file, where it is counted and reviewable. `tests/Architecture/StaticAnalysisSuppressionTest.php` enforces the ban.

## Comments

A comment stays only when it states something the code cannot. Type-carrying PHPDoc (`@param`, `@return`, `@template`, `@var`, `@phpstan-assert*`) is load-bearing at level max and never optional, and the stability tags (`@internal`, `@deprecated since`, `@final since`) carry the promise [stability.md](stability.md) defines. Beyond them, three kinds of comment earn their place:
- **Contract prose a signature cannot carry:** a null meaning, a side effect, or what a `mixed` return actually is, as in `ComponentManager::configureUsing()`.
- **An invariant stated at its enforcement point:** the `// Security:` blocks in forms' upload code, whose downstream sinks rely on the check instead of re-validating.
- **Why a `catch` swallows:** an empty or bare catch is the one shape a reader reliably "fixes", as in `HasActions`' `catch (Cancel)`.

Even these yield to the port trail. Once a trail file explains a swallow, the comment is a duplicate, as happened to `StaticInstancePass`'s `catch (Throwable)`.

Provenance is no defense: a comment that Filament or Laravel also carries is judged on the same terms, because comment style is idiom, translated like Blade → Twig, not API. When removing a comment, never delete reasoning that has no home in the trail; write it there first.
