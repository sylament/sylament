<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use App\Entity\Tag;
use Sylament\Actions\EditAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class RelatedResourcePostResource extends Resource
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
            'tags' => RelatedResourceTagsRelationManager::class,
        ];
    }

    public function getPages(): array
    {
        return [
            'index' => ListRelatedResourcePosts::route('/'),
            'edit' => EditRelatedResourcePost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListRelatedResourcePosts extends ListRecords
{
    protected static string $resource = RelatedResourcePostResource::class;
}

#[AsLiveComponent]
final class EditRelatedResourcePost extends EditRecord
{
    protected static string $resource = RelatedResourcePostResource::class;
}

final class RelatedResourceTagResource extends Resource
{
    protected static ?string $recordClass = Tag::class;

    protected static ?string $recordTitleAttribute = 'name';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public function getPages(): array
    {
        return [
            'index' => ListRelatedResourceTags::route('/'),
            'edit' => EditRelatedResourceTag::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListRelatedResourceTags extends ListRecords
{
    protected static string $resource = RelatedResourceTagResource::class;
}

#[AsLiveComponent]
final class EditRelatedResourceTag extends EditRecord
{
    protected static string $resource = RelatedResourceTagResource::class;
}

#[AsLiveComponent]
final class RelatedResourceTagsRelationManager extends RelationManager
{
    protected static string $relationship = 'tags';

    protected static ?string $relatedResource = RelatedResourceTagResource::class;
}

return RelatedResourcePostResource::class;
