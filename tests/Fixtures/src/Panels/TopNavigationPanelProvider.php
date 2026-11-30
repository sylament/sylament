<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Doctrine\Persistence\ManagerRegistry;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Panels\Pages\NotesPage;

/**
 * A panel navigated from its topbar: a labelled group opening as a dropdown, holding a badge that counts articles, and a
 * loose page link.
 */
final class TopNavigationPanelProvider extends PanelProvider
{
    public function __construct(
        private readonly ManagerRegistry $managerRegistry,
    ) {
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('panel-top-navigation')
            ->path('panel-top-navigation')
            ->topNavigation()
            ->pages([NotesPage::class])
            ->navigationItems([
                NavigationItem::make('Drafts')->group('Desk')->badge(fn (): string => (string) count($this->managerRegistry->getRepository(Article::class)->findAll()))->url('/drafts'),
            ]);
    }
}
