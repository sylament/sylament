<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use Closure;
use LogicException;
use Sylament\Panels\Auth\AccountLinks;
use Sylament\Panels\Auth\AccountUsers;
use Sylament\Panels\Auth\CurrentUser;
use Sylament\Panels\Auth\Pages\EditProfile;
use Sylament\Panels\Auth\Pages\EmailVerification\EmailVerificationPrompt;
use Sylament\Panels\Auth\Pages\Login;
use Sylament\Panels\Auth\Pages\PasswordReset\RequestPasswordReset;
use Sylament\Panels\Auth\Pages\PasswordReset\ResetPassword;
use Sylament\Panels\Auth\Pages\Register;
use Sylament\Panels\Models\Contracts\MustVerifyEmail;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\Service\Attribute\Required;

use function Sylament\Support\filled;

trait HasAuth
{
    /**
     * @var string|Closure|array<array-key, mixed>|null
     */
    protected string|Closure|array|null $emailVerificationPromptRouteAction = null;

    protected bool|Closure $hasEmailChangeVerification = false;

    protected string $emailVerificationPromptRouteSlug = 'prompt';

    protected string $emailVerificationRouteSlug = 'verify';

    protected string $emailChangeVerificationRouteSlug = 'verify';

    protected string $emailVerificationRoutePrefix = 'email-verification';

    protected string $emailChangeVerificationRoutePrefix = 'email-change-verification';

    protected bool|Closure $isEmailVerificationRequired = false;

    /**
     * @var string|Closure|array<array-key, mixed>|null
     */
    protected string|Closure|array|null $loginRouteAction = null;

    protected string $loginRouteSlug = 'login';

    /**
     * @var string|Closure|array<array-key, mixed>|null
     */
    protected string|Closure|array|null $registrationRouteAction = null;

    protected string $registrationRouteSlug = 'register';

    /**
     * @var string|Closure|array<array-key, mixed>|null
     */
    protected string|Closure|array|null $requestPasswordResetRouteAction = null;

    protected string $requestPasswordResetRouteSlug = 'request';

    /**
     * @var string|Closure|array<array-key, mixed>|null
     */
    protected string|Closure|array|null $resetPasswordRouteAction = null;

    protected string $resetPasswordRouteSlug = 'reset';

    protected string $passwordResetRoutePrefix = 'password-reset';

    protected ?string $profilePage = null;

    protected bool $isProfilePageSimple = true;

    protected bool|Closure $arePasswordsRevealable = true;

    protected bool|Closure $isAuthorizationStrict = false;

    private ?CurrentUser $currentUser = null;

    private ?AccountUsers $accountUsers = null;

    private ?AccountLinks $accountLinks = null;

    /**
     * @internal
     */
    #[Required]
    public function setCurrentUser(CurrentUser $currentUser): void
    {
        $this->currentUser = $currentUser;
    }

    /**
     * @internal
     */
    #[Required]
    public function setAccountServices(AccountUsers $accountUsers, AccountLinks $accountLinks): void
    {
        $this->accountUsers = $accountUsers;
        $this->accountLinks = $accountLinks;
    }

    /**
     * @param string|Closure|array<array-key, mixed>|null $promptAction
     */
    public function emailVerification(string|Closure|array|null $promptAction = EmailVerificationPrompt::class, bool|Closure $isRequired = true): static
    {
        $this->emailVerificationPromptRouteAction = $promptAction;
        $this->requiresEmailVerification($isRequired);

        return $this;
    }

    public function emailChangeVerification(bool|Closure $condition = true): static
    {
        $this->hasEmailChangeVerification = $condition;

        return $this;
    }

    public function emailVerificationPromptRouteSlug(string $slug): static
    {
        $this->emailVerificationPromptRouteSlug = $slug;

        return $this;
    }

    public function emailVerificationRouteSlug(string $slug): static
    {
        $this->emailVerificationRouteSlug = $slug;

        return $this;
    }

    public function emailChangeVerificationRouteSlug(string $slug): static
    {
        $this->emailChangeVerificationRouteSlug = $slug;

        return $this;
    }

    public function emailVerificationRoutePrefix(string $prefix): static
    {
        $this->emailVerificationRoutePrefix = $prefix;

        return $this;
    }

    public function emailChangeVerificationRoutePrefix(string $prefix): static
    {
        $this->emailChangeVerificationRoutePrefix = $prefix;

        return $this;
    }

    public function requiresEmailVerification(bool|Closure $condition = true): static
    {
        $this->isEmailVerificationRequired = $condition;

        return $this;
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
     * @param string|Closure|array<array-key, mixed>|null $requestAction
     * @param string|Closure|array<array-key, mixed>|null $resetAction
     */
    public function passwordReset(string|Closure|array|null $requestAction = RequestPasswordReset::class, string|Closure|array|null $resetAction = ResetPassword::class): static
    {
        $this->requestPasswordResetRouteAction = $requestAction;
        $this->resetPasswordRouteAction = $resetAction;

        return $this;
    }

    public function requestPasswordResetRouteSlug(string $slug): static
    {
        $this->requestPasswordResetRouteSlug = $slug;

        return $this;
    }

    public function resetPasswordRouteSlug(string $slug): static
    {
        $this->resetPasswordRouteSlug = $slug;

        return $this;
    }

    public function passwordResetRoutePrefix(string $prefix): static
    {
        $this->passwordResetRoutePrefix = $prefix;

        return $this;
    }

    /**
     * @param string|Closure|array<array-key, mixed>|null $action
     */
    public function registration(string|Closure|array|null $action = Register::class): static
    {
        $this->registrationRouteAction = $action;

        return $this;
    }

    public function registrationRouteSlug(string $slug): static
    {
        $this->registrationRouteSlug = $slug;

        return $this;
    }

    public function profile(?string $page = EditProfile::class, bool $isSimple = true): static
    {
        $this->profilePage = $page;
        $this->simpleProfilePage($isSimple);

        return $this;
    }

    public function simpleProfilePage(bool $condition = true): static
    {
        $this->isProfilePageSimple = $condition;

        return $this;
    }

    public function isEmailVerificationRequired(): bool
    {
        return (bool) $this->evaluate($this->isEmailVerificationRequired);
    }

    public function hasProfile(): bool
    {
        return filled($this->getProfilePage());
    }

    public function getProfilePage(): ?string
    {
        return $this->profilePage;
    }

    public function isProfilePageSimple(): bool
    {
        return $this->isProfilePageSimple;
    }

    /**
     * @return string|Closure|array<array-key, mixed>|null
     */
    public function getEmailVerificationPromptRouteAction(): string|Closure|array|null
    {
        return $this->emailVerificationPromptRouteAction;
    }

    public function getEmailVerificationPromptRouteSlug(): string
    {
        return '/' . mb_ltrim($this->emailVerificationPromptRouteSlug, '/');
    }

    public function getEmailVerificationPromptRouteName(): string
    {
        return $this->generateRouteName('auth.email-verification.prompt');
    }

    public function getEmailVerificationRouteSlug(string $suffix = ''): string
    {
        return '/' . mb_ltrim($this->emailVerificationRouteSlug, '/') . $suffix;
    }

    public function getEmailChangeVerificationRouteSlug(string $suffix = ''): string
    {
        return '/' . mb_ltrim($this->emailChangeVerificationRouteSlug, '/') . $suffix;
    }

    public function getEmailVerificationRoutePrefix(): string
    {
        return '/' . mb_ltrim($this->emailVerificationRoutePrefix, '/');
    }

    public function getEmailChangeVerificationRoutePrefix(): string
    {
        return '/' . mb_ltrim($this->emailChangeVerificationRoutePrefix, '/');
    }

    /**
     * @return string|Closure|array<array-key, mixed>|null
     */
    public function getRegistrationRouteAction(): string|Closure|array|null
    {
        return $this->registrationRouteAction;
    }

    public function getRegistrationRouteSlug(): string
    {
        return '/' . mb_ltrim($this->registrationRouteSlug, '/');
    }

    /**
     * @return string|Closure|array<array-key, mixed>|null
     */
    public function getRequestPasswordResetRouteAction(): string|Closure|array|null
    {
        return $this->requestPasswordResetRouteAction;
    }

    public function getRequestPasswordResetRouteSlug(): string
    {
        return '/' . mb_ltrim($this->requestPasswordResetRouteSlug, '/');
    }

    /**
     * @return string|Closure|array<array-key, mixed>|null
     */
    public function getResetPasswordRouteAction(): string|Closure|array|null
    {
        return $this->resetPasswordRouteAction;
    }

    public function getResetPasswordRouteSlug(): string
    {
        return '/' . mb_ltrim($this->resetPasswordRouteSlug, '/');
    }

    public function getPasswordResetRoutePrefix(): string
    {
        return '/' . mb_ltrim($this->passwordResetRoutePrefix, '/');
    }

    public function hasEmailChangeVerification(): bool
    {
        return (bool) $this->evaluate($this->hasEmailChangeVerification);
    }

    public function hasEmailVerification(): bool
    {
        return filled($this->getEmailVerificationPromptRouteAction());
    }

    public function hasPasswordReset(): bool
    {
        return filled($this->getRequestPasswordResetRouteAction());
    }

    public function hasRegistration(): bool
    {
        return filled($this->getRegistrationRouteAction());
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function getRegistrationUrl(array $parameters = []): ?string
    {
        if (! $this->hasRegistration()) {
            return null;
        }

        return $this->route('auth.register', $parameters);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function getRequestPasswordResetUrl(array $parameters = []): ?string
    {
        if (! $this->hasPasswordReset()) {
            return null;
        }

        return $this->route('auth.password-reset.request', $parameters);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function getEmailVerificationPromptUrl(array $parameters = []): ?string
    {
        if (! $this->hasEmailVerification()) {
            return null;
        }

        return $this->route('auth.email-verification.prompt', $parameters);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function getProfileUrl(array $parameters = []): ?string
    {
        if (! $this->hasProfile()) {
            return null;
        }

        return $this->route('auth.profile', $parameters);
    }

    /**
     * A signed link that works for an hour, and until the user's identifier or password changes.
     *
     * @param array<string, mixed> $parameters
     */
    public function getResetPasswordUrl(UserInterface $user, array $parameters = []): string
    {
        $users = $this->getAccountUsers();

        return $this->getAccountLinks()->sign(
            $this->route('auth.password-reset.reset', ['email' => $users->read($user, 'email'), ...$parameters]),
            $user->getUserIdentifier(),
            (string) $users->read($user, 'password'),
        );
    }

    /**
     * A signed link that works for an hour, for this user alone, and until the address to verify changes.
     *
     * @param array<string, mixed> $parameters
     */
    public function getVerifyEmailUrl(MustVerifyEmail&UserInterface $user, array $parameters = []): string
    {
        return $this->getAccountLinks()->sign(
            $this->route('auth.email-verification.verify', $parameters),
            $this->getAccountUsers()->getKey($user),
            $user->getEmailForVerification(),
        );
    }

    /**
     * A signed link that works for an hour, for this user alone, and until the user's address changes.
     *
     * @param array<string, mixed> $parameters
     */
    public function getVerifyEmailChangeUrl(UserInterface $user, string $newEmail, array $parameters = []): string
    {
        $users = $this->getAccountUsers();

        return $this->getAccountLinks()->sign(
            $this->route('auth.email-change-verification.verify', ['email' => $newEmail, ...$parameters]),
            $users->getKey($user),
            (string) $users->read($user, 'email'),
        );
    }

    /**
     * A signed link that works for an hour, for this user alone, also once the address has changed.
     *
     * @param string               $verification `AccountLinks::getFingerprint()` of the change link it blocks
     * @param array<string, mixed> $parameters
     */
    public function getBlockEmailChangeVerificationUrl(UserInterface $user, string $newEmail, string $verification, array $parameters = []): string
    {
        $users = $this->getAccountUsers();

        return $this->getAccountLinks()->sign(
            $this->route('auth.email-change-verification.block-verification', ['email' => $newEmail, 'previousEmail' => $users->read($user, 'email'), 'verification' => $verification, ...$parameters]),
            $users->getKey($user),
        );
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

    private function getAccountUsers(): AccountUsers
    {
        return $this->accountUsers ?? throw $this->missingAccountServices();
    }

    private function getAccountLinks(): AccountLinks
    {
        return $this->accountLinks ?? throw $this->missingAccountServices();
    }

    private function missingAccountServices(): LogicException
    {
        return new LogicException('The panel was built without the container, so it has no services to sign its account links with: build panels through a PanelProvider.');
    }
}
