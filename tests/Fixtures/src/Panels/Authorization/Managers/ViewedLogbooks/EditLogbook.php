<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers\ViewedLogbooks;

use Sylament\Panels\Resources\Pages\EditRecord;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A logbook's edit page whose own gate opens to everyone, so only what a manager asks beyond it refuses.
 */
#[AsLiveComponent]
final class EditLogbook extends EditRecord
{
    protected static string $resource = OpenViewedLogbookResource::class;

    public function canAccess(array $parameters = []): bool
    {
        return true;
    }
}
