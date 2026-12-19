<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources;

use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Folio;

/**
 * Folios whose resource refuses to edit a folio titled "Sealed" on top of the voters' answer, and lays its folios out
 * by position with reordering refused, so a relationship table speaking through it answers both.
 */
final class SealingFolioResource extends TitledResource
{
    public const string SEALED = 'Sealed';

    protected static ?string $recordClass = Folio::class;

    public function canEdit(object $record): bool
    {
        return $record instanceof Folio && $record->title !== self::SEALED && parent::canEdit($record);
    }

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->reorderable('position')
            ->authorizeReorder(false);
    }
}
