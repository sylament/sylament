<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class SearchCaseInsensitivePostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?bool $isGlobalSearchForcedCaseInsensitive = true;

    public function getPages(): array
    {
        return [
            'index' => ListSearchCaseInsensitivePosts::route('/'),
        ];
    }
}

#[AsLiveComponent]
final class ListSearchCaseInsensitivePosts extends ListRecords
{
    protected static string $resource = SearchCaseInsensitivePostResource::class;
}

return SearchCaseInsensitivePostResource::class;
