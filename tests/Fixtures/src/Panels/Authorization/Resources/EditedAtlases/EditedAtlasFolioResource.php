<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedAtlases;

use Sylament\Tests\Fixtures\Entity\Folio;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedAtlases\Pages\ListFolios;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * The folios of one of the edited atlases, nested under it, with a list page.
 */
final class EditedAtlasFolioResource extends TitledResource
{
    protected static ?string $recordClass = Folio::class;

    protected static ?string $parentResource = EditedAtlasResource::class;

    protected static ?string $slug = 'folios';

    public function getPages(): array
    {
        return [
            'index' => ListFolios::route('/'),
        ];
    }
}
