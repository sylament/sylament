<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\HandedDossiers;

use Sylament\Panels\Resources\Pages\CreateRecord;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class CreateDossier extends CreateRecord
{
    protected static string $resource = HandedDossierResource::class;
}
