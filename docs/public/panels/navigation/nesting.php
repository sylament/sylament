<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use BackedEnum;
use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use UnitEnum;

#[AsLiveComponent]
final class Articles extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicons:rectangle-stack';

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';
}

#[AsLiveComponent]
final class Revisions extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?string $navigationParentItem = Articles::class;
}

return Revisions::class;
