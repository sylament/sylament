<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter;

use function Sylament\Support\filled;

/**
 * What the application's firewalls and `access_control` make of one request a check fabricates.
 *
 * @internal
 */
final readonly class RequestAccess
{
    private const string EXPRESSION_PREFIX = 'allow_if ';

    private const array AUTHENTICATION_LEVELS = [
        AuthenticatedVoter::PUBLIC_ACCESS,
        AuthenticatedVoter::IS_AUTHENTICATED,
        AuthenticatedVoter::IS_AUTHENTICATED_REMEMBERED,
        AuthenticatedVoter::IS_AUTHENTICATED_FULLY,
        AuthenticatedVoter::IS_AUTHENTICATED_RECENTLY,
        AuthenticatedVoter::IS_AUTHENTICATED_VERY_RECENTLY,
    ];

    /**
     * @param list<string>|null $attributes the attributes of the first rule that matches, null when none does; an `allow_if` expression reads as `allow_if <expression>`
     * @param string|null       $logoutPath the `logout.path` of the firewall that matches, a route name or a path, null when it has no logout
     * @param string|null       $context    the session context the firewall signs its users in under, which another may share; null for a stateless one
     */
    public function __construct(
        public string $method,
        public string $path,
        public ?string $firewall,
        public bool $isSecured,
        public ?array $attributes,
        public ?string $logoutPath = null,
        public ?string $context = null,
    ) {}

    /**
     * Whether a rule applies: a firewall that secures the request and a rule that matches it.
     */
    public function isRuled(): bool
    {
        return $this->isSecured && filled($this->attributes);
    }

    /**
     * Whether a guest passes: true without a rule or for `PUBLIC_ACCESS`, false when the rule asks for a role or an
     * authentication level, null when an `allow_if` expression decides, which a check cannot evaluate.
     */
    public function isOpenToGuests(): ?bool
    {
        if (! $this->isRuled() || in_array(AuthenticatedVoter::PUBLIC_ACCESS, $this->attributes ?? [], true)) {
            return true;
        }

        foreach ($this->attributes ?? [] as $attribute) {
            if (str_starts_with($attribute, self::EXPRESSION_PREFIX)) {
                return null;
            }
        }

        return false;
    }

    /**
     * Whether the rule that matches would refuse a guest, or might, were it applied: true also where no firewall applies it.
     */
    public function hasGuardingRule(): bool
    {
        return filled($this->attributes) && ! in_array(AuthenticatedVoter::PUBLIC_ACCESS, $this->attributes, true);
    }

    /**
     * Whether every signed-in user passes: true without a rule or for one that lists `PUBLIC_ACCESS` or an
     * authentication level (`IS_AUTHENTICATED`, `IS_AUTHENTICATED_FULLY`, …), which sends a user who lacks the level to
     * sign in again rather than refusing them, null when an `allow_if` expression decides, false when the rule asks
     * only for anything else, a role among them. A rule that lists several attributes grants on any one of them, as the
     * default affirmative strategy decides it.
     */
    public function isOpenToSignedInUsers(): ?bool
    {
        if (! $this->isRuled() || array_intersect($this->attributes ?? [], self::AUTHENTICATION_LEVELS) !== []) {
            return true;
        }

        foreach ($this->attributes ?? [] as $attribute) {
            if (str_starts_with($attribute, self::EXPRESSION_PREFIX)) {
                return null;
            }
        }

        return false;
    }

    public function isPublic(): bool
    {
        return $this->isRuled() && in_array(AuthenticatedVoter::PUBLIC_ACCESS, $this->attributes ?? [], true);
    }

    /**
     * Whether another request draws the same rule under the same firewall, or under one that knows the same users.
     */
    public function equals(self $other): bool
    {
        return $this->sharesFirewall($other) && $this->isSecured === $other->isSecured && $this->attributes === $other->attributes;
    }

    /**
     * Whether another request draws the same firewall, or a secured one of the same session context, where a user signed
     * in under either is signed in under both.
     */
    public function sharesFirewall(self $other): bool
    {
        return $this->firewall === $other->firewall
            || ($this->isSecured && $other->isSecured && $this->context !== null && $this->context === $other->context);
    }

    /**
     * The rule as a sentence names it: its attributes, or that none applies.
     */
    public function describe(): string
    {
        return $this->isRuled() ? implode(', ', $this->attributes ?? []) : 'no rule';
    }

    /**
     * The firewall as a sentence names it: its name, with `security: false` when it has it, or that none matches.
     */
    public function describeFirewall(): string
    {
        return match (true) {
            $this->firewall === null => 'no firewall',
            $this->isSecured => sprintf('the firewall "%s"', $this->firewall),
            default => sprintf('the firewall "%s" (security: false)', $this->firewall),
        };
    }
}
