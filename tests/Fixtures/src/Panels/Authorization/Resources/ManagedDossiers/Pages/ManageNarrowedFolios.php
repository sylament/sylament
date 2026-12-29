<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages;

use Sylament\Actions\DeleteAction;
use Sylament\Actions\DissociateAction;
use Sylament\Actions\EditAction;
use Sylament\Actions\ViewAction;
use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Sylament\Schemas\Components\Actions;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Folio;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\ManagedDossierResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A dossier's folios with no resource speaking for them, under a page that overrides the `can*()` method of every
 * ability a prebuilt action asks: those about the class refuse everyone, those about a record refuse a folio titled
 * "Sealed" on top of the voters' answer, save `canDelete()`, which asks no parent and refuses one titled "Kept" too. A
 * row's view modal offers a delete of its folio inside its schema.
 */
#[AsLiveComponent]
final class ManageNarrowedFolios extends ManageRelatedRecords
{
    public const string SEALED = 'Sealed';

    public const string KEPT = 'Kept';

    protected static string $resource = ManagedDossierResource::class;

    protected static string $relationship = 'folios';

    public function table(Table $table): Table
    {
        return $table
            ->columns([TextColumn::make('title')])
            ->recordActions([
                ViewAction::make()->schema([Actions::make([DeleteAction::make('discard')])]),
                EditAction::make(),
                DeleteAction::make(),
                DissociateAction::make(),
            ]);
    }

    protected function canCreate(): bool
    {
        return false;
    }

    protected function canView(object $record): bool
    {
        return $this->isUnsealed($record) && parent::canView($record);
    }

    protected function canEdit(object $record): bool
    {
        return $this->isUnsealed($record) && parent::canEdit($record);
    }

    protected function canDelete(object $record): bool
    {
        return $this->isUnsealed($record) && $record instanceof Folio && $record->title !== self::KEPT;
    }

    protected function canDeleteAny(): bool
    {
        return false;
    }

    protected function canReplicate(object $record): bool
    {
        return $this->isUnsealed($record) && parent::canReplicate($record);
    }

    protected function canAssociate(): bool
    {
        return false;
    }

    protected function canAttach(): bool
    {
        return false;
    }

    protected function canDetach(object $record): bool
    {
        return $this->isUnsealed($record) && parent::canDetach($record);
    }

    protected function canDetachAny(): bool
    {
        return false;
    }

    protected function canDissociate(object $record): bool
    {
        return $this->isUnsealed($record) && parent::canDissociate($record);
    }

    protected function canDissociateAny(): bool
    {
        return false;
    }

    private function isUnsealed(object $record): bool
    {
        return $record instanceof Folio && $record->title !== self::SEALED;
    }
}
