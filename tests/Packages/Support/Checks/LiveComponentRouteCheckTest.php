<?php

declare(strict_types=1);

use Sylament\Support\Checks\LiveComponentRouteCheck;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\Routing\Loader\ClosureLoader;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\Router;

beforeEach(function (): void {
    $this->router = static fn(array $names): Router => new Router(new ClosureLoader(), static function () use ($names): RouteCollection {
        $routes = new RouteCollection();

        foreach ($names as $name) {
            $routes->add($name, new Route("/{$name}"));
        }

        return $routes;
    });
});

it('reports a missing ux_live_component route as an error, since no live component of the application’s own on that route can make a live request without it', function (): void {
    $findings = $this::findings(new LiveComponentRouteCheck(), WorkerDirectory::path() . '/storage/check-route', router: ($this->router)(['home']));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('ux_live_component', "live component of the application's own that keeps UX's route")
        ->and($findings[0]->fix)->toContain('config/routes/ux_live_component.yaml');
});

it('finds nothing when the route is loaded', function (): void {
    expect($this::findings(new LiveComponentRouteCheck(), WorkerDirectory::path() . '/storage/check-route', router: ($this->router)(['ux_live_component'])))->toBe([]);
});

it('names the route file to write by hand for an application without Flex', function (): void {
    $findings = $this::findings(new LiveComponentRouteCheck(), WorkerDirectory::path() . '/storage/check-route', router: ($this->router)(['home']));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->fix)->toContain('Without Flex', 'config/routes/ux_live_component.yaml', 'live_component:', "resource: '@LiveComponentBundle/config/routes.php'", "prefix: '/_components'");
});
