<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedDossiers;

use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedDossiers\Pages\EditDossier;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedDossiers\Pages\ListDossiers;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Dossiers with a list page and an edit page.
 */
final class EditedDossierResource extends TitledResource
{
    protected static ?string $recordClass = Dossier::class;

    protected static ?string $slug = 'edited-dossiers';

    public function getPages(): array
    {
        return [
            'index' => ListDossiers::route('/'),
            'edit' => EditDossier::route('/{record}/edit'),
        ];
    }
}
