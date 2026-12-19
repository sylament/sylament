<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedLogbooks\Pages;

use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedLogbooks\ViewedLogbookResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class ListLogbooks extends ListRecords
{
    protected static string $resource = ViewedLogbookResource::class;
}
