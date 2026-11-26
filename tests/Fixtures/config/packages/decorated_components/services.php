<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Tests\Fixtures\Actions\AuditedAction;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

// Its own id: `config/services.php` loads after this file, and its glob would overwrite a definition keyed by the class.
return static function (ContainerConfigurator $container): void {
    $container->services()
        ->set('decorated_components.audited_action', AuditedAction::class)
            ->decorate(Action::class);
};
