<?php

declare(strict_types=1);

use Sylament\Support\Components\ViewComponent;

it('renders a hook and answers whether one renders, with scopes and data, in a partial rendered from PHP', function (): void {
    $page = $this->renderViewComponent(new class extends ViewComponent {
        protected string $template = '@Fixtures/support/render-hook.html.twig';
    });

    expect($page)->toContainElement('.fixture-render-hook p.fixture-data', '{"data":{"name":"Ada"},"scopes":["fixture-scope-a"]}')
        ->and($page)->toContainElement('p.fixture-has', 'has scoped')
        ->and($page->filter('p.fixture-has')->count())->toBe(1);
});
