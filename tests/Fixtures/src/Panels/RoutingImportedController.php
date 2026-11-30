<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Closure;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Loader\Configurator\ImportConfigurator;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * A controller whose route a panel's `routes()` imports from its attributes, through the arrow
 * function {@see self::routes()} hands it; the kernel imports no attribute routes of its own.
 */
#[AsController]
final class RoutingImportedController
{
    #[Route('/imported', name: 'imported', methods: ['GET'])]
    public function __invoke(): Response
    {
        return new Response('<p class="imported">Imported</p>');
    }

    public static function routes(): Closure
    {
        return static fn (RoutingConfigurator $routes): ImportConfigurator => $routes->import(self::class, 'attribute');
    }
}
