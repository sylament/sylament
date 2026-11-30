<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Sylament\Panels\Pages\Page;
use Sylament\Tests\Fixtures\Panels\Navigation\PlainShelf;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use UnitEnum;

/**
 * A page nested under the loan desk by its class, in the desk's enum group, whose band lists the desk and itself.
 */
#[AsLiveComponent]
final class CardIndexPage extends Page
{
    protected static ?string $slug = 'card-index';

    protected static string|UnitEnum|null $navigationGroup = PlainShelf::Novels;

    protected static ?string $navigationParentItem = LoanDeskPage::class;

    protected static ?int $navigationSort = 3;

    public function getSubNavigation(): array
    {
        return $this->generateNavigationItems([LoanDeskPage::class, self::class]);
    }
}
