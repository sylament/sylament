<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers;

use Sylament\Actions\DeleteAction;
use Sylament\Actions\EditAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * An owner's folios with no resource speaking for them, whose row edit offers a delete in its modal's footer, so the
 * {@see ShreddableFolioVoter} answers both on a folio titled "Shreddable".
 */
#[AsLiveComponent]
final class ShreddableFoliosRelationManager extends RelationManager
{
    protected static string $relationship = 'folios';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title'),
            ])
            ->recordActions([
                EditAction::make()->extraModalFooterActions([DeleteAction::make()->cancelParentActions()]),
            ]);
    }
}
