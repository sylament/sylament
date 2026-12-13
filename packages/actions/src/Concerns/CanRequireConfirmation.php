<?php

declare(strict_types=1);

namespace Sylament\Actions\Concerns;

use Closure;

trait CanRequireConfirmation
{
    protected bool|Closure $isConfirmationRequired = false;

    /**
     * @internal memo: the developer's own chain asked for a confirmation with a literal true, after configure() returned
     */
    protected bool $isConfirmationRequiredByCaller = false;

    public function requiresConfirmation(bool|Closure $condition = true): static
    {
        $this->isConfirmationRequired = $condition;
        $this->isConfirmationRequiredByCaller = $this->isConfigured && $condition === true;

        return $this;
    }

    /**
     * @internal
     */
    public function isConfirmationRequiredByCaller(): bool
    {
        return $this->isConfirmationRequiredByCaller;
    }

    public function isConfirmationRequired(): bool
    {
        return $this->isConfirmationRequired = (bool) $this->evaluate($this->isConfirmationRequired);
    }
}
