<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\Resources\Pages\ListRecords;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class ListPublicGardens extends ListRecords
{
    protected static string $resource = PublicGardenResource::class;
}
