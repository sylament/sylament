<?php

declare(strict_types=1);

use Sylament\Support\Checks\Severity;
use Sylament\Support\Checks\SymfonyUxKeywordCheck;
use Sylament\Tests\Infrastructure\WorkerDirectory;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-keyword';
    $this->check = fn(array $keywords, array $symfony, string $package = 'acme/fake-plugin'): array => (function () use ($keywords, $symfony, $package): array {
        $this->dumpProjectFiles($this->project, ["vendor/{$package}/assets/package.json" => json_encode(['symfony' => $symfony], JSON_THROW_ON_ERROR)]);

        return $this::findings(new SymfonyUxKeywordCheck(), $this->project, [
            $package => ['type' => 'symfony-bundle', 'requires' => ['sylament/forms'], 'keywords' => $keywords],
        ]);
    })();
});

it("warns about a plugin that declares controllers or importmap entries without the symfony-ux keyword, which Flex then ignores", function (array $symfony): void {
    $findings = ($this->check)([], $symfony);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Warning)
        ->and($findings[0]->message)->toContain('acme/fake-plugin', '"symfony-ux" keyword', 'removes a controller you add by hand')
        ->and($findings[0]->fix)->toContain('"keywords": ["symfony-ux"]');
})->with([
    'controllers' => [['controllers' => ['ticker' => ['enabled' => true, 'fetch' => 'eager']]]],
    'importmap entries' => [['importmap' => ['left-pad' => '^1.3.0']]],
]);

it('finds nothing when the package carries the keyword or declares nothing', function (array $keywords, array $symfony): void {
    expect(($this->check)($keywords, $symfony))->toBe([]);
})->with([
    'the keyword' => [['symfony-ux'], ['controllers' => ['ticker' => ['enabled' => true, 'fetch' => 'eager']]]],
    'no declaration' => [[], []],
]);

it('also holds a Sylament package to the keyword, and no package outside Sylament and its plugins', function (): void {
    $this->dumpProjectFiles($this->project, ['vendor/sylament/forms/assets/package.json' => json_encode(['symfony' => ['importmap' => ['sortablejs' => '^1.15.7']]], JSON_THROW_ON_ERROR), 'vendor/acme/other/assets/package.json' => json_encode(['symfony' => ['importmap' => ['sortablejs' => '^1.15.7']]], JSON_THROW_ON_ERROR)]);

    $findings = $this::findings(new SymfonyUxKeywordCheck(), $this->project, [
        'sylament/forms' => ['type' => 'symfony-bundle', 'keywords' => []],
        'acme/other' => ['type' => 'symfony-bundle', 'keywords' => []],
    ]);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('sylament/forms');
});
