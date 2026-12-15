<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources;

use Sylament\Panels\Resources\Resource;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListArbours;

/**
 * Gardens listed under a resource {@see ArbourSeedlingResource} nests under, which the `decorated_components` environment decorates with {@see DecoratedArbourResource}.
 */
class ArbourResource extends Resource
{
    protected static ?string $recordClass = Garden::class;

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name'),
        ]);
    }

    public function getPages(): array
    {
        return [
            'index' => ListArbours::route('/'),
        ];
    }
}
