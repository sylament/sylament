<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts\Pages;

use App\Sylament\Resources\Posts\PostResource;
use Sylament\Panels\Resources\Pages\EditRecord;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class EditUnfeaturedPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['featured'] = false;

        return $data;
    }
}

return EditUnfeaturedPost::class;
