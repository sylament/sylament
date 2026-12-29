<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components\Concerns;

use Closure;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Contracts\HasValidationConstraints;
use Sylament\Schemas\State\Casts\Contracts\StateCast;
use Sylament\Schemas\State\Get;
use Sylament\Schemas\State\Set;
use Throwable;

use function Sylament\Support\blank;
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

    private ?bool $assumedStateBound = null;

    protected mixed $defaultState = null;

    protected bool $hasDefaultState = false;

    protected ?Closure $afterStateHydrated = null;

    /**
     * @var array<Closure>
     */
    protected array $afterStateUpdated = [];

    /**
     * @internal dedupe state of the `afterStateUpdated` hooks
     *
     * @var array<int, array<string, true>>
     */
    protected array $executedAfterStateUpdatedCallbacks = [];

    protected bool|Closure|null $isDehydrated = null;

    protected bool|Closure $isSaved = true;

    protected bool|Closure $isDehydratedWhenHidden = false;

    protected bool|Closure $isValidatedWhenNotDehydrated = true;

    protected ?Closure $beforeStateDehydrated = null;

    protected bool $shouldUpdateValidatedStateAfterBeforeStateDehydratedRuns = false;

    protected ?Closure $dehydrateStateUsing = null;

    protected ?Closure $mutateDehydratedStateUsing = null;

    protected ?Closure $mutateStateForValidationUsing = null;

    /**
     * @var array<StateCast|Closure>
     */
    protected array $stateCasts = [];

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

        if (filled($containerStatePath = $this->getContainer()->getStatePath())) {
            $pathComponents[] = $containerStatePath;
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
     * Whether this component's value lives in its host's state: filled, sent to the browser and saved. A component
     * with a path that declares no validation constraints is a layout as soon as components with a path sit inside
     * it, and is state-bound only when one of those is.
     */
    public function isStateBound(): bool
    {
        if (! $this->hasStatePath()) {
            return false;
        }

        if ($this instanceof HasValidationConstraints) {
            return true;
        }

        // A closure building the children may read this component's state, which asks again before they exist.
        if ($this->assumedStateBound !== null) {
            return $this->assumedStateBound;
        }

        try {
            return $this->assumeStateBound(true, fn(): bool => $this->hasStateBoundDescendants() ?? true);
        } catch (Throwable) {
            // A closure may need state no fill has written yet. Building the children for real throws again, so nothing is hidden.
            return true;
        }
    }

    /**
     * Runs the callback while {@see isStateBound()} answers for a layout component without asking its children.
     *
     * @template T
     *
     * @param Closure(): T $callback
     *
     * @return T
     */
    private function assumeStateBound(bool $isStateBound, Closure $callback): mixed
    {
        $assumedStateBound = $this->assumedStateBound;
        $this->assumedStateBound = $isStateBound;

        try {
            return $callback();
        } finally {
            $this->assumedStateBound = $assumedStateBound;
        }
    }

    /**
     * Whether the host holds what {@see getStatePath()} names. A component without a path of its own reads the state
     * of the nearest one around it that has a path, so that one answers.
     */
    private function isStateHeldByHost(): bool
    {
        $component = $this;

        while (! $component->hasStatePath()) {
            $component = $component->getContainer()->getParentComponent();

            if (! $component instanceof Component) {
                return true;
            }
        }

        return $component->isStateBound();
    }

    public function getRawState(): mixed
    {
        $statePath = $this->getStatePath();

        if (blank($statePath) || ! $this->isStateHeldByHost()) {
            return null;
        }

        return $this->getPropertyAccessor()->get($this->getLiveComponent(), $statePath);
    }

    public function rawState(mixed $state): static
    {
        $statePath = $this->getStatePath();

        if (blank($statePath) || ! $this->isStateHeldByHost()) {
            return $this;
        }

        $this->getPropertyAccessor()->set($this->getLiveComponent(), $statePath, $this->evaluate($state));

        return $this;
    }

    public function stateCast(StateCast|Closure $cast): static
    {
        $this->stateCasts[] = $cast;

        return $this;
    }

    /**
     * @return array<StateCast>
     */
    public function getStateCasts(): array
    {
        $casts = $this->getDefaultStateCasts();

        foreach ($this->stateCasts as $cast) {
            $casts[] = $this->evaluate($cast);
        }

        return $casts;
    }

    /**
     * @return array<StateCast>
     */
    public function getDefaultStateCasts(): array
    {
        return [];
    }

    public function hasCustomStateCasts(): bool
    {
        return $this->stateCasts !== [];
    }

    /**
     * Whether a fill reads this component's value off the record; one it does not read is filled with `null`.
     *
     * @internal the gate of every fill walk, for a value its component must never show
     */
    public function isFilledFromRecord(): bool
    {
        return true;
    }

    /**
     * Whether this component's own state casts flatten an object leaf read off
     * a record into a non-object — the one object a fill may put in the state
     * bag, which is a writable `array` LiveProp the hydrator refuses an object
     * anywhere inside. The chain is run here to ask, and the hydration pass
     * behind the read runs it again to convert. With no cast, or casts that
     * leave the value an object, the leaf is skipped and null-filled.
     *
     * @internal the object-leaf gate of every fill walk — the root read, a singular relationship's related record and a relationship repeater's items
     */
    public function isObjectCarriedByStateCasts(object $value): bool
    {
        $stateCasts = $this->getStateCasts();

        if ($stateCasts === []) {
            return false;
        }

        foreach ($stateCasts as $stateCast) {
            $value = $stateCast->set($value);
        }

        return ! is_object($value);
    }

    public function state(mixed $state): static
    {
        foreach (array_reverse($this->getStateCasts()) as $stateCast) {
            $state = $stateCast->set($state);
        }

        $this->rawState($state);

        return $this;
    }

    public function getState(): mixed
    {
        $state = $this->getRawState();

        foreach ($this->getStateCasts() as $stateCast) {
            $state = $stateCast->get($state);
        }

        return $state;
    }

    public function default(mixed $state): static
    {
        $this->defaultState = $state;
        $this->hasDefaultState = true;

        return $this;
    }

    public function getDefaultState(): mixed
    {
        return $this->evaluate($this->defaultState);
    }

    public function afterStateHydrated(?Closure $callback): static
    {
        $this->afterStateHydrated = $callback;

        return $this;
    }

    public function callAfterStateHydrated(): static
    {
        if ($this->afterStateHydrated !== null) {
            $this->evaluate($this->afterStateHydrated);
        }

        return $this;
    }

    public function formatStateUsing(?Closure $callback): static
    {
        $this->afterStateHydrated(fn(Component $component): Component => $component->state($component->evaluate($callback)));

        return $this;
    }

    public function afterStateUpdated(?Closure $callback): static
    {
        if (!$callback instanceof Closure) {
            $this->afterStateUpdated = [];

            return $this;
        }

        $this->afterStateUpdated[] = $callback;

        return $this;
    }

    public function clearAfterStateUpdatedHooks(): static
    {
        $this->afterStateUpdated = [];

        return $this;
    }

    /**
     * Fire every registered `afterStateUpdated` hook. Invoked by the host's
     * `#[PostHydrate]` pass for each component whose state changed on the
     * round-trip; each hook receives the pre-change `$old` (cast) / `$oldRaw`
     * (raw) values injected by name. Each hook runs once per state this
     * component instance holds, however many writes ask for it.
     */
    public function callAfterStateUpdatedHooks(): static
    {
        foreach ($this->afterStateUpdated as $callback) {
            $callbackId = spl_object_id($callback);
            $state = serialize($this->getRawState());

            if (isset($this->executedAfterStateUpdatedCallbacks[$callbackId][$state])) {
                continue;
            }

            $this->callAfterStateUpdatedHook($callback);

            $this->executedAfterStateUpdatedCallbacks[$callbackId][$state] = true;
        }

        return $this;
    }

    public function getOldState(): mixed
    {
        $state = $this->getOldRawState();

        if (blank($state)) {
            return null;
        }

        foreach ($this->getStateCasts() as $stateCast) {
            $state = $stateCast->get($state);
        }

        return $state;
    }

    public function getOldRawState(): mixed
    {
        return $this->getLiveComponent()->getOldSchemaState($this->getStatePath());
    }

    protected function callAfterStateUpdatedHook(Closure $hook): void
    {
        $this->evaluate($hook, [
            'old' => $this->getOldState(),
            'oldRaw' => $this->getOldRawState(),
        ]);
    }

    /**
     * The children of a layout component may be built from the state this writes, so one is taken for state-bound
     * here and the schema takes back what it wrote once its children turn out to hold no state.
     *
     * @param array<string, true> $appliedStateCastPaths
     * @param array<string, mixed> $hydratedDefaultState
     */
    public function hydrateState(bool $applyDefaults = true, array &$appliedStateCastPaths = [], array &$hydratedDefaultState = []): void
    {
        $this->assumeStateBound(true, function () use ($applyDefaults, &$appliedStateCastPaths, &$hydratedDefaultState): void {
            $this->hydrateOwnState($applyDefaults, $appliedStateCastPaths, $hydratedDefaultState);
        });
    }

    /**
     * @param array<string, true> $appliedStateCastPaths
     * @param array<string, mixed> $hydratedDefaultState
     */
    private function hydrateOwnState(bool $applyDefaults, array &$appliedStateCastPaths, array &$hydratedDefaultState): void
    {
        if (! $this->isStateBound()) {
            return;
        }

        if ($applyDefaults) {
            $this->hydrateDefaultState($hydratedDefaultState);
        }

        $stateCasts = $this->getStateCasts();

        if ($stateCasts === []) {
            return;
        }

        $statePath = $this->getStatePath();

        if (blank($statePath)) {
            return;
        }

        if (isset($appliedStateCastPaths[$statePath])) {
            return;
        }

        $rawState = $this->getRawState();
        $originalRawState = $rawState;

        foreach ($stateCasts as $stateCast) {
            $rawState = $stateCast->set($rawState);
        }

        if ($rawState !== $originalRawState) {
            $this->rawState($rawState);
        }

        $appliedStateCastPaths[$statePath] = true;
    }

    /**
     * The defaults pass over one component: write its declared default, or null
     * when it declares none — a defaults fill replaces whatever the bag already
     * held rather than filling only its gaps. Only reached for a state-bound
     * component, which is why the null-write carries no `isStateBound()` guard of
     * its own: `hydrateState()` returns before this for any other.
     *
     * `$hydratedDefaultState` is the walk's shared record of every default
     * already written, keyed by absolute state path. A component whose path the
     * record already covers returns untouched, so a container's default survives
     * the pass its own defaultless descendants make over the paths inside it.
     *
     * @param array<string, mixed> $hydratedDefaultState
     */
    protected function hydrateDefaultState(array &$hydratedDefaultState): void
    {
        $statePath = (string) $this->getStatePath();
        $accessor = $this->getPropertyAccessor();

        if ($accessor->hasInArray($hydratedDefaultState, $statePath)) {
            return;
        }

        if (! $this->hasDefaultState) {
            $this->rawState(null);

            return;
        }

        $defaultState = $this->getDefaultState();

        $this->rawState($defaultState);

        $accessor->setInArray($hydratedDefaultState, $statePath, $defaultState);
    }

    public function fillStateWithNull(): void
    {
        if (! $this->isStateBound()) {
            return;
        }

        if ($this->getRawState() === null) {
            $this->state(null);
        }
    }

    public function dehydrated(bool|Closure $condition = true): static
    {
        $this->isDehydrated = $condition;

        return $this;
    }

    public function dehydratedWhenHidden(bool|Closure $condition = true): static
    {
        $this->isDehydratedWhenHidden = $condition;

        return $this;
    }

    public function validatedWhenNotDehydrated(bool|Closure $condition = true): static
    {
        $this->isValidatedWhenNotDehydrated = $condition;

        return $this;
    }

    public function saved(bool|Closure $condition = true): static
    {
        $this->isSaved = $condition;

        return $this;
    }

    public function dehydrateStateUsing(?Closure $callback): static
    {
        $this->dehydrateStateUsing = $callback;

        return $this;
    }

    public function beforeStateDehydrated(?Closure $callback, bool $shouldUpdateValidatedStateAfter = false): static
    {
        $this->beforeStateDehydrated = $callback;
        $this->shouldUpdateValidatedStateAfterBeforeStateDehydratedRuns = $shouldUpdateValidatedStateAfter;

        return $this;
    }

    public function mutateDehydratedStateUsing(?Closure $callback): static
    {
        $this->mutateDehydratedStateUsing = $callback;

        return $this;
    }

    public function mutateStateForValidationUsing(?Closure $callback): static
    {
        $this->mutateStateForValidationUsing = $callback;

        return $this;
    }

    public function isDehydrated(): bool
    {
        $isDehydrated = $this->evaluate($this->isDehydrated) ?? $this->isSaved();

        if (! $isDehydrated) {
            return false;
        }

        return ! $this->isHiddenAndNotDehydratedWhenHidden();
    }

    public function isDehydratedWhenHidden(): bool
    {
        return (bool) $this->evaluate($this->isDehydratedWhenHidden);
    }

    public function isSaved(): bool
    {
        return (bool) $this->evaluate($this->isSaved);
    }

    public function isValidatedWhenNotDehydrated(): bool
    {
        return (bool) $this->evaluate($this->isValidatedWhenNotDehydrated);
    }

    public function isHiddenAndNotDehydratedWhenHidden(): bool
    {
        if (! $this->isHidden()) {
            return false;
        }

        return ! $this->isDehydratedWhenHidden();
    }

    public function isNeitherDehydratedNorValidated(): bool
    {
        if ($this->isHiddenAndNotDehydratedWhenHidden()) {
            return true;
        }

        if ($this->isDehydrated()) {
            return false;
        }

        return ! $this->isValidatedWhenNotDehydrated();
    }

    public function mutatesDehydratedState(): bool
    {
        return $this->mutateDehydratedStateUsing instanceof Closure;
    }

    public function mutateDehydratedState(mixed $state): mixed
    {
        if (! $this->mutateDehydratedStateUsing instanceof Closure) {
            return $state;
        }

        return $this->evaluate($this->mutateDehydratedStateUsing, [
            'state' => $state,
        ]);
    }

    public function mutatesStateForValidation(): bool
    {
        return $this->mutateStateForValidationUsing instanceof Closure;
    }

    public function mutateStateForValidation(mixed $state): mixed
    {
        if (! $this->mutateStateForValidationUsing instanceof Closure) {
            return $state;
        }

        return $this->evaluate($this->mutateStateForValidationUsing, [
            'state' => $state,
        ]);
    }

    /**
     * @param array<string, mixed> $state
     */
    public function callBeforeStateDehydrated(array &$state = []): static
    {
        if (! $this->beforeStateDehydrated instanceof Closure) {
            return $this;
        }

        $this->evaluate($this->beforeStateDehydrated);

        if ($this->shouldUpdateValidatedStateAfterBeforeStateDehydratedRuns && $this->isStateHeldByHost()) {
            $statePath = $this->getStatePath();

            if ($statePath !== null) {
                $this->getPropertyAccessor()->setInArray($state, $statePath, $this->getState());
            }
        }

        return $this;
    }

    /**
     * The dehydration read: apply state casts forward (`get`) and the optional
     * `dehydrateStateUsing` transform, returning the single `[absolutePath => value]`
     * entry to merge into the assembled bag.
     *
     * @return array<string, mixed>
     */
    public function getStateToDehydrate(mixed $state): array
    {
        if ($state === '') {
            $state = null;
        }

        foreach ($this->getStateCasts() as $stateCast) {
            $state = $stateCast->get($state);
        }

        if ($this->dehydrateStateUsing instanceof Closure) {
            return [(string) $this->getStatePath() => $this->evaluate($this->dehydrateStateUsing, [
                'state' => $state,
            ])];
        }

        return [(string) $this->getStatePath() => $state];
    }

    /**
     * Merge this component's dehydrated value into the assembled `$state` bag,
     * pruning it (and only it) when not dehydrated. `$isDehydrated` is the
     * parent's verdict flowing down; a component ANDs it with its own
     * {@see isDehydrated()}.
     *
     * @param array<string, mixed> $state
     */
    public function dehydrateState(array &$state, bool $isDehydrated = true): void
    {
        if (!$isDehydrated || !$this->isDehydrated()) {
            if ($this->isStateBound()) {
                $statePath = $this->getStatePath();

                if ($statePath === null) {
                    return;
                }

                if ($this->getRootContainer()->hasDehydratedComponent($statePath)) {
                    return;
                }

                if ($this->hasComponentWithStatePath($statePath)) {
                    $this->getPropertyAccessor()->forgetFromArray($state, $this->getDescendantStatePathsToForget($statePath));

                    if (blank($this->getPropertyAccessor()->getFromArray($state, $statePath))) {
                        $this->getPropertyAccessor()->forgetFromArray($state, $statePath);
                    }

                    return;
                }

                $this->getPropertyAccessor()->forgetFromArray($state, $statePath);

                return;
            }

            foreach ($this->getChildSchemas() as $childSchema) {
                $childSchema->dehydrateState($state, isDehydrated: false);
            }

            return;
        }

        foreach ($this->getChildSchemas() as $childSchema) {
            $childSchema->dehydrateState($state, $isDehydrated);
        }

        if ($this->isStateBound()) {
            $statePath = $this->getStatePath();

            if ($statePath === null) {
                return;
            }

            foreach ($this->getStateToDehydrate($this->getPropertyAccessor()->getFromArray($state, $statePath)) as $key => $value) {
                $this->getPropertyAccessor()->setInArray($state, $key, $value);
            }
        }
    }

    /**
     * Whether another state-bound component in the same schema scope shares the given
     * absolute `statePath`. The scope walks up through pathless layout ancestors
     * (Section, Tabs, …) until a `statePath`-bearing ancestor bounds it.
     */
    protected function hasComponentWithStatePath(string $statePath): bool
    {
        $container = $this->getContainer();

        while (($parentComponent = $container->getParentComponent()) !== null) {
            $parentContainer = $parentComponent->getContainer();

            if ($parentComponent->hasStatePath()) {
                break;
            }

            if ($parentContainer->getStatePath() !== $container->getStatePath()) {
                break;
            }

            $container = $parentContainer;
        }

        foreach ($container->getFlatComponents(withActions: false) as $component) {
            if ($component === $this) {
                continue;
            }

            if ($component->isStateBound() && $component->getStatePath() === $statePath) {
                return true;
            }
        }

        return false;
    }

    /**
     * The absolute paths owned by this component's descendants that live under
     * `$statePath`, so a shared-path prune removes only its own subtree.
     *
     * @return array<string>
     */
    protected function getDescendantStatePathsToForget(string $statePath): array
    {
        $descendantStatePathPrefix = "{$statePath}.";
        $paths = [];

        foreach ($this->getChildSchemas() as $childSchema) {
            foreach ($childSchema->getFlatComponents(withActions: false) as $component) {
                if (! $component->isStateBound()) {
                    continue;
                }

                $childStatePath = $component->getStatePath();

                if ($childStatePath !== null && str_starts_with($childStatePath, $descendantStatePathPrefix)) {
                    $paths[] = $childStatePath;
                }
            }
        }

        return $paths;
    }

    public function resolveRelativeStatePath(string|Component $path = '', bool $isAbsolute = false): string
    {
        if ($path instanceof Component) {
            return $path->getStatePath() ?? '';
        }

        if (str_starts_with($path, '/')) {
            $isAbsolute = true;
            $path = mb_substr($path, 1);
        }

        if ($isAbsolute) {
            return $path;
        }

        $containerPath = $this->getContainer()->getStatePath();

        while (str_starts_with($path, '../')) {
            $containerPath = ($containerPath !== null && str_contains($containerPath, '.'))
                ? mb_substr($containerPath, 0, (int) mb_strrpos($containerPath, '.'))
                : null;

            $path = mb_substr($path, 3);
        }

        if (blank($containerPath)) {
            return $path;
        }

        return mb_ltrim($path, './') !== '' ? "{$containerPath}.{$path}" : $containerPath;
    }

    public function makeGetUtility(): Get
    {
        return new Get($this);
    }

    public function makeSetUtility(): Set
    {
        return new Set($this);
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
