<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedLogbooks;

use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedLogbooks\Pages\EditLogbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedLogbooks\Pages\ListLogbooks;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Logbooks with a list page and an edit page.
 */
final class EditedLogbookResource extends TitledResource
{
    protected static ?string $recordClass = Logbook::class;

    protected static ?string $slug = 'edited-logbooks';

    public function getPages(): array
    {
        return [
            'index' => ListLogbooks::route('/'),
            'edit' => EditLogbook::route('/{record}/edit'),
        ];
    }
}
