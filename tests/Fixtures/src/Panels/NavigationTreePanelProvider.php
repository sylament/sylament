<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Pages\CardIndexPage;
use Sylament\Tests\Fixtures\Panels\Pages\LoanDeskPage;
use Sylament\Tests\Fixtures\Panels\Pages\MapRoomPage;
use Sylament\Tests\Fixtures\Panels\Pages\ReadingRoomPage;
use Sylament\Tests\Fixtures\Panels\Resources\ShelvedArticleResource;

/**
 * A panel whose navigation nests a page and a resource under a page, all three in an enum group, beside two pages
 * sharing the base page's navigation statics.
 */
final class NavigationTreePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('navigation-tree')
            ->path('navigation-tree')
            ->pages([LoanDeskPage::class, CardIndexPage::class, ReadingRoomPage::class, MapRoomPage::class])
            ->resources([ShelvedArticleResource::class]);
    }
}
