<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources;

use Sylament\Tests\Fixtures\Entity\Dossier;

/**
 * Dossiers whose resource overrides every `can*()` method: those about the class refuse everyone, those about a record
 * refuse a dossier titled "Sealed" on top of the voters' answer, save `canView()` and `canDelete()`, which ask no
 * parent, so they answer `true` for a dossier the voters refuse.
 */
final class OverridingDossierResource extends TitledResource
{
    public const string SEALED = 'Sealed';

    protected static ?string $recordClass = Dossier::class;

    public function canViewAny(): bool
    {
        return false;
    }

    public function canCreate(): bool
    {
        return false;
    }

    public function canEdit(object $record): bool
    {
        return $this->isUnsealed($record) && parent::canEdit($record);
    }

    public function canView(object $record): bool
    {
        return $this->isUnsealed($record);
    }

    public function canDelete(object $record): bool
    {
        return $this->isUnsealed($record);
    }

    public function canDeleteAny(): bool
    {
        return false;
    }

    public function canForceDelete(object $record): bool
    {
        return $this->isUnsealed($record) && parent::canForceDelete($record);
    }

    public function canForceDeleteAny(): bool
    {
        return false;
    }

    public function canReorder(): bool
    {
        return false;
    }

    public function canReplicate(object $record): bool
    {
        return $this->isUnsealed($record) && parent::canReplicate($record);
    }

    public function canRestore(object $record): bool
    {
        return $this->isUnsealed($record) && parent::canRestore($record);
    }

    public function canRestoreAny(): bool
    {
        return false;
    }

    private function isUnsealed(object $record): bool
    {
        return $record instanceof Dossier && $record->title !== self::SEALED;
    }
}
