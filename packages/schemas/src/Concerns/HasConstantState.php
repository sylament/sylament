<?php

declare(strict_types=1);

namespace Sylament\Schemas\Concerns;

/**
 * What the components of this schema show without holding state: an object or an array read at each component's path,
 * the schema's own or that of the nearest record or schema around it.
 */
trait HasConstantState
{
    /**
     * @var array<string, mixed>|object|null
     */
    protected array|object|null $constantState = null;

    protected bool $isConstantStateFromRawState = false;

    /**
     * An object, an array, or a closure answering one, which is evaluated on every read.
     *
     * @param array<string, mixed>|object|null $state
     */
    public function state(array|object|null $state): static
    {
        $this->constantState($state);

        return $this;
    }

    /**
     * @param array<string, mixed>|object|null $state
     */
    public function constantState(array|object|null $state): static
    {
        $this->constantState = $state;

        return $this;
    }

    /**
     * Security: marks a state the browser may have written, so a component refuses to vouch for what it names.
     *
     * @internal
     */
    public function constantStateFromRawState(bool $condition = true): static
    {
        $this->isConstantStateFromRawState = $condition;

        return $this;
    }

    /**
     * @internal
     */
    public function isConstantStateFromRawState(): bool
    {
        return $this->resolveNearestConstantState()['isFromRawState']
            ?? $this->getParentComponent()?->getContainer()->isConstantStateFromRawState()
            ?? false;
    }

    /**
     * @internal
     *
     * @return array<string, mixed>|object
     */
    public function getConstantState(): array|object
    {
        return $this->resolveNearestConstantState()['state']
            ?? $this->getParentComponent()?->getContainer()->getConstantState()
            ?? [];
    }

    /**
     * The absolute state path {@see getConstantState()} lies at.
     *
     * @internal
     */
    public function getConstantStatePath(): ?string
    {
        $parentComponent = $this->getParentComponent();

        // Each of these leaves one possible path, so a closure is not run a second time to learn which.
        if ($parentComponent === null || $this->getRecord(withParentComponentRecord: false) !== null) {
            return $this->getStatePath();
        }

        $nearest = $this->resolveNearestConstantState();

        return $nearest === null
            ? $parentComponent->getContainer()->getConstantStatePath()
            : $nearest['path'];
    }

    /**
     * The constant state found before the schema further out is asked: this schema's own, its record, or the record
     * of the component around it. Null when none answers.
     *
     * @return array{state: array<string, mixed>|object, path: ?string, isFromRawState: bool}|null
     */
    private function resolveNearestConstantState(): ?array
    {
        $state = $this->evaluate($this->constantState);

        if ($state !== null) {
            return ['state' => $state, 'path' => $this->getStatePath(), 'isFromRawState' => $this->isConstantStateFromRawState];
        }

        $record = $this->getRecord(withParentComponentRecord: false);

        if ($record !== null) {
            return ['state' => $record, 'path' => $this->getStatePath(), 'isFromRawState' => false];
        }

        $parentComponent = $this->getParentComponent();
        $record = $parentComponent?->getRecord(withContainerRecord: false);

        return $record === null
            ? null
            : ['state' => $record, 'path' => $parentComponent->getStatePath(), 'isFromRawState' => false];
    }
}
