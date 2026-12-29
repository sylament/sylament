<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages;

use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\ManagedDossierResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A dossier's folios under a page whose own `canViewAny()` refuses everyone the page's own gate would let in.
 */
#[AsLiveComponent]
final class ManageClosedFolios extends ManageRelatedRecords
{
    protected static string $resource = ManagedDossierResource::class;

    protected static string $relationship = 'folios';

    protected function canViewAny(): bool
    {
        return ! $this->canAccess(['record' => new Dossier('Draft', owner: 'ada')]);
    }
}
