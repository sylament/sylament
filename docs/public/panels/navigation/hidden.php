<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Statements extends Page {}

#[AsLiveComponent]
final class Receipts extends Page
{
    protected static bool $shouldRegisterNavigation = false;
}

return Receipts::class;
