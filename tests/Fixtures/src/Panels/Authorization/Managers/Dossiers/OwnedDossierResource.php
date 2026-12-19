<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers\Dossiers;

use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\FoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\UnguardedFoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Dossiers whose edit page opens only to a user who may update the dossier, and embeds two managers of its folios,
 * one asking the folio voter and one skipping authorization.
 */
final class OwnedDossierResource extends TitledResource
{
    protected static ?string $recordClass = Dossier::class;

    protected static ?string $slug = 'dossiers';

    public function getPages(): array
    {
        return [
            'index' => ListDossiers::route('/'),
            'edit' => EditDossier::route('/{record}/edit'),
        ];
    }

    public function getRelations(): array
    {
        return [
            'folios' => FoliosRelationManager::class,
            'unguarded' => UnguardedFoliosRelationManager::class,
        ];
    }
}
