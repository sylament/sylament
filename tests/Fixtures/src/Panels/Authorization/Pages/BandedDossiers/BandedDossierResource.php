<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\BandedDossiers;

use Sylament\Panels\Pages\Page;
use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Dossiers whose record pages, a custom page under `view` and the edit page, share a band listing both.
 */
final class BandedDossierResource extends TitledResource
{
    protected static ?string $recordClass = Dossier::class;

    protected static ?string $slug = 'banded-dossiers';

    public function getPages(): array
    {
        return [
            'index' => ListDossiers::route('/'),
            'view' => ViewDossier::route('/{record}'),
            'edit' => EditDossier::route('/{record}/edit'),
        ];
    }

    public function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([ViewDossier::class, EditDossier::class]);
    }
}
