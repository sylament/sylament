<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Pages\PasswordReset;

use LogicException;
use SensitiveParameter;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Forms\Components\TextInput;
use Sylament\Notifications\Notification;
use Sylament\Panels\Auth\AccountLimiter;
use Sylament\Panels\Auth\AccountLinks;
use Sylament\Panels\Auth\Concerns\HasUserClass;
use Sylament\Panels\Auth\Events\PasswordReset;
use Sylament\Panels\Auth\Http\Responses\Contracts\PasswordResetResponse;
use Sylament\Panels\Pages\SimplePage;
use Sylament\Panels\Panel;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Schema;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Twig\Markup;

/**
 * The page a reset link opens, which a panel's `passwordReset()` names. It checks the link when it loads and again when
 * its form is submitted, against the password stored at that moment.
 */
#[AsLiveComponent]
class ResetPassword extends SimplePage
{
    use HasUserClass;

    /**
     * The address the link was sent to.
     */
    #[LiveProp]
    public ?string $email = null;

    /**
     * The query of the link, its expiry and signature among it, since the live request that submits the form has none.
     *
     * @var array<array-key, mixed>
     */
    #[LiveProp]
    public array $linkQuery = [];

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    protected string $template = '@SylamentPanels/partials/ResetPassword/index.html.twig';

    private AccountLimiter $accountLimiter;

    private AccountLinks $accountLinks;

    private EventDispatcherInterface $eventDispatcher;

    private PasswordResetResponse $passwordResetResponse;

    private RequestStack $requestStack;

    /**
     * @internal
     */
    #[Required]
    public function setPasswordResetServices(
        AccountLimiter $accountLimiter,
        AccountLinks $accountLinks,
        EventDispatcherInterface $eventDispatcher,
        PasswordResetResponse $passwordResetResponse,
        RequestStack $requestStack,
    ): void {
        $this->accountLimiter = $accountLimiter;
        $this->accountLinks = $accountLinks;
        $this->eventDispatcher = $eventDispatcher;
        $this->passwordResetResponse = $passwordResetResponse;
        $this->requestStack = $requestStack;
    }

    public static function getRouteName(Panel $panel): string
    {
        return $panel->generateRouteName('auth.password-reset.reset');
    }

    /**
     * @throws HttpException a redirect to the page that sends another link, when this one opens nothing
     */
    public function mount(): void
    {
        $this->linkQuery = $this->requestStack->getCurrentRequest()?->query->all() ?? [];
        $email = $this->linkQuery['email'] ?? null;
        $this->email = is_string($email) ? $email : null;

        $user = $this->findUser(['email' => $this->email]);

        if (! $user instanceof UserInterface || ! $this->isLinkValid($user)) {
            $this->sendInvalidLinkNotification();

            // A page has no response to answer while it mounts, so the redirect leaves as an exception, which the kernel answers with its status and headers.
            throw new HttpException(Response::HTTP_FOUND, 'The password reset link is invalid or has expired.', headers: ['Location' => $this->getRequestUrl()]);
        }

        $this->getSchema('form')->fill(['email' => $this->email]);
    }

    /**
     * @return array<string>
     */
    public function schemas(): array
    {
        return ['form'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }

    /**
     * Stores the new password and answers where the user lands, signed out; null leaves them on the page, past a limit.
     */
    #[LiveAction]
    public function resetPassword(): ?Response
    {
        $seconds = $this->accountLimiter->hitAddress('resetPassword', 2);

        if ($seconds !== null) {
            $this->getRateLimitedNotification($seconds)?->send();

            return null;
        }

        if ($this->isResetPasswordRateLimited($this->email)) {
            return null;
        }

        $data = $this->getSchema('form')->getState();
        $user = $this->findUser([...$data, 'email' => $this->email]);

        if (! $user instanceof UserInterface || ! $this->storePassword($user, $data['password'] ?? null)) {
            $this->sendInvalidLinkNotification();

            return new RedirectResponse($this->getRequestUrl());
        }

        $this->eventDispatcher->dispatch(new PasswordReset($user));

        Notification::make()
            ->title(new TranslatableMessage('auth.pages.password_reset.reset_password.notifications.reset.title', [], 'sylament-panels'))
            ->success()
            ->send();

        $request = $this->requestStack->getCurrentRequest()
            ?? throw new LogicException('The password reset page answers a request, and none is current.');

        return $this->passwordResetResponse->toResponse($request);
    }

    public function getSubmitFormLiveComponentMethodName(): string
    {
        return 'resetPassword';
    }

    protected function getRateLimitedNotification(int $seconds): ?Notification
    {
        return Notification::make()
            ->title(new TranslatableMessage('auth.pages.password_reset.reset_password.notifications.throttled.title', [], 'sylament-panels'))
            ->body(new TranslatableMessage('auth.pages.password_reset.reset_password.notifications.throttled.body', ['seconds' => $seconds], 'sylament-panels'))
            ->danger();
    }

    protected function isResetPasswordRateLimited(?string $email): bool
    {
        if ($email === null) {
            return false;
        }

        $seconds = $this->accountLimiter->hitSubject('resetPassword', $this->getUserClass(), $email, 2);

        if ($seconds === null) {
            return false;
        }

        $this->getRateLimitedNotification($seconds)?->send();

        return true;
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label(new TranslatableMessage('auth.pages.password_reset.reset_password.form.email.label', [], 'sylament-panels'))
            ->disabled()
            ->autofocus();
    }

    /**
     * The new password as it is typed; the page hashes it when it stores it.
     */
    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label(new TranslatableMessage('auth.pages.password_reset.reset_password.form.password.label', [], 'sylament-panels'))
            ->password()
            ->autocomplete('new-password')
            ->revealable($this->getPanel()->arePasswordsRevealable())
            ->required()
            // Security: a live request may write a number, whose digits every other rule here would accept.
            ->string()
            ->minLength(8)
            // Symfony's hashers refuse a longer password, counted in bytes.
            ->constraint(new Length(max: PasswordHasherInterface::MAX_PASSWORD_LENGTH, countUnit: Length::COUNT_BYTES))
            ->same('passwordConfirmation');
    }

    protected function getPasswordConfirmationFormComponent(): Component
    {
        return TextInput::make('passwordConfirmation')
            ->label(new TranslatableMessage('auth.pages.password_reset.reset_password.form.password_confirmation.label', [], 'sylament-panels'))
            ->password()
            ->autocomplete('new-password')
            ->revealable($this->getPanel()->arePasswordsRevealable())
            ->required()
            ->dehydrated(false);
    }

    public function getTitle(): string|Markup
    {
        return static::$title ?? new TranslatableMessage('auth.pages.password_reset.reset_password.title', [], 'sylament-panels')->trans($this->getTranslator());
    }

    public function getHeading(): string|Markup|null
    {
        return $this->heading ?? new TranslatableMessage('auth.pages.password_reset.reset_password.heading', [], 'sylament-panels')->trans($this->getTranslator());
    }

    /**
     * @return array<Action|ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [
            $this->getResetPasswordFormAction(),
        ];
    }

    public function getResetPasswordFormAction(): Action
    {
        return Action::make('resetPassword')
            ->label(new TranslatableMessage('auth.pages.password_reset.reset_password.form.actions.reset.label', [], 'sylament-panels'))
            ->submit($this->getSubmitFormLiveComponentMethodName());
    }

    protected function hasFullWidthFormActions(): bool
    {
        return true;
    }

    /**
     * The criteria the account is found by, each a property of the user class and its value.
     *
     * @param array<string, mixed> $data the link's email and, on a submit, the validated form state
     *
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        return [
            'email' => $data['email'],
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function findUser(#[SensitiveParameter] array $data): ?UserInterface
    {
        // Security: a query string holds any bytes, and PostgreSQL throws for a text that is no UTF-8 or holds a NUL.
        if ($this->email === null || preg_match('/^\P{Cc}+$/u', $this->email) !== 1) {
            return null;
        }

        return $this->getAccountUsers()->find($this->getUserClass(), $this->getCredentialsFromFormData($data));
    }

    private function isLinkValid(UserInterface $user): bool
    {
        // The query goes on by hand, since the router reads some parameters as its own.
        return $this->accountLinks->isValid(
            $this->getPanel()->route('auth.password-reset.reset') . '?' . http_build_query($this->linkQuery),
            $user->getUserIdentifier(),
            (string) $this->getAccountUsers()->read($user, 'password'),
        );
    }

    /**
     * Stores the password while the link still holds, and answers whether it did.
     *
     * @throws LogicException when the form validated no password
     */
    private function storePassword(UserInterface $user, #[SensitiveParameter] mixed $password): bool
    {
        if (! is_string($password)) {
            throw new LogicException(sprintf('The form of the password reset page [%s] holds no "password": keep a field of that name in form().', static::class));
        }

        $users = $this->getAccountUsers();
        $hash = $users->hashPassword($user, $password);

        return $users->transaction($user, function () use ($users, $user, $hash): bool {
            // Security: the row was just read again under its lock, so of two submits of one link the second finds the first's password, for which the link is not signed.
            if (! $this->isLinkValid($user)) {
                return false;
            }

            $users->write($user, 'password', $hash);

            return true;
        });
    }

    private function sendInvalidLinkNotification(): void
    {
        Notification::make()
            ->title(new TranslatableMessage('auth.pages.password_reset.reset_password.notifications.invalid.title', [], 'sylament-panels'))
            ->danger()
            ->send();
    }

    /**
     * Where the visitor asks for another link.
     */
    private function getRequestUrl(): string
    {
        return $this->getPanel()->getRequestPasswordResetUrl() ?? $this->getPanel()->getUrl();
    }
}
