<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Pages\LocalisedPage;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * A panel whose boot switches it to Slovak by the per-panel locale recipe: the {@see LocaleSwitcher}, then the main request, serving the
 * localised page.
 */
final class LocalisedPanelProvider extends PanelProvider
{
    public function __construct(
        private readonly LocaleSwitcher $localeSwitcher,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('localised')
            ->path('localised')
            ->pages([LocalisedPage::class])
            ->bootUsing(function (): void {
                $this->localeSwitcher->setLocale('sk');
                $this->requestStack->getMainRequest()?->setLocale('sk');
            });
    }
}
