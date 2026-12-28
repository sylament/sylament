<?php

declare(strict_types=1);

use Psr\Log\AbstractLogger;
use Sylament\Panels\Auth\AccountEmails;
use Sylament\Panels\Auth\AccountMailer;
use Sylament\Panels\Auth\Notifications\ResetPassword;
use Sylament\Panels\Panel;
use Sylament\Panels\SylamentPanelsBundle;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Argument\ServiceClosureArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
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

    $mailer->send(fn(): TemplatedEmail => $this->emails->resetPassword($this->panel, 'ada@example.com', 'https://example.com/a'));
    $mailer->later(function () use ($mailer): void {
        $mailer->deliver($this->emails->verifyEmail($this->panel, 'ada@example.com', 'https://example.com/b'));
    });
    $mailer->send(fn(): TemplatedEmail => $this->emails->noticeOfEmailChangeRequest($this->panel, 'ada@example.com', 'new@example.com', 'https://example.com/c'));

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

            $reason = [
                'Reset your password' => 'Could not send https://example.com/secret?_hash=abc',
                'Your email address is being changed' => 'The API answered {"link":"https:\\/\\/example.com\\/secret?_hash=abc"}',
                'Verify your email address' => null,
            ][$subject];

            if ($reason !== null) {
                throw new TransportException($reason);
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
    $mailer = new AccountMailer(static fn(): MailerInterface => $transport, $this::getContainer()->get(LocaleSwitcher::class), $logger);

    $mailer->send(fn(): TemplatedEmail => $this->emails->resetPassword($this->panel, 'ada@example.com', 'https://example.com/secret?_hash=abc'));
    $mailer->later(static fn(): never => throw new RuntimeException('No row for https://example.com/secret?_hash=abc'));
    $mailer->send(fn(): TemplatedEmail => $this->emails->verifyEmail($this->panel, 'ada@example.com', 'https://example.com/secret?_hash=abc'));
    $mailer->send(fn(): TemplatedEmail => $this->emails->noticeOfEmailChangeRequest($this->panel, 'ada@example.com', 'new@example.com', 'https://example.com/secret?_hash=abc'));
    $mailer->later(static fn(): never => throw new RuntimeException('GET /admin/password-reset/reset?_hash=abc answered 500'));
    $mailer->later(static fn(): never => throw new RuntimeException("Rejected body: url=https%3A%2F%2Fexample.com%2Fsecret%3F_hash%3Dabc"));
    $mailer->later(static fn(): never => throw new RuntimeException("Rejected part: https://example.com/secret?_ha=\r\nsh=3Dabc"));
    $mailer->onKernelTerminate();

    $log = json_encode($logger->records, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

    expect($transport->sent)->toBe(['Verify your email address'])
        ->and($logger->records)->toHaveCount(6)
        ->and($log)->toContain('ResetPassword', 'Could not send', 'RuntimeException')
        ->not->toContain('secret', '_hash', 'abc');
});

it('answers whether the mailer took an email', function (): void {
    $switcher = $this::getContainer()->get(LocaleSwitcher::class);
    $email = $this->emails->resetPassword($this->panel, 'ada@example.com', 'https://example.com/a');
    $refusing = new AccountMailer(static fn(): MailerInterface => new class implements MailerInterface {
        public function send(RawMessage $message, ?Envelope $envelope = null): void
        {
            throw new TransportException('Refused.');
        }
    }, $switcher);
    $unbuilt = new AccountMailer(static fn(): never => throw new RuntimeException('The mailer DSN is invalid.'), $switcher);

    expect($this::getContainer()->get(AccountMailer::class)->deliver($email))->toBeTrue()
        ->and($refusing->deliver($email))->toBeFalse()
        ->and($unbuilt->deliver($email))->toBeFalse();
});

it('fails no request for an address the mailer refuses, and sends the next email', function (): void {
    $mailer = $this::getContainer()->get(AccountMailer::class);

    $mailer->send(fn(): TemplatedEmail => $this->emails->verifyEmail($this->panel, 'a..b@example.com', 'https://example.com/a'));
    $mailer->send(fn(): TemplatedEmail => $this->emails->verifyEmail($this->panel, 'ada@example.com', 'https://example.com/a'));

    ($this->terminate)();

    expect(($this->sentSubjects)())->toBe(['Verify your email address']);
});

it('forgets what a request left when the kernel resets', function (): void {
    $mailer = $this::getContainer()->get(AccountMailer::class);
    $mailer->send(fn(): TemplatedEmail => $this->emails->resetPassword($this->panel, 'ada@example.com', 'https://example.com/a'));

    $this::getContainer()->get('services_resetter')->reset();
    ($this->terminate)();

    expect(($this->sentSubjects)())->toBe([]);
});

it('throws naming symfony/mailer once used on a kernel without a mailer', function (): void {
    $mailer = new AccountMailer(static fn(): null => null, $this::getContainer()->get(LocaleSwitcher::class));
    $email = $this->emails->resetPassword($this->panel, 'ada@example.com', 'https://example.com/a');

    expect(fn() => $mailer->send(static fn(): TemplatedEmail => $email))->toThrow(LogicException::class, 'symfony/mailer')
        ->and(fn() => $mailer->later(static fn(): null => null))->toThrow(LogicException::class, 'symfony/mailer')
        ->and(fn(): bool => $mailer->deliver($email))->toThrow(LogicException::class, 'symfony/mailer');
});

it('logs a mailer that cannot be built, and throws nothing into the request', function (): void {
    $logger = new class extends AbstractLogger {
        /** @var list<array<array-key, mixed>> */
        public array $records = [];

        public function log($level, string|Stringable $message, array $context = []): void
        {
            $this->records[] = $context;
        }
    };
    $mailer = new AccountMailer(
        static fn(): never => throw new RuntimeException('The mailer DSN is invalid.'),
        $this::getContainer()->get(LocaleSwitcher::class),
        $logger,
    );

    $mailer->send(fn(): TemplatedEmail => $this->emails->resetPassword($this->panel, 'ada@example.com', 'https://example.com/a'));
    $mailer->later(static fn(): null => null);

    expect($logger->records)->toBe([]);

    $mailer->onKernelTerminate();

    expect($logger->records)->toBe([['email' => ResetPassword::class, 'exception' => RuntimeException::class, 'reason' => 'The mailer DSN is invalid.']]);
});

it('builds no mail transport after a response that queued no email', function (): void {
    ($this->terminate)();

    expect($this::getContainer()->initialized(AccountMailer::class))->toBeTrue()
        ->and($this::getContainer()->initialized('mailer.transports'))->toBeFalse();
});

it('wires the mailer null-on-invalid and unbuilt, so a kernel without symfony/mailer compiles it', function (): void {
    $container = new ContainerBuilder(new ParameterBag(['kernel.environment' => 'test', 'kernel.bundles' => [], 'kernel.debug' => true, 'kernel.project_dir' => dirname(__DIR__, 4), 'kernel.build_dir' => WorkerDirectory::path(), 'kernel.cache_dir' => WorkerDirectory::path()]));
    new SylamentPanelsBundle()->getContainerExtension()?->load([], $container);

    $mailer = $container->getDefinition(AccountMailer::class)->getArgument('$mailer');

    expect($mailer)->toBeInstanceOf(ServiceClosureArgument::class);

    [$reference] = $mailer->getValues();

    expect((string) $reference)->toBe('mailer.mailer')
        ->and($reference->getInvalidBehavior())->toBe(ContainerInterface::NULL_ON_INVALID_REFERENCE);
});
