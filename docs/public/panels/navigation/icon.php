<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use BackedEnum;
use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Invoices extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicons:document-text';
}

return Invoices::class;
