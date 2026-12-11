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

final class TabBadgePostResource extends Resource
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
            'tags' => TabBadgeTagsRelationManager::class,
            'sections' => TabBadgeSectionsRelationManager::class,
        ];
    }

    public function getPages(): array
    {
        return [
            'index' => ListTabBadgePosts::route('/'),
            'edit' => EditTabBadgePost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListTabBadgePosts extends ListRecords
{
    protected static string $resource = TabBadgePostResource::class;
}

#[AsLiveComponent]
final class EditTabBadgePost extends EditRecord
{
    protected static string $resource = TabBadgePostResource::class;
}

#[AsLiveComponent]
final class TabBadgeTagsRelationManager extends RelationManager
{
    protected static string $relationship = 'tags';

    public static function getBadge(
        object $ownerRecord,
        string $pageClass,
    ): ?string {
        return $ownerRecord instanceof Post
            ? (string) $ownerRecord->getTags()->count()
            : null;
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
final class TabBadgeSectionsRelationManager extends RelationManager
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

return TabBadgePostResource::class;
