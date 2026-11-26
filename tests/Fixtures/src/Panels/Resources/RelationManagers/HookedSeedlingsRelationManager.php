<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\RelationManagers;

use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Tables\Columns\ViewColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * An owner's seedlings, each row's cell rendering the `fixture::panel` hook from its template.
 */
#[AsLiveComponent]
final class HookedSeedlingsRelationManager extends RelationManager
{
    protected static string $relationship = 'seedlings';

    public function table(Table $table): Table
    {
        return $table->columns([
            ViewColumn::make('name')->template('@Fixtures/panels/render-hook-cell.html.twig'),
        ]);
    }
}
