<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class RetitledPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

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
            'index' => ListRetitledPosts::route('/'),
        ];
    }
}

#[AsLiveComponent]
final class ListRetitledPosts extends ListRecords
{
    protected static string $resource = RetitledPostResource::class;

    protected static ?string $title = 'Articles';
}

return RetitledPostResource::class;
