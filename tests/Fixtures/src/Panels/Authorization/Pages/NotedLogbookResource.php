<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages;

use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Logbooks, which the logbook voter lets only their owner update, with a list page and four custom record pages over
 * one note: the plain one, and three that each hydrate one prop the access check reads in another place.
 */
final class NotedLogbookResource extends TitledResource
{
    protected static ?string $recordClass = Logbook::class;

    protected static ?string $slug = 'noted-logbooks';

    public function getPages(): array
    {
        return [
            'index' => ListNotedLogbooks::route('/'),
            'notes' => NoteLogbook::route('/{record}/notes'),
            'chain-last' => ChainLastNoteLogbook::route('/{record}/chain-last'),
            'record-last' => RecordLastNoteLogbook::route('/{record}/record-last'),
            'unreported' => UnreportedNoteLogbook::route('/{record}/unreported'),
        ];
    }
}
