<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages;

use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\ManagedDossierResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A dossier's folios with no resource speaking for them, laid out by position, under a page that demands a voter's
 * answer, so an ability no voter answers on a folio takes Symfony's denial, `reorder` too, though its `canReorder()`
 * allows it.
 */
#[AsLiveComponent]
final class ManageGuardedFolios extends ManageRelatedRecords
{
    protected static string $resource = ManagedDossierResource::class;

    protected static string $relationship = 'folios';

    protected static bool $shouldCheckPolicyExistence = false;

    public function table(Table $table): Table
    {
        return $table
            ->columns([TextColumn::make('title')])
            ->reorderable('position');
    }

    protected function canReorder(): bool
    {
        return true;
    }
}
