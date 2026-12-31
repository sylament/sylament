---
description: The abstract root every Sylament component extends, with its closure evaluation and the construction seam every `make()` goes through.
ports:
  - vendor/filament/support/src/Components/Component.php
  - vendor/filament/support/src/Concerns/Configurable.php
  - vendor/filament/support/src/Concerns/EvaluatesClosures.php
  - vendor/filament/support/src/Concerns/Macroable.php
owns:
  - packages/support/src/Components/Component.php
  - packages/support/src/Components/Concerns/Configurable.php
  - packages/support/src/Concerns/EvaluatesClosures.php
  - packages/support/src/Concerns/HasTemplateRenderer.php
  - packages/support/src/Concerns/HasTranslator.php
  - packages/support/src/Evaluation/ClosureParameter.php
  - packages/support/src/Evaluation/Invoker.php
---
# Component (support)

`Sylament\Support\Components\Component` is the abstract root every Sylament component extends.
Its Twig-rendering subclass is [`ViewComponent`](view-component.md), and the manager `Configurable` calls into is [`ComponentManager`](component-manager.md).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Configurable`](../../../packages/support/src/Components/Concerns/Configurable.php) | [`Concerns/Configurable.php`](../../../vendor/filament/support/src/Concerns/Configurable.php) | done | — | — |
| [`EvaluatesClosures`](../../../packages/support/src/Concerns/EvaluatesClosures.php) | [`Concerns/EvaluatesClosures.php`](../../../vendor/filament/support/src/Concerns/EvaluatesClosures.php) | done | — | [diverges](#closure-resolution-lives-in-a-service) · [diverges](#a-closure-gets-its-own-component-before-the-resolver-by-type-is-asked) · [diverges](#evaluated-flag-getters-are-not-re-cast-to-bool) |
| [`evaluationValueIsFunctionAndHasParameter()`](../../../packages/support/src/Concerns/EvaluatesClosures.php) | [`Concerns/EvaluatesClosures.php`](../../../vendor/filament/support/src/Concerns/EvaluatesClosures.php) | done | — | — |
| [`HasTranslator`](../../../packages/support/src/Concerns/HasTranslator.php): `setTranslator()`, `getTranslator()`, `translateText()` | Laravel's global `__()`, which Filament's getters call | done | — | [diverges](#a-message-is-translated-through-an-injected-translator-which-a-new-built-component-lacks) |
| [`HasTemplateRenderer`](../../../packages/support/src/Concerns/HasTemplateRenderer.php): `setTemplateRenderer()`, `renderTemplate()` | the `Htmlable` view that Blade renders as it prints it | done | — | [diverges](#a-template-renders-in-the-getter-through-an-injected-renderer-which-a-new-built-component-lacks) |
| [`Invoker`](../../../packages/support/src/Evaluation/Invoker.php) and [`ClosureParameter`](../../../packages/support/src/Evaluation/ClosureParameter.php) | the reflection loop inside `EvaluatesClosures::evaluate()` | done | — | [diverges](#closure-resolution-lives-in-a-service) |
| [`newInstance()`](../../../packages/support/src/Components/Component.php) | `make()`'s `app(static::class, …)` call, inlined | done | — | [diverges](#newinstance-routes-every-make-through-a-locator) · [diverges](#make-arguments-move-from-constructors-to-setters) · [diverges](#components-declare-no-final-constructor) · [diverges](#asdecorator-replaces-a-component-everywhere) · [semantics](#an-applications-_instanceof-reaches-only-its-own-definitions) · [semantics](#a-custom-component-takes-its-configuration-through-a-setter-not-its-constructor) |
| Conditionable | [`Illuminate\Support\Traits\Conditionable`](../../../vendor/laravel/framework/src/Illuminate/Conditionable/Traits/Conditionable.php) | skipped | — | [diverges](#conditionable-and-tappable-are-not-ported) |
| Tappable | [`Illuminate\Support\Traits\Tappable`](../../../vendor/laravel/framework/src/Illuminate/Support/Traits/Tappable.php) | skipped | — | [diverges](#conditionable-and-tappable-are-not-ported) |
| Macroable | [`Concerns/Macroable.php`](../../../vendor/filament/support/src/Concerns/Macroable.php) | skipped | — | [diverges](#macroable-is-not-ported) |

## Semantics

### An application's `_instanceof` reaches only its own definitions

Symfony scopes `_instanceof` to the file that declares it: the YAML and PHP loaders attach a file's conditionals only to the definitions that file creates, so an application's `_instanceof` entry for `Sylament\Actions\Action` never reaches a shipped component's definition.
To configure every shipped instance of a component, an application calls `X::configureUsing()` from a [`ConfiguresDefaults`](../../../packages/support/src/Contracts/ConfiguresDefaults.php) service, and it configures instances rather than definitions.
For container-level tags and method calls, it calls `$container->registerForAutoconfiguration(X::class)` in its kernel's `build()`, which reaches every autoconfigured definition, and every shipped component is autoconfigured.

### A custom component takes its configuration through a setter, not its constructor

Filament's custom-component docs accept a configuration value in the component's constructor, which `make()` passes through `app(static::class, ['heading' => $heading])`.
That pattern does not carry over, because the container passes no arguments through a locator lookup: an autowired constructor parameter that is nullable or has a default silently receives `null` or the default, and a required scalar fails the container's compile.
A custom component overrides `make()`, calls `static::newInstance()`, applies the value through a setter, then calls `configure()`, as `Section::make()` does, and keeps its constructor for the services it needs.

## Divergences

### Closure resolution lives in a service

Filament inlines the reflection loop in `EvaluatesClosures`; the port delegates to [`Invoker`](../../../packages/support/src/Evaluation/Invoker.php), injected by a `#[Required]` setter on the trait so components need no constructor injection.
Four consequences follow:

- **`ClosureParameter` replaces the array-wrapping hack.**
  Filament wraps resolver results in an array to tell "resolved null" from "not resolved"; the port returns a [`ClosureParameter`](../../../packages/support/src/Evaluation/ClosureParameter.php) value object or `null`.
- **No container auto-wiring.**
  Filament falls back to `app()->make()` for any unbound class; Symfony's container cannot, so only types the container `has()` resolve.
  A type no service names falls to the parameter's default, to `null` when it is optional or nullable, and otherwise throws instead of being silently constructed.
- **A closure typed as a private service is refused, naming the constructor route.**
  The `Invoker` asks `service_container->has()`, which sees public services only, so a private service or alias, Symfony's default (`SluggerInterface`, `EntityManagerInterface`, `TranslatorInterface`), never reaches a closure.
  When the parameter's type is the id of a private alias of a service or of a private service the container builds, the evaluation throws a `LogicException` naming the evaluation context, the type and the parameter, and saying to inject the service into the constructor of the class that defines the closure.
  [`PrivateServiceIdsPass`](../../../packages/support/src/DependencyInjection/Compiler/PrivateServiceIdsPass.php) collects those ids at compile time, before the removing passes, and hands them to the `Invoker` as a constructor argument, because the removed ids the compiled container lists also hold every entity, enum and unused class, and a dumped container reads them from a file on each call.
  It lists every private alias whose target is a service, an application interface Symfony aliased to its one implementation included, and every private definition a public service reaches, followed as `RemoveUnusedDefinitionsPass` follows references, so a service that pass keeps or inlines is listed; an id no type can name, a dotted or anonymous one, stays out.
  It throws whether the parameter is required, nullable or defaulted, because a closure typed as a service wants the service, and `null` or a default in its place would fail silently.
  The check is by id, so a concrete class no id names (`AsciiSlugger`, the class of the private `slugger` service) reads as no service and keeps the arms above.
  It never fires for a class the container never builds, because such a class is a value, not a service: a Doctrine entity, which DoctrineBundle's autoconfiguration excludes as abstract, an enum, a class a resource glob registered and nothing uses, which the compiler removes, or an alias whose target is one of them, so `?Article $article` on a form with no record gets `null`.
  A private service nothing references cannot be told from such a class, so a closure typed as its class keeps the arms above, while one typed as its alias is refused.
  It skips a `Component` subclass, which is a private non-shared service, because a closure typed as one asks for an injection its context supplies, not for a service: `?Html $html` with nothing to fill it gets `null`.
  What every closure reaches without being a public service is the named and typed injections its component supplies (`$state`, `$record`, `Section $component`), which are resolved before the container is asked.
  Three other routes were declined: a per-class `getSubscribedServices()` locator repeats the list the constructor takes; a locator of every autowirable service keeps every private service alive and gives closures the `app()`-style reach [principles.md §1](../../internals/principles.md#the-test) turns down; and making the service public asks every application to do so for each service its closures name, against Symfony's default.
- **A `new`-built component resolves no services into closures.**
  `getInvoker()` falls back to an `Invoker` holding an empty container when the setter never ran, so a closure parameter typed as a public service resolves through `make()` on a registered component and not on one constructed with `new`, and that `Invoker` holds no private service ids, so it refuses nothing either.
  It extends the rule that a subclass needing DI must be a registered service, and it is what lets a Unit test evaluate closures with no kernel.
  The gap is closable by handing the resolver an `Invoker` for its `new $class()` branch, if a real case appears.

A closure that needs a private service reaches it through the class that defines it: that class takes the service in its constructor, and the closure uses `$this`.
`Resource`, `Page`, `RelationManager` and `PanelProvider` declare no constructor, so an application's subclass of each has its own, on a page load and a live request alike:

```php
final class PostResource extends Resource
{
    public function __construct(private readonly SluggerInterface $slugger) {}

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->live(onBlur: true)
                ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', (string) $this->slugger->slug((string) $state))),
            TextInput::make('slug'),
        ]);
    }
}
```

### A closure gets its own component before the resolver by type is asked

Filament hands a closure the object that evaluates it last, once `resolveDefaultClosureDependencyForEvaluationByType()` has answered nothing.
Here a parameter that carries the name in `$evaluationIdentifier` and a class the object is, such as `fn (Section $component) => …`, receives the object before that resolver runs.
A named injection, a typed injection and the resolver by name still come first, in that order.

The resolver by type reads the record of a component or a schema to see [whether it is an instance of the type](../schemas/component.md#type-based-closure-resolution-probes-the-record-instead-of-gating-on-model), where Filament's `Model` gate lets every other class pass without a read.
A `record()` closure that queries would then run its statement for every closure that only wants its own component, and [a hint](../schemas/has-hint.md) registers one on every field and every entry.

The answer differs from the later lookup's only for a record that is itself an instance of the type, through an interface both implement: a parameter named after the component now receives the component.
A parameter with the class and another name (`fn (Section $section) => …`) still goes through the resolver by type, because its name does not say which of the two it wants.

### Conditionable and Tappable are not ported

`when()` / `unless()` and `tap()` are the Laravel fluent-helper traits Filament's base composes for userland chains.
No Symfony equivalent ships, so porting means writing both, with their `HigherOrder*Proxy` helpers.
Nothing in the port or any consumer wants the fluent forms, so they are skipped, reversible the moment a component or consumer does.
Unlike Macroable, this is a deferral, not a principled rejection.

### Macroable is not ported

The port has no runtime method injection.
The extension points are subclassing and `configureUsing()`.
Reversing it would mean `__call()`-based APIs, which [principle §1](../../internals/principles.md#the-test) rejects.
A customizer adds a method by subclassing the component and calling the subclass's own `make()`, since `configureUsing()` configures every instance but adds no method.
Routing the parent's `make()` to the subclass takes `#[AsDecorator(decorates: Parent::class)]` on it, after which every `Parent::make()` returns the subclass ([diverges](#asdecorator-replaces-a-component-everywhere)).
Two plugins cannot both add methods to one class, which is the accepted cost.

### `newInstance()` routes every `make()` through a locator

`Component::newInstance()` is the single construction seam every `make()` factory calls instead of `new static()`.
It is promised: an application's `make()` calls it, as the maker stub writes.
It delegates to [`ComponentResolver::instantiate()`](../../../packages/support/src/DependencyInjection/ComponentResolver.php), reached through the [static-instance pattern](../../internals/php.md#static-instance-pattern), so components need no constructor injection of their own to get there.

- **`sylament.component` autoconfiguration.**
  `SylamentSupportBundle::build()` calls `registerForAutoconfiguration(Component::class)->addTag(SylamentSupportBundle::COMPONENT_TAG)`, the constant holding `sylament.component`, so any `Component` subclass the application registers under an `autoconfigure: true` PSR-4 resource is tagged with no per-class opt-in, and the pass tags every other component definition by its class ([diverges](#asdecorator-replaces-a-component-everywhere)).
- **`setShared(false)`.**
  [`ComponentResolverPass`](../../../packages/support/src/DependencyInjection/Compiler/ComponentResolverPass.php) marks every tagged definition non-shared before collecting it, so each locator `get()` returns a fresh, fully autowired instance: components carry per-instance configuration and must never be shared, the reasoning Symfony UX's `TwigComponentPass` applies to its components.
- **Pass registration order.**
  `build()` adds the pass with a plain `addCompilerPass()`, which lands it at `TYPE_BEFORE_OPTIMIZATION` priority 0, after the priority-100 group holding `ResolveInstanceofConditionalsPass`, which is what applies the autoconfiguration tag the pass reads.
  Registering it at a higher priority would run it before any definition carries `sylament.component`, and the locator would come out empty.
- **The class-keyed locator.**
  The pass builds a service locator keyed by each tagged definition's class and injects it into `sylament_support.component_resolver`'s `$components` argument, mirroring Symfony Form's `FormPass`.
  `ComponentResolver::instantiate()` checks `$components->has($class)` and, when true, resolves through the locator, the only path that can satisfy a subclass's own constructor dependencies, including private services.
- **No `new` after boot.**
  When the locator does not know the class, `instantiate()` throws a `LogicException` saying the class is not a registered service, with a `$services->load(…)->autowire()->autoconfigure()` example, because a `new`-built component silently lacks its constructor services and never runs a `#[Required]` setter.
  Sylament's own components never reach it, because each bundle registers its shipped components as autowired, autoconfigured services in `loadExtension()`, through a PSR-4 load (schemas' and forms' `Components/`, tables' `Columns/`, `Filters/` and `Grouping/`) or an explicit `set()` (`Schema`, `Table`, actions' classes, `Notification`).
  An application's component reaches the locator through any registration, since the pass tags and autowires a component definition by its class.
- **The `new $class()` fallback before boot.**
  With no kernel booted, `ComponentResolver::resolve()` lazily creates an instance with no `$components` locator at all (`ComponentManager::resolve()` parity), and `instantiate()` builds the class with `new $class()`, which is what a kernel-free test takes.
  A subclass that declares constructor dependencies then throws the ordinary "too few arguments" error `new $class()` produces.
- **A typed property a `make()` argument fills carries a default.**
  `new $class()` runs no constructor, so a typed property stays unassigned between construction and its first setter call, which PHP's typed-property contract rejects on read; `Html::$content` and `Text::$content` default to `null` for that reason.

### `#[AsDecorator]` replaces a component everywhere

Filament replaces a shipped class everywhere through Laravel's container (`app()->bind(Action::class, AuditedAction::class)`), because its `make()` is `app(static::class)`.
Sylament's route is Symfony's decoration: `#[AsDecorator(decorates: Action::class)]` on a subclass, or `->decorate(Action::class)` on its definition, after which every `Action::make()` returns a fresh decorator built with its constructor services, while `CreateAction::make()` is untouched, as `bind()` scopes it.
[`ComponentResolverPass`](../../../packages/support/src/DependencyInjection/Compiler/ComponentResolverPass.php) makes the decorator work, and refuses every other replacement, in four steps:

- **It tags by class.**
  Every non-abstract definition whose class is a `Component` subclass and that carries no `sylament.component` tag gains the tag and autowiring, so a hand-written `set()` and a decorator, which autoconfiguration never tags, reach the locator as a glob's classes do.
  A definition whose class cannot load is skipped, as `StaticInstancePass` skips one ([support-bundle.md](support-bundle.md#static-instance-boot-replaces-laravels-container-scoping)).
- **It collects.**
  Every tagged definition becomes non-shared and is keyed by its class in the locator, so `AuditedAction::make()`, called on the decorator itself, resolves too.
  A decorator registered under an id of its own shares its class with that class's own definition, and the definition whose id is the class keeps the key.
- **It marks decorators non-shared.**
  A definition that decorates a `sylament.component` or `twig.component` definition becomes non-shared, because a shared decorator turns every `make()` into one object: a second `make()` renames the first one's result, and every panel provider is handed one `Panel`.
- **It refuses the other routes,** each with a `LogicException` naming the classes and the `#[AsDecorator(decorates: X::class)]` fix.
  A component id defined with another class and decorating nothing (`Action::class` with the class `PlainAction`) is refused, because the locator keys it by `PlainAction` and `Action::make()` would not find it.
  An alias whose id names a component class is refused for the same reason.
  Two `twig.component` definitions claiming one explicit `name:` are refused when either class sits under the `Sylament\` namespace, because UX serves one and drops the other without an error, its own duplicate check covering automatic names only; a collision between two other bundles' components is theirs.

A decorator of a Twig component loses the `twig.component` tag its own `#[AsTwigComponent]` or `#[AsLiveComponent]` gives it, because it serves under the decorated component's name, and its own tag would claim that name a second time or register it under another.
[`TwigComponentDecoratorPass`](../../../packages/support/src/DependencyInjection/Compiler/TwigComponentDecoratorPass.php) drops the tag before optimization at priority 5, after autoconfiguration has added it and ahead of UX's `TwigComponentPass`, which reads the tags at priority 0 and runs before `ComponentResolverPass` there whenever UX's bundles are registered first; panels' page and relation-manager decorators lose theirs in [`LiveComponentDecorators`](../panels/page.md#a-decorated-page-swaps-the-behavior-and-keeps-the-originals-name-route-and-props) too.

The pass runs before optimization, ahead of `DecoratorServicePass`, which is what turns the decorated id into an alias of the decorator, so the alias refusal never meets a decoration.

### `make()` arguments move from constructors to setters

Filament passes `make()` arguments through `app(static::class, ['name' => $name])`, letting the container fill a constructor parameter by name.
Symfony's container cannot pass constructor arguments through a service-locator lookup, so `make()` resolves the instance first, through [`newInstance()`](#newinstance-routes-every-make-through-a-locator), and applies the value through the existing setter instead.
The setter still runs before `configure()`, so `setUp()` sees the value as it does in Filament.

### Components declare no `final` constructor

Filament seals `Action::__construct(?string $name)` `final`, and its siblings such as `ImportColumn`, `ExportColumn`, `NavigationItem` and `NavigationGroup` likewise.
Sylament declares no constructor on `Action` or `Component`, so a user subclass can declare its own constructor dependencies, autowired through [`ComponentResolver`](#newinstance-routes-every-make-through-a-locator).
That is the point of routing `make()` through the locator.

### A message is translated through an injected translator, which a new-built component lacks

Filament translates inside its getters with Laravel's global `__()`; the port puts the translator on the component instead, through [`HasTranslator`](../../../packages/support/src/Concerns/HasTranslator.php)'s `#[Required]` `setTranslator()`, which takes `Symfony\Contracts\Translation\TranslatorInterface` beside `setInvoker()`, so no component reaches a service through a global ([principle §1](../../internals/principles.md#the-test)).
`translateText()` turns a `TranslatableInterface` into its translation through the message's own `trans()`, so a user enum implementing the interface is translated the way a `TranslatableMessage` is; a string, a `Markup` and `null` come back unchanged without the translator being asked for.
The return type is conditional and tests the interface first: a message reads as `string`, whether it is typed as a `TranslatableMessage` or as the `TranslatableInterface` itself, a string reads as `string`, and `null` as `null`.
A `Markup` reads as `string|Markup`, because Twig's `Markup` is not final and a subclass implementing the interface is translated.
A getter typed `string` can therefore return the result for a string or a message directly, and one typed `string|Markup` for any text.
A human-text getter returns `$this->translateText($this->renderTemplate($this->evaluate(…)))` ([i18n.md](../../internals/i18n.md#a-setter-takes-a-message-and-its-getter-translates-it)).
The trait sits in `src/Concerns/` beside `EvaluatesClosures` rather than in `Components/Concerns/`, because nothing in it is component-specific, so a container-built text holder that is no component composes it as well: panels' `Page`, `Resource` and `RelationManager` do.
A component built with `new` never runs the setter, and `getTranslator()` then throws a `LogicException` naming the class and saying to build it through `make()` after the kernel has booted or to register it as a service.
The throw fires only when a message reaches `translateText()`, so a `new`-built component still renders every plain string it is given.

### A template renders in the getter through an injected renderer, which a new-built component lacks

Filament hands a view to a slot and Blade renders it when it prints it, through the factory the view carries; a [`Template`](helpers.md#template-names-a-template-that-a-getter-renders-once-per-request) carries no `Environment`, so the component renders it in its getter instead, through [`HasTemplateRenderer`](../../../packages/support/src/Concerns/HasTemplateRenderer.php)'s `#[Required]` `setTemplateRenderer()`, as it translates through `HasTranslator`.
`renderTemplate()` sits beside `translateText()`: it returns a `Markup` for a `Template` and any other value unchanged, so every getter keeps its `string|Markup|null` return type and no shipped template changes.
It carries no `@internal`, as `translateText()` carries none, because the human-text rule has a custom component's getter call it.
A human-text getter returns `$this->translateText($this->renderTemplate($this->evaluate(…)))`, and a markup or icon getter `$this->renderTemplate($this->evaluate(…))`.
The step's conditional `@return` lets PHPStan catch a getter that skips it: a markup or icon getter fails `return.type`, and a human-text getter `argument.type`, since `translateText()` takes no `Template`.
Rendering in the getter matches Filament's output type, an `Htmlable` becoming a `Markup`, rather than its timing, which is why a getter read several times leans on the renderer's memo.
A component built with `new` never runs the setter, and `renderTemplate()` then throws a `LogicException` naming the class and the template; any other value passes without the renderer, so a `new`-built component still renders plain text and markup.

### Evaluated flag getters are not re-cast to bool

Filament wraps its evaluated flags in a `(bool)` cast: `hasGap()`, `isDense()`, `isCollapsed()` and `isCollapsible()` each return `(bool)` of the evaluated value.
Sylament returns the evaluated value directly against the getter's native `bool` return type, dropping the cast wherever a flag concern is ported, as in schemas' [`HasGap`](../../../packages/schemas/src/Components/Concerns/HasGap.php) and [`CanBeCollapsed`](../../../packages/schemas/src/Components/Concerns/CanBeCollapsed.php).
Under `strict_types=1` a closure returning `1` or `'yes'` therefore throws a `TypeError` where Filament silently coerces it: one policy applied to every flag getter as it lands, resting on `evaluate()` returning its value untouched.
