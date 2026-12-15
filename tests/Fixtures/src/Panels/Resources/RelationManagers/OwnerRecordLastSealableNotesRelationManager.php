<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\RelationManagers;

use Sylament\Panels\Resources\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * {@see SealableNotesRelationManager} with the panel and page-class props redeclared, which
 * reflection lists first, so the owner record hydrates last of the three props the access check reads.
 */
#[AsLiveComponent]
final class OwnerRecordLastSealableNotesRelationManager extends SealableNotesRelationManager
{
    #[LiveProp(hydrateWith: 'hydratePanelId')]
    public ?string $panelId = null;

    /**
     * @var class-string<Page>|null
     */
    #[LiveProp(hydrateWith: 'hydratePageClass', dehydrateWith: 'dehydratePageClass')]
    public ?string $pageClass = null;
}
