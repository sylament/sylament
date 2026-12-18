<?php

declare(strict_types=1);

use Sylament\Support\Authorization\DenyResponse;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Translation\TranslatableMessage;

it('denies with its key and message', function (): void {
    $response = DenyResponse::make('locked', new TranslatableMessage('posts.locked'));

    expect($response)->toBeInstanceOf(AccessDecision::class)
        ->and($response->isGranted)->toBeFalse()
        ->and($response->getKey())->toBe('locked')
        ->and($response->message())->toEqual(new TranslatableMessage('posts.locked'))
        ->and($response->getMessageClosure())->toBeNull();
});

it('keeps a closure message for its reader and answers no static message', function (): void {
    $message = fn(int $count): string => "{$count} locked";

    $response = DenyResponse::make('locked', $message);

    expect($response->isGranted)->toBeFalse()
        ->and($response->getKey())->toBe('locked')
        ->and($response->message(count: 2, total: 3))->toBeNull()
        ->and($response->getMessageClosure())->toBe($message);
});

it('pins the members of AccessDecision it relies on', function (): void {
    $decision = new ReflectionClass(AccessDecision::class);

    $types = [];

    foreach (['isGranted', 'votes', 'strategy'] as $property) {
        $types[$property] = (string) $decision->getProperty($property)->getType();
    }

    expect($types)->toBe(['isGranted' => 'bool', 'votes' => 'array', 'strategy' => '?string'])
        ->and($decision->getProperty('isGranted')->hasDefaultValue())->toBeFalse()
        ->and((string) $decision->getMethod('getMessage')->getReturnType())->toBe('string')
        ->and($decision->getConstructor())->toBeNull();
});
