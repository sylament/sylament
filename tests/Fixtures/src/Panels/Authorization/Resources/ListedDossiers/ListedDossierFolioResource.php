<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedDossiers;

use Sylament\Tests\Fixtures\Entity\Folio;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedDossiers\Pages\ListFolios;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * The folios of one of the listed dossiers, nested under it, with a list page.
 */
final class ListedDossierFolioResource extends TitledResource
{
    protected static ?string $recordClass = Folio::class;

    protected static ?string $parentResource = ListedDossierResource::class;

    protected static ?string $slug = 'folios';

    public function getPages(): array
    {
        return [
            'index' => ListFolios::route('/'),
        ];
    }
}
