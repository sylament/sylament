<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class AuthorizationStrictPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('newsroom')
            ->path('newsroom')
            ->strictAuthorization();
    }
}

return AuthorizationStrictPanelProvider::class;
