<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class NewsletterPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('newsletter')
            ->path('newsletter')
            ->importmap([
                'sylament',
                'newsletter',
            ]);
    }
}

return NewsletterPanelProvider::class;
