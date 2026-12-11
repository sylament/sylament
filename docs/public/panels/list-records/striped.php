<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class StripedPostResource extends Resource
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
            'index' => ListStripedPosts::route('/'),
        ];
    }
}

#[AsLiveComponent]
final class ListStripedPosts extends ListRecords
{
    protected static string $resource = StripedPostResource::class;

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->striped();
    }
}

return StripedPostResource::class;
