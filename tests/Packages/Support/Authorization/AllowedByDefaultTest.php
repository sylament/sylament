<?php

declare(strict_types=1);

use Sylament\Support\Authorization\AllowedByDefault;
use Symfony\Component\Security\Core\Authorization\AccessDecision;

it('is granted and keeps the decision it stands for', function (): void {
    $decision = new AccessDecision();
    $decision->isGranted = false;

    $allowed = new AllowedByDefault($decision);

    expect($allowed)->toBeInstanceOf(AccessDecision::class)
        ->and($allowed->isGranted)->toBeTrue()
        ->and($allowed->decision)->toBe($decision)
        ->and($decision->isGranted)->toBeFalse()
        ->and((new AllowedByDefault())->decision)->toBeNull();
});
