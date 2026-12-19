<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * {@see NotedLogbookPage} with the panel and parent-chain props redeclared, which reflection lists first, so the record
 * hydrates last of the props the access check reads.
 */
#[AsLiveComponent]
final class RecordLastNoteLogbook extends NotedLogbookPage
{
    #[LiveProp(hydrateWith: 'hydratePanelId')]
    public ?string $panelId = null;

    /**
     * @var array<string, string>
     */
    #[LiveProp(hydrateWith: 'hydrateParentRecords')]
    public array $parentRecords = [];
}
