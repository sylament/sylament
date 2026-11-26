<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Twig\Components\GlobalSearch;
use Sylament\Support\DependencyInjection\Compiler\ComponentResolverPass;
use Sylament\Support\DependencyInjection\ComponentResolver;
use Sylament\Support\SylamentSupportBundle;
use Sylament\Tests\Fixtures\Actions\AuditedAction;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\UX\LiveComponent\Form\Type\LiveCollectionType;

beforeEach(function (): void {
    $this->builder = new ContainerBuilder();
    $this->builder->register('sylament_support.component_resolver', ComponentResolver::class)
        ->setArgument('$components', null);
});

it('tags and autowires a hand-written component definition', function (): void {
    $this->builder->register('x', TextInput::class);

    new ComponentResolverPass()->process($this->builder);

    expect(array_keys($this->builder->findTaggedServiceIds(SylamentSupportBundle::COMPONENT_TAG)))->toBe(['x'])
        ->and($this->builder->getDefinition('x')->isAutowired())->toBeTrue()
        ->and($this->builder->getDefinition('x')->isShared())->toBeFalse();
});

it('keys a decorator under its own class and makes it non-shared', function (): void {
    $this->builder->register(Action::class, Action::class);
    $this->builder->register(AuditedAction::class, AuditedAction::class)
        ->setDecoratedService(Action::class);

    new ComponentResolverPass()->process($this->builder);

    $locator = $this->builder->getDefinition('sylament_support.component_resolver')->getArgument('$components');
    assert($locator instanceof Reference);

    expect(array_keys($this->builder->getDefinition((string) $locator)->getArgument(0)))->toContain(AuditedAction::class)
        ->and($this->builder->getDefinition(AuditedAction::class)->isShared())->toBeFalse();
});

it('makes a decorator of a Twig component non-shared', function (): void {
    $this->builder->register('search', GlobalSearch::class)
        ->addTag('twig.component', ['key' => 'Panels:GlobalSearch']);
    $this->builder->register('decorated_search', ArrayObject::class)
        ->setDecoratedService('search');

    new ComponentResolverPass()->process($this->builder);

    expect($this->builder->getDefinition('decorated_search')->isShared())->toBeFalse();
});

it('refuses a component id redefined with another class', function (): void {
    $this->builder->register(Action::class, AuditedAction::class);

    expect(fn () => new ComponentResolverPass()->process($this->builder))->toThrow(
        LogicException::class,
        sprintf('The component service "%s" is defined with the class "%s"', Action::class, AuditedAction::class),
    )
        ->and(fn () => new ComponentResolverPass()->process($this->builder))->toThrow(LogicException::class, '#[AsDecorator(decorates: ' . Action::class . '::class)]');
});

it('refuses an alias over a component id', function (): void {
    $this->builder->register(AuditedAction::class, AuditedAction::class);
    $this->builder->setAlias(Action::class, AuditedAction::class);

    expect(fn () => new ComponentResolverPass()->process($this->builder))->toThrow(
        LogicException::class,
        sprintf('The component service "%s" is an alias of "%s"', Action::class, AuditedAction::class),
    )
        ->and(fn () => new ComponentResolverPass()->process($this->builder))->toThrow(LogicException::class, '#[AsDecorator(decorates: ' . Action::class . '::class)]');
});

it('refuses two Twig components claiming one explicit name', function (): void {
    $this->builder->register('sylament_search', GlobalSearch::class)
        ->addTag('twig.component', ['key' => 'Shared:Name']);
    $this->builder->register('app_search', ArrayObject::class)
        ->addTag('twig.component', ['key' => 'Shared:Name']);

    $others = new ContainerBuilder();
    $others->register('sylament_support.component_resolver', ComponentResolver::class)
        ->setArgument('$components', null);
    $others->register('first', ArrayObject::class)
        ->addTag('twig.component', ['key' => 'Shared:Name']);
    $others->register('second', ArrayIterator::class)
        ->addTag('twig.component', ['key' => 'Shared:Name']);

    new ComponentResolverPass()->process($others);

    expect(fn () => new ComponentResolverPass()->process($this->builder))->toThrow(
        LogicException::class,
        'The Twig components "sylament_search" and "app_search" both claim the name "Shared:Name"',
    )
        ->and(array_keys($others->findTaggedServiceIds('twig.component')))->toBe(['first', 'second']);
});

it('skips a component definition whose class cannot load', function (): void {
    $this->builder->register('x', TextInput::class);
    $this->builder->register('form.live_collection', LiveCollectionType::class);

    new ComponentResolverPass()->process($this->builder);

    expect(fn (): bool => class_exists(LiveCollectionType::class))->toThrow(Error::class, 'Class "Symfony\Component\Form\AbstractType" not found')
        ->and(array_keys($this->builder->findTaggedServiceIds(SylamentSupportBundle::COMPONENT_TAG)))->toBe(['x']);
});
