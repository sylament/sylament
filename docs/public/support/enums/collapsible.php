<?php

declare(strict_types=1);

namespace App\Enum;

use Sylament\Support\Contracts\Collapsible;

enum NavigationSection: string implements Collapsible
{
    case Blog = 'blog';
    case Shop = 'shop';
    case Settings = 'settings';

    public function isCollapsible(): bool
    {
        return true;
    }

    public function isCollapsed(): bool
    {
        return $this === self::Settings;
    }
}

return NavigationSection::class;
