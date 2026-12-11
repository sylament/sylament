<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Twig\Markup;

#[AsLiveComponent]
final class Insights extends Page
{
    protected static string|Markup|null $navigationBadgeTooltip = 'Added this month';

    public static function getNavigationBadge(): string
    {
        return 'New';
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'success';
    }
}

return Insights::class;
