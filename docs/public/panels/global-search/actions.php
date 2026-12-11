<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Actions\Action;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class SearchActionsPostResource extends Resource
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
            'index' => ListSearchActionsPosts::route('/'),
        ];
    }

    public function getGlobalSearchResultActions(object $record): array
    {
        /** @var Post $record */
        return [
            Action::make('open')
                ->url('https://example.com/blog/' . $record->id),
        ];
    }
}

#[AsLiveComponent]
final class ListSearchActionsPosts extends ListRecords
{
    protected static string $resource = SearchActionsPostResource::class;
}

return SearchActionsPostResource::class;
