<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use BackedEnum;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Support\Enums\IconPosition;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Twig\Markup;

final class TabIconPostResource extends Resource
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
            'tags' => TabIconTagsRelationManager::class,
            'sections' => TabIconSectionsRelationManager::class,
        ];
    }

    public function getPages(): array
    {
        return [
            'index' => ListTabIconPosts::route('/'),
            'edit' => EditTabIconPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListTabIconPosts extends ListRecords
{
    protected static string $resource = TabIconPostResource::class;
}

#[AsLiveComponent]
final class EditTabIconPost extends EditRecord
{
    protected static string $resource = TabIconPostResource::class;
}

#[AsLiveComponent]
final class TabIconTagsRelationManager extends RelationManager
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
final class TabIconSectionsRelationManager extends RelationManager
{
    protected static string $relationship = 'sections';

    protected static string|BackedEnum|null $icon = 'heroicons:document-text';

    protected static IconPosition $iconPosition = IconPosition::After;

    protected static ?string $badge = 'New';

    protected static ?string $badgeColor = 'warning';

    protected static string|Markup|null $badgeTooltip = 'Added this week';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('heading'),
            ]);
    }
}

return TabIconPostResource::class;
