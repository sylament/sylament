<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class SearchWordsPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?bool $shouldSplitGlobalSearchTerms = false;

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
            'index' => ListSearchWordsPosts::route('/'),
        ];
    }
}

#[AsLiveComponent]
final class ListSearchWordsPosts extends ListRecords
{
    protected static string $resource = SearchWordsPostResource::class;
}

return SearchWordsPostResource::class;
