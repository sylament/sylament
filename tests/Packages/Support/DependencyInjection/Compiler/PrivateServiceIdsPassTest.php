<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Support\DependencyInjection\Compiler\PrivateServiceIdsPass;
use Sylament\Support\Evaluation\Invoker;
use Sylament\Support\SylamentSupportBundle;
use Sylament\Tests\Fixtures\Support\Icons\Icon;
use Symfony\Component\DependencyInjection\Argument\AbstractArgument;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

it('hands the invoker every private alias of a service and every private service the compiled container builds, inlined ones included, by the ids a type can name', function (): void {
    $builder = new ContainerBuilder();
    $builder->register('sylament_support.invoker', Invoker::class)
        ->setPublic(true)
        ->setArguments([new Reference('service_container'), new AbstractArgument('the private service ids')]);
    $builder->addCompilerPass(new PrivateServiceIdsPass(), PassConfig::TYPE_BEFORE_REMOVING, -1024);

    $builder->register('consumer', ArrayObject::class)
        ->setPublic(true)
        ->setArguments([[
            new Reference('App\Inlined'),
            new Reference('App\Shared'),
            new Reference('App\ThroughAlias'),
            new Reference('App\Weak', ContainerBuilder::IGNORE_ON_UNINITIALIZED_REFERENCE),
            new Reference(Action::class),
            new Reference('app.dotted'),
        ]]);
    $builder->register('second_consumer', ArrayObject::class)
        ->setPublic(true)
        ->setArguments([[new Reference('App\Shared')]]);
    $builder->register('App\Inlined', ArrayObject::class);
    $builder->register('App\Shared', ArrayObject::class);
    $builder->register('App\Aliased', ArrayObject::class);
    $builder->register('app.dotted', ArrayObject::class);
    $builder->setAlias('App\ThroughAlias', 'App\Aliased');
    $builder->register('App\Weak', ArrayObject::class);
    $builder->register('App\Unused', ArrayObject::class)
        ->setArguments([new Reference('App\UsedByUnused')]);
    $builder->register('App\UsedByUnused', ArrayObject::class);
    $builder->register('App\Template', ArrayObject::class)
        ->setAbstract(true)
        ->setArguments([new Reference('App\UsedByTemplate')]);
    $builder->register('App\UsedByTemplate', ArrayObject::class);
    $builder->register('App\Entity\Article', 'App\Entity\Article')
        ->setAbstract(true)
        ->addTag('container.excluded');
    $builder->register(Icon::class, Icon::class);
    $builder->register(Action::class, Action::class)
        ->addTag(SylamentSupportBundle::COMPONENT_TAG);
    $builder->setAlias('App\Contract\Unused', 'App\Unused');
    $builder->setAlias('App\Contract\Labelled', 'App\Entity\Article');
    $builder->setAlias('App\Contract\Shaded', Icon::class);

    $builder->compile();

    expect(array_keys($builder->getDefinition('sylament_support.invoker')->getArgument(1)))->toEqualCanonicalizing([
        'App\Inlined',
        'App\Shared',
        'App\Aliased',
        'App\ThroughAlias',
        'App\Contract\Unused',
    ]);
});
