<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\OrderedFolios;

use Sylament\Actions\CreateAction;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Folio;
use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Folios laid out by position on a list page, with a create of a logbook, under a resource that demands a voter's
 * answer, so what no voter answers, `reorder` on a folio or `create` on a logbook, takes Symfony's denial, though its
 * `canReorder()` allows it.
 */
final class OrderedFolioResource extends TitledResource
{
    protected static ?string $recordClass = Folio::class;

    protected static ?string $slug = 'ordered-folios';

    protected static bool $shouldCheckPolicyExistence = false;

    public function canReorder(): bool
    {
        return true;
    }

    public function getPages(): array
    {
        return [
            'index' => ListFolios::route('/'),
        ];
    }

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->headerActions([
                CreateAction::make('createLogbook')->recordClass(Logbook::class),
            ])
            ->reorderable('position');
    }
}
