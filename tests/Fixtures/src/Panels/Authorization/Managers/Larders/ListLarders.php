<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers\Larders;

use Sylament\Panels\Resources\Pages\ListRecords;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class ListLarders extends ListRecords
{
    protected static string $resource = SealableLarderResource::class;
}
