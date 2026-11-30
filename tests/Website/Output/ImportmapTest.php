<?php

declare(strict_types=1);

use Sylament\Website\Output\Importmap;
use Symfony\Component\Finder\Finder;

it('maps every bare specifier the shipped dist imports', function (): void {
    $root = dirname(__DIR__, 3);
    $entries = new Importmap($root . '/sylament.com/compiler/config/importmap.php')->entries();
    $files = new Finder()->files()->in($root . '/packages/*/assets/dist')->name('*.js')->append([$root . '/vendor/symfony/ux-live-component/assets/dist/live_controller.js']);
    $unmapped = [];

    foreach ($files as $file) {
        foreach (Importmap::bareSpecifiersIn($file->getContents()) as $specifier) {
            if (! array_key_exists($specifier, $entries)) {
                $unmapped[] = "{$specifier} ({$file->getFilename()})";
            }
        }
    }

    expect($unmapped)->toBe([]);
});

it('reports a bare specifier the map lacks', function (): void {
    expect(Importmap::bareSpecifiersIn('import x from "left-pad";'))->toBe(['left-pad']);
});

it('reads every import form and skips relative and absolute ones', function (): void {
    $js = <<<'JS'
        import { a } from "@hotwired/stimulus";
        import "side-effect";
        export { b } from './local.js';
        const c = await import("lazy-lib");
        import d from "/sylament/bootstrap.js";
        import e from "https://cdn.example.com/e.js";
        JS;

    expect(Importmap::bareSpecifiersIn($js))->toBe(['@hotwired/stimulus', 'side-effect', 'lazy-lib']);
});
