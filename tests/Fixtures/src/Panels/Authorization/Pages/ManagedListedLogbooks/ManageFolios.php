<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\ManagedListedLogbooks;

use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\SealingFolioResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A logbook's folios as the sealing folio resource speaks for them.
 */
#[AsLiveComponent]
final class ManageFolios extends ManageRelatedRecords
{
    protected static string $resource = ManagedListedLogbookResource::class;

    protected static string $relationship = 'folios';

    protected static ?string $relatedResource = SealingFolioResource::class;
}
