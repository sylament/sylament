<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Pages\AttributedSignInPage;
use Sylament\Tests\Fixtures\Panels\Pages\HtmlClassPage;

/**
 * A panel that forces dark mode, with a page that puts a class of its own on `<html>` and a simple page.
 */
final class ForcedDarkPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('dark-forced')
            ->path('dark-forced')
            ->darkMode(isForced: true)
            ->pages([HtmlClassPage::class, AttributedSignInPage::class]);
    }
}
