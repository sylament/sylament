<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class NavigationActiveItemPanelProvider extends PanelProvider
{
    public function __construct(
        private readonly UrlGeneratorInterface $router,
        private readonly RequestStack $requestStack,
    ) {}

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('handbook')
            ->path('handbook')
            ->navigationItems([
                $this->changelogItem(),
            ]);
    }

    private function changelogItem(): NavigationItem
    {
        return NavigationItem::make('Changelog')
            ->icon('heroicons:calendar')
            ->activeIcon('heroicons:calendar-solid')
            ->url(fn(): string => $this->router->generate('changelog'))
            ->activeWhen(function (): bool {
                $request = $this->requestStack->getCurrentRequest();

                return $request?->attributes->get('_route') === 'changelog';
            });
    }
}

return NavigationActiveItemPanelProvider::class;
