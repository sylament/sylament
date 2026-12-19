<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers\ShelvedAtlases;

use Sylament\Panels\Resources\RelationManagers\RelationGroup;
use Sylament\Tests\Fixtures\Entity\Atlas;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\FoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\OverridingFoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Atlases, which the atlas voter answers `view` alone on, whose edit page embeds one relation group alone, so the
 * group's own filter decides which managers the page shows: a folio manager asking the folio voter and one whose
 * `canViewForRecord()` override admits everyone.
 */
final class ShelvedAtlasResource extends TitledResource
{
    protected static ?string $recordClass = Atlas::class;

    protected static ?string $slug = 'shelved-atlases';

    public function getPages(): array
    {
        return [
            'index' => ListAtlases::route('/'),
            'edit' => EditAtlas::route('/{record}/edit'),
        ];
    }

    public function getRelations(): array
    {
        return [
            'shelf' => RelationGroup::make('Shelf', [FoliosRelationManager::class, OverridingFoliosRelationManager::class]),
        ];
    }
}
