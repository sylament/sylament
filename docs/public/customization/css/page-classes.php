<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Ledger extends Page
{
    public function getPageClasses(): array
    {
        return ['app-ledger-page'];
    }
}

return Ledger::class;
