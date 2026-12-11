<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Actions\CreateAction;
use Sylament\Forms\Components\DateTimePicker;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\CreateRecord;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class PageKeysPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title'),
                DateTimePicker::make('publishedAt'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title'),
            ]);
    }

    public function getPages(): array
    {
        return [
            'index' => ListPageKeysPosts::route('/'),
            'create' => CreatePageKeysPost::route('/create'),
            'edit' => EditPageKeysPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListPageKeysPosts extends ListRecords
{
    protected static string $resource = PageKeysPostResource::class;

    public function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

#[AsLiveComponent]
final class CreatePageKeysPost extends CreateRecord
{
    protected static string $resource = PageKeysPostResource::class;
}

#[AsLiveComponent]
final class EditPageKeysPost extends EditRecord
{
    protected static string $resource = PageKeysPostResource::class;
}

return PageKeysPostResource::class;
