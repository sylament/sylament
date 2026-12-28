<?php

declare(strict_types=1);

use Sylament\Panels\Auth\Notifications\ResetPassword as ResetPasswordEmail;
use Sylament\Panels\Auth\Pages\PasswordReset\RequestPasswordReset;
use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Tables\Testing\Testable;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Forms\Selectors as FormsSelectors;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Guests\NameFindingRequestPasswordReset;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Guests\ResponseCost;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DomCrawler\Crawler;

beforeEach(function (): void {
    $this->client = $this::getContainer()->get('test.client');
    // Asks for a link from one address, and answers the tester.
    $this->ask = function (mixed $email, string $address = '192.0.2.1', string $page = RequestPasswordReset::class, string $panel = 'account-desk'): Testable {
        $this->client->setServerParameter('REMOTE_ADDR', $address);

        return $this->createLiveComponent($page, ['panelId' => $panel], $this->client)->set('data', ['email' => $email])->call('request');
    };
    $this->linkIn = static fn(TemplatedEmail $email): string => (string) new Crawler((string) $email->getHtmlBody())->filter('a')->attr('href');
    $this->emails = fn(): array => $this::getContainer()->get('mailer.message_logger_listener')->getEvents()->getMessages();
    $this->hooks = fn(): array => $this::getContainer()->get(HookLog::class)->hooks;
});

it('answers a known, an unknown, a limited and a password-less account alike', function (): void {
    $this->seed(new Account('ada@example.com', 'hash', 'Ada'), new Account('bob@example.com', 'hash', 'Bob'), new Account('eve@example.com', '', 'Eve'));
    // One page asks for all, from an address each, so the ids a mount mints are the same in every answer.
    $page = ($this->ask)('bob@example.com', '192.0.2.9');
    $answers = [];
    $sent = [];

    foreach (['known' => 'ada@example.com', 'unknown' => 'nobody@example.com', 'limited' => 'bob@example.com', 'password-less' => 'eve@example.com'] as $kind => $email) {
        $this->client->setServerParameter('REMOTE_ADDR', '192.0.2.' . (count($answers) + 1));
        $response = $page->set('data', ['email' => $email])->call('request')->assertNotified('We have emailed your password reset link.')->response();
        $cost = $this::getContainer()->get(ResponseCost::class);
        $sent[$kind] = count(($this->emails)());
        $answers[$kind] = [
            'status' => $response->getStatusCode(),
            'body' => $response->getContent(),
            'ran a statement' => $cost->ranStatement,
            'limiter writes' => $cost->limiterWrites,
        ];
    }

    expect($answers['known'])->toMatchArray(['status' => 200, 'ran a statement' => false, 'limiter writes' => 1])
        ->and(new Crawler((string) $answers['known']['body'])->filter(Selectors::field('email'))->attr('value'))->toBe('')
        ->and($answers['unknown'])->toBe($answers['known'])
        ->and($answers['limited'])->toBe($answers['known'])
        ->and($answers['password-less'])->toBe($answers['known'])
        ->and($sent)->toBe(['known' => 1, 'unknown' => 0, 'limited' => 0, 'password-less' => 1]);
});

it('emails the stored address a link that opens the reset page, and dispatches PasswordResetLinkSent', function (): void {
    $this->seed(new Account('ada@example.com', 'hash', 'Ada'));
    $this->client->setServerParameter('HTTP_HOST', 'guests.desk.test');

    ($this->ask)('ada@elsewhere.example', page: NameFindingRequestPasswordReset::class, panel: 'guests-desk-hosted')->assertNoRedirect();

    $emails = ($this->emails)();

    expect($emails)->toHaveCount(1)
        ->and($emails[0])->toBeInstanceOf(ResetPasswordEmail::class)
        ->and($emails[0]->getTo()[0]->getAddress())->toBe('ada@example.com')
        ->and(($this->hooks)())->toBe(['password reset link sent: ada@example.com']);

    $page = $this->client->request('GET', ($this->linkIn)($emails[0]));

    expect($this->client->getResponse()->getStatusCode())->toBe(200)
        ->and($page->filter(Selectors::field('email'))->attr('value'))->toBe('ada@example.com');
});

it('dispatches nothing for an email the mail server refuses', function (): void {
    $this->seed(new Account('unreachable@example.com', 'hash', 'Ada'));

    ($this->ask)('unreachable@example.com')->assertNotified('We have emailed your password reset link.');

    expect(($this->hooks)())->toBe([]);
});

it('writes that email in the locale of the request that asked for it', function (): void {
    $this::bootKernel(['environment' => 'accept_language']);
    $this->client = $this::getContainer()->get('test.client');
    $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', 'sk');
    $this->seed(new Account('ada@example.com', 'hash', 'Ada'));

    ($this->ask)('ada@example.com');

    $emails = ($this->emails)();

    expect($emails)->toHaveCount(1)
        ->and($emails[0]->getSubject())->toBe('Obnovenie hesla')
        ->and(new Crawler((string) $emails[0]->getHtmlBody())->filter('body')->text())->toContain('Žiadosť o obnovenie hesla pre váš účet.');
});

it('stops after two requests a minute', function (): void {
    $this->seed(new Account('ada@example.com', 'hash', 'Ada'));

    ($this->ask)('nobody@example.com');
    ($this->ask)('somebody@example.com');
    ($this->ask)('ada@example.com')->assertNotified('Too many requests')->assertNotNotified();

    expect(($this->emails)())->toBe([]);
});

it('answers a list or no email where one belongs with a validation error', function (mixed $email): void {
    $this->seed(new Account('ada@example.com', 'hash', 'Ada'), new Account('bob@example.com', 'hash', 'Bob'));

    $tester = ($this->ask)($email)->assertNotNotified();

    expect($tester->render()->crawler()->filter(FormsSelectors::ERROR_MESSAGE)->count())->toBeGreaterThan(0)
        ->and(($this->emails)())->toBe([]);
})->with([
    'a list' => [['ada@example.com', 'bob@example.com']],
    'nothing' => [null],
]);

it('renders its hooks around the form, and the sign-in link only beside a login page', function (): void {
    $desk = $this->client->request('GET', '/account-desk/password-reset/request');
    $guests = $this->client->request('GET', '/guests-desk/password-reset/request');

    expect($desk->filter(Selectors::DOCUMENT_TITLE)->text())->toStartWith('Reset your password')
        ->and($desk)->toContainElement(Selectors::PAGE_HEADING, 'Forgot password?')
        ->and($desk)->toContainElement(Selectors::formSubmittingTo('request') . ' ' . Selectors::FORM_SUBMIT_BUTTON, 'Send email')
        ->and($desk->filter(Selectors::SIMPLE_HEADER_SUBHEADING . ' a[href="http://localhost/account-desk/login"]')->text())->toEndWith('back to login')
        ->and($guests->filter(Selectors::SIMPLE_HEADER_SUBHEADING))->toHaveCount(0)
        ->and($guests->filter('[data-fixture-hook], ' . Selectors::FORM)->each(static fn(Crawler $node): string => $node->attr('data-fixture-hook') ?? 'form'))->toBe([
            PanelsRenderHook::AUTH_PASSWORD_RESET_REQUEST_FORM_BEFORE,
            'form',
            PanelsRenderHook::AUTH_PASSWORD_RESET_REQUEST_FORM_AFTER,
        ]);
});

it('points the sign-in link back in the direction of the locale', function (string $locale, string $icon): void {
    $this::bootKernel(['environment' => 'accept_language']);

    $page = $this::getContainer()->get('test.client')->request('GET', '/account-desk/password-reset/request', server: ['HTTP_ACCEPT_LANGUAGE' => $locale]);

    expect($page)->toContainElement(Selectors::SIMPLE_HEADER_SUBHEADING . ' a svg title', $icon);
})->with([
    'left to right' => ['en', 'arrow-left-20-solid'],
    'right to left' => ['ar', 'arrow-right-20-solid'],
]);
