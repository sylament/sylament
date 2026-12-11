<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\RelationManagers\RelationGroup;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Components\Tabs\Tab;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class GroupTabPostResource extends Resource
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
            'tags' => GroupTabTagsRelationManager::class,
            'content' => RelationGroup::make('Content', [
                GroupTabSectionsRelationManager::class,
            ])
                ->icon('heroicons:document-text')
                ->badge(
                    fn(Post $post): int => $post->getSections()->count(),
                )
                ->badgeColor('success')
                ->badgeTooltip('Sections of this post')
                ->tab(
                    fn(Tab $tab): Tab => $tab
                        ->badgeIcon('heroicons:check'),
                ),
        ];
    }

    public function getPages(): array
    {
        return [
            'index' => ListGroupTabPosts::route('/'),
            'edit' => EditGroupTabPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListGroupTabPosts extends ListRecords
{
    protected static string $resource = GroupTabPostResource::class;
}

#[AsLiveComponent]
final class EditGroupTabPost extends EditRecord
{
    protected static string $resource = GroupTabPostResource::class;
}

#[AsLiveComponent]
final class GroupTabTagsRelationManager extends RelationManager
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

#[AsLiveComponent]
final class GroupTabSectionsRelationManager extends RelationManager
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

return GroupTabPostResource::class;
