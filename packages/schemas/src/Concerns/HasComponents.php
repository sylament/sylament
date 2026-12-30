<?php

declare(strict_types=1);

namespace Sylament\Schemas\Concerns;

use Closure;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Html;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

use function Sylament\Support\blank;
use function Sylament\Support\filled;
use function Sylament\Support\wrap;

trait HasComponents
{
    /**
     * @var array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure
     */
    protected array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure $components = [];

    /**
     * @var array<Component|Action|ActionGroup>|null
     */
    protected ?array $cachedComponents = null;

    /**
     * The components a record has been read for, while closures choose others by their state; null at any other time.
     *
     * @var list<Component>|null
     */
    private ?array $shownComponents = null;

    /**
     * @param array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure $components
     */
    public function components(array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure $components): static
    {
        $this->components = $components;
        $this->cachedComponents = null;

        return $this;
    }

    protected function cloneComponents(): static
    {
        if (!$this->components instanceof Closure) {
            $this->components = array_map(
                static fn(Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface $component): Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface => match (true) {
                    $component instanceof Component, $component instanceof Action, $component instanceof ActionGroup => $component->getClone(),
                    default => $component,
                },
                wrap($this->components),
            );
        }

        $this->cachedComponents = null;

        return $this;
    }

    /**
     * Resolve an action anywhere in this container by name: a direct `Action`
     * child, an action inside a direct `ActionGroup` child, a
     * component-registered action (reached only when `$nestedContainerKey`
     * exactly matches the owning component's relative key), or recursively
     * through each component's child schemas — keyed child schemas are entered
     * only when the remaining nested key targets them, unkeyed ones pass it
     * through. Depth-first, first match wins; hidden components are not
     * searched.
     */
    public function getAction(string $actionName, ?string $nestedContainerKey = null): ?Action
    {
        foreach ($this->getComponents(withHidden: false) as $component) {
            if (blank($nestedContainerKey)) {
                if (
                    ($component instanceof Action)
                    && ($component->getName() === $actionName)
                ) {
                    return $component;
                }

                if ($component instanceof ActionGroup) {
                    $groupAction = $component->getFlatActions()[$actionName] ?? null;

                    if ($groupAction !== null) {
                        return $groupAction;
                    }
                }
            }

            if ($component instanceof Action) {
                continue;
            }

            if ($component instanceof ActionGroup) {
                continue;
            }

            $componentKey = $component->getKey(isAbsolute: false);

            if (filled($componentKey)) {
                $componentInheritanceKey = $component->getInheritanceKey(isAbsolute: false);

                if (
                    filled($nestedContainerKey)
                    && ($nestedContainerKey !== $componentKey)
                    && filled($componentInheritanceKey)
                    && !str_starts_with($nestedContainerKey, "{$componentInheritanceKey}.")
                ) {
                    continue;
                }

                if ($nestedContainerKey === $componentKey) {
                    $componentAction = $component->getAction($actionName);

                    if ($componentAction !== null) {
                        return $componentAction;
                    }

                    $componentNestedContainerKey = null;
                } elseif (filled($nestedContainerKey) && filled($componentInheritanceKey)) {
                    $componentNestedContainerKey = mb_substr($nestedContainerKey, mb_strlen("{$componentInheritanceKey}."));
                } else {
                    $componentNestedContainerKey = $nestedContainerKey;
                }
            } else {
                $componentNestedContainerKey = $nestedContainerKey;
            }

            foreach ($component->getChildSchemas() as $childSchema) {
                $childSchemaName = $childSchema->getKey(isAbsolute: false);

                if (filled($childSchemaName)) {
                    if (blank($componentNestedContainerKey)) {
                        continue;
                    }

                    if (
                        ($componentNestedContainerKey !== $childSchemaName)
                        && !str_starts_with($componentNestedContainerKey, "{$childSchemaName}.")
                    ) {
                        continue;
                    }

                    $childSchemaNestedContainerKey = ($componentNestedContainerKey === $childSchemaName)
                        ? null
                        : mb_substr($componentNestedContainerKey, mb_strlen("{$childSchemaName}."));
                } else {
                    $childSchemaNestedContainerKey = $componentNestedContainerKey;
                }

                $childSchemaAction = $childSchema->getAction($actionName, $childSchemaNestedContainerKey);

                if ($childSchemaAction !== null) {
                    return $childSchemaAction;
                }
            }
        }

        return null;
    }

    /**
     * @return ($withActions is true ? array<Component|Action|ActionGroup> : array<Component>)
     */
    public function getComponents(bool $withActions = true, bool $withHidden = true): array
    {
        $components = $this->cachedComponents ??= (function (): array {
            $components = [];

            foreach (wrap($this->evaluate($this->components)) as $componentIndex => $component) {
                if ($component instanceof Action) {
                    $this->modifyAction($component);
                }

                if ($component instanceof ActionGroup) {
                    $this->modifyActionGroup($component);
                }

                if (($component instanceof Action) || ($component instanceof ActionGroup)) {
                    $boundSchema = $component->getSchemaContainer();

                    // A component rebuilds some of its child schemas on every read, so only another component's counts.
                    if ($boundSchema instanceof Schema && $boundSchema !== $this && ($this->getParentComponent() === null || $boundSchema->getParentComponent() !== $this->getParentComponent())) {
                        $component = $component->getClone();
                    }

                    $components[$componentIndex] = $component->schemaContainer($this);

                    continue;
                }

                if (is_string($component) || $component instanceof TranslatableInterface) {
                    $component = Text::make($component);
                } elseif (!$component instanceof Component) {
                    $component = Html::make($component);
                }

                $components[$componentIndex] = $component->container($this);
            }

            return $components;
        })();

        if ($withActions && $withHidden) {
            return $components;
        }

        return array_filter(
            $components,
            static function (Component|Action|ActionGroup $component) use ($withActions, $withHidden): bool {
                if (!$withActions && (($component instanceof Action) || ($component instanceof ActionGroup))) {
                    return false;
                }

                return $withHidden || $component->isVisible();
            },
        );
    }

    /**
     * Every component in this container flattened depth-first, descending through
     * each component's child schemas. Actions and action groups are appended but
     * never descended into. Degrades to {@see getComponents()} for a flat schema
     * whose components have no child schemas. `$withHidden` threads through both
     * this level's {@see getComponents()} call and every recursive call.
     *
     * @return ($withActions is true ? array<Component|Action|ActionGroup> : array<Component>)
     */
    public function getFlatComponents(bool $withActions = true, bool $withHidden = true): array
    {
        $flatComponents = [];

        foreach ($this->getComponents($withActions, $withHidden) as $component) {
            $flatComponents[] = $component;

            if (!$component instanceof Component) {
                continue;
            }

            foreach ($component->getChildSchemas() as $childSchema) {
                $flatComponents = [
                    ...$flatComponents,
                    ...$childSchema->getFlatComponents($withActions, $withHidden),
                ];
            }
        }

        return $flatComponents;
    }

    /**
     * {@see getFlatComponents()} as the child schemas stand, without the children a closure has yet to build; with a
     * component, that one and what it holds.
     *
     * @return list<Component>
     */
    private function getBuiltFlatComponents(?Component $within = null): array
    {
        $flatComponents = [];

        foreach ($within instanceof Component ? [$within] : $this->getComponents(withActions: false) as $component) {
            $flatComponents[] = $component;

            foreach ($component->getChildSchemas(shouldBuild: false) as $childSchema) {
                array_push($flatComponents, ...$childSchema->getBuiltFlatComponents());
            }
        }

        return $flatComponents;
    }

    /**
     * Has the closures build child schemas from the state they find, except those of a component, or inside one, whose
     * own state they have not been shown yet.
     *
     * @param array<string, true> $shownPaths the record paths whose state they have been shown
     */
    private function buildChildSchemas(array $shownPaths): void
    {
        foreach ($this->getComponents(withActions: false) as $component) {
            if ($component->isStateBound() && $component->choosesChildComponents() && ! isset($shownPaths[(string) $component->getRecordStatePath()])) {
                continue;
            }

            foreach ($component->getChildSchemas() as $childSchema) {
                $childSchema->buildChildSchemas($shownPaths);
            }
        }
    }

    /**
     * The record path map of the components that are built, refusing nothing. A layout whose closure has yet to choose its
     * children maps the whole value at its path, which that closure may choose by.
     *
     * @return array<string, Component>
     */
    private function getBuiltRecordPathMap(): array
    {
        $map = [];

        foreach ($this->getComponents(withActions: false) as $component) {
            $nestedMap = [];

            foreach ($component->ownsRecordSubtree() ? [] : $component->getChildSchemas(shouldBuild: false) as $childSchema) {
                $nestedMap = array_replace($nestedMap, $childSchema->getBuiltRecordPathMap());
            }

            $recordPath = $component->getRecordStatePath();

            if ($nestedMap === [] && $recordPath !== null && $component->isStateBound()) {
                $map[$recordPath] = $component;
            }

            $map = array_replace($map, $nestedMap);
        }

        return $map;
    }

    /**
     * Whether a closure chooses any of the fields of this schema.
     */
    private function choosesComponents(): bool
    {
        return array_any($this->getComponents(withActions: false), static fn(Component $component): bool => $component->choosesChildComponents());
    }

    /**
     * Has every closure that builds child schemas, or every one in a component, build them again from the state it finds
     * then.
     */
    private function forgetChildSchemas(?Component $within = null): void
    {
        foreach ($this->getBuiltFlatComponents($within) as $component) {
            $component->clearCachedChildSchemas();
        }
    }

    /**
     * Resolve a single component, action or action group anywhere in this
     * container by key. A string key is relative to this container's own key
     * unless `$isAbsoluteKey` is true — a filled container key is prefixed onto
     * it, then it is matched against each flattened component's absolute
     * {@see Component::getKey()} (a component with no key can never match, and
     * neither can an action or action group, which carry no key at all). A
     * `Closure` instead runs as a `first()`-style predicate over the flattened
     * list, testable against actions and action groups directly.
     */
    public function getComponent(string|Closure $findComponentUsing, bool $withActions = true, bool $withHidden = false, bool $isAbsoluteKey = false): Component|Action|ActionGroup|null
    {
        if (is_string($findComponentUsing) && !$isAbsoluteKey && filled($key = $this->getKey())) {
            $findComponentUsing = "{$key}.{$findComponentUsing}";
        }

        $flatComponents = $this->getFlatComponents($withActions, $withHidden);

        if (!is_string($findComponentUsing)) {
            foreach ($flatComponents as $component) {
                if ($findComponentUsing($component)) {
                    return $component;
                }
            }

            return null;
        }

        $componentsByKey = [];

        foreach ($flatComponents as $component) {
            if (!$component instanceof Component) {
                continue;
            }

            $componentKey = $component->getKey();

            if (filled($componentKey)) {
                $componentsByKey[$componentKey] = $component;
            }
        }

        return $componentsByKey[$findComponentUsing] ?? null;
    }

    /**
     * Resolve the component owning an absolute state path, descending into child
     * schemas: the first that is state-bound, else the first that names the path
     * without holding state at it. Past such a one no closure runs to build child
     * schemas, because it may be building them from the value that one shows.
     * Never descends into the children of a component in
     * `$skipComponentsChildContainersWhileSearching` (identity), so a component's
     * own `$get`/`$set` cannot recurse into itself. Callers pass absolute paths.
     *
     * @param array<Component> $skipComponentsChildContainersWhileSearching
     */
    public function getComponentByStatePath(string $statePath, array $skipComponentsChildContainersWhileSearching = []): ?Component
    {
        if ($this->shownComponents !== null) {
            return $this->findShownComponent($statePath, $skipComponentsChildContainersWhileSearching);
        }

        $unbound = null;

        return $this->findStateBoundComponent($statePath, $skipComponentsChildContainersWhileSearching, $unbound) ?? $unbound;
    }

    /**
     * {@see getComponentByStatePath()} among the components whose state the closures are being shown. No other holds
     * any yet, and to look for one would run the closures around it.
     *
     * @param array<Component> $skipComponentsChildContainersWhileSearching
     */
    private function findShownComponent(string $statePath, array $skipComponentsChildContainersWhileSearching): ?Component
    {
        $components = array_filter(
            $this->shownComponents ?? [],
            fn(Component $component): bool => $component->hasStatePath()
                && $component->getStatePath() === $statePath
                && ! array_any($skipComponentsChildContainersWhileSearching, fn(Component $skipped): bool => $this->isInsideOwnerTree($component, $skipped)),
        );

        return array_find($components, static fn(Component $component): bool => $component->isStateBound()) ?? array_first($components);
    }

    /**
     * @param array<Component> $skipComponentsChildContainersWhileSearching
     * @param Component|null   $unbound                                     the first component found that names the path without holding state at it
     */
    private function findStateBoundComponent(string $statePath, array $skipComponentsChildContainersWhileSearching, ?Component &$unbound): ?Component
    {
        foreach ($this->getComponents(withActions: false) as $component) {
            $componentStatePath = $component->getStatePath();

            if (filled($componentStatePath) && $componentStatePath === $statePath) {
                if ($component->isStateBound()) {
                    return $component;
                }

                $unbound ??= $component;

                continue;
            }

            if (in_array($component, $skipComponentsChildContainersWhileSearching, strict: true)) {
                continue;
            }

            if (blank($componentStatePath) || str_starts_with($statePath, "{$componentStatePath}.")) {
                foreach ($component->getChildSchemas(shouldBuild: ! $unbound instanceof Component) as $childSchema) {
                    $found = $childSchema->findStateBoundComponent($statePath, $skipComponentsChildContainersWhileSearching, $unbound);

                    if ($found instanceof Component) {
                        return $found;
                    }
                }
            }
        }

        return null;
    }
}
