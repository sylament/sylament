<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\ManagedListedLogbooks;

use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Logbooks with a list page alone, their folios managed on a page of their own through the sealing folio resource.
 */
final class ManagedListedLogbookResource extends TitledResource
{
    protected static ?string $recordClass = Logbook::class;

    protected static ?string $slug = 'managed-listed-logbooks';

    public function getPages(): array
    {
        return [
            'index' => ListLogbooks::route('/'),
            'folios' => ManageFolios::route('/{record}/folios'),
        ];
    }
}
