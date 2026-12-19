<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedDossiers;

use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedDossiers\Pages\EditDossier;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedDossiers\Pages\ListDossiers;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedDossiers\Pages\ViewDossier;

/**
 * Dossiers with a list page, a custom record page under `view` and an edit page.
 */
final class ViewedDossierResource extends TitledResource
{
    protected static ?string $recordClass = Dossier::class;

    protected static ?string $slug = 'viewed-dossiers';

    public function getPages(): array
    {
        return [
            'index' => ListDossiers::route('/'),
            'view' => ViewDossier::route('/{record}'),
            'edit' => EditDossier::route('/{record}/edit'),
        ];
    }
}
