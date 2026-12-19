<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers;

use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * An owner's folios spoken for by a resource that skips authorization, so its gate asks that resource's `canAccess()`,
 * which admits a user the folio voter refuses `viewAny`.
 */
#[AsLiveComponent]
final class ForwardedFoliosRelationManager extends RelationManager
{
    protected static string $relationship = 'folios';

    protected static ?string $relatedResource = UnguardedFolioResource::class;
}
