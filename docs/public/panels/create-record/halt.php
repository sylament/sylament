<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts\Pages;

use App\Sylament\Resources\Posts\PostResource;
use Sylament\Notifications\Notification;
use Sylament\Panels\Resources\Pages\CreateRecord;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class CreateGuardedPost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    protected function afterValidate(): void
    {
        $state = $this->getSchema('form')->getState();

        if ($state['featured'] && $state['status'] !== 'published') {
            Notification::make()
                ->title('A featured post must be published')
                ->danger()
                ->send();

            $this->halt();
        }
    }
}

return CreateGuardedPost::class;
