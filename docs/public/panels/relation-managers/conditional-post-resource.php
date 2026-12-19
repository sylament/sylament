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

final class ConditionalPostResource extends Resource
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
            'tags' => ConditionalTagsRelationManager::class,
            'sections' => ConditionalSectionsRelationManager::class,
        ];
    }

    public function getPages(): array
    {
        return [
            'index' => ListConditionalPosts::route('/'),
            'edit' => EditConditionalPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListConditionalPosts extends ListRecords
{
    protected static string $resource = ConditionalPostResource::class;
}

#[AsLiveComponent]
final class EditConditionalPost extends EditRecord
{
    protected static string $resource = ConditionalPostResource::class;
}

#[AsLiveComponent]
final class ConditionalTagsRelationManager extends RelationManager
{
    protected static string $relationship = 'tags';

    public function canViewForRecord(
        object $ownerRecord,
        string $pageClass,
    ): bool {
        return parent::canViewForRecord($ownerRecord, $pageClass)
            && $ownerRecord instanceof Post
            && $ownerRecord->getStatus() === 'draft';
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
            ]);
    }
}

#[AsLiveComponent]
final class ConditionalSectionsRelationManager extends RelationManager
{
    protected static string $relationship = 'sections';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('heading'),
            ]);
    }
}

return ConditionalPostResource::class;
