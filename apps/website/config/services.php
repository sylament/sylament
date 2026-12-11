<?php

declare(strict_types=1);

use Sylament\Website\Example\ExampleClassLoader;
use Sylament\Website\Panel\DocsPanelProvider;
use Sylament\Website\Panel\HostIdSeeder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Log\Logger;

return static function (ContainerConfigurator $container): void {
    $served = $container->env() === 'prod';

    $services = $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure();

    // The served kernel answers live requests only. Every compile-only class stays out of its
    // container: the compile needs `test.client`, and parses pages and example files with
    // league/commonmark and nikic/php-parser, which a production install does not carry.
    $services->load('Sylament\\Website\\', '../src/')
        ->exclude([
            '../src/Kernel.php',
            '../src/CompileError.php',
            '../src/Panel/DocsPanelProvider.php',
            ...$served
                ? ['../src/Command/', '../src/Output/', '../src/Page/', '../src/Example/']
                : ['../src/Example/{Example,RenderedExample}.php', '../src/Page/{Page,Tag,Navigation,NavigationGroup,UtilityName,UtilitySet,UtilityExtra}.php', '../src/Http/', '../src/Session/'],
        ]);

    // Scoped as UX scopes its own mount listeners, so a component that is not live keeps its fast path.
    $services->get(HostIdSeeder::class)
        ->tag('ux.twig_component.scoped_listener', ['metadata' => 'live']);

    foreach ([...ExampleClassLoader::pageClasses(), ...ExampleClassLoader::resourceClasses(), ...ExampleClassLoader::resourceComponentClasses(), ...ExampleClassLoader::fixtureServiceClasses()] as $class) {
        $services->set($class, $class);
    }

    // One panel per framed example, so a frame's sidebar lists only what its own file declares.
    foreach (ExampleClassLoader::framedExamples() as $example => ['pages' => $pages, 'resources' => $resources]) {
        $services->set('sylament_docs.panel.' . DocsPanelProvider::panelId($example), DocsPanelProvider::class)
            ->args([$example, $pages, $resources]);
    }

    // The compile reports every exception it rethrows itself, so its tester stays quiet; the
    // server logs warnings and above to stderr, and writes no log file.
    $services->set('logger', Logger::class)
        ->args($served
            ? ['$minLevel' => 'warning', '$output' => 'php://stderr']
            : ['$minLevel' => 'emergency']);
};
