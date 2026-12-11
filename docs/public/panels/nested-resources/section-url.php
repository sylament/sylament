<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Post;
use App\Entity\PostSection;
use App\Sylament\Resources\PostSections\PostSectionResource;

final readonly class SectionLinks
{
    public function __construct(
        private PostSectionResource $sections,
    ) {}

    public function editUrl(Post $post, PostSection $section): string
    {
        return $this->sections->getUrl('edit', [
            'post' => $post,
            'record' => $section,
        ]);
    }
}

return SectionLinks::class;
