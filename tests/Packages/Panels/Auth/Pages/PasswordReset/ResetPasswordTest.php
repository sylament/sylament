<?php

declare(strict_types=1);

use Sylament\Notifications\Testing\NotificationRecorder;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Entity\Attendant;
use Sylament\Tests\Fixtures\Entity\HeadAttendant;
use Sylament\Tests\Fixtures\Entity\Resident;
use Sylament\Tests\Fixtures\Entity\ResidentAddress;
use Sylament\Tests\Fixtures\Entity\ResidentRole;
use Sylament\Tests\Fixtures\Forms\Selectors as FormsSelectors;
use Sylament\Tests\Fixtures\Notifications\Selectors as NotificationsSelectors;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\PasswordHasher\Hasher\NativePasswordHasher;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactory;
use Symfony\Component\PasswordHasher\Hasher\Pbkdf2PasswordHasher;

beforeEach(function (): void {
    $this->client = $this::getContainer()->get('test.client');
    $this->ada = new Account('ada@example.com', password_hash('secret', PASSWORD_BCRYPT, ['cost' => 4]), 'Ada');
    $this->seed($this->ada);
    $this->linkFor = fn(Account|Attendant|Resident $account, string $panel = 'account-desk', array $parameters = []): string => $this::getContainer()->get(PanelRegistry::class)->get($panel)->getResetPasswordUrl($account, $parameters);
    // Posts a live action from the props a page rendered, as its browser does: the page reads its link off the request that loads it, and the tester mounts outside any.
    $this->submit = function (Crawler $page, string $action, array $data, array $props = []): Response {
        $url = $page->filter(Selectors::SIMPLE_PAGE)->attr('data-live-url-value');
        $this->client->request('POST', "{$url}/{$action}", ['data' => json_encode([
            'props' => [...$this::renderedLiveProps($page), ...$props],
            'updated' => ['data' => $data],
        ], JSON_THROW_ON_ERROR)]);

        return $this->client->getResponse();
    };
    $this->signer = fn(): UriSigner => $this::getContainer()->get('uri_signer');
    $this->newPassword = ['password' => 'correct horse', 'passwordConfirmation' => 'correct horse'];
    $this->notified = fn(): array => array_column($this::getContainer()->get(NotificationRecorder::class)->sent(), 'title');
    $this->hasPassword = fn(string $password): bool => password_verify($password, $this->reload($this->ada)->password);
});

it('sets the new password, dispatches PasswordReset, ends every other session and sends the user to sign in', function (): void {
    $elsewhere = $this::getContainer()->get('test.client');
    $elsewhere->loginUser($this->ada, 'account_desk');
    $elsewhere->request('GET', '/account-desk');

    expect($elsewhere->getResponse()->getStatusCode())->toBe(200);

    $response = ($this->submit)($this->client->request('GET', ($this->linkFor)($this->ada)), 'resetPassword', $this->newPassword);

    expect($response->isRedirect('http://localhost/account-desk/login'))->toBeTrue()
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe(['password reset: ada@example.com'])
        ->and(($this->hasPassword)('correct horse'))->toBeTrue()
        ->and($this->client->followRedirect())->toContainElement(NotificationsSelectors::TITLE, 'Your password has been reset.');

    $this->client->request('GET', '/account-desk');

    expect($this->client->getResponse()->isRedirect('http://localhost/account-desk/login'))->toBeTrue();

    $elsewhere->request('GET', '/account-desk');

    expect($elsewhere->getResponse()->isRedirect('http://localhost/account-desk/login'))->toBeTrue();
});

it("takes a link under an import prefix and on a panel's domain", function (string $environment, string $prefix): void {
    $this::bootKernel(['environment' => $environment]);
    $this->client = $this::getContainer()->get('test.client');
    $this->client->setServerParameter('HTTP_HOST', 'guests.desk.test');
    $desk = "http://guests.desk.test{$prefix}/guests-desk-hosted";

    ($this->submit)($this->client->request('GET', "{$desk}/password-reset/request"), 'request', ['email' => 'ada@example.com']);

    $emails = $this::getContainer()->get('mailer.message_logger_listener')->getEvents()->getMessages();

    expect($emails)->toHaveCount(1);

    $link = (string) new Crawler((string) $emails[0]->getHtmlBody())->filter('a')->attr('href');

    expect($link)->toStartWith("{$desk}/password-reset/reset?");

    $response = ($this->submit)($this->client->request('GET', $link), 'resetPassword', $this->newPassword);

    expect($response->isRedirect($desk))->toBeTrue()
        ->and(($this->hasPassword)('correct horse'))->toBeTrue();
})->with([
    "a panel's domain" => ['test', ''],
    'a prefixed import' => ['prefixed_panel_routes', '/en'],
    'a localized import' => ['localized_panel_routes', '/fr'],
]);

it('takes a link its application gave a parameter of its own', function (): void {
    $response = ($this->submit)($this->client->request('GET', ($this->linkFor)($this->ada, parameters: ['welcome' => '1'])), 'resetPassword', $this->newPassword);

    expect($response->isRedirect('http://localhost/account-desk/login'))->toBeTrue()
        ->and(($this->hasPassword)('correct horse'))->toBeTrue();
});

it("hashes the password with the hasher of the user's own class, where the page looks users up by its parent", function (): void {
    $head = new HeadAttendant('eve@example.com', 'secret');
    $this->seed($head);
    $hashers = new PasswordHasherFactory([HeadAttendant::class => new Pbkdf2PasswordHasher(iterations: 1), Attendant::class => new NativePasswordHasher(cost: 4)]);
    $this->client->disableReboot();
    $this::getContainer()->set('security.password_hasher_factory', $hashers);

    ($this->submit)($this->client->request('GET', ($this->linkFor)($head, 'guests-desk-attendants')), 'resetPassword', $this->newPassword);

    expect($hashers->getPasswordHasher($head)->verify($this->reload($head)->password, 'correct horse'))->toBeTrue();
});

it('hashes the password with the hasher the user names', function (): void {
    $this->seed($resident = new Resident('eve@example.com', 'old hash', ResidentRole::Tenant, new DateTimeImmutable('2020-01-01'), new ResidentAddress('Mill Lane')));

    ($this->submit)($this->client->request('GET', ($this->linkFor)($resident, 'profiles-desk-members')), 'resetPassword', $this->newPassword);

    expect(password_verify('correct horse', $this->reload($resident)->passwordHash))->toBeTrue();
});

it('refuses a link that expired, was forged, was used, or names no account, with one answer', function (Closure $link): void {
    $this->client->request('GET', $link($this));

    expect($this->client->getResponse()->isRedirect('http://localhost/account-desk/password-reset/request'))->toBeTrue()
        ->and($this->client->followRedirect())->toContainElement(NotificationsSelectors::TITLE, 'This password reset link is invalid or has expired.');
})->with([
    'an expired link' => [static fn(object $test): string => ($test->signer)()->sign('http://localhost/account-desk/password-reset/reset?email=ada%40example.com', time() - 5, json_encode(['ada@example.com', $test->ada->password]))],
    'a forged link' => [static fn(object $test): string => ($test->linkFor)(new Account('ada@example.com', 'another hash'))],
    'a used link' => [static function (object $test): string {
        $link = ($test->linkFor)($test->ada);
        ($test->submit)($test->client->request('GET', $link), 'resetPassword', $test->newPassword);
        $test->client->followRedirect();

        return $link;
    }],
    'a link to no account' => [static fn(object $test): string => ($test->linkFor)(new Account('nobody@example.com', $test->ada->password))],
    'an added parameter, which the router reads as its own' => [static fn(object $test): string => ($test->linkFor)($test->ada) . '&_query=1'],
    'a list where the email belongs' => [static fn(): string => '/account-desk/password-reset/reset?email[]=ada%40example.com&_expiration[]=1&_hash[]=1'],
    'an email that is no text' => [static fn(): string => '/account-desk/password-reset/reset?email=%FF%00&_expiration=1&_hash=1'],
    'no query' => [static fn(): string => '/account-desk/password-reset/reset'],
]);

it('refuses the form once the password changed after the page loaded', function (): void {
    $page = $this->client->request('GET', ($this->linkFor)($this->ada));

    ($this->submit)($page, 'resetPassword', $this->newPassword);
    $response = ($this->submit)($page, 'resetPassword', ['password' => 'battery staple', 'passwordConfirmation' => 'battery staple']);

    expect($response->isRedirect('http://localhost/account-desk/password-reset/request'))->toBeTrue()
        ->and(($this->notified)())->toBe(['This password reset link is invalid or has expired.'])
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
        ->and(($this->hasPassword)('correct horse'))->toBeTrue();
});

it('refuses props that name another email', function (): void {
    $bob = new Account('bob@example.com', $this->ada->password, 'Bob');
    $this->seed($bob);

    $response = ($this->submit)($this->client->request('GET', ($this->linkFor)($this->ada)), 'resetPassword', $this->newPassword, ['email' => 'bob@example.com']);

    expect($response->getStatusCode())->toBe(400)
        ->and($this->reload($bob)->password)->toBe($this->ada->password)
        ->and(($this->hasPassword)('secret'))->toBeTrue();
});

it('stops after two attempts a minute, by address and by email', function (array $accounts, array $addresses): void {
    $bob = new Account('bob@example.com', $this->ada->password, 'Bob');
    $eve = new Account('eve@example.com', $this->ada->password, 'Eve');
    $this->seed($bob, $eve);
    $people = ['ada' => $this->ada, 'bob' => $bob, 'eve' => $eve];

    foreach ([0, 1] as $attempt) {
        $this->client->setServerParameter('REMOTE_ADDR', $addresses[$attempt]);

        expect(($this->submit)($this->client->request('GET', ($this->linkFor)($people[$accounts[$attempt]])), 'resetPassword', [])->getStatusCode())->toBe(422)
            ->and(($this->notified)())->toBe([]);
    }

    $this->client->setServerParameter('REMOTE_ADDR', $addresses[2]);
    $response = ($this->submit)($this->client->request('GET', ($this->linkFor)($people[$accounts[2]])), 'resetPassword', $this->newPassword);

    expect($response->isRedirect())->toBeFalse()
        ->and(($this->notified)())->toBe(['Too many reset attempts'])
        ->and($this->reload($people[$accounts[2]])->password)->toBe($this->ada->password);
})->with([
    'by address' => [['ada', 'bob', 'eve'], ['192.0.2.1', '192.0.2.1', '192.0.2.1']],
    'by email' => [['ada', 'ada', 'ada'], ['192.0.2.1', '192.0.2.2', '192.0.2.3']],
]);

it('answers a password it cannot take with a validation error', function (mixed $password, mixed $confirmation, ?string $message): void {
    $response = ($this->submit)($this->client->request('GET', ($this->linkFor)($this->ada)), 'resetPassword', ['password' => $password, 'passwordConfirmation' => $confirmation]);
    $errors = new Crawler((string) $response->getContent())->filter(Selectors::field('password'))->closest(FormsSelectors::FIELD_WRAPPER)->filter(FormsSelectors::ERROR_MESSAGE)->each(static fn(Crawler $error): string => $error->text());

    expect($response->getStatusCode())->toBe(422)
        ->and($message === null ? $errors !== [] : $errors === [$message])->toBeTrue(json_encode($errors))
        ->and(($this->hasPassword)('secret'))->toBeTrue();
})->with([
    'a list' => [['correct horse'], ['correct horse'], null],
    'a number' => [123456789, 123456789, 'This value should be of type string.'],
    'a mismatched confirmation' => ['correct horse', 'battery staple', 'This value must match Confirm password.'],
    'one under 8 characters' => ['ščťžýáí', 'ščťžýáí', 'This value is too short. It should have 8 characters or more.'],
    'one over 4096 bytes' => [str_repeat('é', 2049), str_repeat('é', 2049), 'This value is too long. It should have 4096 characters or less.'],
]);

it('renders its hooks around the form, with the email it was sent to', function (): void {
    $page = $this->client->request('GET', ($this->linkFor)($this->ada, 'guests-desk'));

    expect($page->filter(Selectors::DOCUMENT_TITLE)->text())->toStartWith('Reset your password')
        ->and($page)->toContainElement(Selectors::PAGE_HEADING, 'Reset your password')
        ->and($page->filter(Selectors::field('email') . '[disabled]')->attr('value'))->toBe('ada@example.com')
        ->and($page)->toContainElement(Selectors::formSubmittingTo('resetPassword') . ' ' . Selectors::FORM_SUBMIT_BUTTON, 'Reset password')
        ->and($page->filter('[data-fixture-hook], ' . Selectors::FORM)->each(static fn(Crawler $node): string => $node->attr('data-fixture-hook') ?? 'form'))->toBe([
            PanelsRenderHook::AUTH_PASSWORD_RESET_RESET_FORM_BEFORE,
            'form',
            PanelsRenderHook::AUTH_PASSWORD_RESET_RESET_FORM_AFTER,
        ]);
});
