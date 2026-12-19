<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Navigation;

use Sylament\Tests\Fixtures\Entity\Folio;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Folios nested under the guarded logbooks, searched under a link of their own, since a nested resource answers none.
 */
final class GuardedLogbookFolioResource extends TitledResource
{
    protected static ?string $recordClass = Folio::class;

    protected static ?string $parentResource = GuardedLogbookResource::class;

    protected static ?string $slug = 'guarded-folios';

    protected static ?string $pluralRecordLabel = 'Guarded folios';

    public function getPages(): array
    {
        return [
            'index' => ListGuardedFolios::route('/'),
        ];
    }

    public function getGlobalSearchResultUrl(object $record): string
    {
        return 'https://example.test/guarded-folios';
    }
}
