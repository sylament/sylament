<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\Probed;

use Sylament\Actions\CreateAction;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A relation manager whose own `form()` and `infolist()` feed only its modals, with a create header action.
 */
#[AsLiveComponent]
final class ProbedSeedlingsRelationManager extends RelationManager
{
    use ProbesNamedSchemas;

    protected static string $relationship = 'seedlings';

    public function table(Table $table): Table
    {
        return $table
            ->columns([TextColumn::make('name')])
            ->headerActions([CreateAction::make()]);
    }
}
