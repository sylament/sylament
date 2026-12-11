<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Doctrine\ORM\QueryBuilder;
use SortDirection;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class SearchNewestPostResource extends Resource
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
            'index' => ListSearchNewestPosts::route('/'),
        ];
    }

    public function modifyGlobalSearchQuery(
        QueryBuilder $query,
        string $search,
    ): void {
        $query->orderBy('record.publishedAt', SortDirection::Descending);
    }
}

#[AsLiveComponent]
final class ListSearchNewestPosts extends ListRecords
{
    protected static string $resource = SearchNewestPostResource::class;
}

return SearchNewestPostResource::class;
