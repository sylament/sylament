<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components\Concerns;

use Closure;
use Iterator;
use LogicException;
use Traversable;

use function Sylament\Support\blank;

/**
 * What this component shows without holding state: its own constant state, else the value at its path in its
 * container's ({@see \Sylament\Schemas\Concerns\HasConstantState}).
 */
trait HasConstantState
{
    protected mixed $getConstantStateUsing = null;

    protected bool $hasConstantState = false;

    protected string|Closure|null $separator = null;

    protected bool|Closure $isDistinctList = false;

    /**
     * @internal machinery state
     */
    protected bool $isReadingConstantState = false;

    /**
     * The class of the object the state was last read off and the path below it, null where it was read off an array or
     * given to this component.
     *
     * @internal machinery state
     *
     * @var array{class-string, string}|null
     */
    protected ?array $constantStateOrigin = null;

    public function getConstantStateUsing(mixed $callback): static
    {
        $this->getConstantStateUsing = $callback;
        $this->hasConstantState = true;

        return $this;
    }

    public function constantState(mixed $state): static
    {
        $this->getConstantStateUsing($state);

        return $this;
    }

    public function separator(string|Closure|null $separator = ','): static
    {
        $this->separator = $separator;

        return $this;
    }

    public function getSeparator(): ?string
    {
        return $this->evaluate($this->separator);
    }

    public function distinctList(bool|Closure $condition = true): static
    {
        $this->isDistinctList = $condition;

        return $this;
    }

    public function isDistinctList(): bool
    {
        return (bool) $this->evaluate($this->isDistinctList);
    }

    /**
     * Read anew on every call, so what an action changed shows in the response that changed it.
     *
     * @internal
     */
    public function getConstantState(): mixed
    {
        return $this->getConstantStateWithRelatedRecords()[0];
    }

    /**
     * The related record of each item of {@see getConstantState()}, in order, whatever was read before: the record the
     * item was read off, null for an item read off the constant state itself, given to this component or defaulted.
     * The items of an array or a Traversable are its elements, whatever their keys, and any other value is one item.
     * A null state has no item: the list then holds the related record its blank value was read off, if there is one.
     *
     * @internal
     *
     * @return list<object|null>
     */
    public function getConstantStateRelatedRecords(): array
    {
        return $this->getConstantStateWithRelatedRecords()[1];
    }

    /**
     * {@see getConstantState()} and {@see getConstantStateRelatedRecords()} from one read, for a caller that pairs them: a
     * second read may answer other objects, or another list.
     *
     * @internal
     *
     * @return array{mixed, list<object|null>}
     */
    protected function getConstantStateWithRelatedRecords(): array
    {
        [$state, $relatedRecords] = $this->readConstantStateOnce();

        return [$state, match (true) {
            is_array($relatedRecords) => $relatedRecords,
            $state === null => $relatedRecords === null ? [] : [$relatedRecords],
            is_iterable($state) => array_fill(0, iterator_count($state), $relatedRecords),
            default => [$relatedRecords],
        }];
    }

    /**
     * This component's path below its container's constant state, null when it shows all of that state.
     *
     * @internal
     *
     * @throws LogicException when the path does not lie below the container's
     */
    public function getConstantStatePath(): ?string
    {
        $statePath = $this->getStatePath();
        $containerPath = $this->getContainer()->getConstantStatePath();

        if (blank($statePath) || $statePath === $containerPath) {
            return null;
        }

        if (blank($containerPath)) {
            return $statePath;
        }

        if (! str_starts_with($statePath, "{$containerPath}.")) {
            throw new LogicException(sprintf(
                "The state path [%s] of %s does not lie below the path [%s] of its schema's constant state. A component keeps the path it was first read at, so give each schema its own instance.",
                $statePath,
                static::class,
                $containerPath,
            ));
        }

        return mb_substr($statePath, mb_strlen($containerPath) + 1);
    }

    /**
     * Security: whether the browser may have written what this component shows.
     *
     * @internal
     */
    public function isConstantStateFromRawState(): bool
    {
        return ! $this->hasConstantState && $this->getContainer()->isConstantStateFromRawState();
    }

    /**
     * @return array{mixed, list<object|null>|object|null}
     */
    private function readConstantStateOnce(): array
    {
        if ($this->isReadingConstantState) {
            if (isset($this->container)) {
                // A loop that runs through the closure of a schema is refused there, naming that closure.
                $this->getContainer()->getConstantState();
            }

            throw new LogicException(sprintf(
                'The state, default, separator or distinctList() closure of %s [%s] asks for the value it computes, through $state or $get(), or through a closure that builds other components.',
                static::class,
                $this->getStatePath(isAbsolute: false),
            ));
        }

        $this->isReadingConstantState = true;

        try {
            return $this->readConstantState();
        } finally {
            $this->isReadingConstantState = false;
        }
    }

    /**
     * The state, beside a list of one related record per item where the items were read off several, else the one its
     * items share.
     *
     * @return array{mixed, list<object|null>|object|null}
     */
    private function readConstantState(): array
    {
        $this->constantStateOrigin = null;

        [$state, $relatedRecords] = $this->hasConstantState
            ? [$this->evaluate($this->getConstantStateUsing), null]
            : $this->readConstantStateFromContainer();

        if (is_string($state) && ($separator = $this->getSeparator())) {
            $parts = explode($separator, $state);
            $state = count($parts) === 1 && mb_trim($parts[0]) === '' ? [] : $parts;
        }

        $state = $this->toRepeatableState($state);

        if (! blank($state)) {
            return [$state, $relatedRecords];
        }

        $defaultState = $this->toRepeatableState($this->getDefaultState());

        return [$defaultState, $defaultState === null ? $relatedRecords : null];
    }

    /**
     * @return array{mixed, list<object|null>|object|null}
     */
    private function readConstantStateFromContainer(): array
    {
        $containerState = $this->getContainer()->getConstantState();
        $path = $this->getConstantStatePath();

        if ($path === null) {
            return [$containerState, null];
        }

        if (is_object($containerState)) {
            $this->constantStateOrigin = [$containerState::class, $path];
        }

        $walk = $this->getPropertyAccessor()->walkRecord($containerState, $path);

        if (! $walk->isList) {
            return [$walk->toState(), $walk->relatedRecords[0] ?? null];
        }

        $walk = $walk->withoutBlanks($this->isDistinctList());

        return [$walk->toState(), $walk->relatedRecords];
    }

    /**
     * An iterator, such as the generator a closure answers, as an array, since many can be walked once and the items are
     * counted before they are drawn. Any other Traversable, a Doctrine collection above all, stays the object a closure
     * may be typed for.
     */
    private function toRepeatableState(mixed $state): mixed
    {
        return $state instanceof Iterator ? $this->toArrayOfItems($state) : $state;
    }

    /**
     * Every item, under its key where each key names one item, else in a list.
     *
     * @internal
     *
     * @param Traversable<mixed, mixed> $state
     *
     * @return array<array-key, mixed>
     */
    protected function toArrayOfItems(Traversable $state): array
    {
        $keyed = [];
        $items = [];

        foreach ($state as $key => $item) {
            $items[] = $item;

            if (is_int($key) || is_string($key)) {
                $keyed[$key] = $item;
            }
        }

        return count($keyed) === count($items) ? $keyed : $items;
    }
}
