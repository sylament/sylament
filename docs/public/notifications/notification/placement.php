<?php

declare(strict_types=1);

namespace App\Sylament;

use Sylament\Notifications\Twig\Components\Notifications;
use Sylament\Support\Contracts\ConfiguresDefaults;
use Sylament\Support\Enums\Alignment;
use Sylament\Support\Enums\VerticalAlignment;

final class NotificationPlacement implements ConfiguresDefaults
{
    public function configureDefaults(): void
    {
        Notifications::alignment(Alignment::Left);
        Notifications::verticalAlignment(VerticalAlignment::End);
    }
}

return NotificationPlacement::class;
