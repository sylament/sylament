<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;

afterEach(function (): void {
    DocsKernel::restore();
});

it('serves each source root from a container of its own in one process', function (): void {
    $directory = WorkerDirectory::path() . '/website/docs-kernel';
    $roots = [];

    foreach (['first', 'second'] as $name) {
        DocsKernel::useSource("{$directory}/{$name}", []);
        $kernel = DocsKernel::served();
        $kernel->boot();

        try {
            $roots[] = $kernel->getContainer()->getParameter('sylament_docs.source_root');
        } finally {
            $kernel->shutdown();
        }
    }

    expect($roots)->toBe(["{$directory}/first/source", "{$directory}/second/source"]);
});
