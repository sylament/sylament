<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Post;
use App\Sylament\Resources\Posts\PostResource;

final readonly class PostNotificationLinks
{
    public function __construct(
        private PostResource $postResource,
    ) {}

    public function editUrl(Post $post): string
    {
        return $this->postResource->getUrl('edit', ['record' => $post]);
    }

    public function listUrl(): string
    {
        return $this->postResource->getIndexUrl();
    }
}

return PostNotificationLinks::class;
