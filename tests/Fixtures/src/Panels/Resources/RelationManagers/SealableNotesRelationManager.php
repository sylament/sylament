<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\RelationManagers;

use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * A garden's rows, visible until the garden is named "Sealed", with a note of the application's own
 * whose `onUpdated` hook records `updatedNote` in the {@see HookLog}; its props hydrate in UX's
 * default order, the panel last of the three the access check reads, and its subclasses reorder them.
 */
#[AsLiveComponent]
class SealableNotesRelationManager extends RelationManager
{
    #[LiveProp(writable: true, onUpdated: 'updatedNote')]
    public ?string $note = null;

    protected static string $relationship = 'rows';

    private HookLog $hookLog;

    public static function canViewForRecord(object $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Garden && $ownerRecord->name !== 'Sealed';
    }

    #[Required]
    public function setHookLog(HookLog $hookLog): void
    {
        $this->hookLog = $hookLog;
    }

    public function updatedNote(): void
    {
        $this->hookLog->record('updatedNote');
    }
}
