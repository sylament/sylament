<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers\Dossiers;

use Sylament\Panels\Resources\Pages\EditRecord;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A dossier's edit page whose own gate asks `update` on the dossier its parameters carry.
 */
#[AsLiveComponent]
final class EditDossier extends EditRecord
{
    protected static string $resource = OwnedDossierResource::class;

    public function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return is_object($record) && $this->getResourceInstance()->canEdit($record);
    }
}
