<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedAtlases;

use Sylament\Tests\Fixtures\Entity\Atlas;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedAtlases\Pages\EditAtlas;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedAtlases\Pages\ListAtlases;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedAtlases\Pages\ViewAtlas;

/**
 * Atlases with a list page, a custom record page under `view` and an edit page.
 */
final class ViewedAtlasResource extends TitledResource
{
    protected static ?string $recordClass = Atlas::class;

    protected static ?string $slug = 'viewed-atlases';

    public function getPages(): array
    {
        return [
            'index' => ListAtlases::route('/'),
            'view' => ViewAtlas::route('/{record}'),
            'edit' => EditAtlas::route('/{record}/edit'),
        ];
    }
}
