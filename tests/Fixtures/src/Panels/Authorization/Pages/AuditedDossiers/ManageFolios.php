<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\AuditedDossiers;

use Sylament\Actions\EditAction;
use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\SealingFolioResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A dossier's folios as the sealing folio resource speaks for them, each with an edit action, under a header edit
 * action on the dossier itself.
 */
#[AsLiveComponent]
final class ManageFolios extends ManageRelatedRecords
{
    protected static string $resource = AuditedDossierResource::class;

    protected static string $relationship = 'folios';

    protected static ?string $relatedResource = SealingFolioResource::class;

    public function table(Table $table): Table
    {
        return $table->recordActions([
            EditAction::make(),
        ]);
    }

    public function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
