<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class MagazinePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('magazine')
            ->path('magazine')
            ->font('Lora');
    }
}

return MagazinePanelProvider::class;
