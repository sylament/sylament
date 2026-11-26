<?php

declare(strict_types=1);

namespace Sylament\Support\Twig;

use Sylament\Support\Contracts\CurrentRenderHooks;

/**
 * @internal
 */
class NullCurrentRenderHooks implements CurrentRenderHooks
{
    public function getRenderHooks(): array
    {
        return [];
    }
}
