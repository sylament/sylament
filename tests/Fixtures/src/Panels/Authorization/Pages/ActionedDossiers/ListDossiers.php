<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\ActionedDossiers;

use Sylament\Actions\CreateAction;
use Sylament\Panels\Resources\Pages\ListRecords;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * Declares a create of a dossier in its header too, beside the table's, which the dossier voter answers as it does the
 * table's.
 */
#[AsLiveComponent]
final class ListDossiers extends ListRecords
{
    protected static string $resource = ActionedDossierResource::class;

    public function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
