<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components\Concerns;

use Closure;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Contracts\HasValidationConstraints;
use Sylament\Schemas\State\Casts\Contracts\StateCast;
use Sylament\Schemas\State\Get;
use Sylament\Schemas\State\Set;
use Symfony\Component\PropertyAccess\Exception\AccessException;
use Symfony\Component\PropertyAccess\Exception\ExceptionInterface;
use Symfony\Component\PropertyAccess\Exception\NoSuchPropertyException;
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
     * with a path that declares no validation constraints is state-bound only when a component inside it is. Until a
     * closure has built its children, it counts as state-bound.
     */
    public function isStateBound(): bool
    {
        if (! $this->hasStatePath()) {
            return false;
        }

        return $this instanceof HasValidationConstraints
            || ($this->assumedStateBound ?? $this->hasStateBoundDescendants() === true);
    }

    /**
     * {@see isStateBound()} once every child is built, for a walk that writes or prunes on a yes.
     *
     * @param list<Component> $builders the components whose default children were built for the answer
     */
    private function isStateBoundOnceBuilt(array &$builders = []): bool
    {
        if (! $this->isStateBound() || $this instanceof HasValidationConstraints) {
            return $this->isStateBound();
        }

        return $this->assumeStateBound($this->hasStateBoundDescendants(true, $builders) === true, $this->isStateBound(...));
    }

    /**
     * Runs the callback while {@see isStateBound()} gives a layout component this answer.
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
     * The component whose path {@see getStatePath()} names: this one, else the nearest around it that has a path of
     * its own, null when that is a schema bound to the host.
     */
    private function getStatePathOwner(): ?Component
    {
        $component = $this;

        while ($component instanceof Component && ! $component->hasStatePath()) {
            $component = isset($component->container) ? $component->getContainer()->getParentComponent() : null;
        }

        return $component;
    }

    private function isStateHeldByHost(): bool
    {
        return $this->getStatePathOwner()?->isStateBound() ?? true;
    }

    /**
     * Whether a write at the state path has a component to reach. A display takes none, and neither does a layout that
     * holds one but no field, unless it leaves its children to a closure, since they may depend on the very state
     * written. A layout of nothing with a path does, for the fields elsewhere that have a path beneath its own.
     */
    private function takesRawState(): bool
    {
        $owner = $this->getStatePathOwner();

        return ! $owner instanceof Component
            || $owner->isStateBound()
            || (! $owner->isDisplay() && ($owner->hasStateBoundDescendants() === null || $owner->choosesChildComponents()));
    }

    /**
     * Whether a closure chooses what this layout holds, or a layout inside it.
     */
    private function isLeftToClosure(): bool
    {
        return $this->hasStatePath() && $this->choosesChildComponents() && ! $this->isDisplay();
    }

    /**
     * Whether its closures have left this layout with neither a field nor a display, so that they may still choose a
     * field for the state at its path. A fill treats it as state-bound, and nothing else does.
     */
    private function awaitsFields(): bool
    {
        return $this->isLeftToClosure() && $this->hasStateBoundDescendants() === null;
    }

    /**
     * Whether this component itself answers that it holds no state, where a layout answers for what is inside it.
     */
    private function isDisplay(): bool
    {
        return $this->hasStatePath() && ! $this->assumeStateBound(true, $this->isStateBound(...));
    }

    /**
     * What the host holds at the state path, to a layout too that only displays, as in Filament: its closures may ask
     * for what a field beneath the same path holds. A display, and a component without a path inside one, reads null.
     *
     * @throws AccessException when the host cannot answer its property, or has none for a component that declares
     *                         validation constraints; any other one reads null there, since a page that only shows a
     *                         record needs none
     */
    public function getRawState(): mixed
    {
        $statePath = $this->getStatePath();

        if (blank($statePath) || $this->getStatePathOwner()?->isDisplay() === true) {
            return null;
        }

        try {
            return $this->getStateOfHost($statePath);
        } catch (NoSuchPropertyException $exception) {
            return $this instanceof HasValidationConstraints ? throw $exception : null;
        }
    }

    public function rawState(mixed $state): static
    {
        $statePath = $this->getStatePath();

        if (blank($statePath) || ! $this->takesRawState()) {
            return $this;
        }

        $state = $this->evaluate($state);
        $root = $this->getRootContainer();
        $rootStatePath = (string) $root->getStatePath();
        $accessor = $this->getPropertyAccessor();

        if ($rootStatePath === '') {
            $segments = explode('.', $statePath, 2);

            if (isset($segments[1])) {
                $value = $this->getStateOfHost($segments[0]);
                /** @var array<string, mixed> $value */
                $value = is_array($value) ? $value : [];
                $accessor->setInArray($value, $segments[1], $state);
                $state = $value;
            }

            $root->rawState([$segments[0] => $state]);

            return $this;
        }

        if (! str_starts_with($statePath, "{$rootStatePath}.")) {
            $accessor->set($this->getLiveComponent(), $statePath, $state);

            return $this;
        }

        $rootState = $root->getRawState();
        $accessor->setInArray($rootState, mb_substr($statePath, mb_strlen($rootStatePath) + 1), $state);
        $root->rawState($rootState);

        return $this;
    }

    /**
     * What the root schema holds at an absolute state path, else the host: while a schema is read off a record, the
     * state its closures ask for is not in the host yet.
     */
    private function getStateOfHost(string $statePath): mixed
    {
        $root = $this->getRootContainer();
        $rootStatePath = (string) $root->getStatePath();
        $rootState = $root->getRawState();
        $accessor = $this->getPropertyAccessor();

        if ($rootStatePath !== '' && str_starts_with($statePath, "{$rootStatePath}.")) {
            return $accessor->getFromArray($rootState, mb_substr($statePath, mb_strlen($rootStatePath) + 1));
        }

        if ($statePath === $rootStatePath && $rootState !== []) {
            return $rootState;
        }

        return $rootStatePath === '' && array_key_exists(explode('.', $statePath, 2)[0], $rootState)
            ? $accessor->getFromArray($rootState, $statePath)
            : $accessor->get($this->getLiveComponent(), $statePath);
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
     * Whether a fill reads this component's value off the record; a field it does not read is filled with `null`. A
     * layout its closures have left with neither a field nor a display is read whole, for the field they may choose
     * after the fill.
     *
     * @internal the gate of every fill walk, for a value its component must never show
     */
    public function isFilledFromRecord(): bool
    {
        return $this->isStateBound() || $this->awaitsFields();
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
     * @param array<string, true> $appliedStateCastPaths
     * @param array<string, mixed> $hydratedDefaultState
     */
    public function hydrateState(bool $applyDefaults = true, array &$appliedStateCastPaths = [], array &$hydratedDefaultState = []): void
    {
        if (! $this->isStateBound()) {
            if (! $this->awaitsFields()) {
                return;
            }

            // Its closures choose anew, from the state written below.
            $this->clearCachedChildSchemas();
        }

        if ($this instanceof HasValidationConstraints || $this->isStateBelowArrayOfHost()) {
            $this->hydrateOwnState($applyDefaults, $appliedStateCastPaths, $hydratedDefaultState);

            return;
        }

        $builders = [];
        $throwable = null;

        try {
            if (! $this->isStateBoundOnceBuilt($builders) && ! ($this->hasDefaultState && $this->awaitsFields())) {
                return;
            }
        } catch (Throwable $throwable) {
            // The closure may need the state written below, and is run again once it is.
        }

        try {
            $rawState = [$this->getRawState()];
        } catch (AccessException) {
            // The property holds nothing yet, so there is nothing to compare with or to put back.
            $rawState = [];
        }

        try {
            $this->hydrateOwnState($applyDefaults, $appliedStateCastPaths, $hydratedDefaultState);
        } catch (ExceptionInterface $exception) {
            throw $throwable ?? $exception;
        }

        if ($rawState === [$this->getRawState()]) {
            return;
        }

        foreach ([$this, ...$builders] as $component) {
            $component->clearCachedChildSchemas();
        }

        if ($rawState !== [] && ! $this->isStateBoundOnceBuilt() && ! $this->awaitsFields()) {
            $this->getPropertyAccessor()->set($this->getLiveComponent(), (string) $this->getStatePath(), $rawState[0]);
        }
    }

    /**
     * Whether the state path leads into an array the host holds. There a layout writes its state before its children
     * are built from it, and the schema takes back what one that only displays has written; a property itself, which
     * may take no null or run code of its own, is written only once the children are known.
     */
    private function isStateBelowArrayOfHost(): bool
    {
        $segments = explode('.', (string) $this->getStatePath(), 2);

        try {
            return isset($segments[1]) && is_array($this->getStateOfHost($segments[0]));
        } catch (AccessException) {
            return false;
        }
    }

    /**
     * @param array<string, true> $appliedStateCastPaths
     * @param array<string, mixed> $hydratedDefaultState
     */
    private function hydrateOwnState(bool $applyDefaults, array &$appliedStateCastPaths, array &$hydratedDefaultState): void
    {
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
            if ($this->isStateBoundOnceBuilt()) {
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
