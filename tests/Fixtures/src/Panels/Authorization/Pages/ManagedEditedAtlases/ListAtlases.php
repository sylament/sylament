<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\ManagedEditedAtlases;

use Sylament\Panels\Resources\Pages\ListRecords;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class ListAtlases extends ListRecords
{
    protected static string $resource = ManagedEditedAtlasResource::class;
}
