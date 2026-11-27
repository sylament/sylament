<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Support\Colors\Color;
use Sylament\Tests\Fixtures\Panels\Pages\PalettePage;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * A panel serving the palette page whose colours and icons are each set twice: Lime and a `brand` colour, then a closure answering
 * Indigo for primary, or Teal when the main request asks `?tint=teal`; the small star, then the large one, for {@see PaletteAPanelProvider::ALIAS}.
 */
final class PaletteBPanelProvider extends PanelProvider
{
    public function __construct(
        private readonly RequestStack $requests,
    ) {
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('palette-b')
            ->path('palette-b')
            ->colors(['primary' => Color::Lime, 'brand' => '#7c3aed'])
            ->colors(fn (): array => ['primary' => $this->requests->getMainRequest()?->query->get('tint') === 'teal' ? Color::Teal : Color::Indigo])
            ->icons([PaletteAPanelProvider::ALIAS => 'support:star'])
            ->icons([PaletteAPanelProvider::ALIAS => 'support:star-lg'])
            ->pages([PalettePage::class]);
    }
}
