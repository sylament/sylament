<?php

declare(strict_types=1);

namespace Sylament\Tables\Columns\Concerns;

use Closure;
use LogicException;
use Symfony\Component\PropertyAccess\Exception\AccessException;

use function Sylament\Support\blank;

trait HasCellState
{
    protected mixed $getStateUsing = null;

    protected mixed $defaultState = null;

    protected string|Closure|null $separator = null;

    protected bool|Closure $isDistinctList = false;

    /**
     * @var array<string, mixed>
     */
    protected array $cachedState = [];

    /**
     * @internal machinery state
     */
    protected bool $isResolvingState = false;

    public function getStateUsing(mixed $callback): static
    {
        $this->getStateUsing = $callback;

        return $this;
    }

    public function state(mixed $state): static
    {
        return $this->getStateUsing($state);
    }

    public function default(mixed $state): static
    {
        $this->defaultState = $state;

        return $this;
    }

    public function getDefaultState(): mixed
    {
        return $this->evaluate($this->defaultState);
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

    public function getState(): mixed
    {
        $recordKey = $this->getRecordKey();

        if ($recordKey === null) {
            return $this->resolveStateOnce();
        }

        if (array_key_exists($recordKey, $this->cachedState)) {
            return $this->cachedState[$recordKey];
        }

        return $this->cachedState[$recordKey] = $this->resolveStateOnce();
    }

    private function resolveStateOnce(): mixed
    {
        if ($this->isResolvingState) {
            throw new LogicException(sprintf('The [%s] column\'s state, default or separator closure takes $state, the value it computes.', $this->getName()));
        }

        $this->isResolvingState = true;

        try {
            return $this->resolveState();
        } finally {
            $this->isResolvingState = false;
        }
    }

    /**
     * @internal
     */
    protected function resolveState(): mixed
    {
        $state = ($this->getStateUsing !== null)
            ? $this->evaluate($this->getStateUsing)
            : $this->getStateFromRecord();

        if (is_string($state) && ($separator = $this->getSeparator())) {
            $parts = explode($separator, $state);
            $state = count($parts) === 1 && mb_trim($parts[0]) === '' ? [] : $parts;
        }

        if (blank($state)) {
            return $this->getDefaultState();
        }

        return $state;
    }

    /**
     * The batched value first, for a column whose aggregate the table already
     * read for this page — the record carries no such property to walk to.
     *
     * Otherwise a single value for a name the record answers directly and for a
     * chain of to-one hops; a list — blanks dropped, `distinctList()` applied —
     * for a path that fans out over a collection, so a row reaching one item
     * reads a one-item list, and `null` for a row reaching none.
     */
    public function getStateFromRecord(): mixed
    {
        $table = isset($this->table) ? $this->getTable() : null;

        if ($table?->hasAggregateValuesFor($this->getName()) === true) {
            return $table->getAggregateValue($this->getName(), (string) $this->getRecordKey());
        }

        $record = $this->getRecord();

        if ($record === null) {
            return null;
        }

        $name = $this->getName();

        if (is_array($record)) {
            return $this->getPropertyAccessor()->getFromArray($record, $name);
        }

        if (! str_contains($name, '.')) {
            try {
                return $this->getPropertyAccessor()->getFromRecord($record, $name);
            } catch (AccessException) {
                return null;
            }
        }

        $walk = $this->getPropertyAccessor()->walkRecord($record, $name);

        if ($walk->isList) {
            $walk = $walk->withoutBlanks($this->isDistinctList());
        }

        return $walk->toState();
    }

    public function clearCachedState(): void
    {
        $this->cachedState = [];
    }
}
