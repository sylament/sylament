<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\FontProviders\GoogleFontProvider;
use Sylament\Panels\FontProviders\LocalFontProvider;
use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Support\Colors\Color;
use Sylament\Tests\Fixtures\Panels\Pages\NotesPage;

/**
 * A panel calling every head setter with a fixed value: a favicon, a compiled theme in place of Sylament's sheet, a
 * teal primary, a sans family from Bunny (the default provider for a custom family), a mono family from a local
 * stylesheet, a serif family from Google, a wider sidebar and a wider collapsed one, and the `sylament` and `extra`
 * entries; two pages, so a test compares its head across them.
 */
final class AppearancePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('panel-appearance')
            ->path('panel-appearance')
            ->favicon('/favicon-appearance.svg')
            ->theme('styles/panel-theme.css')
            ->colors(['primary' => Color::Teal])
            ->font('Lexend')
            ->monoFont('Fira Code', url: '/fonts/fira-code.css', provider: LocalFontProvider::class)
            ->serifFont('Lora', provider: GoogleFontProvider::class)
            ->sidebarWidth('20rem')
            ->collapsedSidebarWidth('5rem')
            ->importmap(['sylament', 'extra'])
            ->pages([Dashboard::class, NotesPage::class]);
    }
}
