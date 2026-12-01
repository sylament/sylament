<?php

declare(strict_types=1);

use Sylament\Panels\DependencyInjection\Compiler\ResourcePass;
use Sylament\Panels\DependencyInjection\DiscoverableComponents;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\Archive\ShelfResource;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\BaseResource;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\HiddenResource;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\LedgerResource;
use Sylament\Tests\Fixtures\Panels\Resources\ArticleResource;
use Sylament\Tests\Fixtures\Panels\Resources\BareResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Dumper\PhpDumper;

it('collects every concrete resource tagged as one into the registry, by class', function (): void {
    $container = new ContainerBuilder();
    $container->register(ResourceRegistry::class, ResourceRegistry::class)->setPublic(true);
    $container->register('a_resource', ArticleResource::class)->addTag('sylament.panels.resource');
    $container->register('an_abstract_definition', BareResource::class)->setAbstract(true)->addTag('sylament.panels.resource');
    $container->register('not_a_resource', stdClass::class)->addTag('sylament.panels.resource');
    $container->addCompilerPass(new ResourcePass());
    $container->compile();

    $registry = $container->get(ResourceRegistry::class);

    expect($registry->has(ArticleResource::class))->toBeTrue()
        ->and($registry->get(ArticleResource::class))->toBeInstanceOf(ArticleResource::class)
        ->and($registry->has(BareResource::class))->toBeFalse()
        ->and($registry->has(stdClass::class))->toBeFalse();
});

it('leaves a container with no registry as it found it', function (): void {
    $container = new ContainerBuilder();
    $container->register('a_resource', ArticleResource::class)->addTag('sylament.panels.resource');
    $definitions = array_keys($container->getDefinitions());

    new ResourcePass()->process($container);

    expect(array_keys($container->getDefinitions()))->toBe($definitions);
});

it('resolves a resource no panel lists', function (): void {
    expect($this::getContainer()->get(ResourceRegistry::class)->has(BareResource::class))->toBeTrue();
});

it('hands the discoverable resources to the panels as a sorted list of class names, leaving out an abstract class, an opted-out resource and a class that is no resource', function (): void {
    $container = new ContainerBuilder();
    $container->register(DiscoverableComponents::class, DiscoverableComponents::class)->setArgument('$resources', [])->setArgument('$pages', []);
    $container->register('ledger', LedgerResource::class)->addTag('sylament.panels.resource');
    $container->register('shelf', ShelfResource::class)->addTag('sylament.panels.resource');
    $container->register('hidden', HiddenResource::class)->addTag('sylament.panels.resource');
    $container->register('base', BaseResource::class)->addTag('sylament.panels.resource');
    $container->register('not_a_resource', stdClass::class)->addTag('sylament.panels.resource');

    new ResourcePass()->process($container);

    expect($container->getDefinition(DiscoverableComponents::class)->getArgument('$resources'))->toBe([ShelfResource::class, LedgerResource::class]);
});

it('builds the discoverable list from literal class names, so a request loads no resource class to filter it', function (): void {
    $container = new ContainerBuilder();
    $container->register(DiscoverableComponents::class, DiscoverableComponents::class)->setPublic(true)->setArgument('$resources', [])->setArgument('$pages', []);
    $container->register('ledger', LedgerResource::class)->addTag('sylament.panels.resource');
    $container->addCompilerPass(new ResourcePass());
    $container->compile();

    $code = new PhpDumper($container)->dump(['class' => 'DiscoveryContainer']);

    expect($code)->toContain('new \\' . DiscoverableComponents::class . "(['" . str_replace('\\', '\\\\', LedgerResource::class) . "'], [])");
});
