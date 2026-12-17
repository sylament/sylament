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
use Symfony\UX\TwigComponent\Attribute\PreMount;
use Symfony\UX\TwigComponent\ComponentAttributes;
use Twig\Markup;

#[AsLiveComponent(
    name: 'SylamentPanels:LiveSidebar',
    template: '@SylamentPanels/components/LiveSidebar/index.html.twig',
    route: SylamentPanelsBundle::LIVE_ROUTE,
)]
class Sidebar implements InteractsWithActions, InteractsWithSchemas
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
    public bool $hasTopbar = true;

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
     * The topbar's drawer toggle, the collapse buttons and the head script all name the sidebar by this id.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     *
     * @internal
     */
    #[PreMount]
    public function preMountShellId(array $data): array
    {
        return [...$data, 'id' => $data['id'] ?? 'sy-pa-sidebar'];
    }

    /**
     * @internal
     */
    #[PostMount]
    public function postMountShell(): void
    {
        $variant = $this->mountShell()->getLayoutVariant();

        $this->hasTopbar = $variant->hasTopbar();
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

    #[LiveListener('refresh-sidebar')]
    public function refresh(): void {}

    /**
     * @internal
     */
    public function renderShell(ComponentAttributes $attributes): Markup
    {
        $panel = $this->getShellPanel();

        return $this->renderShellComponent('SylamentPanels:Sidebar', $attributes->defaults(['data-action' => 'sy:refresh-sidebar@window->live#$render']), [
            'navigation' => $panel->getNavigation(),
            ...$this->getShellChromeProps($panel),
            'hasTopbar' => $this->hasTopbar,
            'hasTopNavigation' => $this->hasTopNavigation,
            'isSidebarCollapsibleOnDesktop' => $this->isSidebarCollapsibleOnDesktop,
            'isSidebarFullyCollapsibleOnDesktop' => $this->isSidebarFullyCollapsibleOnDesktop,
            'hasGlobalSearch' => ! $this->hasTopbar && $panel->isGlobalSearchEnabled(),
        ]);
    }
}
