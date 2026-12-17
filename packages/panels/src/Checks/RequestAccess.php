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

    /**
     * @param list<string>|null $attributes the attributes of the first rule that matches, null when none does; an `allow_if` expression reads as `allow_if <expression>`
     */
    public function __construct(
        public string $method,
        public string $path,
        public ?string $firewall,
        public bool $isSecured,
        public ?array $attributes,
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

    public function isPublic(): bool
    {
        return $this->isRuled() && in_array(AuthenticatedVoter::PUBLIC_ACCESS, $this->attributes ?? [], true);
    }

    /**
     * Whether another request draws the same firewall and the same rule.
     */
    public function equals(self $other): bool
    {
        return $this->firewall === $other->firewall && $this->isSecured === $other->isSecured && $this->attributes === $other->attributes;
    }

    /**
     * The rule as a sentence names it: its attributes, or that none applies.
     */
    public function describe(): string
    {
        return $this->isRuled() ? implode(', ', $this->attributes ?? []) : 'no rule';
    }
}
