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
        private readonly PanelRegistry $registry,
        private readonly CurrentOverrides $inner,
    ) {
    }

    public function getScopeKey(): ?string
    {
        $panel = $this->getPanel();

        return $panel instanceof Panel ? 'panel:' . $panel->getId() : $this->inner->getScopeKey();
    }

    public function getRenderHooks(): array
    {
        return $this->getPanel()?->getRenderHooks() ?? $this->inner->getRenderHooks();
    }

    public function getColors(): array
    {
        return $this->getPanel()?->getColors() ?? $this->inner->getColors();
    }

    public function getIcons(): array
    {
        return $this->getPanel()?->getIcons() ?? $this->inner->getIcons();
    }

    /**
     * While the registry builds, a provider's `panel()` reading a colour or an icon gets the app-wide answer, as Filament's providers run before any panel boots;
     * asking the current panel there would build the panels again.
     */
    private function getPanel(): ?Panel
    {
        if ($this->registry->isBuilding()) {
            return null;
        }

        return $this->currentPanel->get();
    }
}
