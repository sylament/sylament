<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * {@see NotedLogbookPage} with the panel prop redeclared, which reflection lists first, so the parent chain hydrates
 * last of the props the access check reads.
 */
#[AsLiveComponent]
final class ChainLastNoteLogbook extends NotedLogbookPage
{
    #[LiveProp(hydrateWith: 'hydratePanelId')]
    public ?string $panelId = null;
}
