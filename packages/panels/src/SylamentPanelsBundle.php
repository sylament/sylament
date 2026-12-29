<?php

declare(strict_types=1);

namespace Sylament\Panels;

use Doctrine\Persistence\ManagerRegistry;
use Sylament\Actions\SylamentActionsBundle;
use Sylament\Panels\Auth\AccountEmails;
use Sylament\Panels\Auth\AccountLimiter;
use Sylament\Panels\Auth\AccountLinks;
use Sylament\Panels\Auth\AccountMailer;
use Sylament\Panels\Auth\AccountUsers;
use Sylament\Panels\Auth\CurrentUser;
use Sylament\Panels\Auth\GuestPageController;
use Sylament\Panels\Auth\Http\Controllers\BlockEmailChangeVerificationController;
use Sylament\Panels\Auth\Http\Controllers\EmailChangeVerificationController;
use Sylament\Panels\Auth\Http\Controllers\EmailVerificationController;
use Sylament\Panels\Auth\Http\Responses\BlockEmailChangeVerificationResponse;
use Sylament\Panels\Auth\Http\Responses\Contracts\BlockEmailChangeVerificationResponse as BlockEmailChangeVerificationResponseContract;
use Sylament\Panels\Auth\Http\Responses\Contracts\EmailChangeVerificationResponse as EmailChangeVerificationResponseContract;
use Sylament\Panels\Auth\Http\Responses\Contracts\EmailVerificationResponse as EmailVerificationResponseContract;
use Sylament\Panels\Auth\Http\Responses\Contracts\PasswordResetResponse as PasswordResetResponseContract;
use Sylament\Panels\Auth\Http\Responses\EmailChangeVerificationResponse;
use Sylament\Panels\Auth\Http\Responses\EmailVerificationResponse;
use Sylament\Panels\Auth\Http\Responses\PasswordResetResponse;
use Sylament\Panels\Auth\LoginController;
use Sylament\Panels\Auth\Pages\EditProfile;
use Sylament\Panels\Auth\Pages\EmailVerification\EmailVerificationPrompt;
use Sylament\Panels\Auth\Pages\Login;
use Sylament\Panels\Auth\Pages\PasswordReset\RequestPasswordReset;
use Sylament\Panels\Auth\Pages\PasswordReset\ResetPassword;
use Sylament\Panels\Auth\Pages\Register;
use Sylament\Panels\Auth\PendingEmailChanges;
use Sylament\Panels\AvatarProviders\Contracts\AvatarProvider;
use Sylament\Panels\AvatarProviders\UiAvatarsProvider;
use Sylament\Panels\Checks\PanelCheckRunner;
use Sylament\Panels\Commands\MakePageCommand;
use Sylament\Panels\Commands\MakePanelCommand;
use Sylament\Panels\Commands\MakeRelationManagerCommand;
use Sylament\Panels\Commands\MakeResourceCommand;
use Sylament\Panels\Commands\MakeThemeCommand;
use Sylament\Panels\Commands\PanelInstaller;
use Sylament\Panels\Contracts\Plugin;
use Sylament\Panels\Controllers\PageController;
use Sylament\Panels\Controllers\RedirectToHomeController;
use Sylament\Panels\DependencyInjection\Compiler\GlobalSearchProviderPass;
use Sylament\Panels\DependencyInjection\Compiler\PageComponentPass;
use Sylament\Panels\DependencyInjection\Compiler\PluginResolverPass;
use Sylament\Panels\DependencyInjection\Compiler\RelationManagerComponentPass;
use Sylament\Panels\DependencyInjection\Compiler\ResourcePass;
use Sylament\Panels\DependencyInjection\Compiler\UserClassPass;
use Sylament\Panels\DependencyInjection\DiscoverableComponents;
use Sylament\Panels\DependencyInjection\PageResolver;
use Sylament\Panels\DependencyInjection\PluginResolver;
use Sylament\Panels\DependencyInjection\RelationManagerResolver;
use Sylament\Panels\EventListener\BootCurrentPanelListener;
use Sylament\Panels\EventListener\LivePagePathGuard;
use Sylament\Panels\EventListener\LivePagePathListener;
use Sylament\Panels\EventListener\RequireVerifiedEmailListener;
use Sylament\Panels\EventListener\RestoreLiveComponentPanelListener;
use Sylament\Panels\EventListener\RestoreSignedInUserListener;
use Sylament\Panels\GlobalSearch\GlobalSearchProviderRegistry;
use Sylament\Panels\GlobalSearch\Providers\Contracts\GlobalSearchProvider;
use Sylament\Panels\GlobalSearch\Providers\DefaultGlobalSearchProvider;
use Sylament\Panels\Icons\PanelIconFinder;
use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Resources\RelationManagers\RelationGroup;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Panels\Routing\PanelRouteLoader;
use Sylament\Panels\Testing\LivePagePathPreparer;
use Sylament\Panels\Twig\Extension\PanelExtension;
use Sylament\Support\Commands\Contracts\InstallsPanels;
use Sylament\Support\Commands\InstalledPackageReader;
use Sylament\Support\DependencyInjection\Compiler\RemoveTestOnlyServicesPass;
use Sylament\Support\SylamentBundle;
use Sylament\Support\SylamentSupportBundle;
use Symfony\Bundle\MakerBundle\MakerBundle;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\UX\TwigComponent\Event\PostMountEvent;
use Symfony\UX\TwigComponent\Event\PreRenderEvent;

use function Symfony\Component\DependencyInjection\Loader\Configurator\inline_service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service_closure;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_locator;

class SylamentPanelsBundle extends SylamentBundle
{
    public const string LIVE_ROUTE = 'sylament_live';

    public const string PANEL_PROVIDER_TAG = 'sylament.panels.panel_provider';

    public const string PAGE_TAG = 'sylament.panels.page';

    public const string RESOURCE_TAG = 'sylament.panels.resource';

    public const string RELATION_MANAGER_TAG = 'sylament.panels.relation_manager';

    public const string GLOBAL_SEARCH_PROVIDER_TAG = 'sylament.panels.global_search_provider';

    public const string PLUGIN_TAG = 'sylament.panels.plugin';

    public const string AVATAR_PROVIDER_TAG = 'sylament.panels.avatar_provider';

    /**
     * The bundle a kernel that wants a theme built on tailwind:build runs; its class is not installed here, so the guard
     * reads it as a string.
     */
    private const string TAILWIND_BUNDLE = 'Symfonycasts\\TailwindBundle\\SymfonycastsTailwindBundle';

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->registerForAutoconfiguration(PanelProvider::class)
            ->addTag(self::PANEL_PROVIDER_TAG);

        $container->registerForAutoconfiguration(Page::class)
            ->addTag(self::PAGE_TAG);

        $container->registerForAutoconfiguration(Resource::class)
            ->addTag(self::RESOURCE_TAG);

        $container->registerForAutoconfiguration(GlobalSearchProvider::class)
            ->addTag(self::GLOBAL_SEARCH_PROVIDER_TAG);

        $container->registerForAutoconfiguration(RelationManager::class)
            ->addTag(self::RELATION_MANAGER_TAG);

        $container->registerForAutoconfiguration(Plugin::class)
            ->addTag(self::PLUGIN_TAG);

        $container->registerForAutoconfiguration(AvatarProvider::class)
            ->addTag(self::AVATAR_PROVIDER_TAG);

        $container->addCompilerPass(new PageComponentPass(), priority: 10);
        $container->addCompilerPass(new RelationManagerComponentPass(), priority: 10);
        $container->addCompilerPass(new ResourcePass(), priority: 10);
        $container->addCompilerPass(new GlobalSearchProviderPass(), priority: 10);
        $container->addCompilerPass(new PluginResolverPass());
        $container->addCompilerPass(new UserClassPass());
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $configurator->services()
            ->load(__NAMESPACE__ . '\\Navigation\\', __DIR__ . '/Navigation/*.php')
                ->exclude([__DIR__ . '/Navigation/NavigationBuilder.php'])
                ->autowire()
                ->autoconfigure()
            ->set(RelationGroup::class)
                ->autowire()
                ->autoconfigure()
            ->set(Panel::class)
                ->autowire()
                ->autoconfigure()
            ->set(PanelRegistry::class)
                ->args([tagged_iterator(self::PANEL_PROVIDER_TAG)])
            ->set(ResourceRegistry::class)
            ->set(DiscoverableComponents::class)
                ->args(['$resources' => [], '$pages' => []])
            ->set(GlobalSearchProviderRegistry::class)
            ->set(DefaultGlobalSearchProvider::class)
                ->autowire()
                ->autoconfigure()
            ->set(CurrentPanel::class)
                ->autowire()
            ->set(PageResolver::class)
            ->set(RelationManagerResolver::class)
            ->set('sylament_panels.plugin_resolver', PluginResolver::class)
                ->args([
                    '$plugins' => null,
                    '$currentPanel' => service(CurrentPanel::class),
                    '$registry' => service(PanelRegistry::class),
                ])
            ->set('sylament_panels.current_overrides', CurrentPanelOverrides::class)
                ->decorate('sylament_support.null_current_overrides')
                ->args([
                    '$currentPanel' => service(CurrentPanel::class),
                    '$registry' => service(PanelRegistry::class),
                    '$inner' => service('.inner'),
                ])
            ->set('sylament_panels.icon_finder', PanelIconFinder::class)
                ->args([service(PanelRegistry::class)])
                ->tag('ux_icons.finder')
            ->set('sylament_panels.panel_extension', PanelExtension::class)
                ->args([service(CurrentPanel::class), service(CurrentUser::class), service('sylament_panels.live_page_path_listener')])
                ->tag('twig.extension')
            ->set(Dashboard::class)
                ->autowire()
                ->autoconfigure()
            ->set(PageController::class)
                ->autowire()
                ->tag('controller.service_arguments')
            ->set(Login::class)
                ->autowire()
                ->autoconfigure()
            ->set(LoginController::class)
                ->autowire()
                ->tag('controller.service_arguments')
            ->set(Register::class)
                ->autowire()
                ->autoconfigure()
            ->set(RequestPasswordReset::class)
                ->autowire()
                ->autoconfigure()
            ->set(ResetPassword::class)
                ->autowire()
                ->autoconfigure()
            ->set(EmailVerificationPrompt::class)
                ->autowire()
                ->autoconfigure()
            ->set(EditProfile::class)
                ->autowire()
                ->autoconfigure()
            ->set(GuestPageController::class)
                ->autowire()
                ->tag('controller.service_arguments')
            ->set(EmailChangeVerificationController::class)
                ->autowire()
                ->tag('controller.service_arguments')
            ->set(BlockEmailChangeVerificationController::class)
                ->autowire()
                ->tag('controller.service_arguments')
            ->set(PasswordResetResponse::class)
                ->autowire()
            ->alias(PasswordResetResponseContract::class, PasswordResetResponse::class)
            ->set(EmailChangeVerificationResponse::class)
                ->autowire()
            ->alias(EmailChangeVerificationResponseContract::class, EmailChangeVerificationResponse::class)
            ->set(BlockEmailChangeVerificationResponse::class)
                ->autowire()
            ->alias(BlockEmailChangeVerificationResponseContract::class, BlockEmailChangeVerificationResponse::class)
            ->set(AccountUsers::class)
                ->autowire()
                ->args([
                    '$userClasses' => param(UserClassPass::PARAMETER),
                    '$managerRegistry' => service(ManagerRegistry::class)->nullOnInvalid(),
                    '$tokenStorage' => service('security.token_storage')->nullOnInvalid(),
                    '$passwordHashers' => service('security.password_hasher_factory')->nullOnInvalid(),
                ])
            ->set(AccountLinks::class)
                ->autowire()
            ->set(AccountLimiter::class)
                ->autowire()
                ->args(['$builder' => service('limiter_builder')->nullOnInvalid()])
            ->set(PendingEmailChanges::class)
                ->args([service('cache.app')])
            ->set(UiAvatarsProvider::class)
                ->autowire()
                ->autoconfigure()
            ->set(CurrentUser::class)
                ->autowire()
                ->args(['$avatarProviders' => tagged_locator(self::AVATAR_PROVIDER_TAG)])
            ->set(AccountEmails::class)
                ->autowire()
            ->set(AccountMailer::class)
                ->args([
                    '$mailer' => service_closure('mailer.mailer')->nullOnInvalid(),
                    '$localeSwitcher' => service('translation.locale_switcher'),
                    '$logger' => service('logger')->nullOnInvalid(),
                ])
                ->tag('kernel.event_listener', ['event' => KernelEvents::TERMINATE, 'method' => 'onKernelTerminate'])
                ->tag('kernel.reset', ['method' => 'reset'])
            ->set(RedirectToHomeController::class)
                ->autowire()
                ->tag('controller.service_arguments')
            ->set('sylament_panels.boot_current_panel_listener', BootCurrentPanelListener::class)
                ->autowire()
                ->tag('kernel.event_listener', ['event' => KernelEvents::CONTROLLER])
            ->set('sylament_panels.restore_live_component_panel_listener', RestoreLiveComponentPanelListener::class)
                ->autowire()
                ->args(['$pagePaths' => service('sylament_panels.live_page_path_listener')])
                ->tag('kernel.event_listener', ['event' => PostMountEvent::class, 'method' => 'stamp'])
                ->tag('kernel.event_listener', ['event' => PreRenderEvent::class, 'method' => 'hide', 'priority' => -10])
                ->tag('ux.twig_component.scoped_listener', ['metadata' => 'live'])
                ->tag('kernel.event_listener', ['event' => KernelEvents::CONTROLLER, 'method' => 'restore', 'priority' => 9])
            ->set('sylament_panels.live_page_path_listener', LivePagePathListener::class)
                ->autowire()
                ->tag('kernel.event_listener', ['event' => KernelEvents::REQUEST, 'method' => 'onKernelRequest', 'priority' => 31])
                ->tag('kernel.event_listener', ['event' => KernelEvents::FINISH_REQUEST, 'method' => 'onKernelFinishRequest'])
                ->tag('kernel.event_listener', ['event' => KernelEvents::EXCEPTION, 'method' => 'onKernelException', 'priority' => 64])
                ->tag('kernel.event_listener', ['event' => PreRenderEvent::class, 'method' => 'beforeLiveAttributes', 'priority' => 10])
                ->tag('kernel.event_listener', ['event' => PreRenderEvent::class, 'method' => 'afterLiveAttributes', 'priority' => -10])
                ->tag('ux.twig_component.scoped_listener', ['metadata' => 'live'])
            ->set('sylament_panels.live_page_path_guard', LivePagePathGuard::class)
                ->autowire()
                ->tag('kernel.event_listener', ['event' => KernelEvents::REQUEST, 'method' => 'onKernelRequest', 'priority' => 4])
            ->set('sylament_panels.live_page_path_preparer', LivePagePathPreparer::class)
                ->autowire()
                ->args([
                    '$components' => service('ux.twig_component.component_factory'),
                    '$pagePaths' => service('sylament_panels.live_page_path_listener'),
                ])
                ->tag(SylamentActionsBundle::LIVE_COMPONENT_MOUNT_PREPARER_TAG)
                ->tag(RemoveTestOnlyServicesPass::TAG)
            ->set('sylament_panels.route_loader', PanelRouteLoader::class)
                ->autowire()
                ->args([
                    '$routeFileLoader' => service('routing.loader.php'),
                    '$environment' => param('kernel.environment'),
                    '$hasSecurityBundle' => $this->hasKernelBundle($container, SecurityBundle::class),
                    '$rateLimiterBuilder' => service_closure('limiter_builder')->ignoreOnInvalid(),
                    '$mailer' => service_closure('mailer')->ignoreOnInvalid(),
                ])
                ->tag('routing.route_loader')
            ->load(__NAMESPACE__ . '\\Checks\\', __DIR__ . '/Checks/*Check.php')
                ->autowire()
                ->tag(SylamentSupportBundle::CHECK_TAG)
            ->set('sylament_panels.check_runner', PanelCheckRunner::class)
                ->decorate('sylament_support.check_runner')
                ->args([
                    '$checks' => tagged_iterator(SylamentSupportBundle::CHECK_TAG),
                    '$projectDirectory' => param('kernel.project_dir'),
                    '$bundles' => param('kernel.bundles'),
                    '$environment' => param('kernel.environment'),
                    '$isDebug' => param('kernel.debug'),
                    '$importMapConfigReader' => service('asset_mapper.importmap.config_reader'),
                    '$assetMapperRepository' => service('asset_mapper.repository'),
                    '$router' => service('router'),
                    '$installedPackageReader' => inline_service(InstalledPackageReader::class),
                    '$panelRegistry' => service(PanelRegistry::class),
                    '$userClasses' => param(UserClassPass::PARAMETER),
                    '$trustedHosts' => param('kernel.trusted_hosts'),
                    '$lockFactory' => service_closure('lock.factory')->ignoreOnInvalid(),
                    ...($this->hasKernelBundle($container, SecurityBundle::class) ? ['$security' => service('security.helper'), '$accessMap' => service('security.access_map')] : []),
                ])
            ->set('sylament_panels.panel_installer', PanelInstaller::class)
                ->args([
                    '$projectDirectory' => param('kernel.project_dir'),
                    '$importMapManager' => service('asset_mapper.importmap.manager'),
                    '$importMapConfigReader' => service('asset_mapper.importmap.config_reader'),
                    '$panelRegistry' => service(PanelRegistry::class),
                ])
            ->alias(InstallsPanels::class, 'sylament_panels.panel_installer')
            ->load(__NAMESPACE__ . '\\Twig\\Components\\', __DIR__ . '/Twig/Components/')
                ->autowire()
                ->autoconfigure();

        if ($this->hasKernelBundle($container, SecurityBundle::class)) {
            $configurator->services()
                ->get(CurrentUser::class)
                    ->call('setSecurity', [service('security.helper'), service('security.logout_url_generator'), service('security.authentication_utils'), service('security.http_utils')])
                // The gate and the response use a trait of symfony/security-http, so the container cannot load their classes without the package.
                ->set('sylament_panels.require_verified_email_listener', RequireVerifiedEmailListener::class)
                    ->autowire()
                    ->args(['$components' => service_closure('ux.twig_component.component_factory')])
                    ->tag('kernel.event_listener', ['event' => KernelEvents::REQUEST, 'method' => 'onKernelRequest', 'priority' => 1])
                ->set(EmailVerificationResponse::class)
                    ->autowire()
                ->alias(EmailVerificationResponseContract::class, EmailVerificationResponse::class)
                ->set(EmailVerificationController::class)
                    ->autowire()
                    ->tag('controller.service_arguments')
                ->set('sylament_panels.restore_signed_in_user_listener', RestoreSignedInUserListener::class)
                    ->args([
                        // Untracked, because the answer does not depend on the user it reads, so it is no use of the session.
                        '$tokenStorage' => service('security.untracked_token_storage'),
                        '$managerRegistry' => service(ManagerRegistry::class)->nullOnInvalid(),
                    ])
                    ->tag('kernel.event_listener', ['event' => KernelEvents::CONTROLLER, 'method' => 'keep', 'priority' => 11])
                    ->tag('kernel.event_listener', ['event' => KernelEvents::RESPONSE, 'method' => 'putBack', 'priority' => 128]);
        }

        $this->loadMakers($configurator, $container);
    }

    /**
     * The makers extend MakerBundle's `AbstractMaker`, so each is a service only in a kernel that runs MakerBundle, which
     * a dev-only package leaves out of `prod`.
     */
    private function loadMakers(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        if (! $this->hasKernelBundle($container, MakerBundle::class)) {
            return;
        }

        $configurator->services()
            ->set('sylament_panels.make_panel_command', MakePanelCommand::class)
                ->args(['$panelInstaller' => service('sylament_panels.panel_installer')])
                ->tag('maker.command')
            ->set('sylament_panels.make_resource_command', MakeResourceCommand::class)
                ->args(['$panelRegistry' => service(PanelRegistry::class), '$managerRegistry' => service(ManagerRegistry::class)->nullOnInvalid()])
                ->tag('maker.command')
            ->set('sylament_panels.make_page_command', MakePageCommand::class)
                ->args(['$panelRegistry' => service(PanelRegistry::class), '$managerRegistry' => service(ManagerRegistry::class)->nullOnInvalid(), '$templatesDirectory' => param('twig.default_path')])
                ->tag('maker.command')
            ->set('sylament_panels.make_relation_manager_command', MakeRelationManagerCommand::class)
                ->args(['$panelRegistry' => service(PanelRegistry::class), '$managerRegistry' => service(ManagerRegistry::class)->nullOnInvalid()])
                ->tag('maker.command')
            ->set('sylament_panels.make_theme_command', MakeThemeCommand::class)
                ->args([
                    '$panelRegistry' => service(PanelRegistry::class),
                    '$installedPackageReader' => inline_service(InstalledPackageReader::class),
                    '$projectDirectory' => param('kernel.project_dir'),
                    '$templatesDirectory' => param('twig.default_path'),
                    '$hasTailwindBundle' => $this->hasKernelBundle($container, self::TAILWIND_BUNDLE),
                ])
                ->tag('maker.command');
    }

    public function prependExtension(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $this->prependAssetMapper($container);
    }
}
