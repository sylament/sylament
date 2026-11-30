<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use BackedEnum;
use Sylament\Panels\Pages\Page;
use Sylament\Tests\Fixtures\Panels\Navigation\PlainShelf;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Twig\Markup;
use UnitEnum;

/**
 * A page grouped by an enum case, parent to the items naming it, whose badge carries a tooltip; it redeclares every
 * navigation static a setter writes, as a plugin's page that an application tweaks does.
 */
#[AsLiveComponent]
final class LoanDeskPage extends Page
{
    protected static ?string $slug = 'loan-desk';

    protected static string|UnitEnum|null $navigationGroup = PlainShelf::Novels;

    protected static ?string $navigationParentItem = null;

    protected static string|BackedEnum|null $navigationIcon = 'support:star';

    protected static ?string $navigationLabel = 'Loan desk';

    protected static ?int $navigationSort = 1;

    protected static string|Markup|null $navigationBadgeTooltip = 'Two on loan';

    public static function getNavigationBadge(): string
    {
        return '2';
    }
}
