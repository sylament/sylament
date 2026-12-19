<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\ManagedEditedAtlases;

use Sylament\Tests\Fixtures\Entity\Atlas;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Atlases with a list page and an edit page, their folios managed on a page of their own through the sealing folio
 * resource.
 */
final class ManagedEditedAtlasResource extends TitledResource
{
    protected static ?string $recordClass = Atlas::class;

    protected static ?string $slug = 'managed-edited-atlases';

    public function getPages(): array
    {
        return [
            'index' => ListAtlases::route('/'),
            'edit' => EditAtlas::route('/{record}/edit'),
            'folios' => ManageFolios::route('/{record}/folios'),
        ];
    }
}
