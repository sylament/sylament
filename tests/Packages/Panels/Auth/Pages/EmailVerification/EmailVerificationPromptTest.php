<?php

declare(strict_types=1);

use Sylament\Panels\Auth\Notifications\VerifyEmail;
use Sylament\Panels\Auth\Pages\EmailVerification\EmailVerificationPrompt;
use Sylament\Panels\Models\Contracts\MustVerifyEmail;
use Sylament\Tables\Testing\Testable;
use Sylament\Tests\Fixtures\Actions\Selectors as ActionsSelectors;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Entity\Patron;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Verified\ContactPrompt;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\Selectors as SchemasSelectors;
use Symfony\Component\Security\Core\User\UserInterface;

beforeEach(function (): void {
    $this->client = $this::getContainer()->get('test.client');
    $this->ada = new Account('ada@example.com', 'hash', 'Ada');
    $this->bob = new Account('bob@example.com', 'hash', 'Bob');
    $this->seed($this->ada, $this->bob);
    $this->prompt = 'http://localhost/verified-desk/email-verification/prompt';

    // Hands the tester the account the test process's manager holds, since it mounts the page there, outside any request.
    $this->mountPrompt = fn(UserInterface $account): Testable => $this->createLiveComponent(EmailVerificationPrompt::class, ['panelId' => 'verified-desk'], $this->client)->actingAs($this->reload($account), 'account_desk');
    $this->emails = fn(): array => $this::getContainer()->get('mailer.message_logger_listener')->getEvents()->getMessages();
    $this->get = function (string $url): array {
        $this->client->request('GET', $url);

        return [$this->client->getResponse()->getStatusCode(), $this->client->getResponse()->headers->get('Location')];
    };
    $this->verify = function (Account $account): void {
        $this->reload($account)->markEmailAsVerified();
        $this->entityManager()->flush();
    };
});

it('names the address and sends another link when asked', function (): void {
    $this->client->loginUser($this->ada, 'account_desk');
    $page = $this->visit($this->prompt, $this->client);

    expect($page->filter(Selectors::DOCUMENT_TITLE)->text())->toStartWith('Verify your email address')
        ->and($page)->toContainElement(Selectors::PAGE_HEADING, 'Verify your email address')
        ->and($page)->toContainElement(SchemasSelectors::TEXT, "We've sent an email to ada@example.com containing instructions on how to verify your email address.")
        ->and($page)->toContainElement(SchemasSelectors::TEXT, 'Not received the email we sent? Resend it.')
        ->and($page)->toContainButtons(SchemasSelectors::TEXT . ' ' . ActionsSelectors::trigger('resendNotification'), ['Resend it.'])
        ->and(($this->emails)())->toBe([]);

    ($this->mountPrompt)($this->ada)->call('mountAction', ['name' => 'resendNotification'])->assertNotified("We've resent the email.");
    $emails = ($this->emails)();

    expect($emails)->toHaveCount(1)
        ->and($emails[0])->toBeInstanceOf(VerifyEmail::class)
        ->and($emails[0]->getTo()[0]->getAddress())->toBe('ada@example.com')
        ->and($emails[0]->getHtmlBody())->toContain('href="http://localhost/verified-desk/email-verification/verify?');
});

it('sends two links a minute at most, by address and by user', function (array $attempts): void {
    foreach ($attempts as $attempt => [$name, $address]) {
        $this->client->setServerParameter('REMOTE_ADDR', $address);
        ($this->mountPrompt)($this->{$name})->call('mountAction', ['name' => 'resendNotification'])->assertNotified($attempt < 2 ? "We've resent the email." : 'Too many resend attempts');

        expect(($this->emails)())->toHaveCount($attempt < 2 ? 1 : 0);
    }
})->with([
    'by address' => [[['ada', '192.0.2.1'], ['ada', '192.0.2.1'], ['bob', '192.0.2.1']]],
    'by user' => [[['ada', '192.0.2.1'], ['ada', '192.0.2.2'], ['ada', '192.0.2.3']]],
]);

it('sends a verified user on to the panel', function (): void {
    $this->client->loginUser($this->ada, 'account_desk');

    expect(($this->get)('/verified-desk/members?tab=2'))->toBe([302, $this->prompt]);

    ($this->verify)($this->ada);

    expect(($this->get)($this->prompt))->toBe([302, 'http://localhost/verified-desk/members?tab=2'])
        ->and(($this->get)($this->prompt))->toBe([302, 'http://localhost/verified-desk']);
});

it('sends a user verified since the page opened on to the panel in place of another link', function (): void {
    $prompt = ($this->mountPrompt)($this->ada);
    $prompt->render();
    ($this->verify)($this->ada);

    $prompt->call('mountAction', ['name' => 'resendNotification'])->assertRedirect($this->prompt)->assertNotNotified();

    expect(($this->emails)())->toBe([])
        ->and(($this->get)($this->prompt))->toBe([302, 'http://localhost/verified-desk']);
});

it('refuses a guest', function (): void {
    $this->client->loginUser($this->ada, 'account_desk');
    $page = $this->visit('/unruled-desk/email-verification/prompt', $this->client)->filter(Selectors::SIMPLE_PAGE);
    $this->client->getCookieJar()->clear();

    expect(($this->get)('/unruled-desk/email-verification/prompt'))->toBe([302, 'http://localhost/account-desk/login']);

    $this->client->request('POST', $page->attr('data-live-url-value') . '/mountAction', ['data' => json_encode([
        'props' => $this::liveProps($page),
        'args' => ['name' => 'resendNotification'],
    ], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

    expect($this->client->getResponse()->getStatusCode())->toBe(204)
        ->and($this->client->getResponse()->headers->get('Location'))->toBe('http://localhost/account-desk/login')
        ->and(($this->emails)())->toBe([]);
});

it('throws for a user class that names no address to verify, naming the contract', function (): void {
    $this->seed($patron = new Patron('eve'));

    expect(fn() => ($this->mountPrompt)($patron)->render())->toThrow(static function (LogicException $exception): void {
        expect($exception->getMessage())->toContain(Patron::class)->toContain(MustVerifyEmail::class);
    });
});

it('refuses to send a link for a verifiable that is no user, naming the method', function (): void {
    $prompt = $this->createLiveComponent(ContactPrompt::class, ['panelId' => 'verified-desk'], $this->client)->actingAs($this->reload($this->ada), 'account_desk');

    expect($prompt->render()->crawler())->toContainElement(SchemasSelectors::TEXT, "We've sent an email to contact@example.com containing instructions on how to verify your email address.")
        ->and(fn() => $prompt->call('mountAction', ['name' => 'resendNotification']))->toThrow(static function (LogicException $exception): void {
            expect($exception->getMessage())->toContain(ContactPrompt::class . '::getVerifiable()')->toContain(UserInterface::class);
        });
});
