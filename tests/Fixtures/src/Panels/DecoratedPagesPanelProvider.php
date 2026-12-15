<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Tests\Fixtures\Panels\Pages\DecoratedTrellisJournalPage;
use Sylament\Tests\Fixtures\Panels\Pages\TrellisJournalPage;
use Symfony\Component\DependencyInjection\Attribute\When;

/**
 * The `decorated_components` environment's panel of a decorated page, registered by the class it decorates, with a page hook scoped to each of the two classes.
 */
#[When(env: 'decorated_components')]
final class DecoratedPagesPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('decorated-pages')
            ->path('decorated-pages')
            ->pages([
                TrellisJournalPage::class,
            ])
            ->renderHook(PanelsRenderHook::PAGE_START, static fn(): string => RenderHooksPanelProvider::marker('scoped to the original'), scopes: TrellisJournalPage::class)
            ->renderHook(PanelsRenderHook::PAGE_END, static fn(): string => RenderHooksPanelProvider::marker('scoped to the decorator'), scopes: DecoratedTrellisJournalPage::class);
    }
}
