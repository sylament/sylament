<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GateInstances;

use Sylament\Panels\Resources\Pages\Page;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * A larder bin's notes by text, with the panel, page-class and owner-record props redeclared, which reflection lists
 * first, so the parent chain hydrates last of the props the access check reads.
 */
#[AsLiveComponent]
final class ParentRecordsLastBinNotesRelationManager extends RelationManager
{
    #[LiveProp(hydrateWith: 'hydratePanelId')]
    public ?string $panelId = null;

    /**
     * @var class-string<Page>|null
     */
    #[LiveProp(hydrateWith: 'hydratePageClass', dehydrateWith: 'dehydratePageClass')]
    public ?string $pageClass = null;

    #[LiveProp(hydrateWith: 'hydrateOwnerRecord', dehydrateWith: 'dehydrateOwnerRecord')]
    public ?string $ownerRecord = null;

    protected static string $relationship = 'notes';

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('text'),
        ]);
    }
}
