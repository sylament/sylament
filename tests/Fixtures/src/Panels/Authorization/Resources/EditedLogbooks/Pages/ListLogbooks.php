<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedLogbooks\Pages;

use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedLogbooks\EditedLogbookResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class ListLogbooks extends ListRecords
{
    protected static string $resource = EditedLogbookResource::class;
}
