<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Actions\DeleteBulkAction;
use Sylament\Actions\RateLimiting\ActionRateLimiter;
use Sylament\Actions\SylamentActionsBundle;
use Sylament\Tests\Fixtures\Actions\Selectors;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\DependencyInjection\Reference;

it('maps @SylamentActions to the package templates with no twig path configured, so an action renders its trigger partial', function (): void {
    $paths = $this::getContainer()->get('twig.loader.native_filesystem')->getPaths('SylamentActions');

    expect(array_map(realpath(...), $paths))->toBe([dirname(__DIR__, 3) . '/packages/actions/templates'])
        ->and($this->renderViewComponent(Action::make('save')))->toContainButtons(Selectors::TRIGGER, ['Save']);
});

it('registers every action and action group at the package root as a service, so make() builds each through the container', function (): void {
    $classes = [];

    foreach (glob(dirname(__DIR__, 3) . '/packages/actions/src/*.php') ?: [] as $path) {
        $class = 'Sylament\Actions\\' . basename($path, '.php');
        $reflection = new ReflectionClass($class);

        if (!$reflection->isAbstract() && (($class === Action::class) || ($class === ActionGroup::class) || $reflection->isSubclassOf(Action::class) || $reflection->isSubclassOf(ActionGroup::class))) {
            $classes[] = $class;
        }
    }

    expect($classes)->toContain(Action::class, ActionGroup::class, DeleteBulkAction::class)
        ->and(array_values(array_filter($classes, fn(string $class): bool => !$this::getContainer()->has($class))))->toBe([]);
});

it('serves the controller its manifest names through AssetMapper as @sylament/actions', function (): void {
    $workspace = dirname(__DIR__, 3) . '/packages/actions/assets';
    $manifest = json_decode((string) file_get_contents("{$workspace}/package.json"), true, flags: JSON_THROW_ON_ERROR);

    expect($this::getContainer()->get(AssetMapperInterface::class)->getAssetFromSourcePath("{$workspace}/{$manifest['symfony']['controllers']['dispatch']['main']}")?->logicalPath)
        ->toBe('@sylament/actions/controllers/dispatch_controller.js');
});

it("wires the action rate limiter's builder and token storage null-on-invalid, so a kernel without symfony/rate-limiter or SecurityBundle compiles it", function (): void {
    $container = new ContainerBuilder(new ParameterBag(['kernel.environment' => 'test', 'kernel.bundles' => [], 'kernel.debug' => true, 'kernel.project_dir' => dirname(__DIR__, 3), 'kernel.build_dir' => WorkerDirectory::path(), 'kernel.cache_dir' => WorkerDirectory::path()]));
    new SylamentActionsBundle()->getContainerExtension()?->load([], $container);

    [$builder, , $tokenStorage] = $container->getDefinition(ActionRateLimiter::class)->getArguments();

    expect($builder)->toBeInstanceOf(Reference::class)
        ->and((string) $builder)->toBe('limiter_builder')
        ->and($builder->getInvalidBehavior())->toBe(ContainerInterface::NULL_ON_INVALID_REFERENCE)
        ->and($tokenStorage)->toBeInstanceOf(Reference::class)
        ->and((string) $tokenStorage)->toBe('security.token_storage')
        ->and($tokenStorage->getInvalidBehavior())->toBe(ContainerInterface::NULL_ON_INVALID_REFERENCE);
});
