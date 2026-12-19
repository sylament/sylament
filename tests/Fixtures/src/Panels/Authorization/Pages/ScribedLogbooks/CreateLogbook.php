<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\ScribedLogbooks;

use Sylament\Panels\Resources\Pages\CreateRecord;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class CreateLogbook extends CreateRecord
{
    protected static string $resource = ScribedLogbookResource::class;
}
