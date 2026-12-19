<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers;

use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\SealingFolioResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * An owner's folios spoken for by the sealing folio resource, so its gate asks that resource's `canAccess()`, which
 * refuses a user the folio voter refuses `viewAny`.
 */
#[AsLiveComponent]
final class SealingFoliosRelationManager extends RelationManager
{
    protected static string $relationship = 'folios';

    protected static ?string $relatedResource = SealingFolioResource::class;
}
