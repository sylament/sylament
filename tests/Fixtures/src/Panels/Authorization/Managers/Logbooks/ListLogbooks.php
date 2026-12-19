<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers\Logbooks;

use Sylament\Panels\Resources\Pages\ListRecords;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class ListLogbooks extends ListRecords
{
    protected static string $resource = OpenLogbookResource::class;
}
