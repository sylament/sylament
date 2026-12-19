<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers\ViewedLogbooks;

use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\FoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Logbooks, which the logbook voter answers `update` alone on, with a list page, a custom record page under `view` and
 * an edit page that opens to anyone and embeds their folios' manager.
 */
final class OpenViewedLogbookResource extends TitledResource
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

    public function getRelations(): array
    {
        return [
            'folios' => FoliosRelationManager::class,
        ];
    }
}
