<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources;

use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Get;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditCabinet;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListCabinets;

/**
 * Cabinets, whose form asks for a code and a note where the kind before them is steel.
 */
final class CabinetResource extends Resource
{
    protected static ?string $recordClass = Cabinet::class;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('details.kind'),
            Section::make()->components(static fn(Get $get): array => $get('details.kind') === 'steel'
                ? [TextInput::make('details.code'), TextInput::make('details.note')]
                : []),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table;
    }

    public function getPages(): array
    {
        return [
            'index' => ListCabinets::route('/'),
            'edit' => EditCabinet::route('/{record}/edit'),
        ];
    }
}
