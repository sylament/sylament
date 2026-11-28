<?php

declare(strict_types=1);

use Sylament\Panels\DependencyInjection\Compiler\PluginResolverPass;
use Sylament\Panels\DependencyInjection\PluginResolver;
use Sylament\Panels\SylamentPanelsBundle;
use Sylament\Tests\Fixtures\Panels\Plugins\DecoratedGreetingPlugin;
use Sylament\Tests\Fixtures\Panels\Plugins\GreetingPlugin;
use Sylament\Tests\Fixtures\Panels\Plugins\TemplateSwapPlugin;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

beforeEach(function (): void {
    $this->builder = new ContainerBuilder();
    $this->builder->register('sylament_panels.plugin_resolver', PluginResolver::class)
        ->setArgument('$plugins', null);
});

it('tags, autowires and unshares a hand-written plugin definition, and hands it to the resolver by its class', function (): void {
    $this->builder->register('greeting', GreetingPlugin::class);

    new PluginResolverPass()->process($this->builder);

    $locator = $this->builder->getDefinition('sylament_panels.plugin_resolver')->getArgument('$plugins');
    assert($locator instanceof Reference);

    expect(array_keys($this->builder->findTaggedServiceIds(SylamentPanelsBundle::PLUGIN_TAG)))->toBe(['greeting'])
        ->and($this->builder->getDefinition('greeting')->isAutowired())->toBeTrue()
        ->and($this->builder->getDefinition('greeting')->isShared())->toBeFalse()
        ->and(array_keys($this->builder->getDefinition((string) $locator)->getArgument(0)))->toBe([GreetingPlugin::class]);
});

it('refuses a plugin id redefined with another class, naming the decorator to write', function (): void {
    $this->builder->register(GreetingPlugin::class, DecoratedGreetingPlugin::class);

    expect(fn () => new PluginResolverPass()->process($this->builder))->toThrow(
        LogicException::class,
        sprintf('The plugin service "%s" is defined with the class "%s"', GreetingPlugin::class, DecoratedGreetingPlugin::class),
    )
        ->and(fn () => new PluginResolverPass()->process($this->builder))->toThrow(LogicException::class, '#[AsDecorator(decorates: ' . GreetingPlugin::class . '::class)]');
});

it('refuses an alias over a plugin id, naming the decorator to write', function (): void {
    $this->builder->register(DecoratedGreetingPlugin::class, DecoratedGreetingPlugin::class);
    $this->builder->setAlias(GreetingPlugin::class, DecoratedGreetingPlugin::class);

    expect(fn () => new PluginResolverPass()->process($this->builder))->toThrow(
        LogicException::class,
        sprintf('The plugin service "%s" is an alias of "%s"', GreetingPlugin::class, DecoratedGreetingPlugin::class),
    )
        ->and(fn () => new PluginResolverPass()->process($this->builder))->toThrow(LogicException::class, '#[AsDecorator(decorates: ' . GreetingPlugin::class . '::class)]');
});

it('refuses an alias of a plugin class onto a service of that class, naming its class id', function (): void {
    $this->builder->register('greeting', GreetingPlugin::class);
    $this->builder->setAlias(GreetingPlugin::class, 'greeting');

    expect(fn () => new PluginResolverPass()->process($this->builder))->toThrow(
        LogicException::class,
        sprintf('The plugin service "%1$s" is an alias of "greeting", which defines %1$s itself: register the plugin under its class id,', GreetingPlugin::class),
    );
});

it('refuses a decorator of a plugin whose class does not extend the plugin, naming both', function (): void {
    $this->builder->register(GreetingPlugin::class, GreetingPlugin::class);
    $this->builder->register('swap', TemplateSwapPlugin::class)
        ->setDecoratedService(GreetingPlugin::class);

    expect(fn () => new PluginResolverPass()->process($this->builder))->toThrow(
        LogicException::class,
        sprintf('The plugin service "%s" is decorated by "swap", whose class "%s" does not extend it', GreetingPlugin::class, TemplateSwapPlugin::class),
    );
});
