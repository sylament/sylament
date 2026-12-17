<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GatedDesk;

use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A larder bin's notes by text, a manager whose owner page, the bin's, is a nested resource page: its path carries the
 * key of the bin's larder, which the manager's mount data does not.
 */
#[AsLiveComponent]
final class BinNotesRelationManager extends RelationManager
{
    protected static string $relationship = 'notes';

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('text'),
        ]);
    }
}
