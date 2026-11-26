<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Pages\NotesPage;
use Sylament\Tests\Fixtures\Support\RenderCount;

use function Sylament\Support\template;

/**
 * A panel whose brand logo is one template, built once with the panel, that prints how often it
 * has rendered, over one plain page.
 */
final class TemplatedBrandPanelProvider extends PanelProvider
{
    public function __construct(
        private readonly RenderCount $count,
    ) {
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('templated-brand')
            ->path('templated-brand')
            ->brandName('Acme')
            ->brandLogo(template('@Fixtures/panels/templated-brand-logo.html.twig', ['count' => $this->count]))
            ->pages([NotesPage::class]);
    }
}
