<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Actions\DeleteAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class DeleteHeaderPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static ?string $recordTitleAttribute = 'title';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title'),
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
            'index' => ListDeleteHeaderPosts::route('/'),
            'edit' => EditDeleteHeaderPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListDeleteHeaderPosts extends ListRecords
{
    protected static string $resource = DeleteHeaderPostResource::class;
}

#[AsLiveComponent]
final class EditDeleteHeaderPost extends EditRecord
{
    protected static string $resource = DeleteHeaderPostResource::class;

    public function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

return DeleteHeaderPostResource::class;
