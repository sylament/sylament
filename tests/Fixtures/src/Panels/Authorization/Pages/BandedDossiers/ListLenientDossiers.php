<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\BandedDossiers;

use Sylament\Panels\Resources\Pages\ListRecords;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class ListLenientDossiers extends ListRecords
{
    protected static string $resource = LenientDossierResource::class;
}
