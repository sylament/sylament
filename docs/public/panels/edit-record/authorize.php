<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class ArchivingPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    public function getPages(): array
    {
        return [
            'index' => ListArchivingPosts::route('/'),
            'edit' => EditArchivingPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListArchivingPosts extends ListRecords
{
    protected static string $resource = ArchivingPostResource::class;
}

#[AsLiveComponent]
final class EditArchivingPost extends EditRecord
{
    protected static string $resource = ArchivingPostResource::class;

    protected function authorizeAccess(): void
    {
        parent::authorizeAccess();

        $post = $this->getRecord();

        if ($post instanceof Post && $post->getStatus() === 'archived') {
            throw new AccessDeniedException();
        }
    }
}

return ArchivingPostResource::class;
