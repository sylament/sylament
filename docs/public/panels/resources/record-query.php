<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Doctrine\ORM\QueryBuilder;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class PublishedOnlyPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    public function getRecordQuery(): QueryBuilder
    {
        return parent::getRecordQuery()
            ->andWhere('record.status = :status')
            ->setParameter('status', 'published');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title'),
                TextColumn::make('status'),
            ]);
    }

    public function getPages(): array
    {
        return [
            'index' => ListPublishedOnlyPosts::route('/'),
        ];
    }
}

#[AsLiveComponent]
final class ListPublishedOnlyPosts extends ListRecords
{
    protected static string $resource = PublishedOnlyPostResource::class;
}

return PublishedOnlyPostResource::class;
