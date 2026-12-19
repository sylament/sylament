<?php

declare(strict_types=1);

use Sylament\Panels\DependencyInjection\RelationManagerResolver;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\DecoratedSeedlingsRelationManager;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\SeedlingsRelationManager;
use Symfony\Component\HttpFoundation\Request;

it('hands a fresh unmounted manager with its services set', function (): void {
    $resolver = $this::getContainer()->get(RelationManagerResolver::class);
    $manager = $resolver->get(SeedlingsRelationManager::class);
    $this::getContainer()->get('request_stack')->push(new Request(attributes: ['_sylament_panel' => 'relations']));

    expect($manager)->toBeInstanceOf(SeedlingsRelationManager::class)
        ->not->toBe($resolver->get(SeedlingsRelationManager::class))
        ->and($manager->ownerRecord)->toBeNull()
        ->and($manager->getPanelId())->toBe('relations');
});

it('answers for a decorated manager with its decorator', function (): void {
    $this::bootKernel(['environment' => 'decorated_components']);

    expect($this::getContainer()->get(RelationManagerResolver::class)->get(SeedlingsRelationManager::class))->toBeInstanceOf(DecoratedSeedlingsRelationManager::class);
});

it('refuses an unregistered class', function (): void {
    expect(fn(): RelationManager => $this::getContainer()->get(RelationManagerResolver::class)->get(RelationManager::class))->toThrow(
        LogicException::class,
        sprintf('The relation manager class "%s" is not a registered service, so its gate cannot be asked on an instance.', RelationManager::class),
    );
});
