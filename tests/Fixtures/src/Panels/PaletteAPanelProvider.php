<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Support\Colors\Color;
use Sylament\Tests\Fixtures\Panels\Pages\PalettePage;

/**
 * A panel whose primary is Yellow and whose {@see self::ALIAS} icon is the medium star, serving the palette page.
 */
final class PaletteAPanelProvider extends PanelProvider
{
    public const string ALIAS = 'palette.mark';

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('palette-a')
            ->path('palette-a')
            ->colors(['primary' => Color::Yellow])
            ->icons([self::ALIAS => 'support:star-md'])
            ->pages([PalettePage::class]);
    }
}
