<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\RelationManagers;

use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Tests\Fixtures\Entity\Garden;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A garden's rows, visible until the garden is named "Sealed": the answer reads a field of the owner record.
 */
#[AsLiveComponent]
final class SealableRowsRelationManager extends RelationManager
{
    protected static string $relationship = 'rows';

    public static function canViewForRecord(object $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Garden && $ownerRecord->name !== 'Sealed';
    }
}
