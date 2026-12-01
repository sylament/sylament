<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;

beforeEach(function (): void {
    DocsKernel::useSource(WorkerDirectory::path() . '/website/docs-panel-provider', [
        'panels/pages/notes.php' => (string) file_get_contents(dirname(__DIR__, 3) . '/docs/public/panels/pages/notes.php'),
    ]);
});

afterEach(function (): void {
    DocsKernel::restore();
});

it('gives the docs panel the head contract importmap', function (): void {
    $page = $this->visit('/docs-preview/notes');
    $document = $page->filter('script[type="importmap"]');
    $imports = json_decode($document->text(), true, flags: JSON_THROW_ON_ERROR)['imports'];
    $head = require dirname(__DIR__, 3) . '/apps/website/config/importmap.php';

    expect($document->count())->toBe(1)
        ->and($page->filter('script[type="module"]')->text())->toBe('import "/sylament/bootstrap.js";')
        ->and(array_intersect_key($imports, array_flip(['@hotwired/stimulus', '@symfony/ux-live-component', '@sylament/support'])))
        ->toBe(array_intersect_key($head, array_flip(['@hotwired/stimulus', '@symfony/ux-live-component', '@sylament/support'])));
});
