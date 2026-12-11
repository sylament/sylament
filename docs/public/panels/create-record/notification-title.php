<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts\Pages;

use App\Sylament\Resources\Posts\PostResource;
use Sylament\Panels\Resources\Pages\CreateRecord;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class CreateAnnouncedPost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    protected function getCreatedNotificationTitle(): string
    {
        return 'Post created';
    }
}

return CreateAnnouncedPost::class;
