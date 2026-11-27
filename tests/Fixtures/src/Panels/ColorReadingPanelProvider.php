<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Support\Colors\ColorManager;
use Sylament\Support\Icons\IconManager;

/**
 * A panel whose `panel()` reads the primary shade 500 and the {@see PaletteAPanelProvider::ALIAS} icon while the registry builds,
 * and brands itself with what it read.
 */
final class ColorReadingPanelProvider extends PanelProvider
{
    public function __construct(
        private readonly ColorManager $colors,
        private readonly IconManager $icons,
    ) {
    }

    public function panel(Panel $panel): Panel
    {
        $icon = $this->icons->resolve(PaletteAPanelProvider::ALIAS);

        return $panel
            ->id('color-reading')
            ->path('color-reading')
            ->brandName(($this->colors->getColor('primary')[500] ?? 'none') . ' ' . (is_string($icon) ? $icon : 'none'));
    }
}
