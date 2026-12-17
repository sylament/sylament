<?php

declare(strict_types=1);

namespace Sylament\Panels\Twig\Components;

use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Panels\Concerns\BelongsToPanel;
use Sylament\Panels\Concerns\HasUserMenu;
use Sylament\Panels\Concerns\RendersShellInPageRequest;
use Sylament\Panels\SylamentPanelsBundle;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Symfony\UX\TwigComponent\ComponentAttributes;
use Twig\Markup;

#[AsLiveComponent(
    name: 'SylamentPanels:LiveTopbar',
    template: '@SylamentPanels/components/LiveTopbar/index.html.twig',
    route: SylamentPanelsBundle::LIVE_ROUTE,
)]
class Topbar implements InteractsWithActions, InteractsWithSchemas
{
    use BelongsToPanel;
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;
    use HasUserMenu;
    use RendersShellInPageRequest;

    /**
     * @internal
     */
    #[LiveProp]
    public bool $hasNavigation = true;

    /**
     * @internal
     */
    #[LiveProp]
    public bool $hasTopNavigation = false;

    /**
     * @internal
     */
    #[LiveProp]
    public bool $isSidebarCollapsibleOnDesktop = false;

    /**
     * @internal
     */
    #[LiveProp]
    public bool $isSidebarFullyCollapsibleOnDesktop = false;

    /**
     * @internal
     */
    #[PostMount]
    public function postMountShell(): void
    {
        $variant = $this->mountShell()->getLayoutVariant();

        $this->hasNavigation = $variant->hasNavigation();
        $this->hasTopNavigation = $variant->hasTopNavigation();
        $this->isSidebarCollapsibleOnDesktop = $variant->isSidebarCollapsible();
        $this->isSidebarFullyCollapsibleOnDesktop = $variant->isSidebarFullyCollapsible();
    }

    /**
     * The host builds no schema of its own: the schemas it holds are its mounted actions'.
     *
     * @return array<string>
     */
    public function schemas(): array
    {
        return [];
    }

    #[LiveListener('refresh-topbar')]
    public function refresh(): void {}

    /**
     * @internal
     */
    public function renderShell(ComponentAttributes $attributes): Markup
    {
        $panel = $this->getShellPanel();

        return $this->renderShellComponent('SylamentPanels:Topbar', $attributes->defaults(['data-action' => 'sy:refresh-topbar@window->live#$render']), [
            ...$this->getShellChromeProps($panel),
            'hasGlobalSearch' => $panel->isGlobalSearchEnabled(),
            'navigation' => $this->hasNavigation && $this->hasTopNavigation ? $panel->getNavigation() : [],
            'hasNavigation' => $this->hasNavigation,
            'hasTopNavigation' => $this->hasTopNavigation,
            'isSidebarCollapsibleOnDesktop' => $this->isSidebarCollapsibleOnDesktop,
            'isSidebarFullyCollapsibleOnDesktop' => $this->isSidebarFullyCollapsibleOnDesktop,
        ]);
    }
}
