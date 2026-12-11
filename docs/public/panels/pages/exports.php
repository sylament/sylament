<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Actions\Action;
use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Exports extends Page
{
    public function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->successNotificationTitle('Export started'),
        ];
    }
}

return Exports::class;
