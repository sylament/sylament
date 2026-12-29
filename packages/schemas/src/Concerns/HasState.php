<?php

declare(strict_types=1);

namespace Sylament\Schemas\Concerns;

use Closure;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Contracts\HasValidationConstraints;
use Symfony\Component\PropertyAccess\Exception\AccessException;

use function Sylament\Support\filled;

trait HasState
{
    use HasConstantState;

    protected ?string $statePath = null;

    protected ?string $cachedAbsoluteStatePath = null;

    /**
     * @internal
     */
    protected bool $hasCachedAbsoluteStatePath = false;

    /**
     * @var array<string, bool>|null
     */
    protected ?array $dehydratedComponentsCache = null;

    /**
     * The state the host held when {@see getState()} read it last, null while it has not.
     *
     * @var array<string, mixed>|null
     */
    private ?array $submittedState = null;

    /**
     * The state this schema answers in place of its host's while it is read off a record, null otherwise. The host is
     * not written meanwhile, so nothing is left in it whatever a closure does.
     *
     * @var array<string, mixed>|null
     */
    private ?array $previewedState = null;

    public function statePath(?string $path): static
    {
        $this->statePath = $path;
        $this->flushCachedAbsoluteStatePath();

        return $this;
    }

    public function getStatePath(bool $isAbsolute = true): ?string
    {
        if (! $isAbsolute) {
            // Security: strip characters that could break out of a quoted HTML attribute
            // or a JS string, so every downstream sink embedding this path raw is safe
            // without per-sink escaping. Legitimate state paths never contain them.
            return $this->statePath === null
                ? null
                : preg_replace('/[<>"\'`\x00-\x1F\x7F]/', '', $this->statePath);
        }

        if ($this->hasCachedAbsoluteStatePath) {
            return $this->cachedAbsoluteStatePath;
        }

        $pathComponents = [];

        if (filled($parentComponentStatePath = $this->getParentComponent()?->getStatePath())) {
            $pathComponents[] = $parentComponentStatePath;
        }

        $ownStatePath = $this->getStatePath(isAbsolute: false);
        if (filled($ownStatePath)) {
            $pathComponents[] = $ownStatePath;
        }

        return $this->cacheAbsoluteStatePath(implode('.', $pathComponents));
    }

    public function hasStatePath(): bool
    {
        return filled($this->statePath);
    }

    /**
     * The whole raw bag this schema is bound to — the seed the dehydration walk
     * prunes down. A blank state path (top-level binding) has no single bag to
     * read, so it seeds empty.
     *
     * @return array<string, mixed>
     */
    public function getRawState(): array
    {
        if ($this->previewedState !== null) {
            return $this->previewedState;
        }

        $statePath = $this->getStatePath();

        if ($statePath === null || $statePath === '') {
            return [];
        }

        $root = $this->getParentComponent()?->getRootContainer();

        $state = $root?->previewedState === null
            ? $this->getPropertyAccessor()->get($this->getLiveComponent(), $statePath)
            : $this->getPropertyAccessor()->getFromArray($root->previewedState, filled($root->getStatePath()) ? mb_substr($statePath, mb_strlen((string) $root->getStatePath()) + 1) : $statePath);

        if (! is_array($state)) {
            return [];
        }

        /** @var array<string, mixed> $state */
        return $state;
    }

    /**
     * @param array<string, mixed> $state
     */
    public function rawState(array $state): static
    {
        $statePath = $this->getStatePath();

        if ($this->previewedState !== null) {
            // Without a state path each key is a property of its own.
            $this->previewedState = filled($statePath) ? $state : [...$this->previewedState, ...$state];

            return $this;
        }

        if (filled($statePath)) {
            $this->getPropertyAccessor()->set($this->getLiveComponent(), $statePath, $state);

            return $this;
        }

        foreach ($state as $key => $value) {
            $this->getPropertyAccessor()->set($this->getLiveComponent(), (string) $key, $value);
        }

        return $this;
    }

    /**
     * @param object|array<string, mixed>|null $state
     */
    public function fill(object|array|null $state = null): static
    {
        $isRecordFill = is_object($state) || is_object($this->getRecord());

        if (is_object($state)) {
            $state = $this->readStateFromRecord($state);
        }

        $hasChosenComponents = $isRecordFill && $state !== null && $this->isRoot() && $this->choosesComponents();

        if ($state === null) {
            $this->hydrateState(applyDefaults: true);
        } else {
            $this->rawState($state);

            if ($hasChosenComponents) {
                $this->hydrateChosenComponentsState();
            } else {
                $this->hydrateState(applyDefaults: false);
            }
        }

        $this->callAfterStateHydrated();

        if ($hasChosenComponents) {
            $this->fillHeldStateWithNull($this->getFlatComponents(withActions: false));
        } else {
            $this->fillStateWithNull();
        }

        if ($isRecordFill) {
            $this->refuseUnmappedRelationshipHooksAfterFill();
        }

        return $this;
    }

    public function hydrateState(bool $applyDefaults = true): void
    {
        $appliedStateCastPaths = [];
        $hydratedDefaultState = [];

        $this->hydrateComponentsState($applyDefaults, $appliedStateCastPaths, $hydratedDefaultState);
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
     * Each component is hydrated before its child schemas are read, so a container
     * whose child schemas derive from its state (a repeater's items) is descended
     * into through the schemas the state it has just written produces.
     *
     * With `$shouldBuild` false no closure runs, and a layout that leaves its
     * children to one waits for the walk that builds them.
     *
     * @param array<string, true> $appliedStateCastPaths
     * @param array<string, mixed> $hydratedDefaultState
     * @param array<int, Component> $hydratedComponents those an earlier walk has hydrated, by object id
     */
    private function hydrateComponentsState(bool $applyDefaults, array &$appliedStateCastPaths, array &$hydratedDefaultState, array &$hydratedComponents = [], bool $shouldBuild = true): void
    {
        foreach ($this->getComponents(withActions: false) as $component) {
            $takeBack = null;

            if (! isset($hydratedComponents[spl_object_id($component)]) && ($shouldBuild || $component instanceof HasValidationConstraints || ! self::leavesChildrenToClosure($component))) {
                $takeBack = $this->hydrateComponentState($component, $applyDefaults, $appliedStateCastPaths, $hydratedDefaultState);
                $hydratedComponents[spl_object_id($component)] = $component;
            }

            foreach ($component->getChildSchemas($shouldBuild) as $childSchema) {
                $childSchema->hydrateComponentsState($applyDefaults, $appliedStateCastPaths, $hydratedDefaultState, $hydratedComponents, $shouldBuild);
            }

            if ($takeBack instanceof Closure && ! $component->isStateBound()) {
                $takeBack();
            }
        }
    }

    /**
     * Hydrates one component, and answers how to take back what it wrote where only its child schemas can tell
     * whether it is state-bound: a layout component is when a component inside it is, and those may be built from
     * the state it has just written.
     *
     * @param array<string, true> $appliedStateCastPaths
     * @param array<string, mixed> $hydratedDefaultState
     */
    private function hydrateComponentState(Component $component, bool $applyDefaults, array &$appliedStateCastPaths, array &$hydratedDefaultState): ?Closure
    {
        $before = $component instanceof HasValidationConstraints || ! $component->hasStatePath() ? null : $this->getArrayOfHost($component);
        $recordsBefore = [$appliedStateCastPaths, $hydratedDefaultState];

        $component->hydrateState($applyDefaults, $appliedStateCastPaths, $hydratedDefaultState);

        if ($before === null || ($before === $this->getArrayOfHost($component) && $recordsBefore === [$appliedStateCastPaths, $hydratedDefaultState])) {
            return null;
        }

        return function () use ($component, $before, $recordsBefore, &$appliedStateCastPaths, &$hydratedDefaultState): void {
            [$appliedStateCastPaths, $hydratedDefaultState] = $recordsBefore;

            $accessor = $this->getPropertyAccessor();
            [$property, $path] = explode('.', (string) $component->getStatePath(), 2);
            $state = $this->getArrayOfHost($component) ?? [];

            if ($accessor->hasInArray($before, $path)) {
                $accessor->setInArray($state, $path, $accessor->getFromArray($before, $path));
            } else {
                $accessor->forgetFromArray($state, $path);
            }

            // The write may have started the levels above the path, or have replaced what stood there.
            while (str_contains($path, '.')) {
                $path = mb_substr($path, 0, (int) mb_strrpos($path, '.'));

                if (is_array($accessor->getFromArray($before, $path)) || $accessor->getFromArray($state, $path) !== []) {
                    break;
                }

                if ($accessor->hasInArray($before, $path)) {
                    $accessor->setInArray($state, $path, $accessor->getFromArray($before, $path));
                } else {
                    $accessor->forgetFromArray($state, $path);
                }
            }

            $accessor->set($this->getLiveComponent(), $property, $state);
        };
    }

    /**
     * The array of the host that holds the component's state, null when the component's path names a property itself
     * or leads into anything but an array.
     *
     * @return array<string, mixed>|null
     */
    private function getArrayOfHost(Component $component): ?array
    {
        $segments = explode('.', (string) $component->getStatePath(), 2);

        try {
            $state = isset($segments[1]) ? $this->getPropertyAccessor()->get($this->getLiveComponent(), $segments[0]) : null;
        } catch (AccessException) {
            return null;
        }

        if (! is_array($state)) {
            return null;
        }

        /** @var array<string, mixed> $state */
        return $state;
    }

    /**
     * Whether this root schema's state has a key at a path of the record, or did when `$state` was read. Without a state
     * path the host's own properties hold it, and a property itself always counts as a key.
     *
     * @param array<string, mixed> $state
     */
    private function holdsStateAt(string $recordPath, array $state): bool
    {
        if (filled($this->getStatePath())) {
            return $this->getPropertyAccessor()->hasInArray($state, $recordPath);
        }

        $segments = explode('.', $recordPath, 2);

        if (! isset($segments[1])) {
            return true;
        }

        $state = $this->getPropertyAccessor()->get($this->getLiveComponent(), $segments[0]);

        if (! is_array($state)) {
            return true;
        }

        /** @var array<string, mixed> $state */
        return $this->getPropertyAccessor()->hasInArray($state, $segments[1]);
    }

    public function fillStateWithNull(): void
    {
        foreach ($this->getFlatComponents(withActions: false) as $component) {
            $component->fillStateWithNull();
        }
    }

    /**
     * The null-fill of a fill whose closures choose components: a field neither the record nor the host's fill gave a
     * value is left without a key, so a save knows that it was never shown one.
     *
     * @param array<Component> $components of this root schema
     */
    private function fillHeldStateWithNull(array $components): void
    {
        foreach ($components as $component) {
            if ($this->holdsStateAt($component->getRecordStatePath() ?? '', $this->getRawState())) {
                $component->fillStateWithNull();
            }
        }
    }

    public function callAfterStateHydrated(): void
    {
        foreach ($this->getComponents(withActions: false) as $component) {
            foreach ($component->getChildSchemas() as $childSchema) {
                $childSchema->callAfterStateHydrated();
            }

            $component->callAfterStateHydrated();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getState(bool $shouldCallHooksBefore = true, ?Closure $afterValidate = null): array
    {
        $this->validate();

        $this->submittedState = $this->getRawState();

        if ($this->isRoot() && $this->isDisabled()) {
            if ($afterValidate instanceof Closure) {
                $afterValidate([]);
            }

            return [];
        }

        $state = $this->assembleDehydratedState($shouldCallHooksBefore, shouldPruneToDeclaredKeys: true);

        if ($afterValidate instanceof Closure) {
            $afterValidate($state);
        }

        return $state;
    }

    /**
     * The dehydrated state as a read, with neither the validation pass
     * {@see getState()} runs nor the `beforeStateDehydrated` hooks — those hooks
     * are where a component *commits* its state (a file field moves its
     * temporary upload onto its disk and deletes the temporary one), so running
     * them from a read consumes the commit that the save is still to make.
     *
     * @internal the state read behind a repeater's items, which skips the dehydration hooks; an application reads `getState()`
     *
     * @return array<string, mixed>
     */
    public function getStateSnapshot(): array
    {
        return $this->assembleDehydratedState(shouldCallHooksBefore: false);
    }

    /**
     * @internal
     *
     * @return array<string, mixed>
     */
    protected function assembleDehydratedState(bool $shouldCallHooksBefore = true, bool $shouldPruneToDeclaredKeys = false): array
    {
        $this->dehydratedComponentsCache = null;

        $accessor = $this->getPropertyAccessor();
        $statePath = $this->getStatePath();

        if ($statePath !== null && $statePath !== '') {
            /** @var array<string, mixed> $state */
            $state = [];
            $accessor->setInArray($state, $statePath, $this->getRawState());
        } else {
            $state = $this->getRawState();
        }

        if ($shouldPruneToDeclaredKeys) {
            /** @var array<string, mixed> $state */
            $state = $this->pruneStateToMatchKeys($state, $this->getDeclaredStateTemplate());
        }

        if ($shouldCallHooksBefore) {
            $this->callBeforeStateDehydrated($state);
        }

        $this->dehydrateState($state);
        $this->mutateDehydratedState($state);

        if ($statePath !== null && $statePath !== '') {
            $unwrapped = $accessor->getFromArray($state, $statePath);
            $state = is_array($unwrapped) ? $unwrapped : [];
        }

        /** @var array<string, mixed> $state */
        return $state;
    }

    /**
     * Takes the raw state and prunes it to only the keys present in the template,
     * a declared key keeping its source value whole. A value that stands where the
     * template declares keys beneath is one the browser made up, so it counts as absent.
     *
     * @param array<array-key, mixed> $source
     * @param array<array-key, mixed> $template
     * @return array<array-key, mixed>
     */
    protected function pruneStateToMatchKeys(array $source, array $template): array
    {
        $result = [];

        foreach ($template as $key => $templateValue) {
            if (! array_key_exists($key, $source) || (is_array($templateValue) && $source[$key] !== null && ! is_array($source[$key]))) {
                $result[$key] = $templateValue;

                continue;
            }

            if (is_array($templateValue) && is_array($source[$key])) {
                $result[$key] = $this->pruneStateToMatchKeys($source[$key], $templateValue);
            } else {
                $result[$key] = $source[$key];
            }
        }

        return $result;
    }

    /**
     * The state paths the validation walk visits, nested by path with a `null` at
     * each declared one: the keys {@see pruneStateToMatchKeys()} keeps.
     *
     * @internal
     *
     * @return array<string, mixed>
     */
    protected function getDeclaredStateTemplate(): array
    {
        $template = [];

        $this->declareStatePaths($template);

        return $template;
    }

    /**
     * Walks the components as {@see getValidationConstraints()} does, declaring the
     * path of each field even where it has no constraint. A path beneath a declared
     * one adds nothing, since a declared key keeps its whole value.
     *
     * @internal
     *
     * @param array<string, mixed> $template
     */
    protected function declareStatePaths(array &$template): void
    {
        $accessor = $this->getPropertyAccessor();

        foreach ($this->getComponents(withActions: false, withHidden: true) as $component) {
            if ($component->isNeitherDehydratedNorValidated()) {
                continue;
            }

            $statePath = $component->getStatePath();

            if ($component instanceof HasValidationConstraints && filled($statePath) && ! $this->hasDeclaredAncestor($template, $statePath)) {
                $accessor->setInArray($template, $statePath, null);
            }

            foreach ($component->getChildSchemas() as $childSchema) {
                $childSchema->declareStatePaths($template);
            }
        }
    }

    /**
     * @param array<string, mixed> $template
     */
    private function hasDeclaredAncestor(array $template, string $statePath): bool
    {
        $accessor = $this->getPropertyAccessor();
        $segments = explode('.', $statePath);

        for ($length = 1; $length < count($segments); $length++) {
            $ancestor = implode('.', array_slice($segments, 0, $length));

            if ($accessor->hasInArray($template, $ancestor) && ! is_array($accessor->getFromArray($template, $ancestor))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $state
     * @return array<string, mixed>
     */
    public function dehydrateState(array &$state = [], bool $isDehydrated = true): array
    {
        foreach ($this->getComponents(withActions: false) as $component) {
            $component->dehydrateState($state, $isDehydrated);
        }

        return $state;
    }

    /**
     * @param array<string, mixed> $state
     * @return array<string, mixed>
     */
    public function mutateDehydratedState(array &$state = []): array
    {
        $accessor = $this->getPropertyAccessor();

        foreach ($this->getComponents(withActions: false) as $component) {
            if (! $component->isDehydrated()) {
                continue;
            }

            foreach ($component->getChildSchemas() as $childSchema) {
                $childSchema->mutateDehydratedState($state);
            }

            if (! filled($component->getStatePath(isAbsolute: false))) {
                continue;
            }

            if (! $component->mutatesDehydratedState() || ! $component->isStateBound()) {
                continue;
            }

            $componentStatePath = $component->getStatePath();

            if ($componentStatePath === null) {
                continue;
            }

            $accessor->setInArray(
                $state,
                $componentStatePath,
                $component->mutateDehydratedState($accessor->getFromArray($state, $componentStatePath)),
            );
        }

        return $state;
    }

    /**
     * The values the runner is about to validate, keyed by absolute state path,
     * after every component that mutates state for validation has had its say —
     * child schemas first, then the component, so an item's field mutates before
     * the repeater holding it. A path the map does not hold is not validated and
     * so not mutated; a component with no relative state path never mutates.
     *
     * @param  array<string, mixed> $state
     * @return array<string, mixed>
     */
    public function mutateStateForValidation(array $state): array
    {
        foreach ($this->getComponents(withActions: false, withHidden: true) as $component) {
            if ($component->isNeitherDehydratedNorValidated()) {
                continue;
            }

            foreach ($component->getChildSchemas() as $childSchema) {
                $state = $childSchema->mutateStateForValidation($state);
            }

            $statePath = $component->getStatePath();

            if (! filled($component->getStatePath(isAbsolute: false)) || $statePath === null) {
                continue;
            }

            if (! array_key_exists($statePath, $state) || ! $component->mutatesStateForValidation() || ! $component->isStateBound()) {
                continue;
            }

            $state[$statePath] = $component->mutateStateForValidation($state[$statePath]);
        }

        return $state;
    }

    /**
     * @param array<string, mixed> $state
     */
    public function callBeforeStateDehydrated(array &$state = []): void
    {
        foreach ($this->getComponents(withActions: false) as $component) {
            if ($component->isHiddenAndNotDehydratedWhenHidden()) {
                continue;
            }

            $component->callBeforeStateDehydrated($state);

            foreach ($component->getChildSchemas() as $childSchema) {
                $childSchema->callBeforeStateDehydrated($state);
            }
        }
    }

    public function hasDehydratedComponent(string $statePath): bool
    {
        $this->dehydratedComponentsCache ??= $this->buildDehydratedComponentsCache();

        return $this->dehydratedComponentsCache[$statePath] ?? false;
    }

    /**
     * Map every dehydrated, state-bound component in the tree to its absolute
     * state path, so a non-dehydrated component sharing a path can tell whether
     * to leave the key for a dehydrated owner. Built once per {@see getState()}.
     *
     * @internal
     *
     * @return array<string, bool>
     */
    protected function buildDehydratedComponentsCache(): array
    {
        $cache = [];

        foreach ($this->getComponents(withActions: false) as $component) {
            if (! $component->isDehydrated()) {
                continue;
            }

            foreach ($component->getChildSchemas() as $childSchema) {
                $cache = [...$cache, ...$childSchema->buildDehydratedComponentsCache()];
            }

            // A layout counts as state-bound until its children are built, and this builds those of a hidden one too.
            $component->hasPathBearingDescendants();
            $componentStatePath = $component->getStatePath();

            if ($component->isStateBound() && $componentStatePath !== null) {
                $cache[$componentStatePath] = true;
            }
        }

        return $cache;
    }

    /**
     * @internal
     */
    protected function cacheAbsoluteStatePath(?string $path): ?string
    {
        try {
            return $this->cachedAbsoluteStatePath = $path;
        } finally {
            $this->hasCachedAbsoluteStatePath = true;
        }
    }

    protected function flushCachedAbsoluteStatePath(): void
    {
        $this->cachedAbsoluteStatePath = null;
        $this->hasCachedAbsoluteStatePath = false;
    }
}
