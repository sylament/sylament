<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedDossiers;

use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedDossiers\Pages\ListDossiers;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Dossiers with a list page alone, edited in place.
 */
final class ListedDossierResource extends TitledResource
{
    protected static ?string $recordClass = Dossier::class;

    protected static ?string $slug = 'listed-dossiers';

    public function getPages(): array
    {
        return [
            'index' => ListDossiers::route('/'),
        ];
    }
}
