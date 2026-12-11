<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Staff extends Page
{
    protected static ?string $title = 'Staff';

    protected ?string $heading = 'Staff directory';

    protected ?string $subheading = 'Everyone who works here.';
}

return Staff::class;
