<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use App\Feed\ReleaseFeed;
use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Changelog extends Page
{
    protected string $template = 'sylament/pages/changelog.html.twig';

    public function __construct(
        private readonly ReleaseFeed $feed,
    ) {}

    /**
     * @return list<array{version: string, name: string, releasedAt: string}>
     */
    public function getReleases(): array
    {
        return $this->feed->fetch(
            search: null,
            sortColumn: 'releasedAt',
            sortDirection: 'desc',
        );
    }
}

return Changelog::class;
