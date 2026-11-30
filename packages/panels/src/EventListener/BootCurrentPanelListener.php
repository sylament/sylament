<?php

declare(strict_types=1);

namespace Sylament\Panels\EventListener;

use Sylament\Panels\CurrentPanel;
use Symfony\Component\HttpKernel\Event\ControllerEvent;

/**
 * Boots the current panel before the controller of any route carrying `_sylament_panel` runs,
 * so a route a panel's `routes()` adds sees the panel booted as a page does.
 *
 * @internal
 */
final readonly class BootCurrentPanelListener
{
    public function __construct(
        private CurrentPanel $currentPanel,
    ) {
    }

    public function __invoke(ControllerEvent $event): void
    {
        if ($event->getRequest()->attributes->has('_sylament_panel')) {
            $this->currentPanel->boot();
        }
    }
}
