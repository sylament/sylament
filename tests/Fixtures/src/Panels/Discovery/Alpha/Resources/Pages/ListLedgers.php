<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\Pages;

use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\LedgerResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A resource page inside a discovered namespace, which no discovery lists, since a resource page opts out.
 */
#[AsLiveComponent]
final class ListLedgers extends ListRecords
{
    protected static string $resource = LedgerResource::class;
}
