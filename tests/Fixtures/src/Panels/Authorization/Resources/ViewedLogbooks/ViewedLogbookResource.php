<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedLogbooks;

use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedLogbooks\Pages\EditLogbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedLogbooks\Pages\ListLogbooks;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedLogbooks\Pages\ViewLogbook;

/**
 * Logbooks with a list page, a custom record page under `view` and an edit page.
 */
final class ViewedLogbookResource extends TitledResource
{
    protected static ?string $recordClass = Logbook::class;

    protected static ?string $slug = 'viewed-logbooks';

    public function getPages(): array
    {
        return [
            'index' => ListLogbooks::route('/'),
            'view' => ViewLogbook::route('/{record}'),
            'edit' => EditLogbook::route('/{record}/edit'),
        ];
    }
}
