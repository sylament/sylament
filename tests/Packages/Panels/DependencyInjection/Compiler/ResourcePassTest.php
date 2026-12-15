<?php

declare(strict_types=1);

use Sylament\Panels\DependencyInjection\Compiler\ResourcePass;
use Sylament\Panels\DependencyInjection\DiscoverableComponents;
use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\Archive\ShelfResource;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\BaseResource;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\HiddenResource;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\LedgerResource;
use Sylament\Tests\Fixtures\Panels\Resources\ArbourResource;
use Sylament\Tests\Fixtures\Panels\Resources\ArticleResource;
use Sylament\Tests\Fixtures\Panels\Resources\BareResource;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Dumper\PhpDumper;
use Symfony\Component\Routing\Route;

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

it('refuses a decorator of a resource whose slug derives from its own class, and takes one that declares a slug', function (): void {
    $derived = new class extends BareResource {};
    $unrelated = new class extends Resource {};
    $kept = new class extends BareResource {
        protected static ?string $slug = 'bares';
    };
    $moved = new class extends BareResource {
        protected static ?string $slug = 'shelves';
    };
    $container = static function (string $decorator): ContainerBuilder {
        $container = new ContainerBuilder();
        $container->register(BareResource::class, BareResource::class)->addTag('sylament.panels.resource');
        $container->register('decorator', $decorator)->setDecoratedService(BareResource::class);

        return $container;
    };

    expect(fn() => new ResourcePass()->process($container($derived::class)))->toThrow(LogicException::class, sprintf('while the resource "%s" it decorates has the slug "bares", so decorating it would move every route, route name and URL of the resource. Declare protected static ?string $slug = \'bares\'; on "%s"', BareResource::class, $derived::class))
        ->and(fn() => new ResourcePass()->process($container($unrelated::class)))->toThrow(LogicException::class, sprintf('Declare protected static ?string $slug = \'bares\'; on "%s"', $unrelated::class))
        ->and(new ResourcePass()->process($container($kept::class)))->toBeNull()
        ->and(new ResourcePass()->process($container($moved::class)))->toBeNull();
});

it('moves every route, route name and URL of a resource whose decorator declares another slug, its nested resources with it', function (): void {
    $this::bootKernel(['environment' => 'decorated_components']);
    $routes = array_filter($this::getContainer()->get('router')->getRouteCollection()->all(), static fn(Route $route): bool => $route->getDefault('_sylament_panel') === 'decorated-resources');
    $arbours = $this::getContainer()->get(ResourceRegistry::class)->get(ArbourResource::class);

    expect(array_map(static fn(Route $route): string => $route->getPath(), $routes))->toBe([
        'sylament.decorated-resources.resources.bowers.index' => '/decorated-resources/bowers',
        'sylament.decorated-resources.resources.bowers.seedlings.index' => '/decorated-resources/bowers/{garden}/arbour-seedlings',
        'sylament.decorated-resources.home' => '/decorated-resources',
    ])
        ->and($arbours->getUrl('index', isAbsolute: false, panel: 'decorated-resources'))->toBe('/decorated-resources/bowers')
        ->and($this->visit('/decorated-resources/bowers'))->toContainElement(Selectors::PAGE_HEADING, 'Gardens');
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
