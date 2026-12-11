<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class SalesReport extends Page
{
    protected static ?string $title = 'Quarterly sales report';

    protected static ?string $navigationLabel = 'Sales';
}

return SalesReport::class;
