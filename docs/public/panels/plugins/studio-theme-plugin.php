<?php

declare(strict_types=1);

namespace Acme\StudioTheme;

use Sylament\Panels\Panel;
use Sylament\Panels\Plugin;
use Sylament\Support\Assets\Css;
use Sylament\Support\Colors\Color;

final class StudioThemePlugin extends Plugin
{
    public function getId(): string
    {
        return 'studio-theme';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->colors([
                'primary' => Color::Teal,
            ])
            ->font('Lora')
            ->assets(
                [
                    Css::make('theme', '@acme/studio-theme/theme.css'),
                ],
                'acme/studio-theme',
            );
    }
}

return StudioThemePlugin::class;
