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
     * Counts a call of the top mounted action against a one-minute fixed window.
     *
     * @param array<Action> $mountedActions the stack as the host resolved it
     *
     * @throws RateLimitExceededException past the limit
     * @throws LogicException             without the builder
     */
    public function hit(InteractsWithActions $host, array $mountedActions, int $maxAttempts): void
    {
        $builder = $this->builder
            ?? throw new LogicException("An action's rateLimit() counts its calls through the RateLimiterBuilder of symfony/rate-limiter: install the package, and leave framework.rate_limiter enabled.");

        $builder->fixedWindow('sylament_action', $maxAttempts, '1 minute')
            ->create($this->getKey($host, $mountedActions))
            ->consume()
            ->ensureAccepted();
    }

    /**
     * @param array<Action> $mountedActions
     */
    private function getKey(InteractsWithActions $host, array $mountedActions): string
    {
        $userIdentifier = $this->tokenStorage?->getToken()?->getUserIdentifier();

        // Security: the key holds only what the server resolved (the host, each mounted action's name, the key a table action's record mints, the signed-in user or else the address), never the arguments or context the client wrote, so a forged one opens no fresh bucket; a record bound outside a table came from a key the host resolves for any action, so it keys nothing.
        return hash('sha256', json_encode([
            'host' => $host::class,
            'actions' => array_map(static fn(Action $action): array => [
                'name' => $action->getName(),
                'record' => $action->hasTable() ? ($action->getContext()['recordKey'] ?? null) : null,
            ], array_values($mountedActions)),
            'caller' => filled($userIdentifier)
                ? ['user' => $userIdentifier]
                : ['address' => $this->requestStack->getMainRequest()?->getClientIp()],
        ], JSON_THROW_ON_ERROR));
    }
}
