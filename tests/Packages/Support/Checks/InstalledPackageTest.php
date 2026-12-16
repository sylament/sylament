<?php

declare(strict_types=1);

use Sylament\Support\Checks\InstalledPackage;
use Sylament\Tests\Infrastructure\WorkerDirectory;

it('knows a plugin as a Symfony bundle outside Sylament that requires a Sylament package', function (string $name, string $type, array $requires, bool $isSylament, bool $isPlugin): void {
    $package = new InstalledPackage($name, $type, '/vendor/x', requires: $requires);

    expect($package->isSylament())->toBe($isSylament)
        ->and($package->isPlugin())->toBe($isPlugin);
})->with([
    'a Sylament package' => ['sylament/forms', 'symfony-bundle', ['sylament/support'], true, false],
    'a plugin' => ['acme/fake-plugin', 'symfony-bundle', ['symfony/console', 'sylament/forms'], false, true],
    'a library that requires Sylament' => ['acme/library', 'library', ['sylament/forms'], false, false],
    'a bundle that requires none' => ['acme/other', 'symfony-bundle', ['symfony/console'], false, false],
]);

it('finds the package.json where Flex looks for it, in the order Flex looks', function (): void {
    $directory = WorkerDirectory::path() . '/storage/installed-package';
    $package = new InstalledPackage('acme/fake-plugin', 'symfony-bundle', $directory);

    expect($package->findPackageJson())->toBeNull();

    foreach (['src/Resources/assets', 'Resources/assets', 'assets'] as $location) {
        $this->dumpProjectFiles($directory, ["{$location}/package.json" => '{}']);

        expect($package->findPackageJson())->toBe("{$directory}/{$location}/package.json");
    }
});
