<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use Closure;
use Sylament\Panels\Auth\CurrentUser;
use Sylament\Panels\Auth\Pages\Login;
use Symfony\Contracts\Service\Attribute\Required;

use function Sylament\Support\filled;

trait HasAuth
{
    /**
     * @var string|Closure|array<array-key, mixed>|null
     */
    protected string|Closure|array|null $loginRouteAction = null;

    protected string $loginRouteSlug = 'login';

    protected bool|Closure $arePasswordsRevealable = true;

    protected bool|Closure $isAuthorizationStrict = false;

    private ?CurrentUser $currentUser = null;

    /**
     * @internal
     */
    #[Required]
    public function setCurrentUser(CurrentUser $currentUser): void
    {
        $this->currentUser = $currentUser;
    }

    /**
     * @param string|Closure|array<array-key, mixed>|null $action
     */
    public function login(string|Closure|array|null $action = Login::class): static
    {
        $this->loginRouteAction = $action;

        return $this;
    }

    public function loginRouteSlug(string $slug): static
    {
        $this->loginRouteSlug = $slug;

        return $this;
    }

    /**
     * @return string|Closure|array<array-key, mixed>|null
     */
    public function getLoginRouteAction(): string|Closure|array|null
    {
        return $this->loginRouteAction;
    }

    public function getLoginRouteSlug(): string
    {
        return '/' . mb_ltrim($this->loginRouteSlug, '/');
    }

    public function hasLogin(): bool
    {
        return filled($this->getLoginRouteAction());
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function getLoginUrl(array $parameters = []): ?string
    {
        if (! $this->hasLogin()) {
            return null;
        }

        return $this->route('auth.login', $parameters);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function getLogoutUrl(array $parameters = []): ?string
    {
        if (! $this->hasLogin()) {
            return null;
        }

        return $this->currentUser?->getLogoutUrl() ?? $this->route('auth.logout', $parameters);
    }

    public function revealablePasswords(bool|Closure $condition = true): static
    {
        $this->arePasswordsRevealable = $condition;

        return $this;
    }

    public function arePasswordsRevealable(): bool
    {
        return (bool) $this->evaluate($this->arePasswordsRevealable);
    }

    public function strictAuthorization(bool|Closure $condition = true): static
    {
        $this->isAuthorizationStrict = $condition;

        return $this;
    }

    public function isAuthorizationStrict(): bool
    {
        return (bool) $this->evaluate($this->isAuthorizationStrict);
    }
}
