<?php

declare(strict_types=1);

use Sylament\Infolists\Components\Entry;
use Sylament\Infolists\Components\ViewEntry;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Sylament\Tests\Fixtures\Infolists\Selectors;

it('maps @SylamentInfolists to the package templates with no twig path configured, so an entry finds its wrapper', function (): void {
    $paths = $this::getContainer()->get('twig.loader.native_filesystem')->getPaths('SylamentInfolists');

    expect(array_map(realpath(...), $paths))->toBe([dirname(__DIR__, 3) . '/packages/infolists/templates'])
        ->and($this->renderEntry(ViewEntry::make('id')->state('7')->template('@Fixtures/infolists/plain.html.twig'), new Cabinet()))
        ->toContainElement(Selectors::CONTENT, '7');
});

it('registers every entry, so make() builds each through the container', function (): void {
    $root = dirname(__DIR__, 3) . '/packages/infolists/src';
    $classes = [];

    foreach (glob("{$root}/Components/*.php") ?: [] as $path) {
        $classes[] = 'Sylament\Infolists\\' . str_replace('/', '\\', mb_substr($path, mb_strlen($root) + 1, -4));
    }

    expect($classes)->toContain(Entry::class, ViewEntry::class)
        ->and(array_values(array_filter($classes, fn(string $class): bool => !$this::getContainer()->has($class))))->toBe([]);
});
