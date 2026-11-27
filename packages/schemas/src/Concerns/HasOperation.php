<?php

declare(strict_types=1);

namespace Sylament\Schemas\Concerns;

use function Sylament\Support\filled;

trait HasOperation
{
    protected ?string $operation = null;

    public function operation(?string $operation): static
    {
        $this->operation = $operation;

        return $this;
    }

    public function getOperation(): string
    {
        return $this->getOperationOrNull() ?? $this->getLiveComponent()::class;
    }

    /**
     * The operation {@see getOperation()} resolves, or `null` where its chain ends at no host.
     *
     * @internal
     */
    public function getOperationOrNull(): ?string
    {
        if (filled($this->operation)) {
            return $this->operation;
        }

        if (($parentComponent = $this->getParentComponent()) !== null) {
            return $parentComponent->getContainer()->getOperationOrNull();
        }

        $liveComponent = $this->getLiveComponentOrNull();

        return ($liveComponent !== null) ? $liveComponent::class : null;
    }
}
