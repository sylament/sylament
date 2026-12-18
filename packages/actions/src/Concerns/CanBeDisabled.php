<?php

declare(strict_types=1);

namespace Sylament\Actions\Concerns;

use Closure;

trait CanBeDisabled
{
    protected bool|Closure $isDisabled = false;

    public function disabled(bool|Closure $condition = true): static
    {
        $this->isDisabled = $condition;

        return $this;
    }

    public function isDisabled(): bool
    {
        if ($this->evaluate($this->isDisabled)) {
            return true;
        }

        if ($this->isHidden()) {
            return true;
        }

        if ($this->hasAuthorizationNotification()) {
            return false;
        }

        if (! $this->hasAuthorizationTooltip()) {
            return false;
        }

        return ! $this->isAuthorized();
    }

    public function isEnabled(): bool
    {
        return ! $this->isDisabled();
    }

    public function hasDisabled(): bool
    {
        return $this->isDisabled !== false;
    }
}
