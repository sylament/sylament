<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\ArchivedLogbooks;

use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A logbook's folios as the archived folio resource speaks for them.
 */
#[AsLiveComponent]
final class ManageFolios extends ManageRelatedRecords
{
    protected static string $resource = ArchivedLogbookResource::class;

    protected static string $relationship = 'folios';

    protected static ?string $relatedResource = ArchivedFolioResource::class;
}
