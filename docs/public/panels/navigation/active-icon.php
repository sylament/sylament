<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use BackedEnum;
use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Schedule extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicons:calendar';

    protected static string|BackedEnum|null $activeNavigationIcon = 'heroicons:calendar-solid';
}

#[AsLiveComponent]
final class Contacts extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicons:user';
}

return Schedule::class;
