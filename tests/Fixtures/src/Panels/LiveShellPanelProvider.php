<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Doctrine\Persistence\ManagerRegistry;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Panels\Pages\LiveShellLayoutPage;
use Sylament\Tests\Fixtures\Panels\Pages\PublishingDeskPage;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * A panel whose shell refreshes live: a badge counting the drafts the publishing desk writes, and an item active by the
 * main request's route, beside the page in the desk group and a page rendering the shell from a layout of its own.
 */
final class LiveShellPanelProvider extends PanelProvider
{
    public function __construct(
        private readonly ManagerRegistry $managerRegistry,
    ) {
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('panel-live-shell')
            ->path('panel-live-shell')
            ->pages([PublishingDeskPage::class, LiveShellLayoutPage::class])
            ->navigationItems([
                NavigationItem::make('Drafts')->group('Desk')->badge(fn (): string => (string) count($this->managerRegistry->getRepository(Article::class)->findAll()))->url('/drafts'),
                NavigationItem::make('Main desk')->url('/main-desk')
                    ->activeWhen(static fn (RequestStack $requests): bool => $requests->getMainRequest()?->attributes->get('_route') === 'sylament.panel-live-shell.pages.publishing-desk'),
            ]);
    }
}
