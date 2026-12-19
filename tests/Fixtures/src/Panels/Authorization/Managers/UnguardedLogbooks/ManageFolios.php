<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers\UnguardedLogbooks;

use Sylament\Actions\DeleteAction;
use Sylament\Actions\EditAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\ShreddableFolioVoter;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A logbook's folios with no resource speaking for them, whose row edit offers a delete in its modal's footer, which
 * closes the edit, so the {@see ShreddableFolioVoter} answers both on a folio titled "Shreddable", and whose row
 * `retitle` offers one that leaves it open.
 */
#[AsLiveComponent]
final class ManageFolios extends ManageRelatedRecords
{
    protected static string $resource = UnguardedLogbookResource::class;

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
                EditAction::make('retitle')->extraModalFooterActions([DeleteAction::make()]),
            ]);
    }
}
