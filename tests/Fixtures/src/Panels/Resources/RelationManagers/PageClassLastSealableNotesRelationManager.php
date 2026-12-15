<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\RelationManagers;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * {@see SealableNotesRelationManager} with the panel prop redeclared, which reflection lists first,
 * so the page class hydrates last of the three props the access check reads.
 */
#[AsLiveComponent]
final class PageClassLastSealableNotesRelationManager extends SealableNotesRelationManager
{
    #[LiveProp(hydrateWith: 'hydratePanelId')]
    public ?string $panelId = null;
}
