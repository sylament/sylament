<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Support;

use Closure;
use Sylament\Support\Contracts\CurrentRenderHooks;

/**
 * The current scope's hooks a test hands a `ViewManager` it builds, standing in for a panel's.
 */
final readonly class PanelRenderHooks implements CurrentRenderHooks
{
    /**
     * @param array<string, array<string, array<int, Closure>>> $hooks
     */
    public function __construct(
        private array $hooks = [],
    ) {
    }

    public function getRenderHooks(): array
    {
        return $this->hooks;
    }
}
