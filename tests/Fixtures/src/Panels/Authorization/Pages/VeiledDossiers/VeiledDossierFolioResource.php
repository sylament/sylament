<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\VeiledDossiers;

use Sylament\Tests\Fixtures\Entity\Folio;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * The folios of one of the veiled dossiers, nested under it, with a list page.
 */
final class VeiledDossierFolioResource extends TitledResource
{
    protected static ?string $recordClass = Folio::class;

    protected static ?string $parentResource = VeiledDossierResource::class;

    protected static ?string $slug = 'folios';

    public function getPages(): array
    {
        return [
            'index' => ListFolios::route('/'),
        ];
    }
}
