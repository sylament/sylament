<?php

declare(strict_types=1);

namespace Sylament\Actions\RateLimiting;

use LogicException;
use Sylament\Actions\Action;
use Sylament\Actions\Contracts\InteractsWithActions;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\RateLimiter\Exception\RateLimitExceededException;
use Symfony\Component\RateLimiter\RateLimiterBuilder;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

use function Sylament\Support\filled;

/**
 * @internal counts an action's calls through the application's `RateLimiterBuilder`, which is `null` without
 * `symfony/rate-limiter` or with `framework.rate_limiter: false`
 */
class ActionRateLimiter
{
    public function __construct(
        private readonly ?RateLimiterBuilder $builder,
        private readonly RequestStack $requestStack,
        private readonly ?TokenStorageInterface $tokenStorage,
    ) {}

    /**
     * Counts a call of the action against a one-minute fixed window.
     *
     * @param ?string $recordKey the key of the row the host bound to the action's root, which counts it per row; `null`
     *                           counts it by its name alone
     *
     * @throws RateLimitExceededException past the limit
     * @throws LogicException             without the builder
     */
    public function hit(InteractsWithActions $host, Action $action, int $maxAttempts, ?string $recordKey): void
    {
        $builder = $this->builder
            ?? throw new LogicException("An action's rateLimit() counts its calls through the RateLimiterBuilder of symfony/rate-limiter: install the package, and leave framework.rate_limiter enabled.");

        $builder->fixedWindow('sylament_action', $maxAttempts, '1 minute')
            ->create($this->getKey($host, $action, $recordKey))
            ->consume()
            ->ensureAccepted();
    }

    private function getKey(InteractsWithActions $host, Action $action, ?string $recordKey): string
    {
        $userIdentifier = $this->tokenStorage?->getToken()?->getUserIdentifier();

        // Security: the key holds the host, the called action's name, the key of the row the host's `resolveTableAction()` bound to the stack's root, as the root's table mints it, which the host hands only for that root and each action nested under it through the parents `prepareModalAction()` chained, then the signed-in user or else the address; never the arguments or context a frame wrote, nor any action's context or record. So a record or column action, and each action nested under it, counts per row its table lists, where choosing the row is the per-row limit's meaning, and every other action, and each action nested under one, counts by its name alone, whatever record it holds: no record a client names through a frame's arguments picks a bucket, and the row it names for a record or column action at the stack's root picks one only for that action and those nested under it.
        return hash('sha256', json_encode([
            'host' => $host::class,
            'action' => $action->getName(),
            'record' => $recordKey,
            'caller' => filled($userIdentifier)
                ? ['user' => $userIdentifier]
                : ['address' => $this->requestStack->getMainRequest()?->getClientIp()],
        ], JSON_THROW_ON_ERROR));
    }
}
