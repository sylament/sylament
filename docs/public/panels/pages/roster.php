<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use App\Directory\StaffDirectory;
use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Roster extends Page
{
    public function __construct(
        private readonly StaffDirectory $directory,
    ) {}

    public function getSubheading(): string
    {
        return sprintf(
            '%d people work here.',
            count($this->directory->all()),
        );
    }
}

return Roster::class;
