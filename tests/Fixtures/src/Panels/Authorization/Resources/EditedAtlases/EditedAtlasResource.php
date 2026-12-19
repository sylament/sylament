<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedAtlases;

use Sylament\Tests\Fixtures\Entity\Atlas;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedAtlases\Pages\EditAtlas;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedAtlases\Pages\ListAtlases;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Atlases with a list page and an edit page.
 */
final class EditedAtlasResource extends TitledResource
{
    protected static ?string $recordClass = Atlas::class;

    protected static ?string $slug = 'edited-atlases';

    public function getPages(): array
    {
        return [
            'index' => ListAtlases::route('/'),
            'edit' => EditAtlas::route('/{record}/edit'),
        ];
    }
}
