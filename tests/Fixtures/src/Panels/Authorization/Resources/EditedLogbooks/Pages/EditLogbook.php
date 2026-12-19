<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedLogbooks\Pages;

use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedLogbooks\EditedLogbookResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class EditLogbook extends EditRecord
{
    protected static string $resource = EditedLogbookResource::class;
}
