<?php

declare(strict_types=1);

use Sylament\Panels\Auth\PendingEmailChanges;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;

it('forgets a change when its link expires', function (): void {
    $clock = new MockClock();
    $changes = new PendingEmailChanges(new ArrayAdapter(clock: $clock));

    $changes->add('fingerprint', $clock->now()->modify('+60 minutes'));
    $clock->modify('+59 minutes');

    expect($changes->has('fingerprint'))->toBeTrue()
        ->and($changes->has('another'))->toBeFalse();

    $clock->modify('+2 minutes');

    expect($changes->has('fingerprint'))->toBeFalse();
});

it('throws when the cache keeps a change it is asked to remove', function (): void {
    $changes = new PendingEmailChanges(new class extends ArrayAdapter {
        public function deleteItem(mixed $key): bool
        {
            return false;
        }
    });

    expect(static fn() => $changes->remove('fingerprint'))->toThrow(RuntimeException::class, 'its link may still work');
});
