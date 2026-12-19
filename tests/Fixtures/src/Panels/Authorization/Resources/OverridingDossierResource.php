<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources;

use Sylament\Tests\Fixtures\Entity\Dossier;

/**
 * Dossiers whose resource overrides the three `can*()` methods the response methods honor: `canCreate()` refuses
 * everyone, `canEdit()` refuses a dossier titled "Sealed" on top of the voter's answer, and `canView()` allows every
 * dossier, which lifts no voter's denial.
 */
final class OverridingDossierResource extends TitledResource
{
    public const string SEALED = 'Sealed';

    protected static ?string $recordClass = Dossier::class;

    public function canCreate(): bool
    {
        return false;
    }

    public function canEdit(object $record): bool
    {
        return $record instanceof Dossier && $record->title !== self::SEALED && parent::canEdit($record);
    }

    public function canView(object $record): bool
    {
        return true;
    }
}
