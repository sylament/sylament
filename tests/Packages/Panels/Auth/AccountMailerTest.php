<?php

declare(strict_types=1);

use Psr\Log\AbstractLogger;
use Sylament\Panels\Auth\AccountEmails;
use Sylament\Panels\Auth\AccountMailer;
use Sylament\Panels\Panel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Contracts\Translation\TranslatorInterface;

beforeEach(function (): void {
    $this->emails = new AccountEmails($this::getContainer()->get(TranslatorInterface::class));
    $this->panel = Panel::make()->id('mails');
    $this->sentSubjects = fn(): array => array_map(
        static fn(RawMessage $message): string => $message instanceof Email ? (string) $message->getSubject() : '',
        $this::getContainer()->get('mailer.message_logger_listener')->getEvents()->getMessages(),
    );
    $this->terminate = fn() => $this::$kernel->terminate(Request::create('/'), new Response());
});

it('sends after the response, in order', function (): void {
    $mailer = $this::getContainer()->get(AccountMailer::class);

    $mailer->send($this->emails->resetPassword($this->panel, 'ada@example.com', 'https://example.com/a'));
    $mailer->later(function () use ($mailer): void {
        $mailer->deliver($this->emails->verifyEmail($this->panel, 'ada@example.com', 'https://example.com/b'));
    });
    $mailer->send($this->emails->noticeOfEmailChangeRequest($this->panel, 'ada@example.com', 'new@example.com', 'https://example.com/c'));

    expect(($this->sentSubjects)())->toBe([]);

    ($this->terminate)();

    expect(($this->sentSubjects)())->toBe(['Reset your password', 'Verify your email address', 'Your email address is being changed']);
});

it('runs deferred work in the locale of the request that queued it', function (): void {
    $switcher = $this::getContainer()->get(LocaleSwitcher::class);
    $mailer = $this::getContainer()->get(AccountMailer::class);

    $switcher->runWithLocale('sk', function () use ($mailer): void {
        $mailer->later(function () use ($mailer): void {
            $mailer->deliver($this->emails->resetPassword($this->panel, 'ada@example.com', 'https://example.com/a'));
        });
    });

    ($this->terminate)();

    expect(($this->sentSubjects)())->toBe(['Obnovenie hesla'])
        ->and($switcher->getLocale())->toBe('en');
});

it('logs a failed email without its link, and sends the next', function (): void {
    $transport = new class implements MailerInterface {
        /** @var list<string> */
        public array $sent = [];

        public function send(RawMessage $message, ?Envelope $envelope = null): void
        {
            $subject = $message instanceof Email ? (string) $message->getSubject() : '';

            if ($subject === 'Reset your password') {
                throw new TransportException('Could not send https://example.com/secret?_hash=abc');
            }

            $this->sent[] = $subject;
        }
    };
    $logger = new class extends AbstractLogger {
        /** @var list<array{string, array<array-key, mixed>}> */
        public array $records = [];

        public function log($level, string|Stringable $message, array $context = []): void
        {
            $this->records[] = [(string) $message, $context];
        }
    };
    $mailer = new AccountMailer($transport, $this::getContainer()->get(LocaleSwitcher::class), $logger);

    $mailer->send($this->emails->resetPassword($this->panel, 'ada@example.com', 'https://example.com/secret?_hash=abc'));
    $mailer->later(static fn(): never => throw new RuntimeException('No row for https://example.com/secret?_hash=abc'));
    $mailer->send($this->emails->verifyEmail($this->panel, 'ada@example.com', 'https://example.com/secret?_hash=abc'));
    $mailer->onKernelTerminate();

    $log = json_encode($logger->records, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

    expect($transport->sent)->toBe(['Verify your email address'])
        ->and($logger->records)->toHaveCount(2)
        ->and($log)->toContain('ResetPassword', 'Could not send', 'RuntimeException')
        ->not->toContain('example.com/secret', '_hash');
});

it('forgets what a request left when the kernel resets', function (): void {
    $mailer = $this::getContainer()->get(AccountMailer::class);
    $mailer->send($this->emails->resetPassword($this->panel, 'ada@example.com', 'https://example.com/a'));

    $this::getContainer()->get('services_resetter')->reset();
    ($this->terminate)();

    expect(($this->sentSubjects)())->toBe([]);
});

it('throws naming symfony/mailer once used on a kernel without a mailer', function (): void {
    $mailer = new AccountMailer(null, $this::getContainer()->get(LocaleSwitcher::class));
    $email = $this->emails->resetPassword($this->panel, 'ada@example.com', 'https://example.com/a');

    expect(fn() => $mailer->send($email))->toThrow(LogicException::class, 'symfony/mailer')
        ->and(fn() => $mailer->later(static fn(): null => null))->toThrow(LogicException::class, 'symfony/mailer')
        ->and(fn() => $mailer->deliver($email))->toThrow(LogicException::class, 'symfony/mailer');
});
