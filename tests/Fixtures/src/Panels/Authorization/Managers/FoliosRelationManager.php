<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers;

use Sylament\Actions\DeleteBulkAction;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * An owner's folios with no resource speaking for them, so its gate asks `viewAny` on the folio class, with a note of
 * the application's own whose `onUpdated` hook records `updatedNote` in the {@see HookLog}, and a bulk delete that
 * authorizes its rows one by one.
 */
#[AsLiveComponent]
final class FoliosRelationManager extends RelationManager
{
    #[LiveProp(writable: true, onUpdated: 'updatedNote')]
    public ?string $note = null;

    protected static string $relationship = 'folios';

    private HookLog $hookLog;

    #[Required]
    public function setHookLog(HookLog $hookLog): void
    {
        $this->hookLog = $hookLog;
    }

    public function updatedNote(): void
    {
        $this->hookLog->record('updatedNote');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title'),
            ])
            ->toolbarActions([DeleteBulkAction::make()->authorizeIndividualRecords()]);
    }
}
