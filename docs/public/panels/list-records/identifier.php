<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts\Pages;

use App\Sylament\Resources\Posts\PostResource;
use Sylament\Panels\Resources\Pages\ListRecords;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class ListIdentifiedPosts extends ListRecords
{
    protected static string $resource = PostResource::class;

    public function getTableQueryStringIdentifier(): string
    {
        return 'posts';
    }
}

return ListIdentifiedPosts::class;
