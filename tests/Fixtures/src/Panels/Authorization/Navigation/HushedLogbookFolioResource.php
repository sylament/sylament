<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Navigation;

use Sylament\Tests\Fixtures\Entity\Folio;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Folios nested under the hushed logbooks, searched under a link of their own, since a nested resource answers none.
 */
final class HushedLogbookFolioResource extends TitledResource
{
    protected static ?string $recordClass = Folio::class;

    protected static ?string $parentResource = HushedLogbookResource::class;

    protected static ?string $slug = 'hushed-folios';

    protected static ?string $pluralRecordLabel = 'Hushed folios';

    public function getPages(): array
    {
        return [
            'index' => ListHushedFolios::route('/'),
        ];
    }

    public function getGlobalSearchResultUrl(object $record): string
    {
        return 'https://example.test/hushed-folios';
    }
}
