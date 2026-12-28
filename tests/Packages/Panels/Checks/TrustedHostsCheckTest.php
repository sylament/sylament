<?php

declare(strict_types=1);

use Sylament\Panels\Checks\TrustedHostsCheck;
use Sylament\Panels\Panel;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\Routing\Loader\ClosureLoader;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\Router;

beforeEach(function (): void {
    $project = WorkerDirectory::path() . '/storage/check-trusted-hosts';
    $this->writeCheckProject($project);
    $this->check = fn(Panel $panel, array|string $trustedHosts = [], ?Router $router = null): array => $this::panelFindings(new TrustedHostsCheck(), $project, panelRegistry: $this::panelRegistryOf($panel), router: $router, trustedHosts: $trustedHosts);
    // The routes of the panel as an application's import mounts them, with the host the import gives each.
    $this->imported = fn(Panel $panel, Closure $host): Router => new Router(new ClosureLoader(), function () use ($panel, $host): RouteCollection {
        $routes = $this->loadPanelRoutes($this::panelRegistryOf($panel), $this::getContainer()->get(ResourceRegistry::class));

        foreach ($routes->all() as $name => $route) {
            $route->setHost($host($name));
        }

        return $routes;
    });
});

it('reports a panel that emails links on any host', function (Closure $panel): void {
    $findings = ($this->check)($panel());

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('Panel "mail"', 'Host')
        ->and($findings[0]->fix)->toContain('framework.trusted_hosts', 'domain()');
})->with([
    'a password reset' => [fn(): Panel => Panel::make()->id('mail')->passwordReset()],
    'email verification' => [fn(): Panel => Panel::make()->id('mail')->emailVerification()],
    'email change verification' => [fn(): Panel => Panel::make()->id('mail')->emailChangeVerification()],
]);

it('stays silent on a panel with a domain, and once the application names its hosts', function (): void {
    expect(($this->check)(Panel::make()->id('mail')->passwordReset()->domain('example.test')))->toBe([])
        ->and(($this->check)(Panel::make()->id('mail')->passwordReset(), ['^example\.test$']))->toBe([]);
});

it('reports nothing for a panel that emails no link', function (): void {
    expect(($this->check)(Panel::make()->id('open')->login()->registration()->profile()))->toBe([]);
});

it('stays silent once every route an emailed link is built from has a host of its own, as an import gives it', function (Closure $panel): void {
    $built = $panel();

    expect(($this->check)($built, router: ($this->imported)($built, fn(string $name): string => 'mail.example.test')))->toBe([]);
})->with([
    'a password reset' => [fn(): Panel => Panel::make()->id('mail')->passwordReset()],
    'email verification' => [fn(): Panel => Panel::make()->id('mail')->emailVerification()],
    'email change verification' => [fn(): Panel => Panel::make()->id('mail')->emailChangeVerification()],
]);

it('reports a panel one of whose emailed links any host still reaches', function (Closure $panel, Closure $host): void {
    $built = $panel();
    $findings = ($this->check)($built, router: ($this->imported)($built, $host));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->fix)->toContain('framework.trusted_hosts', 'domain()');
})->with([
    'a host with a placeholder, which a forged one can fill' => [fn(): Panel => Panel::make()->id('mail')->passwordReset(), fn(string $name): string => '{tenant}.example.test'],
    'a block link without a host beside a change link with one' => [fn(): Panel => Panel::make()->id('mail')->emailChangeVerification(), fn(string $name): string => str_ends_with($name, 'block-verification') ? '' : 'mail.example.test'],
]);

it('reports a panel whose emailed link any host reaches in one locale alone', function (): void {
    $panel = Panel::make()->id('mail')->passwordReset();
    // As a localized import mounts them: the reset route once per locale, each with the host the import gives it.
    $router = new Router(new ClosureLoader(), function () use ($panel): RouteCollection {
        $routes = $this->loadPanelRoutes($this::panelRegistryOf($panel), $this::getContainer()->get(ResourceRegistry::class));
        $name = $panel->generateRouteName('auth.password-reset.reset');
        $reset = $routes->get($name) ?? throw new LogicException('The panel mounts no reset route.');
        $routes->remove($name);

        foreach (['en' => 'mail.example.test', 'sk' => '{tenant}.example.test'] as $locale => $host) {
            $routes->add("{$name}.{$locale}", (clone $reset)->setDefault('_locale', $locale)->setHost($host));
        }

        return $routes;
    });

    expect(($this->check)($panel, router: $router))->toHaveCount(1);
});
