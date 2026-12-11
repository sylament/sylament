<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Inbox extends Page
{
    protected static ?int $navigationSort = 1;
}

#[AsLiveComponent]
final class Sent extends Page
{
    protected static ?int $navigationSort = 2;
}

#[AsLiveComponent]
final class Archive extends Page
{
    protected static ?int $navigationSort = 3;
}

return Archive::class;
