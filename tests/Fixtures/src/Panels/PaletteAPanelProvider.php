<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Support\Colors\Color;
use Sylament\Tests\Fixtures\Panels\Pages\PalettePage;
use Twig\Markup;

/**
 * A panel whose primary is Yellow and whose {@see self::ALIAS} icon is the medium star, serving the palette page; two
 * aliases no page reads name an icon by enum case and inline as markup, for the icon lock's finder.
 */
final class PaletteAPanelProvider extends PanelProvider
{
    public const string ALIAS = 'palette.mark';

    public const string INLINE_ICON = '<svg data-palette-inline></svg>';

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('palette-a')
            ->path('palette-a')
            ->colors(['primary' => Color::Yellow])
            ->icons([
                self::ALIAS => 'support:star-md',
                'palette.enum' => PaletteIcon::Heart,
                'palette.inline' => new Markup(self::INLINE_ICON, 'UTF-8'),
            ])
            ->pages([PalettePage::class]);
    }
}
