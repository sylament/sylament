<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class DeniedWithoutVoterPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static bool $shouldCheckPolicyExistence = false;

    public function getPages(): array
    {
        return [
            'index' => ListDeniedWithoutVoterPosts::route('/'),
        ];
    }
}

#[AsLiveComponent]
final class ListDeniedWithoutVoterPosts extends ListRecords
{
    protected static string $resource = DeniedWithoutVoterPostResource::class;
}

return DeniedWithoutVoterPostResource::class;
