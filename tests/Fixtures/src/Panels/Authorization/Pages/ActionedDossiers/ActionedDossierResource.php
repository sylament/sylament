<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\ActionedDossiers;

use Sylament\Actions\CreateAction;
use Sylament\Actions\DeleteAction;
use Sylament\Actions\DeleteBulkAction;
use Sylament\Actions\EditAction;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Dossiers with a list page alone, so their edit and delete actions open modals, beside a bulk delete, one that asks
 * each selected dossier, a create of a dossier and one of a logbook, which no voter answers `create` for. Its
 * `canAccess()` lets every user list them, so what the dossier voter answers each action shows apart from the list's
 * own gate.
 */
final class ActionedDossierResource extends TitledResource
{
    protected static ?string $recordClass = Dossier::class;

    protected static ?string $slug = 'actioned-dossiers';

    public function canAccess(): bool
    {
        return true;
    }

    public function getPages(): array
    {
        return [
            'index' => ListDossiers::route('/'),
        ];
    }

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->headerActions([
                CreateAction::make(),
                CreateAction::make('createLogbook')->recordClass(Logbook::class),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
                DeleteBulkAction::make('deleteOwn')->authorizeIndividualRecords(),
            ]);
    }
}
