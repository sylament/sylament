<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers;

use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages\ListDossiers;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages\ManageClosedFolios;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages\ManageGuardedFolios;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages\ManageLooseFolios;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages\ManageNarrowedFolios;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages\ManageSealingFolios;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages\ManageUnguardedFolios;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Dossiers whose folios are managed on relationship-table pages of their own: one speaking through a related resource,
 * one with none, one with none that demands a voter's answer, one skipping authorization, one whose own `can*()`
 * overrides refuse, and one whose own `canViewAny()` does. The resource itself refuses to delete a logbook, which none of
 * them lists.
 */
final class ManagedDossierResource extends TitledResource
{
    protected static ?string $recordClass = Dossier::class;

    protected static ?string $slug = 'managed-dossiers';

    public function canDelete(object $record): bool
    {
        return ! $record instanceof Logbook && parent::canDelete($record);
    }

    public function getPages(): array
    {
        return [
            'index' => ListDossiers::route('/'),
            'folios' => ManageSealingFolios::route('/{record}/folios'),
            'loose-folios' => ManageLooseFolios::route('/{record}/loose-folios'),
            'guarded-folios' => ManageGuardedFolios::route('/{record}/guarded-folios'),
            'unguarded-folios' => ManageUnguardedFolios::route('/{record}/unguarded-folios'),
            'narrowed-folios' => ManageNarrowedFolios::route('/{record}/narrowed-folios'),
            'closed-folios' => ManageClosedFolios::route('/{record}/closed-folios'),
        ];
    }
}
