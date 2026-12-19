<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers\ShelvedAtlases;

use Sylament\Panels\Resources\Pages\EditRecord;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * An atlas's edit page on its default gate, `update` on the atlas, which the atlas voter leaves to the resource's
 * default, so it opens to anyone.
 */
#[AsLiveComponent]
final class EditAtlas extends EditRecord
{
    protected static string $resource = ShelvedAtlasResource::class;
}
