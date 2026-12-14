<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Panel;
use Sylament\Tests\Fixtures\Panels\Navigation\PlainShelf;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use UnitEnum;

/**
 * A page nested under the loan desk only on a panel that lists the desk, as a page on two panels names a parent that only one of them draws.
 */
#[AsLiveComponent]
final class AnnexDeskPage extends Page
{
    protected static ?string $slug = 'annex-desk';

    protected static string|UnitEnum|null $navigationGroup = PlainShelf::Novels;

    public static function getNavigationItems(Panel $panel): array
    {
        $desk = in_array(LoanDeskPage::class, $panel->getPages(), true);

        return array_map(static fn(NavigationItem $item): NavigationItem => $item->parentItem($desk ? LoanDeskPage::class : null), parent::getNavigationItems($panel));
    }
}
