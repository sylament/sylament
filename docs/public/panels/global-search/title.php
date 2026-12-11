<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class SearchTitlePostResource extends Resource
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
            'index' => ListSearchTitlePosts::route('/'),
        ];
    }

    public function getGlobalSearchResultTitle(object $record): string
    {
        /** @var Post $record */
        return sprintf(
            '%s (%s)',
            $record->getTitle(),
            $record->getPublishedAt()->format('Y'),
        );
    }
}

#[AsLiveComponent]
final class ListSearchTitlePosts extends ListRecords
{
    protected static string $resource = SearchTitlePostResource::class;
}

return SearchTitlePostResource::class;
