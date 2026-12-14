<?php

declare(strict_types=1);

namespace App\Panels;

use App\Sylament\Pages\Settings;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class ClientsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('clients')
            ->domain('clients.example.com')
            ->pages([
                Settings::class,
            ]);
    }
}

return ClientsPanelProvider::class;
