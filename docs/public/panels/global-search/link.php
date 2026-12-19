<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Panels\Resources\Resource;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class SearchLinkPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static ?string $recordTitleAttribute = 'title';

    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {}

    public function getGlobalSearchResultUrl(object $record): ?string
    {
        if (! $this->canView($record)) {
            return null;
        }

        /** @var Post $record */
        return $this->urlGenerator->generate('app_post_show', [
            'id' => $record->id,
        ]);
    }
}

return SearchLinkPostResource::class;
