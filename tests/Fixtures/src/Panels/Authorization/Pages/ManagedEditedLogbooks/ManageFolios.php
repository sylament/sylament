<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\ManagedEditedLogbooks;

use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A logbook's folios with no resource speaking for them.
 */
#[AsLiveComponent]
final class ManageFolios extends ManageRelatedRecords
{
    protected static string $resource = ManagedEditedLogbookResource::class;

    protected static string $relationship = 'folios';

    public function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('title')]);
    }
}
