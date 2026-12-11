<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class SearchLimitPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static int $globalSearchResultsLimit = 2;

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
            'index' => ListSearchLimitPosts::route('/'),
        ];
    }
}

#[AsLiveComponent]
final class ListSearchLimitPosts extends ListRecords
{
    protected static string $resource = SearchLimitPostResource::class;
}

return SearchLimitPostResource::class;
