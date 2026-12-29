<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\NarrowedDossiers;

use Sylament\Actions\DeleteAction;
use Sylament\Actions\DeleteBulkAction;
use Sylament\Actions\ReplicateAction;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Dossiers whose resource overrides `canDelete()` and `canReplicate()` to refuse a dossier titled "Sealed" on top of the
 * voters' answer, and `canDeleteAny()` to refuse everyone, over a list whose rows and toolbar offer those actions. Its
 * `canAccess()` lets every user list them, so the list opens for a tester that hydrates with nobody signed in.
 */
final class NarrowedDossierResource extends TitledResource
{
    public const string SEALED = 'Sealed';

    protected static ?string $recordClass = Dossier::class;

    protected static ?string $slug = 'narrowed-dossiers';

    public function canAccess(): bool
    {
        return true;
    }

    public function canDelete(object $record): bool
    {
        return $record instanceof Dossier && $record->title !== self::SEALED && parent::canDelete($record);
    }

    public function canDeleteAny(): bool
    {
        return false;
    }

    public function canReplicate(object $record): bool
    {
        return $record instanceof Dossier && $record->title !== self::SEALED && parent::canReplicate($record);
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
            ->recordActions([
                DeleteAction::make(),
                ReplicateAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}
