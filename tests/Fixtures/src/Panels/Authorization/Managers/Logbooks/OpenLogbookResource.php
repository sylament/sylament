<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers\Logbooks;

use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\ClosedFoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\FoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\ForwardedFoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\GuardedFoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\SealingFoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\UnguardedFoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Logbooks, which the logbook voter answers `update` alone on, whose edit page opens to anyone and embeds six managers
 * of their folios, each gated another way.
 */
final class OpenLogbookResource extends TitledResource
{
    protected static ?string $recordClass = Logbook::class;

    protected static ?string $slug = 'logbooks';

    public function getPages(): array
    {
        return [
            'index' => ListLogbooks::route('/'),
            'edit' => EditLogbook::route('/{record}/edit'),
        ];
    }

    public function getRelations(): array
    {
        return [
            'folios' => FoliosRelationManager::class,
            'forwarded' => ForwardedFoliosRelationManager::class,
            'unguarded' => UnguardedFoliosRelationManager::class,
            'guarded' => GuardedFoliosRelationManager::class,
            'sealing' => SealingFoliosRelationManager::class,
            'closed' => ClosedFoliosRelationManager::class,
        ];
    }
}
