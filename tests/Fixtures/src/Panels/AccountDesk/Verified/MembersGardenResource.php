<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\Resources\Resource;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Garden;

/**
 * A resource that asks for a verified address as its panel does, and whose title turns the global search on.
 */
final class MembersGardenResource extends Resource
{
    protected static ?string $recordClass = Garden::class;

    protected static ?string $slug = 'members-gardens';

    protected static ?string $recordTitleAttribute = 'name';

    public function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')]);
    }

    public function getPages(): array
    {
        return ['index' => ListMembersGardens::route('/')];
    }
}
