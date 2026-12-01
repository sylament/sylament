<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources;

use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\Pages\ListLedgers;

/**
 * A resource a panel finds under the namespace it discovers, with a list page that routes.
 */
final class LedgerResource extends Resource
{
    protected static ?string $recordClass = Article::class;

    protected static ?string $recordTitleAttribute = 'title';

    public function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('title')]);
    }

    public function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('title')]);
    }

    public function getPages(): array
    {
        return ['index' => ListLedgers::route('/')];
    }
}
