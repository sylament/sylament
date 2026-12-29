# Bundles

How a Sylament bundle class is put together, and why the wiring rules in `.claude/rules/shipped/bundles.md` and `.claude/rules/shipped/colors.md` are shaped the way they are. Component behavior (how `make()` resolves, the static-instance pattern, closure evaluation) is in `.claude/rules/shipped/php.md` and the port trail; this page covers only the container side.

## Why does every bundle prepend its assets unconditionally?

`SylamentBundle::prependAssetMapper()` prepends the bundle's `assets/dist` directory as `@sylament/<pkg>`, the path taken from `getPath()` and `<pkg>` from the `Sylament<Pkg>Bundle` class name. Each bundle with an `assets/` workspace calls it from `prependExtension()`, so the opt-in stays explicit per bundle rather than an `is_dir()` check that would skip a missing `dist/` in silence. `infolists` and `widgets` have no workspace and no `prependExtension()`.

It asks nothing first, because `symfony/asset-mapper` is a require: support's `sylament_styles()` resolves every stylesheet through AssetMapper and symfony/asset, panels' Document calls `importmap()` and `asset()`, and Encore is unsupported, so no install runs without it. See `docs/progress/support/support-bundle.md`, section "The asset prepend is unconditional, and the built directory imports every library through the importmap".

## Why does an application register the bundles by hand?

Sylament has no Flex recipe, so what Flex does depends on its version. Flex 2.12's auto-generated recipe registers every class file of a package of `type: symfony-bundle` (`SymfonyBundle::isBundleClass()` accepts it before it looks at what the class extends), so all the bundles of an application's Sylament packages land in `config/bundles.php` before Flex syncs their `symfony.importmap` declarations, and the `@sylament/support` entry is written on the same `composer require`. Flex 2.11 (read at v2.11.0) has no such branch: it builds the recipe from `SymfonyBundle::getClassNames()`, whose `isBundleClass()` accepts a candidate class only when its file contains the string `Symfony\Component\HttpKernel\Bundle\Bundle` or `Symfony\Component\HttpKernel\Bundle\AbstractBundle`. Every concrete bundle extends `SylamentBundle` and names neither; only `packages/support/src/SylamentBundle.php` does, and it is abstract. So 2.11 registers none of them, and an application on it lists each one it installs in `config/bundles.php`, as the demo does. The order then matters: with the bundles unregistered, the sync writes every remote entry and the controllers but cannot find `@sylament/support`, and Composer still exits 0. The entry arrives with a `composer update` after the bundles are listed, or with `sylament:install`, which adds every declared entry the importmap lacks. `sylament:check` names each unregistered bundle and exits 1 for a Sylament one ([`BundleRegistrationCheck`](../progress/support/check-command.md#an-unregistered-bundle-is-an-error-for-sylament-a-warning-for-a-plugin-and-a-note-for-a-placeholder)).

A plugin bundle is the other side of the same test on 2.11. It extends Symfony's `AbstractBundle` directly, never `SylamentBundle`, so its class file names `AbstractBundle`, and Flex's auto-generated recipe adds it to `config/bundles.php` on `composer require` and removes it again on `composer remove`, on 2.12 whatever it extends, as long as the package is of `type: symfony-bundle`. Sylament ships no helper base class for plugin bundles for that reason: one would hide the string Flex looks for, and a plugin calls Symfony's own `prependExtensionConfig()` for its AssetMapper path in the few lines `prependAssetMapper()` would save ([the packaging recipe](../progress/panels/plugins.md#a-plugin-ships-as-a-symfony-bundle-flex-registers)).

## Why does `support` own the `sylament` alias?

Settings the whole toolkit shares need one root, and `support` is the package whose services back them. `SylamentSupportBundle` sets `protected string $extensionAlias = 'sylament'`. Without it, `Symfony\Component\DependencyInjection\Kernel\AbstractBundle::getContainerExtension()` derives the alias from the class name minus `Bundle`, underscored: `sylament_support`.

The five nodes split into three kinds:

- `colors` and `icons` are maps registered onto a manager with `->call('register', [$config])`: `ColorManager::register()` and `IconManager::register()`. `colors` is a `variablePrototype()`, because a value is either a color string to generate a palette from or an explicit shade map; `icons` is a `scalarPrototype()`.
- `stylesheets` is a map keyed by package, then by id, of a path or `false`, handed to `ColorExtension` as a constructor argument, since `sylament_styles()` prints it; a `false` entry is unset while the node is processed, and any other non-string value or a numeric key fails the build. See `docs/progress/support/assets.md`.
- `default_filesystem_disk` (default null) and `temporary_file_url_expiry_minutes` (integer, at least 1, default 30) are scalars passed straight into `FilesystemRegistry`'s constructor. See `docs/progress/support/filesystem-registry.md`.

A higher package cannot add nodes under `sylament`, because a bundle cannot extend another bundle's config tree. So anything `forms` owns lives under `sylament_forms`, and so on.

## What happens if two bundles claim `sylament`?

Nothing loud. `ContainerBuilder::registerExtension()` is a plain assignment into an array keyed by alias, and the kernel's `prepareContainer()` (in `Symfony\Component\DependencyInjection\Kernel\KernelTrait` on Symfony 8.2) registers each bundle's extension in turn without checking for a collision. The second claimant replaces the first, the replaced extension's `loadExtension()` never runs, and the symptom is a missing service much later, never a duplicate-alias error.

The realistic claimant is our own: a concrete bundle named `SylamentBundle` derives exactly `sylament`. Today's `SylamentBundle` is the abstract base and is never registered, so it cannot collide. A real meta-bundle would have to set its own `$extensionAlias`.

## Why does the alias not trip Symfony's naming check?

`Symfony\Component\HttpKernel\Bundle\Bundle::getContainerExtension()` throws a `LogicException` when an extension's alias is not the underscored bundle name. `AbstractBundle` overrides that method and delegates to the DependencyInjection `AbstractBundle`, which performs no such check. The deliberate break of convention is why `SylamentSupportBundleTest` pins the alias: someone tidying the code would otherwise "correct" it back to the derived name.

## Why `normalizeKeys(false)`?

`ArrayNode::preNormalize()` rewrites any key that contains a dash and no underscore, unless the underscored form is already present. An icon alias such as `modal.close-button` would become `modal.close_button` and match nothing, with no error anywhere, and a stylesheet package such as `acme/studio-theme` would never meet the application's entry that replaces or drops its sheet. `SylamentSupportBundleTest` configures a dashed palette name, a dashed icon alias and a dashed stylesheet package and id, and finds each as written, and the palette under its underscored form nowhere. The color node's reasoning is also in `docs/progress/support/color-manager.md`, section "The config node is a variable prototype with key normalization off".

## How do components reach the container?

Two independent mechanisms meet in `ComponentResolver`:

- **Autoconfiguration.** `SylamentSupportBundle::build()` calls `registerForAutoconfiguration(Component::class)->addTag(SylamentSupportBundle::COMPONENT_TAG)`. `ComponentResolverPass` then tags every other `Component` definition by its class, marks every tagged definition non-shared and collects them into a class-keyed service locator. Any `Component` subclass the application registers as a service is picked up the same way, a hand-written definition and a decorator included, and `make()` of a class the locator lacks throws once the kernel has booted.
- **Sylament's own globs.** Each bundle `load()`s its component classes with a glob that names only the directory levels that hold components: `support` loads `Components/*.php`, `schemas` loads `Components/{*,Tabs/*,Wizard/*}.php`, `forms` loads `Components/{*,Repeater/*,TextInput/Actions/*}.php`, `tables` loads `Columns/{*,Summarizers/*}.php`, `Filters/*.php` and `Grouping/*.php`, and `panels` loads `Navigation/*.php`. Naming levels keeps `Concerns/` and `Contracts/` out without an exclude list. Two globs carry an `exclude()` for a class that no level-naming can avoid and that is no component: tables' `Filters/` for the value object `FilterIndicator`, and panels' `Navigation/*.php` for `NavigationBuilder`, a plain class the panel builds with `new`.

Classes at `src/` root sit outside every component glob, so they are `set()` one by one: actions' `Action`, `ActionGroup` and every prebuilt action, and notifications' `Notification`.

Abstract bases need no exclusion. Symfony's `FileLoader` registers an abstract class it meets in a glob as an abstract definition tagged `container.excluded`, and `ContainerBuilder::findTaggedServiceIds()` skips anything carrying that tag. `ComponentResolverPass` asks with `$throwOnAbstract` on, so this skip is what keeps it from throwing.

## How do plugins reach the container?

Panels repeats the component mechanism for `Contracts\Plugin` without sharing code with it: `SylamentPanelsBundle::build()` autoconfigures every plugin with the `sylament.panels.plugin` tag (`SylamentPanelsBundle::PLUGIN_TAG`), and `PluginResolverPass` collects the tagged plugins into the locator of the `@internal` `PluginResolver` that `make()` and `get()` reach.
What the pass tags, which replacements it refuses, and why it shares no helper with `ComponentResolverPass` are in [the plugin pass](../progress/panels/plugins.md#the-plugin-pass-mirrors-supports-component-pass-without-sharing-it).

## Why are `sylament:check` checks tagged without autoconfiguration?

`SylamentSupportBundle` loads its `Checks/*Check.php` (excluding `Check.php`), and `SylamentPanelsBundle` its own, and each tags them with the `sylament.check` tag itself, with no `autoconfigure()`, so a class an application writes to implement the `@internal` `Check` interface is never collected; the tag's constant, `SylamentSupportBundle::CHECK_TAG`, is `@internal` and public only so the panels bundle reads it.
The reasoning and its pin are in [the check command](../progress/support/check-command.md#only-the-bundles-own-definitions-tag-a-check).

## Why are forms' validators a glob of their own?

`unique()` and `exists()` need the `AssociationReader` to run their DQL probe. `ContainerConstraintValidatorFactory` asks the container for a constraint's `validatedBy()` and falls back to `new $class()` when the container has no such service. So `SylamentFormsBundle` loads `Validation/*Validator.php` with `autowire()` and `autoconfigure()`. The `*Validator.php` suffix keeps out the constraints themselves, which are value objects and several take required constructor arguments, and `Validation/Concerns/`.

The validators take `?AssociationReader $associationReader = null`, so a validator built with `new` constructs fine and throws a `LogicException` naming the bundle at its first probe. The full reasoning is in `docs/progress/forms/probes-records.md`, section "unique() and exists() are one DQL probe behind a container service".

## How do static instances and app-wide defaults get booted?

`StaticInstancePass` walks every definition and adds the `StaticInstance` tag to any whose class implements that interface. `StaticInstanceRegistry` is constructed with `tagged_iterator(StaticInstance::class)`, and `SylamentSupportBundle::boot()` calls its `bootStaticInstances()`, which sets each service as its class's static instance. When to use the pattern at all is a PHP rule, not a wiring one.
Support's `build()` autoconfigures every [`ConfiguresDefaults`](../../packages/support/src/Contracts/ConfiguresDefaults.php) service with the `sylament.configures_defaults` tag (`SylamentSupportBundle::CONFIGURES_DEFAULTS_TAG`), and `DefaultsConfiguratorRegistry` is constructed with `tagged_iterator()` of that tag.
Right after the static instances boot, `boot()` calls the registry's `configureDefaults()`, which runs each tagged service's `configureDefaults()` in the iterator's order, so a tag's `priority` orders them and a bundle adds no wiring for either run.
Why app-wide defaults run from this hook and not from the kernel's `boot()` is in [the divergence](../progress/support/contracts.md#app-wide-defaults-run-from-a-configuresdefaults-service-not-a-service-provider) and [where a default lives](php.md#where-a-default-lives).

## Why are class-backed Twig components one glob?

`actions`, `notifications` and `panels` each register their `Twig/Components/` directory with one `load()` plus `autowire()` and `autoconfigure()`. A dependency autowiring cannot see, because it has no class alias, is named on the constructor parameter instead: `Modals` takes `#[Autowire(service: 'ux.twig_component.component_stack')]`. Keeping the service id on the class means adding a component never touches the bundle beyond that one line.

## How does a bundle register a class that needs an optional bundle?

A class that extends an optional bundle's class, as each `make:sylament-*` maker extends MakerBundle's `AbstractMaker`, is registered in the bundle's `loadExtension()` only when `SylamentBundle::hasKernelBundle($container, MakerBundle::class)` finds that bundle among the values of `kernel.bundles`.
Why the guard reads the kernel's bundles and not `ContainerBuilder::willBeAvailable()`, and why each maker gets a dotted id, are in [the guard's reasoning](../progress/support/support-bundle.md#a-class-that-extends-an-optional-bundles-class-is-registered-only-when-the-kernel-runs-that-bundle); which bundles guard it and what pins each guard are in [the guard table](dependencies.md#the-guarded-optionals-and-their-pins).

PHP cannot load a class whose parent, interface or trait is missing, so a class that uses a trait of an optional package takes the same guard: `panels` registers its classes that use `TargetPathTrait` of `symfony/security-http` only when the kernel runs SecurityBundle, which requires that package.

## Why are color policies public?

`ColorManager::resolveComponent()` fetches a policy with `$container->get($class)`, and a private service is unreachable that way. So every `Colors/Components/` glob carries `->public()`, which breaks the repository's private-by-default habit on purpose. Policies nest by directory, and each glob covers one level, so a package declares one glob per level its policies use: `support` three, `tables` two (its policies all nest), `notifications` two and `schemas` one. See `docs/progress/support/color-policies.md`, section "A policy is a public container service, resolved by class-string".
