<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Notifications\Notification;
use Sylament\Panels\Panel;
use Sylament\Tests\Fixtures\Actions\AuditedAction;
use Sylament\Tests\Fixtures\Notifications\DecoratedNotification;
use Sylament\Tests\Fixtures\Panels\DecoratedPanel;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\DecoratedEditGarden;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditGarden;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\DecoratedSeedlingsRelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\SeedlingsRelationManager;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

// Their own ids: `config/services.php` loads after this file, and its glob would overwrite a definition keyed by the class.
return static function (ContainerConfigurator $container): void {
    $container->services()
        ->set('decorated_components.audited_action', AuditedAction::class)
            ->decorate(Action::class)
        ->set('decorated_components.decorated_notification', DecoratedNotification::class)
            ->decorate(Notification::class)
        ->set('decorated_components.decorated_panel', DecoratedPanel::class)
            ->decorate(Panel::class)
        ->set('decorated_components.decorated_edit_garden', DecoratedEditGarden::class)
            ->decorate(EditGarden::class)
            ->autowire()
            ->autoconfigure()
        ->set('decorated_components.decorated_seedlings', DecoratedSeedlingsRelationManager::class)
            ->decorate(SeedlingsRelationManager::class)
            ->autowire()
            ->autoconfigure();
};
