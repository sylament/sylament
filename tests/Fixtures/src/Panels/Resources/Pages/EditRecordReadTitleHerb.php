<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\Pages;

use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Tests\Fixtures\Panels\Resources\VariantHerbResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * An edit page whose title reads `getRecord()`, which the document title does before the page mounts.
 */
#[AsLiveComponent]
final class EditRecordReadTitleHerb extends EditRecord
{
    protected static string $resource = VariantHerbResource::class;

    public function getTitle(): string
    {
        return 'Tend ' . $this->getResourceInstance()->getRecordTitle($this->getRecord());
    }
}
