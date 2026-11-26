<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Panels\Panel;
use Sylament\Tests\Fixtures\Actions\AuditedAction;
use Sylament\Tests\Fixtures\Panels\DecoratedPanel;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

// Their own ids: `config/services.php` loads after this file, and its glob would overwrite a definition keyed by the class.
return static function (ContainerConfigurator $container): void {
    $container->services()
        ->set('decorated_components.audited_action', AuditedAction::class)
            ->decorate(Action::class)
        ->set('decorated_components.decorated_panel', DecoratedPanel::class)
            ->decorate(Panel::class);
};
