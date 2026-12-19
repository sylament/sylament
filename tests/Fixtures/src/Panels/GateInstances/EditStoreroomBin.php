<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GateInstances;

use Sylament\Panels\Resources\Pages\EditRecord;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class EditStoreroomBin extends EditRecord
{
    protected static string $resource = StoreroomBinResource::class;
}
