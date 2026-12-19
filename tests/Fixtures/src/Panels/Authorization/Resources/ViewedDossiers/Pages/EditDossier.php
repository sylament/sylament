<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedDossiers\Pages;

use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedDossiers\ViewedDossierResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class EditDossier extends EditRecord
{
    protected static string $resource = ViewedDossierResource::class;
}
