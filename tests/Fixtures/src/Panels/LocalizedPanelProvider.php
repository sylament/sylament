<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Pages\LocalizedPage;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * A panel whose boot switches it to Slovak by the per-panel locale recipe: the {@see LocaleSwitcher}, then the main request, serving the
 * localized page.
 */
final class LocalizedPanelProvider extends PanelProvider
{
    public function __construct(
        private readonly LocaleSwitcher $localeSwitcher,
        private readonly RequestStack $requestStack,
    ) {}

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('localized')
            ->path('localized')
            ->pages([LocalizedPage::class])
            ->bootUsing(function (): void {
                $this->localeSwitcher->setLocale('sk');
                $this->requestStack->getMainRequest()?->setLocale('sk');
            });
    }
}
