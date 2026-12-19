<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * {@see NotedLogbookPage} with the record prop redeclared without its `hydrateWith:` callback, so its hydration never
 * reports the record to the access check.
 */
#[AsLiveComponent]
final class UnreportedNoteLogbook extends NotedLogbookPage
{
    #[LiveProp(dehydrateWith: 'dehydrateRecord')]
    public ?string $record = null;
}
