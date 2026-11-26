<?php

declare(strict_types=1);

namespace Sylament\Panels\Twig;

use Sylament\Panels\CurrentPanel;
use Sylament\Support\Contracts\CurrentRenderHooks;

/**
 * @internal
 */
class CurrentPanelRenderHooks implements CurrentRenderHooks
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
