<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth;

use LogicException;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\RateLimiter\RateLimiterBuilder;
use Symfony\Component\Security\Core\User\UserInterface;

use function Symfony\Component\String\u;

/**
 * Counts what the account pages limit in one-minute fixed windows through the application's `RateLimiterBuilder`, which
 * is `null` without `symfony/rate-limiter` or with `framework.rate_limiter: false`.
 *
 * @internal
 */
class AccountLimiter
{
    public function __construct(
        private readonly ?RateLimiterBuilder $builder,
        private readonly RequestStack $requestStack,
        private readonly AccountUsers $users,
    ) {}

    /**
     * Counts one attempt of the request's client.
     *
     * @return ?int the seconds to wait past the limit, else null
     *
     * @throws LogicException without the builder
     */
    public function hitAddress(string $action, int $maxAttempts): ?int
    {
        $address = $this->requestStack->getMainRequest()?->getClientIp();

        // An IPv6 client commonly holds a whole /64 network, so it is counted by it, as Symfony's #[RateLimit] does.
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            $address = IpUtils::anonymize((string) $address, 0, 8);
        }

        return $this->hit(['action' => $action, 'address' => $address], $maxAttempts);
    }

    /**
     * Counts one attempt on an email someone typed, apart for each user class, since each may hold an account with it. A
     * user counts through {@see hitUser()}.
     *
     * @param class-string<UserInterface> $userClass
     *
     * @return ?int the seconds to wait past the limit, else null
     *
     * @throws LogicException without the builder
     */
    public function hitSubject(string $action, string $userClass, string $subject, int $maxAttempts): ?int
    {
        // Security: a database may match two spellings of one email, so they count as one here.
        return $this->hit(['action' => $action, 'class' => $userClass, 'subject' => u($subject)->ascii()->lower()->toString()], $maxAttempts);
    }

    /**
     * Counts one attempt by a stored user, or on it, whatever its email.
     *
     * @return ?int the seconds to wait past the limit, else null
     *
     * @throws LogicException without the builder, or when no manager maps the user's class
     */
    public function hitUser(string $action, UserInterface $user, int $maxAttempts): ?int
    {
        // Security: two user classes share their record keys, and two keys may differ in case alone, so neither may use up the other's attempts.
        return $this->hit(['action' => $action, 'class' => $user::class, 'key' => $this->users->getKey($user)], $maxAttempts);
    }

    /**
     * @param array<string, ?string> $key
     */
    private function hit(array $key, int $maxAttempts): ?int
    {
        $builder = $this->builder
            ?? throw new LogicException('The account pages count their attempts through the RateLimiterBuilder of symfony/rate-limiter: install the package, and leave framework.rate_limiter enabled.');

        $limit = $builder->fixedWindow('sylament_account', $maxAttempts, '1 minute')
            ->create(hash('sha256', json_encode($key, JSON_THROW_ON_ERROR)))
            ->consume();

        return $limit->isAccepted() ? null : max(1, $limit->getRetryAfter()->getTimestamp() - time());
    }
}
