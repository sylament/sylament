<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use App\Entity\Tag;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class SearchSortPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $globalSearchSort = 1;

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
            'index' => ListSearchSortPosts::route('/'),
        ];
    }
}

final class SearchSortTagResource extends Resource
{
    protected static ?string $recordClass = Tag::class;

    protected static ?string $recordTitleAttribute = 'name';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
            ]);
    }

    public function getPages(): array
    {
        return [
            'index' => ListSearchSortTags::route('/'),
        ];
    }
}

#[AsLiveComponent]
final class ListSearchSortPosts extends ListRecords
{
    protected static string $resource = SearchSortPostResource::class;
}

#[AsLiveComponent]
final class ListSearchSortTags extends ListRecords
{
    protected static string $resource = SearchSortTagResource::class;
}

return SearchSortPostResource::class;
