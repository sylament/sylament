<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers\UnguardedLogbooks;

use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\ShreddableFoliosRelationManager;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Logbooks whose resource skips authorization, so it allows whatever is asked of it, and whose folios are edited, each
 * with a delete in its edit's modal, by a manager on the edit page and on a manage-related page of their own.
 */
final class UnguardedLogbookResource extends TitledResource
{
    protected static ?string $recordClass = Logbook::class;

    protected static ?string $slug = 'unguarded-logbooks';

    protected static bool $shouldSkipAuthorization = true;

    public function getPages(): array
    {
        return [
            'index' => ListLogbooks::route('/'),
            'edit' => EditLogbook::route('/{record}/edit'),
            'folios' => ManageFolios::route('/{record}/folios'),
        ];
    }

    public function getRelations(): array
    {
        return [
            'shreddable' => ShreddableFoliosRelationManager::class,
        ];
    }
}
