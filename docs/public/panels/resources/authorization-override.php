<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class PublishedLockPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    public function canEdit(object $record): bool
    {
        return parent::canEdit($record)
            && $record instanceof Post
            && $record->getStatus() !== 'published';
    }

    public function getPages(): array
    {
        return [
            'index' => ListPublishedLockPosts::route('/'),
        ];
    }
}

#[AsLiveComponent]
final class ListPublishedLockPosts extends ListRecords
{
    protected static string $resource = PublishedLockPostResource::class;
}

return PublishedLockPostResource::class;
