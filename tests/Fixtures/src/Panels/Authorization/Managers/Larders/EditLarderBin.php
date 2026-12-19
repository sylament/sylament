<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers\Larders;

use Sylament\Panels\Resources\Pages\EditRecord;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class EditLarderBin extends EditRecord
{
    protected static string $resource = LarderBinResource::class;
}
