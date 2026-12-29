<?php

declare(strict_types=1);

use Sylament\Panels\Auth\Notifications\VerifyEmail;
use Sylament\Panels\Auth\Pages\Register;
use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Tables\Testing\Testable;
use Sylament\Tests\Fixtures\Actions\Selectors as ActionsSelectors;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Entity\Delegate;
use Sylament\Tests\Fixtures\Forms\Selectors as FormsSelectors;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Guests\DelegateRegister;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Guests\InvitedRegister;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Guests\RecordingRegister;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;

beforeEach(function (): void {
    $this->client = $this::getContainer()->get('test.client');
    $this->ada = ['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'correct horse', 'passwordConfirmation' => 'correct horse'];
    // Mounts the page inside a request for it, since its form reads the class of its users off the request's firewall.
    $this->mountRegister = function (string $page = Register::class, string $panel = 'account-desk'): Testable {
        $stack = $this::getContainer()->get('request_stack');
        $stack->push(Request::create("/{$panel}/register"));

        try {
            $tester = $this->createLiveComponent($page, ['panelId' => $panel], $this->client);
            $tester->render();
        } finally {
            $stack->pop();
        }

        return $tester;
    };
    $this->accounts = fn(): array => $this->entityManager()->getRepository(Account::class)->findBy([], ['id' => 'ASC']);
    $this->emails = fn(): array => $this::getContainer()->get('mailer.message_logger_listener')->getEvents()->getMessages();
    $this->hooks = fn(): array => $this::getContainer()->get(HookLog::class)->hooks;
    $this->errorsOf = static fn(Testable $tester, string $field): array => $tester->render()->crawler()->filter(Selectors::field($field))->closest(FormsSelectors::FIELD_WRAPPER)->filter(FormsSelectors::ERROR_MESSAGE)->each(static fn(Crawler $message): string => $message->text());
});

it('registers a user, signs them in and lands them where a sign-in lands', function (): void {
    ($this->mountRegister)()->set('data', $this->ada)->call('register')->assertRedirect('http://localhost/account-desk');

    $accounts = ($this->accounts)();

    expect($accounts)->toHaveCount(1)
        ->and($accounts[0])->toBeRecord(name: 'Ada', email: 'ada@example.com', isVerified: false)
        ->and(password_verify('correct horse', $accounts[0]->password))->toBeTrue();

    $this->client->request('GET', '/account-desk');

    expect($this->client->getResponse()->getStatusCode())->toBe(200);
});

it('sends the verification email and dispatches Registered', function (): void {
    ($this->mountRegister)()->set('data', $this->ada)->call('register');

    $emails = ($this->emails)();

    expect(($this->hooks)())->toBe(['registered: ada@example.com'])
        ->and($emails)->toHaveCount(1)
        ->and($emails[0])->toBeInstanceOf(VerifyEmail::class)
        ->and($emails[0]->getTo()[0]->getAddress())->toBe('ada@example.com')
        ->and($emails[0]->getHtmlBody())->toContain('href="http://localhost/account-desk/email-verification/verify?');
});

it('holds a freshly registered user at the prompt until the emailed link is opened', function (): void {
    ($this->mountRegister)(panel: 'verified-desk-members')->set('data', $this->ada)->call('register')->assertRedirect();
    $link = new Crawler((string) ($this->emails)()[0]->getHtmlBody())->filter('a')->attr('href');
    $open = function (string $url): array {
        $this->client->request('GET', $url);

        return [$this->client->getResponse()->getStatusCode(), $this->client->getResponse()->headers->get('Location')];
    };

    expect($open('/verified-desk-members/members'))->toBe([302, 'http://localhost/verified-desk-members/email-verification/prompt'])
        ->and($open($link))->toBe([302, 'http://localhost/verified-desk-members/members'])
        ->and($open('/verified-desk-members/members'))->toBe([200, null]);
});

it('sends no email on a panel that verifies none', function (): void {
    ($this->mountRegister)(RecordingRegister::class, 'guests-desk')->set('data', $this->ada)->call('register')->assertRedirect();

    expect(($this->accounts)())->toHaveCount(1)
        ->and(($this->emails)())->toBe([]);
});

it('refuses a taken email, a mismatched confirmation, a password under 8 characters and one over 4096 bytes, and stores nothing', function (array $data, string $field, string $message): void {
    $this->seed(new Account('bob@example.com', 'hash', 'Bob'));

    $tester = ($this->mountRegister)()->set('data', [...$this->ada, ...$data])->call('register')->assertNoRedirect();

    expect(($this->errorsOf)($tester, $field))->toBe([$message])
        ->and(($this->accounts)())->toHaveCount(1)
        ->and(($this->emails)())->toBe([]);
})->with([
    'a taken email' => [['email' => 'bob@example.com'], 'email', 'This value is already taken.'],
    'an email a mailer refuses' => [['email' => 'a..b@example.com'], 'email', 'This value is not a valid email address.'],
    'a mismatched confirmation' => [['passwordConfirmation' => 'battery staple'], 'password', 'This value must match Confirm password.'],
    'a password under 8 characters' => [['password' => 'ščťžýáí', 'passwordConfirmation' => 'ščťžýáí'], 'password', 'This value is too short. It should have 8 characters or more.'],
    'a password over 4096 bytes' => [['password' => str_repeat('é', 2049), 'passwordConfirmation' => str_repeat('é', 2049)], 'password', 'This value is too long. It should have 4096 characters or less.'],
    'a password that is a number' => [['password' => 123456789, 'passwordConfirmation' => 123456789], 'password', 'This value should be of type string.'],
]);

it('answers a list where the email belongs with a validation error', function (): void {
    $tester = ($this->mountRegister)()->set('data', [...$this->ada, 'email' => ['ada@example.com', 'bob@example.com'], 'password' => ['correct horse']])->call('register')->assertNoRedirect();

    expect(($this->errorsOf)($tester, 'email'))->not->toBeEmpty()
        ->and(($this->errorsOf)($tester, 'password'))->not->toBeEmpty()
        ->and(($this->accounts)())->toBe([]);
});

it("runs its hooks and mutator in Filament's order, none of them handed the plain password", function (): void {
    $tester = ($this->mountRegister)(RecordingRegister::class, 'guests-desk');

    expect(($this->hooks)())->toBe(['beforeFill', 'afterFill']);

    $tester->set('data', $this->ada)->call('register');

    expect(($this->hooks)())->toBe([
        'beforeValidate',
        'afterValidate',
        'mutateFormDataBeforeRegister: hashed',
        'beforeRegister',
        'makeUser: hashed',
        'handleRegistration: hashed',
        'afterRegister',
        'registered: ada@example.com',
    ])
        ->and(($this->accounts)())->sequence(static fn($account) => $account->toBeRecord(name: 'ADA'));
});

it('stores nothing and stays on the page when a hook halts it', function (): void {
    ($this->mountRegister)(RecordingRegister::class, 'guests-desk')->set('data', [...$this->ada, 'name' => 'Halted'])->call('register')->assertNoRedirect();

    expect(array_last(($this->hooks)()))->toBe('afterRegister')
        ->and(($this->accounts)())->toBe([]);

    $this->client->request('GET', '/guests-desk');

    expect($this->client->getResponse()->isRedirect('http://localhost/account-desk/login'))->toBeTrue();
});

it('refuses by name a value its mutator adds that no field maps', function (): void {
    $tester = ($this->mountRegister)(RecordingRegister::class, 'guests-desk')->set('data', [...$this->ada, 'name' => 'Referred']);

    expect(fn(): Testable => $tester->call('register'))->toThrow(LogicException::class, '[referrer] in mutateFormDataBeforeRegister(), but no field of its form maps those paths, so the user would be stored without them. Map each with a field for a value the visitor may choose, or set it on the user in makeUser() or handleRegistration(): a visitor can write every field, a Hidden one included.')
        ->and(($this->accounts)())->toBe([]);
});

it('stops after two attempts a minute, by address and by email', function (array $emails, array $addresses): void {
    $tester = ($this->mountRegister)();

    foreach ([0, 1] as $attempt) {
        $this->client->setServerParameter('REMOTE_ADDR', $addresses[$attempt]);
        $tester->set('data', ['email' => $emails[$attempt]])->call('register')->assertNotNotified();
    }

    $this->client->setServerParameter('REMOTE_ADDR', $addresses[2]);
    $tester->set('data', [...$this->ada, 'email' => $emails[2]])->call('register')->assertNoRedirect()->assertNotified('Too many registration attempts');

    expect(($this->accounts)())->toBe([]);
})->with([
    'by address' => [['ada@example.com', 'bob@example.com', 'eve@example.com'], ['192.0.2.1', '192.0.2.1', '192.0.2.1']],
    'by email' => [['ada@example.com', 'Ada@Example.com', 'ada@example.com'], ['192.0.2.1', '192.0.2.2', '192.0.2.3']],
]);

it('says whether an email is taken on a submit alone, not when the page is drawn again after a refused one', function (): void {
    $this->seed(new Account('bob@example.com', 'hash', 'Bob'));

    $tester = ($this->mountRegister)()->set('data', [...$this->ada, 'email' => 'bob@example.com'])->call('register');

    expect(($this->errorsOf)($tester, 'email'))->toBe(['This value is already taken.']);

    foreach (['bob@example.com', 'eve@example.com'] as $email) {
        expect(($this->errorsOf)($tester->set('data.email', $email), 'email'))->toBe([]);
    }
});

it("leaves a user its checker refuses registered and signed out, with the checker's message on the login page", function (): void {
    ($this->mountRegister)()->set('data', [...$this->ada, 'name' => 'Pending'])->call('register')->assertRedirect('http://localhost/account-desk/login');

    expect(($this->accounts)())->sequence(static fn($account) => $account->toBeRecord(name: 'Pending'));

    $login = $this->client->request('GET', '/account-desk/login');

    expect($login->filter(Selectors::LOGIN_FORM)->text())->toContain('Your account awaits approval.');

    $this->client->request('GET', '/account-desk');

    expect($this->client->getResponse()->isRedirect('http://localhost/account-desk/login'))->toBeTrue();
});

it("lands on the panel when the firewall's sign-in answers nothing", function (): void {
    ($this->mountRegister)(InvitedRegister::class, 'guests-desk-invited')->set('data', $this->ada)->call('register')->assertRedirect('http://localhost/guests-desk-invited');

    $this->client->request('GET', '/guests-desk-invited');

    expect($this->client->getResponse()->getStatusCode())->toBe(200);
});

it('builds the user its makeUser() override answers', function (): void {
    ($this->mountRegister)(InvitedRegister::class, 'guests-desk-invited')->set('data', $this->ada)->call('register');

    expect(($this->accounts)())->sequence(static fn($account) => $account->toBeRecord(name: 'Ada', email: 'ada@example.com', isVerified: true));
});

it('refuses by name a user whose assigned key is still blank after persist(), storing nothing, and stores one whose key makeUser() fills', function (): void {
    $register = fn(string $name): Testable => ($this->mountRegister)(DelegateRegister::class, 'guests-desk-delegates')->set('data', [...$this->ada, 'name' => $name]);
    $delegates = fn(): array => array_map(static fn(Delegate $delegate): array => [$delegate->chapter, $delegate->name], $this->entityManager()->getRepository(Delegate::class)->findAll());
    $unplaced = $register(DelegateRegister::UNPLACED);

    expect(fn(): Testable => $unplaced->call('register'))->toThrow(LogicException::class, 'The registration page [' . DelegateRegister::class . '] built a [' . Delegate::class . '] whose identifier is still blank after persist(), so it was not stored. Fill every identifier field in makeUser(), in handleRegistration() before calling the parent, or in a prePersist listener, or give it a field for a value the visitor may choose.')
        ->and($delegates())->toBe([]);

    $register('Ada')->call('register')->assertRedirect('http://localhost/guests-desk-delegates');

    expect($delegates())->toBe([['north', 'Ada']]);
});

it('shows what the user refuses under no field above the form, and stores nothing', function (): void {
    $tester = ($this->mountRegister)(InvitedRegister::class, 'guests-desk-invited')->set('data', [...$this->ada, 'name' => 'Uninvited'])->call('register')->assertNoRedirect();

    expect($tester->render()->crawler())->toContainElement(Selectors::formSubmittingTo('register') . ' ' . ActionsSelectors::RECORD_ERROR, 'No invitation names you.')
        ->and(($this->accounts)())->toBe([]);
});

it('renders its hooks around the form, and the sign-in link only beside a login page', function (): void {
    $desk = $this->client->request('GET', '/account-desk/register');
    $guests = $this->client->request('GET', '/guests-desk/register');

    expect($desk->filter(Selectors::DOCUMENT_TITLE)->text())->toStartWith('Register')
        ->and($desk)->toContainElement(Selectors::PAGE_HEADING, 'Sign up')
        ->and($desk)->toContainElement(Selectors::formSubmittingTo('register') . ' ' . Selectors::FORM_SUBMIT_BUTTON, 'Sign up')
        ->and($desk)->toContainElement(Selectors::SIMPLE_HEADER_SUBHEADING, 'or sign in to your account')
        ->and($desk)->toContainElement(Selectors::SIMPLE_HEADER_SUBHEADING . ' a[href="http://localhost/account-desk/login"]', 'sign in to your account')
        ->and($guests->filter(Selectors::SIMPLE_HEADER_SUBHEADING))->toHaveCount(0)
        ->and($guests->filter('[data-fixture-hook], ' . Selectors::FORM)->each(static fn(Crawler $node): string => $node->attr('data-fixture-hook') ?? 'form'))->toBe([
            PanelsRenderHook::AUTH_REGISTER_FORM_BEFORE,
            'form',
            PanelsRenderHook::AUTH_REGISTER_FORM_AFTER,
        ]);
});
