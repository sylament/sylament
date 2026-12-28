<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth;

use Locale;
use Sylament\Panels\Auth\Notifications\NoticeOfEmailChangeRequest;
use Sylament\Panels\Auth\Notifications\ResetPassword;
use Sylament\Panels\Auth\Notifications\VerifyEmail;
use Sylament\Panels\Auth\Notifications\VerifyEmailChange;
use Sylament\Panels\Panel;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mime\Address;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Markup;

/**
 * Builds the account emails: the recipient, the subject and locale of the request that asked, and a context of scalars,
 * because Messenger serializes it.
 *
 * @internal
 */
class AccountEmails
{
    /** The lifetime of the links the emails carry, which the reset email states. */
    private const int LINK_LIFETIME_MINUTES = 60;

    public function __construct(private readonly TranslatorInterface $translator) {}

    public function resetPassword(Panel $panel, string $recipient, string $url): ResetPassword
    {
        return $this->compose(
            new ResetPassword(),
            $panel,
            $recipient,
            $this->translator->trans('auth.notifications.reset_password.subject', domain: 'sylament-panels'),
            ['url' => $url, 'expiresInMinutes' => self::LINK_LIFETIME_MINUTES],
        );
    }

    public function verifyEmail(Panel $panel, string $recipient, string $url): VerifyEmail
    {
        return $this->compose(
            new VerifyEmail(),
            $panel,
            $recipient,
            $this->translator->trans('auth.notifications.verify_email.subject', domain: 'sylament-panels'),
            ['url' => $url],
        );
    }

    public function verifyEmailChange(Panel $panel, string $recipient, string $url): VerifyEmailChange
    {
        return $this->compose(
            new VerifyEmailChange(),
            $panel,
            $recipient,
            $this->translator->trans('auth.notifications.verify_email.subject', domain: 'sylament-panels'),
            ['url' => $url],
        );
    }

    public function noticeOfEmailChangeRequest(Panel $panel, string $recipient, string $newEmail, string $blockUrl): NoticeOfEmailChangeRequest
    {
        return $this->compose(
            new NoticeOfEmailChangeRequest(),
            $panel,
            $recipient,
            $this->translator->trans('auth.notifications.notice_of_email_change_request.subject', domain: 'sylament-panels'),
            ['url' => $blockUrl, 'newEmail' => $newEmail],
        );
    }

    /**
     * @template T of TemplatedEmail
     *
     * @param T                        $email
     * @param array<string, int|string> $context
     *
     * @return T
     */
    private function compose(TemplatedEmail $email, Panel $panel, string $recipient, string $subject, array $context): TemplatedEmail
    {
        $brandName = $panel->getBrandName();

        if ($brandName instanceof Markup) {
            $brandName = html_entity_decode(strip_tags((string) $brandName), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $locale = $this->translator->getLocale();

        $email
            // Security: an Address takes an address alone, where a string may name one person and address another (`Ada <mallory@example.com>`).
            ->to(new Address($recipient))
            ->subject($subject)
            ->locale($locale)
            ->context([...$context, 'brandName' => $brandName, 'dir' => Locale::isRightToLeft($locale) ? 'rtl' : 'ltr']);

        return $email;
    }
}
