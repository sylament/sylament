<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\VeiledDossiers;

use Sylament\Panels\Resources\Pages\EditRecord;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * An edit page whose `authorizeAccess()` refuses with security-core's own `AccessDeniedException`, as an application's
 * override may, where the resource refuses `update` on the record.
 */
#[AsLiveComponent]
final class EditDossier extends EditRecord
{
    protected static string $resource = VeiledDossierResource::class;

    protected function authorizeAccess(): void
    {
        if (! $this->getResourceInstance()->canEdit($this->getRecord())) {
            throw new AccessDeniedException();
        }
    }
}
