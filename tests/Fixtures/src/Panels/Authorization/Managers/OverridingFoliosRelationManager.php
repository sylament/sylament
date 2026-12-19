<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers;

use Sylament\Actions\CreateAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Folio;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * An owner's folios under a manager whose `canViewForRecord()` override admits everyone, so only what its check asks
 * of the owner refuses; it offers a create outside its table, which asks the folio voter `create`.
 */
#[AsLiveComponent]
final class OverridingFoliosRelationManager extends RelationManager
{
    protected static string $relationship = 'folios';

    public function canViewForRecord(object $ownerRecord, string $pageClass): bool
    {
        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title'),
        ]);
    }

    public function jotAction(): CreateAction
    {
        return CreateAction::make('jot')->recordClass(Folio::class);
    }
}
