<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components\Concerns;

use Closure;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Contracts\HasValidationConstraints;
use Sylament\Schemas\Schema;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

use function Sylament\Support\wrap;

trait HasChildComponents
{
    /**
     * @var array<string, Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null>
     */
    protected array $childComponents = [];

    /**
     * @var array<array-key, Schema>|null
     */
    protected ?array $cachedDefaultChildSchemas = null;

    /**
     * The closures of {@see fixedChildComponents()}.
     *
     * @var array<string, Closure>
     */
    private array $fixedChildComponents = [];

    /**
     * What each key but `default` was last built into, null where it held nothing.
     *
     * @var array<string, Schema|null>
     */
    private array $builtSlotSchemas = [];

    /**
     * @param Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components
     */
    public function components(Schema|array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components): static
    {
        $this->childComponents($components);

        return $this;
    }

    /**
     * @param Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components
     */
    public function childComponents(Schema|array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components, string $key = 'default'): static
    {
        $this->childComponents[$key] = $components;
        $this->cachedDefaultChildSchemas = null;
        unset($this->builtSlotSchemas[$key]);

        return $this;
    }

    /**
     * {@see childComponents()} for a closure of the component's own that chooses no field by the state: a hint, a helper
     * text, the actions of a header. A form of such components alone fills as one without closures does.
     *
     * @internal
     */
    protected function fixedChildComponents(Closure $components, string $key = 'default'): static
    {
        $this->fixedChildComponents[$key] = $components;

        return $this->childComponents($components, $key);
    }

    /**
     * The child schemas configured on this component: the whole cached default map
     * for the `default` key, then one per other set key. A component
     * with no child components returns an empty array — it never materializes the
     * implicit `default` schema (that only happens on an explicit
     * {@see getChildSchema()} call), so state walks don't spawn phantom schemas.
     *
     * With `$shouldBuild` false no closure runs: a child schema one builds is
     * answered as it was last built, and left out while it has not been, as are
     * the children of a display, which it may build from the value it shows.
     *
     * @return array<Schema>
     */
    public function getChildSchemas(bool $shouldBuild = true): array
    {
        return $this->collectChildSchemas(array_keys($this->childComponents), $shouldBuild);
    }

    /**
     * The child schemas that a walk over live state goes through, to fill, send, compare, validate, prune or save it:
     * those of {@see getChildSchemas()}, save the items of a component that repeats a schema only to show them. No item
     * holds state, and to build them reads the value they show.
     *
     * @internal a look-up of a component or an action asks {@see getChildSchemas()}
     *
     * @return array<Schema>
     */
    public function getStateChildSchemas(bool $shouldBuild = true): array
    {
        $keys = $this->getStateChildSchemaKeys();

        return count($keys) === count($this->childComponents)
            ? $this->getChildSchemas($shouldBuild)
            : $this->collectChildSchemas($keys, $shouldBuild);
    }

    /**
     * The keys of the child components that may hold state of the form around this component.
     *
     * @internal
     *
     * @return list<string>
     */
    protected function getStateChildSchemaKeys(): array
    {
        return array_keys($this->childComponents);
    }

    /**
     * @param list<string> $keys
     *
     * @return array<Schema>
     */
    private function collectChildSchemas(array $keys, bool $shouldBuild): array
    {
        $schemas = [];

        foreach ($keys as $key) {
            if (! $shouldBuild && ! $this->canAnswerChildSchemaWithoutClosure((string) $key)) {
                continue;
            }

            if ($key === 'default') {
                $defaultSchemas = $shouldBuild || ! ($this->isBuiltOnDemand('default') || $this->isDisplay())
                    ? $this->getCachedDefaultChildSchemas()
                    : $this->cachedDefaultChildSchemas ?? [];

                foreach ($defaultSchemas as $defaultSchema) {
                    $schemas[] = $defaultSchema;
                }

                continue;
            }

            $schema = ! $shouldBuild && array_key_exists($key, $this->builtSlotSchemas)
                ? $this->builtSlotSchemas[$key]
                : $this->getChildSchema((string) $key);

            if ($schema instanceof Schema) {
                $schemas[] = $schema;
            }
        }

        return $schemas;
    }

    /**
     * Whether it is left to a closure which fields this component holds, or one it declares: its own, or that of a
     * display, which builds its children from the value it shows.
     *
     * @internal the question a record fill asks before it reads a form
     */
    public function choosesChildComponents(): bool
    {
        foreach ($this->getStateChildSchemaKeys() as $key) {
            $key = (string) $key;

            if ($this->areChildComponentsFixed($key)) {
                continue;
            }

            if ($this->isBuiltOnDemand($key)) {
                return true;
            }

            $components = $this->getDeclaredChildComponents($key);

            if ($components !== [] && $this->isDisplay()) {
                return true;
            }

            if (array_any($components, static fn(Component $component): bool => $component->choosesChildComponents())) {
                return true;
            }
        }

        return false;
    }

    private function areChildComponentsFixed(string $key): bool
    {
        return isset($this->fixedChildComponents[$key]) && $this->fixedChildComponents[$key] === ($this->childComponents[$key] ?? null);
    }

    /**
     * @return list<Component>
     */
    private function getDeclaredChildComponents(string $key): array
    {
        return array_values(array_filter(wrap($this->childComponents[$key] ?? []), static fn(mixed $component): bool => $component instanceof Component));
    }

    /**
     * Whether what is declared under a child-schema key names its components only once it is run: a closure, or a
     * schema, which may hold one.
     */
    protected function isBuiltOnDemand(string $key): bool
    {
        $declared = $this->childComponents[$key] ?? [];

        return $declared instanceof Closure || $declared instanceof Schema;
    }

    private function canAnswerChildSchemaWithoutClosure(string $key): bool
    {
        if ($key === 'default' ? $this->cachedDefaultChildSchemas !== null : array_key_exists($key, $this->builtSlotSchemas)) {
            return true;
        }

        return ! $this->isDisplay() && $this->getKnownChildComponents($key) !== null;
    }

    /**
     * Whether any component nested under this one holds state at a path of its own —
     * at any depth, through any child-schema key. A leaf decorated with a path-less
     * child schema (`helperText()`, `belowContent()`, …) owns none, so it stays
     * a leaf, as it does beside a component that only displays.
     */
    public function hasPathBearingDescendants(): bool
    {
        return $this->hasStateBoundDescendants(shouldBuild: true) === true;
    }

    /**
     * Whether a component nested under this one is state-bound, null when none has a state path. Children a closure
     * has yet to build may hold anything, so they make the answer yes, unless `$shouldBuild` has them built for it.
     * The answer found beneath a component is handed to it, so no level is walked twice.
     *
     * @param list<Component> $builders the components whose default children were built for the answer
     */
    private function hasStateBoundDescendants(bool $shouldBuild = false, array &$builders = []): ?bool
    {
        $isStateBound = null;
        $keys = $this->getStateChildSchemaKeys();

        // The slots last, so a field among the children proper answers before a slot has to be built.
        foreach ([...array_intersect($keys, ['default']), ...array_diff($keys, ['default'])] as $key) {
            if ($shouldBuild) {
                $this->buildChildComponents((string) $key, $builders);
            }

            $components = $this->getKnownChildComponents((string) $key);

            if ($components === null && ! $this->areChildComponentsFixed((string) $key)) {
                return true;
            }

            foreach ($components ?? [] as $component) {
                if ($component instanceof HasValidationConstraints && $component->isStateBound()) {
                    return true;
                }

                // A component that repeats its declared children and holds no item yet has given them no container to build in.
                $isDescendantStateBound = $component->hasStateBoundDescendants($shouldBuild && isset($component->container), $builders);

                if ($isDescendantStateBound === true) {
                    return true;
                }

                if (! $component->hasStatePath()) {
                    $isStateBound ??= $isDescendantStateBound;

                    continue;
                }

                if ($component->assumeStateBound(false, $component->isStateBound(...))) {
                    return true;
                }

                $isStateBound = false;
            }
        }

        return $isStateBound;
    }

    /**
     * @param list<Component> $builders
     */
    private function buildChildComponents(string $key, array &$builders): void
    {
        if ($key !== 'default') {
            if (! array_key_exists($key, $this->builtSlotSchemas)) {
                $this->getChildSchema($key);
            }

            return;
        }

        if ($this->cachedDefaultChildSchemas === null) {
            $this->getCachedDefaultChildSchemas();
            $builders[] = $this;
        }
    }

    /**
     * The components under a child-schema key as they were last built, else as they are declared, without building
     * any: null when a closure or a schema declares them and nothing has built them yet.
     *
     * @return list<Component>|null
     */
    private function getKnownChildComponents(string $key): ?array
    {
        $isBuilt = $key === 'default' ? $this->cachedDefaultChildSchemas !== null : array_key_exists($key, $this->builtSlotSchemas);
        $schemas = $key === 'default' ? $this->cachedDefaultChildSchemas ?? [] : array_filter([$this->builtSlotSchemas[$key] ?? null]);

        if ($schemas !== []) {
            return array_merge(...array_map(static fn(Schema $schema): array => array_values($schema->getComponents(withActions: false)), array_values($schemas)));
        }

        if ($this->isBuiltOnDemand($key)) {
            return $isBuilt ? [] : null;
        }

        return $this->getDeclaredChildComponents($key);
    }

    /**
     * The components directly beneath this one in the child schemas of these keys, as they were last built, else as they
     * are declared. Nothing is built for it, so those a closure has yet to choose are missing.
     *
     * @internal
     *
     * @param list<string> $keys
     *
     * @return list<Component>
     */
    protected function getBuiltChildComponents(array $keys): array
    {
        return array_merge(...array_map(fn(string $key): array => $this->getKnownChildComponents($key) ?? [], $keys));
    }

    /**
     * Asked of every component around a field as the field is drawn, nearest first: one that draws a child schema only
     * to show it throws, since nothing there would be filled or saved.
     *
     * @internal
     */
    protected function refuseFieldInChildSchema(Component $field, Schema $childSchema): void {}

    /**
     * Whether this component's own dehydrated value is the record value for every
     * path beneath its own — the record walks treat it as a leaf even though it
     * has path-bearing descendants, and refuse a foreign component whose path
     * nests under it. Repeater-shaped components override this to true.
     */
    public function ownsRecordSubtree(): bool
    {
        return false;
    }

    /**
     * Whether this owner's own walks route a relationship hook declared at
     * `$path` — owner-relative, this component's record path stripped. An owner
     * answering true takes delegation of that hook, so the map dropping the path
     * is the owner speaking for it rather than the hook having nowhere to fire.
     * An owner must answer from the same walk that routes, so the two cannot
     * drift apart.
     */
    public function routesNestedRelationshipHookAt(string $path): bool
    {
        return false;
    }

    public function getChildSchema(?string $key = null): ?Schema
    {
        if (($key !== null) && ($key !== 'default') && !array_key_exists($key, $this->childComponents)) {
            return $this->getCachedDefaultChildSchemas()[$key] ?? null;
        }

        $key ??= 'default';

        $components = $this->evaluate($this->childComponents[$key] ?? []) ?: [];

        $schema = match (true) {
            $components === [] && $key !== 'default' => null,
            $components instanceof Schema => $components
                ->liveComponent($this->getLiveComponentOrNull())
                ->parentComponent($this),
            $components === [] => $this->makeChildSchema($key),
            default => $this->makeChildSchema($key)->components($components),
        };

        $schema = $schema instanceof Schema ? $this->configureChildSchema($schema, $key) : null;

        if ($key !== 'default') {
            $this->builtSlotSchemas[$key] = $schema;
        }

        return $schema;
    }

    /**
     * @return array<array-key, Schema>
     */
    public function getDefaultChildSchemas(): array
    {
        $schema = $this->getChildSchema();

        return $schema instanceof Schema ? ['default' => $schema] : [];
    }

    public function clearCachedChildSchemas(): void
    {
        $this->cachedDefaultChildSchemas = null;
    }

    /**
     * @return array<array-key, Schema>
     */
    protected function getCachedDefaultChildSchemas(): array
    {
        if (($this->cachedDefaultChildSchemas !== null) && $this->areCachedDefaultChildSchemasFresh()) {
            return $this->cachedDefaultChildSchemas;
        }

        return $this->cachedDefaultChildSchemas = $this->getDefaultChildSchemas();
    }

    /**
     * Components whose child schemas derive from state — repeaters and their kin —
     * override this to compare the current state against the snapshot taken when
     * the cache was built, so the cache invalidates itself with no explicit
     * {@see clearCachedChildSchemas()} call.
     */
    protected function areCachedDefaultChildSchemasFresh(): bool
    {
        return true;
    }

    protected function cloneChildComponents(): static
    {
        $this->cachedDefaultChildSchemas = null;
        $this->builtSlotSchemas = [];

        foreach ($this->childComponents as $key => $childComponents) {
            if (is_array($childComponents)) {
                $this->childComponents[$key] = array_map(
                    static fn(Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface $component): Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface => match (true) {
                        $component instanceof Component, $component instanceof Action, $component instanceof ActionGroup => $component->getClone(),
                        default => $component,
                    },
                    $childComponents,
                );
            } elseif (
                ($childComponents instanceof Component)
                || ($childComponents instanceof Action)
                || ($childComponents instanceof ActionGroup)
                || ($childComponents instanceof Schema)
            ) {
                $this->childComponents[$key] = $childComponents->getClone();
            }
        }

        return $this;
    }

    protected function makeChildSchema(string $key): Schema
    {
        // A configureUsing() default runs on every schema, so on this one it would beat what the root was told.
        return Schema::make($this->getLiveComponentOrNull())
            ->parentComponent($this)
            ->forgetDataFormattingSettings();
    }

    protected function configureChildSchema(Schema $schema, string $key): Schema
    {
        return $schema;
    }
}
