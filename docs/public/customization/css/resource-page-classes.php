<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts\Pages;

use App\Sylament\Resources\Posts\PostResource;
use Sylament\Panels\Resources\Pages\EditRecord;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class EditStyledPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    public function getPageClasses(): array
    {
        return [
            ...parent::getPageClasses(),
            'app-post-editor',
        ];
    }
}

return EditStyledPost::class;
