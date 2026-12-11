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

final class SearchLeftOutPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static ?string $recordTitleAttribute = 'title';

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
            'index' => ListSearchLeftOutPosts::route('/'),
        ];
    }
}

final class SearchLeftOutTagResource extends Resource
{
    protected static ?string $recordClass = Tag::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $isGloballySearchable = false;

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
            'index' => ListSearchLeftOutTags::route('/'),
        ];
    }
}

#[AsLiveComponent]
final class ListSearchLeftOutPosts extends ListRecords
{
    protected static string $resource = SearchLeftOutPostResource::class;
}

#[AsLiveComponent]
final class ListSearchLeftOutTags extends ListRecords
{
    protected static string $resource = SearchLeftOutTagResource::class;
}

return SearchLeftOutPostResource::class;
