<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\Pages;

use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Tests\Fixtures\Panels\Resources\GardenResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * Open to extension: the `decorated_components` environment decorates it with {@see DecoratedEditGarden}.
 */
#[AsLiveComponent]
class EditGarden extends EditRecord
{
    protected static string $resource = GardenResource::class;
}
