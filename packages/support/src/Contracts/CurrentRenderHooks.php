<?php

declare(strict_types=1);

namespace Sylament\Support\Contracts;

use Closure;

/**
 * @internal the render hooks of the current scope beside the app-wide ones, which panels answers from the current panel
 */
interface CurrentRenderHooks
{
    /**
     * @return array<string, array<string, array<int, Closure>>> each hook by name, then by scope (`''` for every scope), then by its registration index, which a hook keeps under each of its scopes
     */
    public function getRenderHooks(): array;
}
