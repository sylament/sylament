<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedDossiers;

use Sylament\Tests\Fixtures\Entity\Folio;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedDossiers\Pages\ListFolios;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * The folios of one of the edited dossiers, nested under it, with a list page.
 */
final class EditedDossierFolioResource extends TitledResource
{
    protected static ?string $recordClass = Folio::class;

    protected static ?string $parentResource = EditedDossierResource::class;

    protected static ?string $slug = 'folios';

    public function getPages(): array
    {
        return [
            'index' => ListFolios::route('/'),
        ];
    }
}
