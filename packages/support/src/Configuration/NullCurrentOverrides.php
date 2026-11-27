<?php

declare(strict_types=1);

namespace Sylament\Support\Configuration;

use Sylament\Support\Contracts\CurrentOverrides;

/**
 * @internal
 */
class NullCurrentOverrides implements CurrentOverrides
{
    public function getScopeKey(): ?string
    {
        return null;
    }

    public function getRenderHooks(): array
    {
        return [];
    }

    public function getColors(): array
    {
        return [];
    }

    public function getIcons(): array
    {
        return [];
    }
}
