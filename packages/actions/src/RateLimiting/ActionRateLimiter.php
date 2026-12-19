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
     * @throws RateLimitExceededException past the limit
     * @throws LogicException             without the builder
     */
    public function hit(InteractsWithActions $host, Action $action, int $maxAttempts): void
    {
        $builder = $this->builder
            ?? throw new LogicException("An action's rateLimit() counts its calls through the RateLimiterBuilder of symfony/rate-limiter: install the package, and leave framework.rate_limiter enabled.");

        $builder->fixedWindow('sylament_action', $maxAttempts, '1 minute')
            ->create($this->getKey($host, $action))
            ->consume()
            ->ensureAccepted();
    }

    private function getKey(InteractsWithActions $host, Action $action): string
    {
        $userIdentifier = $this->tokenStorage?->getToken()?->getUserIdentifier();

        $root = $action;

        while (($parentAction = $root->getParentAction()) instanceof Action) {
            $root = $parentAction;
        }

        // Security: the key holds the host, the called action's name, the record key its root action's context mints when the root is a table action (the root reached through the parents `prepareModalAction()` chained, never through the mounted stack a client shapes), then the signed-in user or else the address; never the arguments or context a frame wrote, nor a record a nested action reads off them. Only a row or column action's context mints one, for a row its table lists, bound by `resolveTableAction()`, so picking among them is the per-row limit's meaning; any other root, and every action nested under it, is keyed by its name alone, whatever record it holds, save a header or toolbar action sharing a record action's name, which `getContext()` tells by that name, as Filament's does.
        return hash('sha256', json_encode([
            'host' => $host::class,
            'action' => $action->getName(),
            'record' => $root->hasTable() ? ($root->getContext()['recordKey'] ?? null) : null,
            'caller' => filled($userIdentifier)
                ? ['user' => $userIdentifier]
                : ['address' => $this->requestStack->getMainRequest()?->getClientIp()],
        ], JSON_THROW_ON_ERROR));
    }
}
