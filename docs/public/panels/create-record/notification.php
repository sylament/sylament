<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts\Pages;

use App\Sylament\Resources\Posts\PostResource;
use Sylament\Notifications\Notification;
use Sylament\Panels\Resources\Pages\CreateRecord;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

use function Symfony\Component\Translation\t;

#[AsLiveComponent]
final class CreateDetailedPost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    protected function getCreatedNotification(): Notification
    {
        return Notification::make()
            ->success()
            ->title(t('Post created'))
            ->body(t('The post is a draft until you publish it.'));
    }
}

return CreateDetailedPost::class;
