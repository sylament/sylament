<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\PostSection;
use App\Sylament\Resources\PostSections\PostSectionResource;

final readonly class GuessedSectionLinks
{
    public function __construct(
        private PostSectionResource $sections,
    ) {}

    public function editUrl(PostSection $section): string
    {
        return $this->sections->getUrl(
            'edit',
            ['record' => $section],
            shouldGuessMissingParameters: true,
        );
    }
}

return GuessedSectionLinks::class;
