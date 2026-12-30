<?php

declare(strict_types=1);

namespace Sylament\Schemas\Concerns;

use Closure;
use Sylament\Schemas\Components\Component;

/**
 * The fields closures choose by the state of a schema, while it is read off a record: the closures are shown what was
 * read, choose by it, and what they choose is read too, until they have settled.
 *
 * @internal
 */
trait HasChosenComponents
{
    /**
     * How often a record is read at most while closures choose fields by what was read, for closures that find a new one
     * every time.
     */
    private const int MAX_READS = 50;

    /**
     * The state this schema answers in place of its host's while it is read off a record, null otherwise. The host is
     * not written meanwhile, so nothing is left in it whatever a closure does.
     *
     * @var array<string, mixed>|null
     */
    private ?array $previewedState = null;

    /**
     * The components a record has been read for, while closures choose others by their state; null at any other time.
     *
     * @var list<Component>|null
     */
    private ?array $shownComponents = null;

    /**
     * Whether a closure chooses any of the fields of this schema.
     */
    private function choosesComponents(): bool
    {
        return array_any($this->getComponents(withActions: false), static fn(Component $component): bool => $component->choosesChildComponents());
    }

    /**
     * {@see readStateFromRecord()} where a closure chooses a field.
     *
     * @return array<string, mixed>
     */
    private function readStateOfChosenComponents(object $record): array
    {
        [$previewedState, $shownComponents] = [$this->previewedState, $this->shownComponents];
        [$this->previewedState, $this->shownComponents] = [[], []];
        $this->forgetChildSchemas();

        try {
            return $this->readWhileClosuresChoose(
                fn(): array => $this->readMappedState($record, $this->getBuiltRecordPathMap()),
                $this->previewState(...),
            );
        } finally {
            [$this->previewedState, $this->shownComponents] = [$previewedState, $shownComponents];
            $this->forgetChildSchemas();
        }
    }

    /**
     * Reads the components as they are built, shows the closures what was read, lets them choose again, and so on until
     * a read finds what an earlier one found, for closures shown the state of the same components. A closure inside a
     * component that holds state runs only once that state was read and shown: until then a layout is read as the whole
     * value at its path, which its closure may choose by.
     *
     * The answer is the read that repeats, unless the closures trade places, such as two that each ask for the field the
     * other one chooses. It holds what every read since the repeated one found then, so that none finds its field empty.
     *
     * @param Closure(): array<string, mixed>     $read
     * @param Closure(array<string, mixed>): void $show
     * @param Component|null                      $within the component whose closures choose, null for all of the schema
     *
     * @return array<string, mixed>
     */
    private function readWhileClosuresChoose(Closure $read, Closure $show, ?Component $within = null): array
    {
        $shownComponents = $this->shownComponents;
        $states = [];
        $reads = [];
        $shownPaths = [];

        try {
            do {
                $states[] = $found = $read();

                foreach ($this->getBuiltFlatComponents($within) as $component) {
                    if ($component->hasStatePath() && $component->choosesChildComponents()) {
                        $shownPaths[(string) $component->getRecordStatePath()] = true;
                    }
                }

                // A record may answer another instance to each read.
                array_walk_recursive($found, static function (mixed &$value): void {
                    $value = is_object($value) ? $value::class : $value;
                });

                $repeated = array_search([$found, $shownPaths], $reads, true);
                $reads[] = [$found, $shownPaths];

                if ($repeated === count($reads) - 2) {
                    return array_last($states);
                }

                /** @var array<string, mixed> $state */
                $state = $repeated === false ? array_last($states) : array_replace_recursive(...array_slice($states, $repeated));

                $show($state);
                $this->shownComponents = $this->getBuiltFlatComponents();
                $this->forgetChildSchemas($within);

                foreach ($within instanceof Component ? $within->getStateChildSchemas() : [$this] as $schema) {
                    $schema->buildChildSchemas($shownPaths);
                }
            } while ($repeated === false && count($reads) < self::MAX_READS);

            return $state;
        } finally {
            $this->shownComponents = $shownComponents;
        }
    }

    /**
     * Shows the closures of this schema a state as a fill would leave it, without running one.
     *
     * @param array<string, mixed> $state
     */
    private function previewState(array $state): void
    {
        $appliedStateCastPaths = [];
        $hydratedDefaultState = [];
        $hydratedComponents = [];

        $this->previewedState = $state;
        $this->hydrateComponentsState(false, $appliedStateCastPaths, $hydratedDefaultState, $hydratedComponents, shouldBuild: false);
    }

    /**
     * Hydrates a fill whose closures choose components: first those they do not choose, so each closure finds the
     * state of every other field as its casts leave it, then what the closures answer to it.
     */
    private function hydrateChosenComponentsState(): void
    {
        $appliedStateCastPaths = [];
        $hydratedDefaultState = [];
        $hydratedComponents = [];

        $this->forgetChildSchemas();
        $this->hydrateComponentsState(false, $appliedStateCastPaths, $hydratedDefaultState, $hydratedComponents, shouldBuild: false);
        $this->hydrateComponentsState(false, $appliedStateCastPaths, $hydratedDefaultState, $hydratedComponents);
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

            foreach ($component->getStateChildSchemas() as $childSchema) {
                $childSchema->buildChildSchemas($shownPaths);
            }
        }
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
     * {@see getFlatStateComponents()} as the child schemas stand, without the children a closure has yet to build; with a
     * component, that one and what it holds.
     *
     * @return list<Component>
     */
    private function getBuiltFlatComponents(?Component $within = null): array
    {
        $flatComponents = [];

        foreach ($within instanceof Component ? [$within] : $this->getComponents(withActions: false) as $component) {
            $flatComponents[] = $component;

            foreach ($component->getStateChildSchemas(shouldBuild: false) as $childSchema) {
                array_push($flatComponents, ...$childSchema->getBuiltFlatComponents());
            }
        }

        return $flatComponents;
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

            foreach ($component->ownsRecordSubtree() ? [] : $component->getStateChildSchemas(shouldBuild: false) as $childSchema) {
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

        return array_find($components, static fn(Component $component): bool => $component->isStateBound())
            ?? array_first($components)
            ?? $this->findComponentOfShownItem($statePath, $skipComponentsChildContainersWhileSearching);
    }

    /**
     * A component inside an item that a display repeats. The reads build no item, because none holds state, so it is
     * looked for only when a closure asks for what it shows.
     *
     * @param array<Component> $skipComponentsChildContainersWhileSearching
     */
    private function findComponentOfShownItem(string $statePath, array $skipComponentsChildContainersWhileSearching): ?Component
    {
        foreach ($this->shownComponents ?? [] as $component) {
            $prefix = "{$component->getStatePath()}.";

            if (! $component->hasStatePath() || $component->isStateBound() || ! str_starts_with($statePath, $prefix) || in_array($component, $skipComponentsChildContainersWhileSearching, strict: true)) {
                continue;
            }

            $itemKey = explode('.', mb_substr($statePath, mb_strlen($prefix)), 2)[0];
            $item = $component->getChildSchema($itemKey);

            if ($item?->getStatePath(isAbsolute: false) === $itemKey) {
                return $item->getComponentByStatePath($statePath, $skipComponentsChildContainersWhileSearching);
            }
        }

        return null;
    }
}
