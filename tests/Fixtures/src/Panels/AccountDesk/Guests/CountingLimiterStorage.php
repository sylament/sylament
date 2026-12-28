<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\RateLimiter\LimiterStateInterface;
use Symfony\Component\RateLimiter\Storage\StorageInterface;

/**
 * Counts the limiter windows a request writes, over the storage the application's limiters keep them in.
 */
#[AsDecorator('limiter_builder.storage')]
final class CountingLimiterStorage implements StorageInterface
{
    public private(set) int $writes = 0;

    public function __construct(
        private readonly StorageInterface $inner,
    ) {}

    public function save(LimiterStateInterface $limiterState): void
    {
        $this->writes++;
        $this->inner->save($limiterState);
    }

    public function fetch(string $limiterStateId): ?LimiterStateInterface
    {
        return $this->inner->fetch($limiterStateId);
    }

    public function delete(string $limiterStateId): void
    {
        $this->inner->delete($limiterStateId);
    }
}
