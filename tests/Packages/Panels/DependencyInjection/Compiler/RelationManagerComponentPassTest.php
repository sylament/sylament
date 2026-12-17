<?php

declare(strict_types=1);

use Sylament\Panels\DependencyInjection\Compiler\RelationManagerComponentPass;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Panels\SylamentPanelsBundle;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\SeedlingsRelationManager;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

it('registers a manager as a live component under the name it derives, replacing the tag its attribute left', function (): void {
    $container = new ContainerBuilder();
    $container->setDefinition('seedlings', new Definition(SeedlingsRelationManager::class))
        ->addTag('sylament.panels.relation_manager')
        ->addTag('twig.component');

    new RelationManagerComponentPass()->process($container);

    expect($container->getDefinition('seedlings')->getTag('twig.component'))->toBe([[
        'key' => SeedlingsRelationManager::getComponentName(),
        'live' => true,
        'route' => SylamentPanelsBundle::LIVE_ROUTE,
        'method' => 'post',
        'url_reference_type' => UrlGeneratorInterface::ABSOLUTE_PATH,
        'expose_public_props' => true,
        'attributes_var' => 'attributes',
        'template_from_method' => 'getTemplate',
    ]])
        ->and($container->getDefinition('seedlings')->hasTag('controller.service_arguments'))->toBeTrue();
});

it('refuses a manager that does not carry #[AsLiveComponent]', function (): void {
    $attributeless = new class extends RelationManager {
        protected static string $relationship = 'seedlings';
    };
    $container = new ContainerBuilder();
    $container->setDefinition('attributeless', new Definition($attributeless::class))->addTag('sylament.panels.relation_manager');

    expect(fn() => new RelationManagerComponentPass()->process($container))
        ->toThrow(LogicException::class, 'must carry a bare #[AsLiveComponent] attribute');
});

it('refuses a manager whose #[AsLiveComponent] carries arguments, naming them, since the panel names, routes and templates the manager itself', function (): void {
    $argumented = new #[AsLiveComponent(name: 'custom_seedlings', template: 'custom/seedlings.html.twig')] class extends RelationManager {
        protected static string $relationship = 'seedlings';
    };
    $container = new ContainerBuilder();
    $container->setDefinition('argumented', new Definition($argumented::class))->addTag('sylament.panels.relation_manager');

    expect(fn() => new RelationManagerComponentPass()->process($container))
        ->toThrow(LogicException::class, sprintf('Relation manager "%s" must carry a bare #[AsLiveComponent]: the panel names, routes and templates the manager itself, so name, template would be dropped.', $argumented::class));
});

it('refuses two managers deriving one live component name', function (): void {
    $container = new ContainerBuilder();
    $container->setDefinition('seedlings', new Definition(SeedlingsRelationManager::class))->addTag('sylament.panels.relation_manager');
    $container->setDefinition('seedlings.again', new Definition(SeedlingsRelationManager::class))->addTag('sylament.panels.relation_manager');

    expect(fn() => new RelationManagerComponentPass()->process($container))
        ->toThrow(LogicException::class, 'Two relation managers derive the live component name "' . SeedlingsRelationManager::getComponentName() . '": seedlings and seedlings.again.');
});

it('leaves an abstract definition alone', function (): void {
    $attributeless = new class extends RelationManager {
        protected static string $relationship = 'seedlings';
    };
    $container = new ContainerBuilder();
    $container->setDefinition('base', new Definition($attributeless::class))
        ->setAbstract(true)
        ->addTag('sylament.panels.relation_manager');

    new RelationManagerComponentPass()->process($container);

    expect($container->getDefinition('base')->hasTag('twig.component'))->toBeFalse()
        ->and($container->getDefinition('base')->getTags())->toBe(['sylament.panels.relation_manager' => [[]]]);
});

it("makes a manager's decorator non-shared, keeping one twig.component registration, the original's", function (): void {
    $decorator = new #[AsLiveComponent] class extends RelationManager {
        protected static string $relationship = 'seedlings';
    };
    $container = new ContainerBuilder();
    $container->setDefinition('seedlings', new Definition(SeedlingsRelationManager::class))->addTag('sylament.panels.relation_manager')->addTag('twig.component');
    $container->setDefinition('decorator', new Definition($decorator::class))->setDecoratedService('seedlings')->addTag('twig.component');

    new RelationManagerComponentPass()->process($container);

    expect($container->getDefinition('decorator')->isShared())->toBeFalse()
        ->and($container->getDefinition('decorator')->hasTag('twig.component'))->toBeFalse()
        ->and(array_column($container->getDefinition('seedlings')->getTag('twig.component'), 'key'))->toBe([SeedlingsRelationManager::getComponentName()]);
});

it('refuses a manager decorator without #[AsLiveComponent] or with a LiveProp of its own', function (): void {
    $attributeless = new class extends RelationManager {
        protected static string $relationship = 'seedlings';
    };
    $propped = new #[AsLiveComponent] class extends RelationManager {
        protected static string $relationship = 'seedlings';

        #[LiveProp]
        public ?string $note = null;
    };
    $container = static function (string $decorator): ContainerBuilder {
        $container = new ContainerBuilder();
        $container->setDefinition('seedlings', new Definition(SeedlingsRelationManager::class))->addTag('sylament.panels.relation_manager');
        $container->setDefinition('decorator', new Definition($decorator))->setDecoratedService('seedlings');

        return $container;
    };

    expect(fn() => new RelationManagerComponentPass()->process($container($attributeless::class)))->toThrow(LogicException::class, sprintf('Relation manager decorator "%s" must carry a bare #[AsLiveComponent] attribute', $attributeless::class))
        ->and(fn() => new RelationManagerComponentPass()->process($container($propped::class)))->toThrow(LogicException::class, 'a new LiveProp needs a relation manager class of its own registered on the resource');
});
