<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth;

use DateTimeImmutable;
use Psr\Cache\CacheItemPoolInterface;
use RuntimeException;

/**
 * Keeps which email changes still wait for their link, each under the fingerprint of that link in the application's
 * cache. A change the cache lost is no longer pending, so its link stops working and the user asks again.
 *
 * @internal
 */
class PendingEmailChanges
{
    private const string KEY_PREFIX = 'sylament_email_change_';

    public function __construct(
        private readonly CacheItemPoolInterface $cache,
    ) {}

    /**
     * @param string            $fingerprint {@see AccountLinks::getFingerprint()} of the change link
     * @param DateTimeImmutable $expiresAt   when that link expires
     */
    public function add(string $fingerprint, DateTimeImmutable $expiresAt): void
    {
        $this->cache->save($this->cache->getItem(self::KEY_PREFIX . $fingerprint)->set(true)->expiresAt($expiresAt));
    }

    public function has(string $fingerprint): bool
    {
        return $this->cache->hasItem(self::KEY_PREFIX . $fingerprint);
    }

    /**
     * @throws RuntimeException when the cache could not remove it
     */
    public function remove(string $fingerprint): void
    {
        // Security: a change the cache kept can still go through, so nobody may be told that it was blocked.
        if (! $this->cache->deleteItem(self::KEY_PREFIX . $fingerprint)) {
            throw new RuntimeException('The cache could not remove a pending email change, so its link may still work.');
        }
    }
}
