<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\ManagedEditedLogbooks;

use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Logbooks with a list page and an edit page, their folios managed on a page of their own with no resource speaking
 * for them.
 */
final class ManagedEditedLogbookResource extends TitledResource
{
    protected static ?string $recordClass = Logbook::class;

    protected static ?string $slug = 'managed-edited-logbooks';

    public function getPages(): array
    {
        return [
            'index' => ListLogbooks::route('/'),
            'edit' => EditLogbook::route('/{record}/edit'),
            'folios' => ManageFolios::route('/{record}/folios'),
        ];
    }
}
