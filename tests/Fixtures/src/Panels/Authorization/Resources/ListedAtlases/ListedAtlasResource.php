<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedAtlases;

use Sylament\Tests\Fixtures\Entity\Atlas;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedAtlases\Pages\ListAtlases;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Atlases with a list page alone, edited in place.
 */
final class ListedAtlasResource extends TitledResource
{
    protected static ?string $recordClass = Atlas::class;

    protected static ?string $slug = 'listed-atlases';

    public function getPages(): array
    {
        return [
            'index' => ListAtlases::route('/'),
        ];
    }
}
