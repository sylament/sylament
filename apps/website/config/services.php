<?php

declare(strict_types=1);

use Sylament\Website\Example\ExampleClassLoader;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Log\Logger;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure();

    $services->load('Sylament\\Website\\', '../src/')
        ->exclude([
            '../src/Kernel.php',
            '../src/CompileError.php',
            '../src/Example/{Example,RenderedExample}.php',
            '../src/Page/{Page,Tag}.php',
        ]);

    foreach (ExampleClassLoader::pageClasses() as $page) {
        $services->set($page, $page);
    }

    // The tester logs every exception it rethrows; the compile reports each one itself.
    $services->set('logger', Logger::class)
        ->args(['$minLevel' => 'emergency']);
};
