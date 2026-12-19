<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers;

use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\SealingFolioResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * An owner's folios whose manager skips authorization, so it shows whatever the folio voter answers and whatever its
 * related resource's `canAccess()` answers.
 */
#[AsLiveComponent]
final class UnguardedFoliosRelationManager extends RelationManager
{
    protected static string $relationship = 'folios';

    protected static ?string $relatedResource = SealingFolioResource::class;

    protected static bool $shouldSkipAuthorization = true;

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title'),
        ]);
    }
}
