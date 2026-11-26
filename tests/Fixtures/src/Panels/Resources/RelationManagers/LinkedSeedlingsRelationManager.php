<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\RelationManagers;

use Sylament\Actions\EditAction;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Panels\Resources\GardenSeedlingResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * An owner's seedlings, each row edited on the page of the seedling resource nested under the
 * garden, which only the `nested` panel registers.
 */
#[AsLiveComponent]
final class LinkedSeedlingsRelationManager extends RelationManager
{
    protected static string $relationship = 'seedlings';

    protected static ?string $relatedResource = GardenSeedlingResource::class;

    public function table(Table $table): Table
    {
        return $table
            ->columns([TextColumn::make('name')])
            ->recordActions([EditAction::make()]);
    }
}
