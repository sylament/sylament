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

final class ManagerTitledPostResource extends Resource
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
            'tags' => ManagerTitledTagsRelationManager::class,
        ];
    }

    public function getPages(): array
    {
        return [
            'index' => ListManagerTitledPosts::route('/'),
            'edit' => EditManagerTitledPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListManagerTitledPosts extends ListRecords
{
    protected static string $resource = ManagerTitledPostResource::class;
}

#[AsLiveComponent]
final class EditManagerTitledPost extends EditRecord
{
    protected static string $resource = ManagerTitledPostResource::class;
}

#[AsLiveComponent]
final class ManagerTitledTagsRelationManager extends RelationManager
{
    protected static string $relationship = 'tags';

    protected static ?string $title = 'Topics';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
            ]);
    }
}

return ManagerTitledPostResource::class;
