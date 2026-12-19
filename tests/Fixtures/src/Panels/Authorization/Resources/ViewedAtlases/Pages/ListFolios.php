<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedAtlases\Pages;

use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedAtlases\ViewedAtlasFolioResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class ListFolios extends ListRecords
{
    protected static string $resource = ViewedAtlasFolioResource::class;
}
