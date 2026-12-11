<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Translation\LocaleSwitcher;

final class BratislavaPanelProvider extends PanelProvider
{
    public function __construct(
        private readonly LocaleSwitcher $localeSwitcher,
        private readonly RequestStack $requestStack,
    ) {}

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('bratislava')
            ->path('bratislava')
            ->bootUsing(function (): void {
                $this->localeSwitcher->setLocale('sk');
                $this->requestStack->getMainRequest()?->setLocale('sk');
            });
    }
}

return BratislavaPanelProvider::class;
