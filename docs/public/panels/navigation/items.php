<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class NavigationItemsPanelProvider extends PanelProvider
{
    public function __construct(
        private readonly UrlGeneratorInterface $router,
    ) {}

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('docs')
            ->path('docs')
            ->navigationItems([
                NavigationItem::make('Changelog')
                    ->group('Help')
                    ->url(fn(): string => $this->router->generate('changelog')),
                NavigationItem::make('Status page')
                    ->group('Help')
                    ->url('https://status.example.com')
                    ->openUrlInNewTab(),
            ]);
    }
}

return NavigationItemsPanelProvider::class;
