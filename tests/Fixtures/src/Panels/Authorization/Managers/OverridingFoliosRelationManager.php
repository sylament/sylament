<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers;

use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * An owner's folios under a manager whose `canViewForRecord()` override admits everyone, so only what its check asks
 * of the owner refuses.
 */
#[AsLiveComponent]
final class OverridingFoliosRelationManager extends RelationManager
{
    protected static string $relationship = 'folios';

    public function canViewForRecord(object $ownerRecord, string $pageClass): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title'),
        ]);
    }
}
