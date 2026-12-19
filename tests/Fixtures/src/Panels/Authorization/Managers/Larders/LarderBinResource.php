<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers\Larders;

use Sylament\Panels\Resources\Resource;
use Sylament\Tests\Fixtures\Entity\LarderBin;
use Sylament\Tests\Fixtures\Panels\GatedDesk\BinNotesRelationManager;

/**
 * A larder's bins, keyed by their code, nested under the sealable larders, whose edit page embeds the bin-notes
 * manager.
 */
final class LarderBinResource extends Resource
{
    protected static ?string $recordClass = LarderBin::class;

    protected static ?string $parentResource = SealableLarderResource::class;

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?string $slug = 'bins';

    public function getPages(): array
    {
        return [
            'edit' => EditLarderBin::route('/{record}/edit'),
        ];
    }

    public function getRelations(): array
    {
        return [
            'notes' => BinNotesRelationManager::class,
        ];
    }
}
