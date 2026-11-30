<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources;

use BackedEnum;
use Sylament\Panels\Resources\Resource;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Panels\Navigation\PlainShelf;
use Sylament\Tests\Fixtures\Panels\Pages\LoanDeskPage;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListShelvedArticles;
use Twig\Markup;
use UnitEnum;

/**
 * A resource nested under the loan desk in the desk's enum group, whose badge carries a tooltip; it redeclares every
 * navigation static a setter writes.
 */
final class ShelvedArticleResource extends Resource
{
    protected static ?string $recordClass = Article::class;

    protected static ?string $slug = 'shelved-articles';

    protected static string|UnitEnum|null $navigationGroup = PlainShelf::Novels;

    protected static ?string $navigationParentItem = LoanDeskPage::class;

    protected static string|BackedEnum|null $navigationIcon = 'support:star';

    protected static ?string $navigationLabel = 'Shelved';

    protected static ?int $navigationSort = 2;

    protected static string|Markup|null $navigationBadgeTooltip = 'Shelved this week';

    public function getNavigationBadge(): string
    {
        return '4';
    }

    public function getPages(): array
    {
        return [
            'index' => ListShelvedArticles::route('/'),
        ];
    }
}
