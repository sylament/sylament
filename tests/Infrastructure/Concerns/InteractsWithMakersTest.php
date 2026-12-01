<?php

declare(strict_types=1);

use Composer\Autoload\ClassLoader;
use Sylament\Tests\TestCase;

it('restores the Composer map it changed, and nothing else', function (): void {
    $loader = array_first(ClassLoader::getRegisteredLoaders());
    $before = $loader->getPrefixesPsr4();

    $this->mapMakerNamespace();
    $this->mapMakerNamespace('Sylament\\Panels\\', static::makerProject() . '/panels');

    expect($loader->getPrefixesPsr4()['App\\'])->toBe([static::makerProject() . '/src'])
        ->and($loader->getPrefixesPsr4()['Sylament\\Panels\\'])->toBe([static::makerProject() . '/panels']);

    $this->unmapMakerNamespaces();

    expect($loader->getPrefixesPsr4()['Sylament\\Panels\\'])->toBe($before['Sylament\\Panels\\'])
        ->and($loader->getPrefixesPsr4()['App\\'] ?? [])->toBe([]);
});

it('fails the case when a maker left a file in the fixture project', function (): void {
    $this->mapMakerNamespace();
    $fingerprint = new ReflectionProperty(TestCase::class, 'fixtureTree');
    $fingerprint->setValue($this, [...($fingerprint->getValue($this) ?? []), '/planted.php' => '0:0']);

    expect(fn () => $this->unmapMakerNamespaces())->toThrow(LogicException::class, 'A maker wrote into tests/Fixtures');
});
