<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts\Pages;

use App\Entity\Post;
use App\Sylament\Resources\Posts\PostResource;
use Sylament\Panels\Resources\Pages\CreateRecord;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class CreateReviewedPost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    protected function handleRecordCreation(object $record): object
    {
        assert($record instanceof Post);

        $record->setStatus('in_review');

        return parent::handleRecordCreation($record);
    }
}

return CreateReviewedPost::class;
