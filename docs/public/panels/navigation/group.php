<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use UnitEnum;

#[AsLiveComponent]
final class Drafts extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Publishing';
}

#[AsLiveComponent]
final class Scheduled extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Publishing';
}

#[AsLiveComponent]
final class Analytics extends Page {}

return Drafts::class;
