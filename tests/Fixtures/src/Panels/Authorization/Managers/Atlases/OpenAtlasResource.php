<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers\Atlases;

use Sylament\Tests\Fixtures\Entity\Atlas;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\FoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Atlases, which the atlas voter answers `view` alone on, whose edit page opens to anyone and embeds their folios'
 * manager.
 */
final class OpenAtlasResource extends TitledResource
{
    protected static ?string $recordClass = Atlas::class;

    protected static ?string $slug = 'atlases';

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
            'folios' => FoliosRelationManager::class,
        ];
    }
}
