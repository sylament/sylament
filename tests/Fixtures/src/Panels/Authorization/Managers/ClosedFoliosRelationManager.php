<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers;

use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * An owner's folios under a manager whose own `canViewAny()` refuses everyone.
 */
#[AsLiveComponent]
final class ClosedFoliosRelationManager extends RelationManager
{
    protected static string $relationship = 'folios';

    protected function canViewAny(): bool
    {
        return false;
    }
}
