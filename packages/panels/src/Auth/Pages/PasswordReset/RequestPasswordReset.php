<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Pages\PasswordReset;

use Locale;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Forms\Components\TextInput;
use Sylament\Notifications\Notification;
use Sylament\Panels\Auth\AccountEmails;
use Sylament\Panels\Auth\AccountLimiter;
use Sylament\Panels\Auth\AccountMailer;
use Sylament\Panels\Auth\Concerns\HasUserClass;
use Sylament\Panels\Auth\Events\PasswordResetLinkSent;
use Sylament\Panels\Pages\SimplePage;
use Sylament\Panels\Panel;
use Sylament\Panels\Twig\PanelsIconAlias;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Schema;
use Sylament\Support\Components\Concerns\HasIconManager;
use Sylament\Support\Concerns\HasTemplateRenderer;
use Sylament\Support\Twig\Template;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Twig\Markup;

/**
 * The page a panel's `passwordReset()` names for asking for a reset link: it answers every email alike, so nobody
 * learns from it whether an address has an account.
 */
#[AsLiveComponent]
class RequestPasswordReset extends SimplePage
{
    use HasIconManager;
    use HasTemplateRenderer;
    use HasUserClass;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    protected string $template = '@SylamentPanels/partials/RequestPasswordReset/index.html.twig';

    private AccountEmails $accountEmails;

    private AccountLimiter $accountLimiter;

    private AccountMailer $accountMailer;

    private EventDispatcherInterface $eventDispatcher;

    /**
     * @internal
     */
    #[Required]
    public function setPasswordResetRequestServices(
        AccountEmails $accountEmails,
        AccountLimiter $accountLimiter,
        AccountMailer $accountMailer,
        EventDispatcherInterface $eventDispatcher,
    ): void {
        $this->accountEmails = $accountEmails;
        $this->accountLimiter = $accountLimiter;
        $this->accountMailer = $accountMailer;
        $this->eventDispatcher = $eventDispatcher;
    }

    public static function getRouteName(Panel $panel): string
    {
        return $panel->generateRouteName('auth.password-reset.request');
    }

    public function mount(): void
    {
        $this->getSchema('form')->fill();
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
            ]);
    }

    /**
     * Has a link emailed to the account the form names, if there is one, and says the same either way.
     */
    #[LiveAction]
    public function request(): void
    {
        $seconds = $this->accountLimiter->hitAddress('request', 2);

        if ($seconds !== null) {
            $this->getRateLimitedNotification($seconds)?->send();

            return;
        }

        $schema = $this->getSchema('form');
        $credentials = $this->getCredentialsFromFormData($schema->getState());

        // Both are read off the request, which is over when the link is sent.
        $panel = $this->getPanel();
        $userClass = $this->getUserClass();

        // Security: whatever an account changes, its lookup included, waits for the response to leave, so neither the answer nor its time tells whether there is one.
        $this->accountMailer->later(fn() => $this->sendResetLink($panel, $userClass, $credentials));

        $this->getSentNotification()?->send();

        $schema->fill();
    }

    public function getSubmitFormLiveComponentMethodName(): string
    {
        return 'request';
    }

    protected function getRateLimitedNotification(int $seconds): ?Notification
    {
        return Notification::make()
            ->title(new TranslatableMessage('auth.pages.password_reset.request_password_reset.notifications.throttled.title', [], 'sylament-panels'))
            ->body(new TranslatableMessage('auth.pages.password_reset.request_password_reset.notifications.throttled.body', ['seconds' => $seconds], 'sylament-panels'))
            ->danger();
    }

    protected function getSentNotification(): ?Notification
    {
        return Notification::make()
            ->title(new TranslatableMessage('auth.pages.password_reset.request_password_reset.notifications.sent.title', [], 'sylament-panels'))
            ->body(new TranslatableMessage('auth.pages.password_reset.request_password_reset.notifications.sent.body', [], 'sylament-panels'))
            ->success();
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label(new TranslatableMessage('auth.pages.password_reset.request_password_reset.form.email.label', [], 'sylament-panels'))
            ->email()
            ->required()
            ->autocomplete()
            ->autofocus();
    }

    /**
     * @return array<Action|ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [
            $this->getRequestFormAction(),
        ];
    }

    protected function getRequestFormAction(): Action
    {
        return Action::make('request')
            ->label(new TranslatableMessage('auth.pages.password_reset.request_password_reset.form.actions.request.label', [], 'sylament-panels'))
            ->submit($this->getSubmitFormLiveComponentMethodName());
    }

    protected function hasFullWidthFormActions(): bool
    {
        return true;
    }

    public function loginAction(): Action
    {
        return Action::make('login')
            ->link()
            ->label(new TranslatableMessage('auth.pages.password_reset.request_password_reset.actions.login.label', [], 'sylament-panels'))
            ->icon(Locale::isRightToLeft($this->getTranslator()->getLocale())
                ? $this->resolveIcon(PanelsIconAlias::AUTH_PASSWORD_RESET_REQUEST_ACTIONS_LOGIN_RTL, 'heroicons:arrow-right-20-solid')
                : $this->resolveIcon(PanelsIconAlias::AUTH_PASSWORD_RESET_REQUEST_ACTIONS_LOGIN, 'heroicons:arrow-left-20-solid'))
            ->url($this->getPanel()->getLoginUrl());
    }

    public function getTitle(): string|Markup
    {
        return static::$title ?? new TranslatableMessage('auth.pages.password_reset.request_password_reset.title', [], 'sylament-panels')->trans($this->getTranslator());
    }

    public function getHeading(): string|Markup|null
    {
        return $this->heading ?? new TranslatableMessage('auth.pages.password_reset.request_password_reset.heading', [], 'sylament-panels')->trans($this->getTranslator());
    }

    public function getSubheading(): string|Markup|null
    {
        if ($this->subheading !== null || ! $this->getPanel()->hasLogin()) {
            return $this->subheading;
        }

        return $this->renderTemplate(new Template('@SylamentPanels/partials/RequestPasswordReset/Subheading.html.twig', [
            'loginAction' => $this->getAction('login'),
        ]));
    }

    /**
     * The criteria the account is found by, each a property of the user class and its value.
     *
     * @param array<string, mixed> $data the validated form state
     *
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'email' => $data['email'],
        ];
    }

    /**
     * @param class-string<UserInterface> $userClass
     * @param array<string, mixed>        $credentials
     */
    private function sendResetLink(Panel $panel, string $userClass, array $credentials): void
    {
        $users = $this->getAccountUsers();
        $user = $users->find($userClass, $credentials);

        if (! $user instanceof UserInterface || $this->accountLimiter->hitUser('request', $user, 1) !== null) {
            return;
        }

        // Security: the link goes to the address the account has stored, never to the one typed, since a database may match two spellings of an email that reach two mailboxes.
        $email = $this->accountEmails->resetPassword($panel, (string) $users->read($user, 'email'), $panel->getResetPasswordUrl($user));

        if ($this->accountMailer->deliver($email)) {
            $this->eventDispatcher->dispatch(new PasswordResetLinkSent($user));
        }
    }
}
