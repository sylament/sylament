<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth;

use Closure;
use LogicException;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Contracts\Service\ResetInterface;
use Throwable;

/**
 * Sends the account emails after the response, so a slow or failing mail server changes nothing a visitor sees.
 *
 * @internal
 */
class AccountMailer implements ResetInterface
{
    /**
     * @var list<Closure(): mixed>
     */
    private array $queue = [];

    /**
     * @param Closure(): ?MailerInterface $mailer a closure, because this service is built after every response, and building a mailer builds its transports, which throws without a valid DSN
     */
    public function __construct(
        private readonly Closure $mailer,
        private readonly LocaleSwitcher $localeSwitcher,
        private readonly ?LoggerInterface $logger = null,
    ) {}

    /**
     * Builds and delivers one email after the response. It is built there too, because an address a form or an import
     * let through and `symfony/mime` refuses would otherwise fail the request.
     *
     * @param Closure(): TemplatedEmail $email
     */
    public function send(Closure $email): void
    {
        $this->later(fn(): bool => $this->deliver($email()));
    }

    /**
     * Runs `$work` after the response, under the locale of the request that queued it, which is reset by then.
     */
    public function later(Closure $work): void
    {
        $this->getMailer();

        $locale = $this->localeSwitcher->getLocale();

        $this->queue[] = fn(): mixed => $this->localeSwitcher->runWithLocale($locale, static fn() => $work());
    }

    /**
     * Hands the email to the mailer, for work {@see later()} runs, and answers whether it took it.
     */
    public function deliver(TemplatedEmail $email): bool
    {
        $mailer = $this->getMailer();

        if ($mailer instanceof Throwable) {
            $this->logFailure($mailer, $email::class);

            return false;
        }

        try {
            $mailer->send($email);
        } catch (Throwable $exception) {
            $this->logFailure($exception, $email::class);

            return false;
        }

        return true;
    }

    public function onKernelTerminate(): void
    {
        while ($work = array_shift($this->queue)) {
            try {
                $work();
            } catch (Throwable $exception) {
                // One failed email or lookup never keeps the rest from being sent.
                $this->logFailure($exception);
            }
        }
    }

    public function reset(): void
    {
        $this->queue = [];
    }

    /**
     * The mailer, or what keeps it from being built, as a missing or invalid `MAILER_DSN` does, which only delivering reports, so it fails no request.
     */
    private function getMailer(): MailerInterface|Throwable
    {
        try {
            $mailer = ($this->mailer)();
        } catch (Throwable $exception) {
            return $exception;
        }

        return $mailer ?? throw new LogicException('The account emails need symfony/mailer: run "composer require symfony/mailer" and configure "framework.mailer".');
    }

    /**
     * @param class-string<TemplatedEmail>|null $email
     */
    private function logFailure(Throwable $exception, ?string $email = null): void
    {
        // Security: a link verifies an address or resets a password, so the exception is never logged, and its message is cut where a URL or a signature starts, to the end, since an encoded or wrapped link has no end to find.
        $this->logger?->error('An account email could not be sent.', [
            'email' => $email,
            'exception' => $exception::class,
            'reason' => preg_replace('~(?:https?(?::|%3A)|_hash).*~is', '[link]', $exception->getMessage()),
        ]);
    }
}
