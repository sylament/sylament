<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture;

use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Replication\RecordReplicator;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\State\AssociationReader;
use Sylament\Tests\Fixtures\Kernel;
use Sylament\Tests\Fixtures\Panels\Resources\VerbatimArticleSearchResource;
use Sylament\Tests\Infrastructure\DependencyInjection\ManagerInjectionPass;
use Symfony\Component\DependencyInjection\Argument\ServiceClosureArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Controller\ArgumentResolver\ServiceValueResolver;
use Symfony\Component\HttpKernel\DependencyInjection\RegisterControllerArgumentLocatorsPass;
use Symfony\Component\HttpKernel\DependencyInjection\RemoveEmptyControllerArgumentLocatorsPass;

/**
 * Architectural convention test keeping the container's default entity manager and connection out of every shipped
 * service, since an application may map its classes on several managers; the reasoning is in docs/internals/php.md.
 */

it('hands no shipped service an entity manager or a connection from the container', function (): void {
    expect(new Kernel('test', true)->getCompiledContainer()->getParameter(ManagerInjectionPass::PARAMETER))->toBe([]);
});

it('reports a shipped class the container hands an entity manager', function (): void {
    $container = new ContainerBuilder();
    $container->register(EntityManagerInterface::class, EntityManager::class);
    $container->register(RecordReplicator::class, RecordReplicator::class)->setArguments([new Reference(EntityManagerInterface::class)]);

    expect(ManagerInjectionPass::injectionsIn($container))->toBe([RecordReplicator::class . '::__construct()']);
});

it('reports a shipped class the container hands an entity manager through a service closure', function (): void {
    $container = new ContainerBuilder();
    $container->register(EntityManagerInterface::class, EntityManager::class);
    $container->register(RecordReplicator::class, RecordReplicator::class)->setArguments([new ServiceClosureArgument(new Reference(EntityManagerInterface::class))]);

    expect(ManagerInjectionPass::injectionsIn($container))->toBe([RecordReplicator::class . '::__construct()']);
});

it('reports a setter a fixture inherits under the shipped class that declares it', function (): void {
    $container = new ContainerBuilder();
    $container->register(EntityManagerInterface::class, EntityManager::class);
    $container->register(VerbatimArticleSearchResource::class, VerbatimArticleSearchResource::class)->addMethodCall('setResourceServices', [new Reference(EntityManagerInterface::class)]);

    expect(ManagerInjectionPass::injectionsIn($container))->toBe([Resource::class . '::setResourceServices()']);
});

it('reports a shipped method the container hands an entity manager as a controller argument', function (): void {
    $container = new ContainerBuilder();
    $container->register(EntityManagerInterface::class, EntityManager::class);
    $container->register('argument_resolver.service', ServiceValueResolver::class)->setArguments([null]);
    $container->register(AssociationReader::class, AssociationReader::class)->addTag('controller.service_arguments');
    new RegisterControllerArgumentLocatorsPass()->process($container);
    new RemoveEmptyControllerArgumentLocatorsPass()->process($container);

    expect(ManagerInjectionPass::injectionsIn($container))->toBe([AssociationReader::class . '::withEntityManager()']);
});

it('skips an abstract definition, which the container never builds', function (): void {
    $container = new ContainerBuilder();
    $container->register(EntityManagerInterface::class, EntityManager::class);
    $container->setDefinition('listener.abstract', new Definition()->setAbstract(true)->setArguments([new Reference(EntityManagerInterface::class)]));

    expect(ManagerInjectionPass::injectionsIn($container))->toBe([]);
});
