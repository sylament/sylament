<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class RegisteredPostResource extends Resource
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

    public function getRelations(): array
    {
        return [
            'tags' => RegisteredTagsRelationManager::class,
        ];
    }

    public function getPages(): array
    {
        return [
            'index' => ListRegisteredPosts::route('/'),
            'edit' => EditRegisteredPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListRegisteredPosts extends ListRecords
{
    protected static string $resource = RegisteredPostResource::class;
}

#[AsLiveComponent]
final class EditRegisteredPost extends EditRecord
{
    protected static string $resource = RegisteredPostResource::class;
}

#[AsLiveComponent]
final class RegisteredTagsRelationManager extends RelationManager
{
    protected static string $relationship = 'tags';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
            ]);
    }
}

return RegisteredPostResource::class;
