<?php

declare(strict_types=1);

namespace Sylament\Panels\Concerns;

use Sylament\Panels\CurrentPanel;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

trait BelongsToPanel
{
    #[LiveProp(hydrateWith: 'hydratePanelId')]
    public ?string $panelId = null;

    private ?CurrentPanel $belongingPanel = null;

    private ?RequestStack $belongingPanelRequests = null;

    /**
     * @internal
     */
    #[Required]
    public function setBelongingPanelServices(CurrentPanel $currentPanel, RequestStack $requests): void
    {
        $this->belongingPanel = $currentPanel;
        $this->belongingPanelRequests = $requests;
    }

    public function getPanelId(): ?string
    {
        return $this->panelId ??= $this->belongingPanel?->get()?->getId();
    }

    /**
     * UX calls it once per hydration, after the checksum check and before any `onUpdated` hook or `#[PostHydrate]`.
     *
     * @internal
     */
    public function hydratePanelId(?string $panelId): ?string
    {
        if ($panelId !== null) {
            $this->belongingPanelRequests?->getCurrentRequest()?->attributes->set('_sylament_panel', $panelId);
        }

        $this->belongingPanel?->boot();

        return $panelId;
    }
}
