<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GateInstances;

use Sylament\Panels\Resources\Resource;
use Sylament\Tests\Fixtures\Entity\LarderBin;
use Sylament\Tests\Fixtures\Panels\GatedDesk\BinNotesRelationManager;

/**
 * A larder's bins, keyed by their code, nested under the storeroom's larders, whose edit page embeds the bin-notes
 * manager.
 */
final class StoreroomBinResource extends Resource
{
    protected static ?string $recordClass = LarderBin::class;

    protected static ?string $parentResource = StoreroomLarderResource::class;

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?string $slug = 'bins';

    public function getPages(): array
    {
        return [
            'edit' => EditStoreroomBin::route('/{record}/edit'),
        ];
    }

    public function getRelations(): array
    {
        return [
            'notes' => BinNotesRelationManager::class,
        ];
    }
}
