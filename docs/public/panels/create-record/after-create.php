<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts\Pages;

use App\Entity\Post;
use App\Sylament\Resources\Posts\PostResource;
use Psr\Log\LoggerInterface;
use Sylament\Panels\Resources\Pages\CreateRecord;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class CreateLoggedPost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    public function __construct(
        private readonly LoggerInterface $logger,
    ) {}

    protected function afterCreate(): void
    {
        $post = $this->getRecord();

        assert($post instanceof Post);

        $this->logger->info('Post created.', [
            'title' => $post->getTitle(),
        ]);
    }
}

return CreateLoggedPost::class;
