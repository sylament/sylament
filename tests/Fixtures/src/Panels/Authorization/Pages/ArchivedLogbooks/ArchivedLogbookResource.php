<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\ArchivedLogbooks;

use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Logbooks with a list page, their folios managed on a page of their own through the archived folio resource.
 */
final class ArchivedLogbookResource extends TitledResource
{
    protected static ?string $recordClass = Logbook::class;

    protected static ?string $slug = 'archived-logbooks';

    public function getPages(): array
    {
        return [
            'index' => ListLogbooks::route('/'),
            'folios' => ManageFolios::route('/{record}/folios'),
        ];
    }
}
