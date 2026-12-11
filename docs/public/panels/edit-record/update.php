<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts\Pages;

use App\Entity\Post;
use App\Sylament\Resources\Posts\PostResource;
use Sylament\Panels\Resources\Pages\EditRecord;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class EditReviewedPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function handleRecordUpdate(object $record): object
    {
        /** @var Post $post */
        $post = $record;

        if ($post->getStatus() === 'published') {
            $post->setStatus('in_review');
        }

        return parent::handleRecordUpdate($record);
    }
}

return EditReviewedPost::class;
