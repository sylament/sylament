<?php

declare(strict_types=1);

use Sylament\Notifications\Delivery\SessionNotifications;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;

it('serves its built Stimulus controllers through AssetMapper as @sylament/notifications', function (): void {
    $asset = $this::getContainer()->get(AssetMapperInterface::class)->getAssetFromSourcePath(
        dirname(__DIR__, 3) . '/packages/notifications/assets/dist/controllers/notifications_controller.js',
    );

    expect($asset?->logicalPath)->toBe('@sylament/notifications/controllers/notifications_controller.js');
});

it('gives every session its factory creates a flash bag of its own for the notifications', function (): void {
    expect($this->createSessionFromFactory()->getBag(SessionNotifications::BAG_NAME))->toBeInstanceOf(FlashBagInterface::class);
});
