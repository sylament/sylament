<?php

declare(strict_types=1);

namespace Sylament\Actions;

use Sylament\Actions\RateLimiting\ActionRateLimiter;
use Sylament\Actions\Testing\ExceptionRecorder;
use Sylament\Actions\Testing\LiveComponentMountPreparers;
use Sylament\Actions\Twig\Extension\ActionExtension;
use Sylament\Actions\Twig\ModalsRequirementListener;
use Sylament\Support\DependencyInjection\Compiler\RemoveTestOnlyServicesPass;
use Sylament\Support\SylamentBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\KernelEvents;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;

class SylamentActionsBundle extends SylamentBundle
{
    /**
     * Tags a test-only `PreparesLiveComponentMount`, which `createLiveComponent()` runs before UX's tester mounts.
     */
    public const string LIVE_COMPONENT_MOUNT_PREPARER_TAG = 'sylament.live_component_mount_preparer';

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $this->configureComponents($configurator);
        $this->configureTwigComponents($configurator);
        $this->configureTwigExtensions($configurator);
        $this->configureModalsRequirement($configurator);
        $this->configureRateLimiter($configurator);
        $this->configureTesting($configurator);
    }

    public function prependExtension(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $this->prependAssetMapper($container);
    }

    private function configureComponents(ContainerConfigurator $configurator): void
    {
        $configurator->services()
            ->defaults()
                ->autowire()
                ->autoconfigure()
            ->set(Action::class)
            ->set(ActionGroup::class)
            ->set(AssociateAction::class)
            ->set(AttachAction::class)
            ->set(BulkAction::class)
            ->set(BulkActionGroup::class)
            ->set(CreateAction::class)
            ->set(DeleteAction::class)
            ->set(DeleteBulkAction::class)
            ->set(DetachAction::class)
            ->set(DetachBulkAction::class)
            ->set(DissociateAction::class)
            ->set(DissociateBulkAction::class)
            ->set(EditAction::class)
            ->set(ReplicateAction::class)
            ->set(ViewAction::class);
    }

    private function configureTwigComponents(ContainerConfigurator $configurator): void
    {
        $configurator->services()
            ->load(__NAMESPACE__ . '\\Twig\\Components\\', __DIR__ . '/Twig/Components/')
            ->autowire()
            ->autoconfigure();
    }

    private function configureTwigExtensions(ContainerConfigurator $configurator): void
    {
        $configurator->services()
            ->set('sylament_actions.action_extension', ActionExtension::class)
            ->autowire()
            ->tag('twig.extension');
    }

    private function configureModalsRequirement(ContainerConfigurator $configurator): void
    {
        $configurator->services()
            ->set(ModalsRequirementListener::class)
            ->tag('kernel.event_listener', [
                'event' => KernelEvents::RESPONSE,
                'method' => 'onKernelResponse',
            ]);
    }

    private function configureRateLimiter(ContainerConfigurator $configurator): void
    {
        $configurator->services()
            ->set(ActionRateLimiter::class)
            ->args([
                service('limiter_builder')->nullOnInvalid(),
                service('request_stack'),
                service('security.token_storage')->nullOnInvalid(),
            ]);
    }

    private function configureTesting(ContainerConfigurator $configurator): void
    {
        $configurator->services()
            ->set(ExceptionRecorder::class)
            ->public()
            ->tag('kernel.event_listener', [
                'event' => KernelEvents::EXCEPTION,
                'method' => 'onKernelException',
                'priority' => 128,
            ])
            ->tag('kernel.reset', ['method' => 'reset'])
            ->tag(RemoveTestOnlyServicesPass::TAG)
            ->set(LiveComponentMountPreparers::class)
            ->public()
            ->args([tagged_iterator(self::LIVE_COMPONENT_MOUNT_PREPARER_TAG)])
            ->tag(RemoveTestOnlyServicesPass::TAG);
    }
}
