<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class ReviewBadgePostResource extends Resource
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
            'index' => ListReviewBadgePosts::route('/'),
        ];
    }

    public function getNavigationBadge(): string
    {
        return (string) $this->getRecordQuery()
            ->select('COUNT(record.id)')
            ->andWhere('record.status = :status')
            ->setParameter('status', 'in_review')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getNavigationBadgeColor(): string
    {
        return 'warning';
    }
}

#[AsLiveComponent]
final class ListReviewBadgePosts extends ListRecords
{
    protected static string $resource = ReviewBadgePostResource::class;
}

return ReviewBadgePostResource::class;
