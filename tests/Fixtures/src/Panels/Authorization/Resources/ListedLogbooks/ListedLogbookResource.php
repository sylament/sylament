<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedLogbooks;

use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedLogbooks\Pages\ListLogbooks;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Logbooks with a list page alone, edited in place.
 */
final class ListedLogbookResource extends TitledResource
{
    protected static ?string $recordClass = Logbook::class;

    protected static ?string $slug = 'listed-logbooks';

    public function getPages(): array
    {
        return [
            'index' => ListLogbooks::route('/'),
        ];
    }
}
