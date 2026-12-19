<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages;

use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\ManagedDossierResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class ListDossiers extends ListRecords
{
    protected static string $resource = ManagedDossierResource::class;
}
