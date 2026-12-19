<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use App\Settings\SiteSettings;
use Sylament\Panels\Resources\Pages\CreateRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class DraftingPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    public function getPages(): array
    {
        return [
            'index' => ListDraftingPosts::route('/'),
            'create' => CreateDraftingPost::route('/create'),
        ];
    }
}

#[AsLiveComponent]
final class ListDraftingPosts extends ListRecords
{
    protected static string $resource = DraftingPostResource::class;
}

#[AsLiveComponent]
final class CreateDraftingPost extends CreateRecord
{
    protected static string $resource = DraftingPostResource::class;

    public function __construct(
        private readonly SiteSettings $settings,
    ) {}

    protected function authorizeAccess(): void
    {
        parent::authorizeAccess();

        if (($this->settings->values()['drafting_open'] ?? false) !== true) {
            throw new AccessDeniedException();
        }
    }
}

return DraftingPostResource::class;
