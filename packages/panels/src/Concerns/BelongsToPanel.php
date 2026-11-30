<?php

declare(strict_types=1);

namespace Sylament\Panels\Concerns;

use LogicException;
use Sylament\Panels\CurrentPanel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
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
        return $this->panelId ??= $this->getBelongingPanel()->get()?->getId();
    }

    /**
     * UX calls it once per hydration, after the checksum check and before any `onUpdated` hook or `#[PostHydrate]`.
     *
     * @internal
     */
    public function hydratePanelId(?string $panelId): ?string
    {
        $request = $panelId !== null ? $this->getBelongingPanelRequests()->getCurrentRequest() : null;

        if ($request instanceof Request) {
            $request->attributes->set('_sylament_panel', $panelId);
            $domains = array_map(mb_strtolower(...), $this->getBelongingPanel()->get()?->getDomains() ?? []);

            if ($domains !== [] && ! in_array($request->getHost(), $domains, true)) {
                throw new NotFoundHttpException(sprintf('Panel "%s" is not served on host "%s".', $panelId, $request->getHost()));
            }
        }

        $this->getBelongingPanel()->boot();

        return $panelId;
    }

    private function getBelongingPanel(): CurrentPanel
    {
        return $this->belongingPanel ?? throw $this->unwiredBelongingPanel();
    }

    private function getBelongingPanelRequests(): RequestStack
    {
        return $this->belongingPanelRequests ?? throw $this->unwiredBelongingPanel();
    }

    private function unwiredBelongingPanel(): LogicException
    {
        return new LogicException(sprintf('[%s] was built without the container, so it knows no panel: register the class as a service and let the container build it.', static::class));
    }
}
