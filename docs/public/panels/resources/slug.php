<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class SlugPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static ?string $slug = 'articles';

    public function getPages(): array
    {
        return [
            'index' => ListSlugPosts::route('/'),
        ];
    }
}

#[AsLiveComponent]
final class ListSlugPosts extends ListRecords
{
    protected static string $resource = SlugPostResource::class;
}

return SlugPostResource::class;
