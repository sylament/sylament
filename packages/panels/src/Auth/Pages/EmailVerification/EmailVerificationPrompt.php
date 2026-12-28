<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Pages\EmailVerification;

use LogicException;
use Sylament\Actions\Action;
use Sylament\Notifications\Notification;
use Sylament\Panels\Auth\AccountLimiter;
use Sylament\Panels\Auth\AccountUsers;
use Sylament\Panels\Auth\Concerns\CanSendEmailVerification;
use Sylament\Panels\Models\Contracts\MustVerifyEmail;
use Sylament\Panels\Pages\SimplePage;
use Sylament\Panels\Panel;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Sylament\Support\Enums\Size;
use Sylament\Support\Twig\Template;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Twig\Markup;

/**
 * The page a panel's `emailVerification()` names for a user whose address is not verified: it names the address and
 * sends the link again when asked.
 */
#[AsLiveComponent]
class EmailVerificationPrompt extends SimplePage
{
    use CanSendEmailVerification;

    private ?AccountUsers $accountUsers = null;

    private ?AccountLimiter $accountLimiter = null;

    /**
     * @internal
     */
    #[Required]
    public function setVerificationServices(AccountUsers $accountUsers, AccountLimiter $accountLimiter): void
    {
        $this->accountUsers = $accountUsers;
        $this->accountLimiter = $accountLimiter;
    }

    public static function getRouteName(Panel $panel): string
    {
        return $panel->generateRouteName('auth.email-verification.prompt');
    }

    /**
     * @throws AccessDeniedException for a guest, whom the firewall's entry point then sends to sign in
     */
    public function mount(): void
    {
        $this->getVerifiable();
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Text::make(new TranslatableMessage('auth.pages.email_verification.email_verification_prompt.messages.notification_sent', ['email' => $this->getVerifiable()->getEmailForVerification()], 'sylament-panels')),
                Text::make(new Template('@SylamentPanels/partials/EmailVerificationPrompt/Resend.html.twig', ['resendNotificationAction' => $this->getAction('resendNotification')])),
            ]);
    }

    public function resendNotificationAction(): Action
    {
        return Action::make('resendNotification')
            ->link()
            ->label(new TranslatableMessage('auth.pages.email_verification.email_verification_prompt.actions.resend_notification.label', [], 'sylament-panels')->trans($this->getTranslator()) . '.')
            ->size(Size::Small)
            ->action(function (Action $action): void {
                $user = $this->getVerifiable();

                if ($user->hasVerifiedEmail()) {
                    // The page's own URL sends a verified user on to where the opened link would.
                    $action->redirect($this->getPanel()->route('auth.email-verification.prompt'));

                    return;
                }

                if (! $user instanceof UserInterface) {
                    throw new LogicException(sprintf('%s::getVerifiable() answered a %s, and a link is signed for a user alone: return the signed-in one, which implements %s.', static::class, get_debug_type($user), UserInterface::class));
                }

                $limiter = $this->accountLimiter ?? throw $this->missingVerificationServices();
                $seconds = $limiter->hitAddress('resendNotification', 2) ?? $limiter->hitUser('resendNotification', $user, 2);

                if ($seconds !== null) {
                    $this->getRateLimitedNotification($seconds)?->send();

                    return;
                }

                $this->sendEmailVerificationNotification($user);

                Notification::make()
                    ->title(new TranslatableMessage('auth.pages.email_verification.email_verification_prompt.notifications.notification_resent.title', [], 'sylament-panels'))
                    ->success()
                    ->send();
            });
    }

    public function getTitle(): string|Markup
    {
        return static::$title ?? new TranslatableMessage('auth.pages.email_verification.email_verification_prompt.title', [], 'sylament-panels')->trans($this->getTranslator());
    }

    public function getHeading(): string|Markup|null
    {
        return $this->heading ?? new TranslatableMessage('auth.pages.email_verification.email_verification_prompt.heading', [], 'sylament-panels')->trans($this->getTranslator());
    }

    /**
     * The signed-in user, whom the page asks to verify an address.
     *
     * @throws AccessDeniedException for a guest
     * @throws LogicException        for a user class that cannot say whether its address is verified
     */
    protected function getVerifiable(): MustVerifyEmail
    {
        $user = ($this->accountUsers ?? throw $this->missingVerificationServices())->getUser();

        if (! $user instanceof MustVerifyEmail) {
            throw new LogicException(sprintf('The user class "%s" names no email address to verify: implement %s on it.', $user::class, MustVerifyEmail::class));
        }

        return $user;
    }

    protected function getRateLimitedNotification(int $seconds): ?Notification
    {
        return Notification::make()
            ->title(new TranslatableMessage('auth.pages.email_verification.email_verification_prompt.notifications.notification_resend_throttled.title', [], 'sylament-panels'))
            ->body(new TranslatableMessage('auth.pages.email_verification.email_verification_prompt.notifications.notification_resend_throttled.body', ['seconds' => $seconds], 'sylament-panels'))
            ->danger();
    }

    private function missingVerificationServices(): LogicException
    {
        return new LogicException(sprintf('%s has no services to read its user and count its attempts: register the class as an autowired service, so its #[Required] setters run.', static::class));
    }
}
