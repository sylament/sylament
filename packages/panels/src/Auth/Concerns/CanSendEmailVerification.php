<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Concerns;

use LogicException;
use Sylament\Panels\Auth\AccountEmails;
use Sylament\Panels\Auth\AccountMailer;
use Sylament\Panels\Auth\Notifications\VerifyEmail;
use Sylament\Panels\Models\Contracts\MustVerifyEmail;
use Sylament\Panels\Panel;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\Service\Attribute\Required;

trait CanSendEmailVerification
{
    private ?AccountMailer $accountMailer = null;

    private ?AccountEmails $accountEmails = null;

    /**
     * @internal
     */
    #[Required]
    public function setAccountEmailServices(AccountMailer $accountMailer, AccountEmails $accountEmails): void
    {
        $this->accountMailer = $accountMailer;
        $this->accountEmails = $accountEmails;
    }

    abstract public function getPanel(): Panel;

    /**
     * Emails the user a link that verifies their address, while the panel asks for one and the address is not verified.
     */
    protected function sendEmailVerificationNotification(UserInterface $user): void
    {
        $panel = $this->getPanel();

        if (! $user instanceof MustVerifyEmail || $user->hasVerifiedEmail() || ! $panel->hasEmailVerification()) {
            return;
        }

        $emails = $this->getAccountEmails();
        $recipient = $user->getEmailForVerification();
        $url = $panel->getVerifyEmailUrl($user);

        $this->getAccountMailer()->send(static fn(): VerifyEmail => $emails->verifyEmail($panel, $recipient, $url));
    }

    /**
     * @internal
     */
    protected function getAccountMailer(): AccountMailer
    {
        return $this->accountMailer ?? throw $this->missingAccountEmailServices();
    }

    /**
     * @internal
     */
    protected function getAccountEmails(): AccountEmails
    {
        return $this->accountEmails ?? throw $this->missingAccountEmailServices();
    }

    private function missingAccountEmailServices(): LogicException
    {
        return new LogicException(sprintf('%s has no services to send an account email: register the class as an autowired service, so its #[Required] setters run.', static::class));
    }
}
