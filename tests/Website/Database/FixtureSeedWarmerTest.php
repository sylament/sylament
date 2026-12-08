<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Database\FixtureSeedWarmer;
use Symfony\Component\Process\Process;

beforeEach(function (): void {
    $this->directory = WorkerDirectory::path() . '/website/fixture-seed-warmer';

    DocsKernel::useSource($this->directory, []);
});

afterEach(function (): void {
    DocsKernel::restore();
});

it('writes the same seed on every warm-up', function (): void {
    $warmer = $this::getContainer()->get(FixtureSeedWarmer::class);

    $warmer->warmUp("{$this->directory}/first");
    $warmer->warmUp("{$this->directory}/second");

    expect(file_get_contents("{$this->directory}/first/" . FixtureSeedWarmer::FILE))
        ->toBe(file_get_contents("{$this->directory}/second/" . FixtureSeedWarmer::FILE));
});

it('records the schema, the seed and the mapped tables', function (): void {
    $this::getContainer()->get(FixtureSeedWarmer::class)->warmUp("{$this->directory}/warmed");

    $fixtures = require "{$this->directory}/warmed/" . FixtureSeedWarmer::FILE;

    expect($fixtures['tables'])->toBe(['Author', 'Post', 'Tag', 'post_tag'])
        ->and($fixtures['schema'])->not->toBeEmpty()->each->toStartWith('CREATE ');

    $inserts = array_count_values(array_map(
        static fn(array $write): string => preg_match('/^INSERT INTO (\w+) /', $write[0], $match) === 1 ? $match[1] : $write[0],
        $fixtures['seed'],
    ));

    expect($inserts)->toBe(['Author' => 4, 'Tag' => 5, 'Post' => 12, 'post_tag' => 22]);
});

it("warms beside Doctrine's metadata warmer in the image's warm-up", function (): void {
    $source = (string) realpath("{$this->directory}/source");

    // The image's step: `prod` without debug on a fresh var directory, and no `APP_SECRET`.
    $process = new Process([PHP_BINARY, 'apps/website/bin/docs', 'cache:warmup', '--env=prod'], dirname(__DIR__, 3), [
        'SYLAMENT_DOCS_SOURCE' => $source,
        'SYLAMENT_DOCS_VAR' => "{$this->directory}/served-var",
        'APP_ENV' => false,
        'XDEBUG_MODE' => 'off',
    ]);
    $process->setTimeout(300);
    $process->run();

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput() . $process->getOutput())
        ->and("{$this->directory}/served-var/cache/prod/" . hash('xxh3', $source) . '/' . FixtureSeedWarmer::FILE)->toBeFile();
});
