<?php

declare(strict_types=1);

use Symfony\Bridge\Twig\Mime\BodyRenderer;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Log\Logger;
use Symfony\Component\Mailer\EventListener\MessageListener;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure()
        ->load('Sylament\\Tests\\Fixtures\\', '../src/')
            ->exclude([
                '../src/Kernel.php',
                '../src/Entity',
                '../src/SecondaryEntity',
                '../src/*/Record',
                '../src/*/Selectors.php',
                '../src/*/Doctrine',
            ]);

    $container->services()
        ->set('logger', Logger::class)
        ->args(['$minLevel' => 'emergency']);

    // TwigBundle registers the two that render a TemplatedEmail only where symfony/mailer is no dev requirement, as an application has it; without them the mailer refuses every account email.
    $container->services()
        ->set('twig.mime_body_renderer', BodyRenderer::class)
        ->args(['$twig' => service('twig'), '$localeSwitcher' => service('translation.locale_switcher')])
        ->set('twig.mailer.message_listener', MessageListener::class)
        ->args(['$renderer' => service('twig.mime_body_renderer')])
        ->tag('kernel.event_subscriber');
};
