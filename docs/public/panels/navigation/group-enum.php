<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use App\Enum\NavigationSection;
use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use UnitEnum;

#[AsLiveComponent]
final class Comments extends Page
{
    protected static string|UnitEnum|null $navigationGroup = NavigationSection::Blog;
}

#[AsLiveComponent]
final class Orders extends Page
{
    protected static string|UnitEnum|null $navigationGroup = NavigationSection::Shop;
}

return Comments::class;
