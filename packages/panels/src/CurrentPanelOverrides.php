<?php

declare(strict_types=1);

namespace Sylament\Panels;

use Sylament\Support\Contracts\CurrentOverrides;

/**
 * @internal
 */
class CurrentPanelOverrides implements CurrentOverrides
{
    public function __construct(
        private readonly CurrentPanel $currentPanel,
    ) {
    }

    public function getRenderHooks(): array
    {
        return $this->currentPanel->get()?->getRenderHooks() ?? [];
    }
}
