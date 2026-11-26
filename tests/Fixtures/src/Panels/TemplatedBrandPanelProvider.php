<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Support\Twig\Template;
use Sylament\Tests\Fixtures\Panels\Pages\NotesPage;
use Sylament\Tests\Fixtures\Support\RenderCount;

use function Sylament\Support\template;

/**
 * A panel whose brand logo is one template, built once with the panel, that prints how often it
 * has rendered, and whose dark-mode logo is a template a closure builds from the panel's brand
 * name, over one plain page.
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
            ->darkModeBrandLogo(static fn (Panel $panel): Template => template('@Fixtures/panels/templated-dark-brand-logo.html.twig', ['name' => $panel->getBrandName()]))
            ->pages([NotesPage::class]);
    }
}
