<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Navigation;

use Sylament\Panels\Resources\Pages\ListRecords;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class ListGuardedFolios extends ListRecords
{
    protected static string $resource = GuardedLogbookFolioResource::class;
}
