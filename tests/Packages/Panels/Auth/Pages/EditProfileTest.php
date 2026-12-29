<?php

declare(strict_types=1);

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Sylament\Actions\Testing\Testable;
use Sylament\Panels\Auth\Pages\EditProfile;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Entity\Resident;
use Sylament\Tests\Fixtures\Entity\ResidentAddress;
use Sylament\Tests\Fixtures\Entity\ResidentRole;
use Sylament\Tests\Fixtures\Forms\Selectors as FormsSelectors;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Members\MemberConstraints;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Profiles\AskingProfile;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Profiles\HookedProfile;
use Sylament\Tests\Fixtures\Panels\AccountDesk\RequestWork;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Mime\Email;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

beforeEach(function (): void {
    $this->hash = password_hash('secret', PASSWORD_BCRYPT, ['cost' => 4]);
    $this->seed($this->ada = new Account('ada@example.com', $this->hash, 'Ada'), $this->bob = new Account('bob@example.com', $this->hash, 'Bob'));
    $this->client = $this::getContainer()->get('test.client');
    $this->client->loginUser($this->ada, 'account_desk');

    // Mounts a panel's profile page as Ada, or as the account another client is signed in as.
    $this->openProfile = function (string $page = EditProfile::class, ?Account $account = null, ?KernelBrowser $client = null, ?string $panelId = null): Testable {
        $user = $this->reload($account ?? $this->ada);
        $this::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($user, 'account_desk', $user->getRoles()));

        return $this->createLiveComponent($page, ['panelId' => $panelId ?? ($page === HookedProfile::class ? 'profiles-desk' : 'account-desk')], $client ?? $this->client);
    };

    // The emails the last request sent, by recipient: the link behind the button, and the body with its links decoded.
    $this->sentEmails = function (): array {
        $sent = [];

        foreach ($this::getContainer()->get('mailer.message_logger_listener')->getEvents()->getMessages() as $email) {
            $body = (string) $email->getHtmlBody();
            $sent[$email->getTo()[0]->getAddress()] = ['link' => (string) new Crawler($body)->filter('a')->attr('href'), 'body' => rawurldecode(html_entity_decode($body))];
        }

        return $sent;
    };

    // Saves a panel's profile page inside a request to it as a user of a class no firewall loads, whom it answers as the save left them.
    $this->saveAsResident = function (Resident $resident, array $data, string $panelId = 'account-desk', ?string $otherPassword = null): Resident {
        $this->client->catchExceptions(false);
        $this::getContainer()->get(RequestWork::class)->work = function () use ($resident, $data, $panelId, $otherPassword, &$user): void {
            $user = $this->reload($resident);
            $this::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($user, 'account_desk', $user->getRoles()));

            if ($otherPassword !== null) {
                $this->entityManager()->createQuery('UPDATE ' . Resident::class . ' resident SET resident.passwordHash = :password')->execute(['password' => $otherPassword]);
            }

            $profile = $this->mountTwigComponent(EditProfile::class, ['panelId' => $panelId]);
            $profile->data = [...$profile->data, ...$data];
            $profile->save();
        };
        $this->client->request('GET', "/{$panelId}/profile");

        return $user;
    };

    // Loads the desk's home as a client's next page: 200 while it is signed in, else a redirect to the login page.
    $this->loadNextPage = function (KernelBrowser $client): int {
        $client->request('GET', '/account-desk');

        return $client->getResponse()->getStatusCode();
    };
});

it('saves the name without asking for a password', function (): void {
    $profile = ($this->openProfile)()->set('data.name', 'Ada Lovelace');

    expect($profile->render()->crawler()->filter('input[type="password"]'))->toHaveCount(1);

    $profile->call('save')->assertNotified('Saved')->assertNoRedirect();

    expect($this->reload($this->ada)->name)->toBe('Ada Lovelace')
        ->and($this->reload($this->ada)->password)->toBe($this->hash)
        ->and(($this->sentEmails)())->toBe([]);
});

it('asks for the current password once the email or the password changes, and refuses a wrong one', function (string $field, string $value): void {
    $profile = ($this->openProfile)(HookedProfile::class)->set("data.{$field}", $value)->set('data.passwordConfirmation', 'new password');
    $status = fn(): int => $this->client->getResponse()->getStatusCode();

    $profile->call('save');

    expect($status())->toBe(422);

    $profile->set('data.currentPassword', 'guessed')->call('save');

    expect($status())->toBe(422)
        ->and([$this->reload($this->ada)->email, $this->reload($this->ada)->password])->toBe(['ada@example.com', $this->hash]);

    $profile->set('data.currentPassword', 'secret')->call('save')->assertNotified('Saved');

    expect([$this->reload($this->ada)->email, $this->reload($this->ada)->password])->not->toBe(['ada@example.com', $this->hash]);
})->with([
    'the email' => ['email', 'lovelace@example.com'],
    'the password' => ['password', 'new password'],
]);

it('refuses a taken email, a mismatched confirmation and a password outside its limits, and stores nothing', function (array $data, string $message): void {
    $profile = ($this->openProfile)()->set('data.currentPassword', 'secret');

    foreach ($data as $field => $value) {
        $profile->set("data.{$field}", $value);
    }

    $profile->call('save');

    expect($this->client->getResponse()->getStatusCode())->toBe(422)
        ->and($profile->render()->crawler()->filter(Selectors::FORM)->text())->toContain($message)
        ->and([$this->reload($this->ada)->email, $this->reload($this->ada)->password])->toBe(['ada@example.com', $this->hash]);
})->with([
    'a taken email' => [['email' => 'bob@example.com'], 'This value is already taken.'],
    'a mismatched confirmation' => [['password' => 'new password', 'passwordConfirmation' => 'other password'], 'This value must match Confirm new password.'],
    'a password under 8 characters' => [['password' => 'seven77', 'passwordConfirmation' => 'seven77'], 'It should have 8 characters or more.'],
    'a password over 4096 bytes, though under as many characters' => [['password' => str_repeat('é', 2049), 'passwordConfirmation' => str_repeat('é', 2049)], 'It should have 4096 characters or less.'],
]);

it('changes the password, keeps this session and ends the others', function (): void {
    $elsewhere = $this::getContainer()->get('test.client');
    $elsewhere->loginUser($this->ada, 'account_desk');

    expect(($this->loadNextPage)($elsewhere))->toBe(200);

    ($this->openProfile)()
        ->set('data.password', 'new password')
        ->set('data.passwordConfirmation', 'new password')
        ->set('data.currentPassword', 'secret')
        ->call('save')
        ->assertNotified('Saved');

    expect(password_verify('new password', $this->reload($this->ada)->password))->toBeTrue()
        ->and(($this->loadNextPage)($this->client))->toBe(200)
        ->and(($this->loadNextPage)($elsewhere))->toBe(302);
});

it('hashes a new password with the hasher the user names', function (): void {
    $this->seed($resident = new Resident('ada@example.com', $this->hash, ResidentRole::Tenant, new DateTimeImmutable('2020-01-01'), new ResidentAddress('Mill Lane'), 'Ada'));

    ($this->saveAsResident)($resident, ['password' => 'new password', 'passwordConfirmation' => 'new password', 'currentPassword' => 'secret']);

    expect(password_verify('new password', $this->reload($resident)->passwordHash))->toBeTrue();
});

it('shows no hash in its props or markup, and no password once it is saved', function (): void {
    $markup = fn(Testable $profile): string => html_entity_decode($profile->render()->toString());
    $profile = ($this->openProfile)();

    expect($markup($profile))->toContain('ada@example.com')->not->toContain('$2y$');

    $profile->set('data.password', 'new password')->set('data.passwordConfirmation', 'new password')->set('data.currentPassword', 'secret');

    expect($markup($profile))->toContain('new password');

    expect($markup($profile->call('save')))->toContain('ada@example.com')->not->toContain('$2y$')->not->toContain('new password')->not->toContain('secret');
});

it('keeps the user signed in after a save refused by validation, by a halt and by the database', function (string $name, string $email, ?string $exception): void {
    $profile = ($this->openProfile)(HookedProfile::class)
        ->set('data.name', $name)
        ->set('data.email', $email)
        ->set('data.currentPassword', 'secret');

    if ($exception === null) {
        expect($profile->call('save')->render()->crawler()->filter('input[type="password"]'))->toHaveCount(2);
    } else {
        expect(static fn(): Testable => $profile->call('save'))->toThrow($exception);
    }

    expect(($this->loadNextPage)($this->client))->toBe(200)
        ->and($this->reload($this->ada)->email)->toBe('ada@example.com');
})->with([
    'by validation' => [MemberConstraints::REFUSED_NAME, 'eve@example.com', null],
    'by a halt' => [HookedProfile::HALTING_NAME, 'eve@example.com', null],
    'by the database' => ['Ada', HookedProfile::CONTESTED_EMAIL, UniqueConstraintViolationException::class],
]);

it('stops after five saves a minute, by user and by address', function (): void {
    $elsewhere = $this::getContainer()->get('test.client');
    $elsewhere->loginUser($this->bob, 'account_desk');

    foreach ([$this->client, $elsewhere] as $client) {
        $client->setServerParameter('REMOTE_ADDR', '192.0.2.1');
    }

    $profile = ($this->openProfile)();

    foreach (range(1, 5) as $save) {
        $profile->set('data.name', "Ada {$save}")->call('save')->assertNotified('Saved');
    }

    $this->client->setServerParameter('REMOTE_ADDR', '192.0.2.2');
    $profile->set('data.name', 'Ada 6')->call('save')->assertNotified('Too many requests');

    ($this->openProfile)(account: $this->bob, client: $elsewhere)->set('data.name', 'Bob 1')->call('save')->assertNotified('Too many requests');

    expect([$this->reload($this->ada)->name, $this->reload($this->bob)->name])->toBe(['Ada 5', 'Bob']);
});

it('says whether the current password is right on a save alone, not when the page is drawn again after a refused one', function (): void {
    $profile = ($this->openProfile)()->set('data.email', 'eve@example.com')->set('data.currentPassword', 'guessed')->call('save');
    $errors = static fn(): array => $profile->render()->crawler()->filter(FormsSelectors::ERROR_MESSAGE)->each(static fn(Crawler $message): string => $message->text());

    expect($errors())->toBe(["This value should be the user's current password."]);

    foreach (['guessed again', 'secret'] as $password) {
        $profile->set('data.currentPassword', $password);

        expect($errors())->toBe([]);
    }
});

it('answers a list where the email or a password belongs, or a number as a password, with a validation error', function (array $data): void {
    $profile = ($this->openProfile)()
        ->set('data.email', 'eve@example.com')
        ->set('data.password', 'new password')
        ->set('data.passwordConfirmation', 'new password')
        ->set('data.currentPassword', 'secret');

    foreach ($data as $field => $value) {
        $profile->set("data.{$field}", $value);
    }

    $profile->call('save');

    expect($this->client->getResponse()->getStatusCode())->toBe(422)
        ->and($this->reload($this->ada)->email)->toBe('ada@example.com');
})->with([
    'a list as the email' => [['email' => ['x', 'y']]],
    'a list as the new password' => [['password' => ['x', 'y'], 'passwordConfirmation' => ['x', 'y']]],
    'a number as the new password' => [['password' => 12345678, 'passwordConfirmation' => 12345678]],
    'a list as the current password' => [['currentPassword' => ['x', 'y']]],
]);

it('writes a new email at once, marks it unverified and sends its link, on a panel without email change verification', function (): void {
    $this->reload($this->ada)->isVerified = true;
    $this->entityManager()->flush();

    $profile = ($this->openProfile)(HookedProfile::class)
        ->set('data.email', 'lovelace@example.com')
        ->set('data.currentPassword', 'secret')
        ->call('save')
        ->assertNotified('Saved');

    $emails = $this::getContainer()->get('mailer.message_logger_listener')->getEvents()->getMessages();
    $stored = $this->reload($this->ada);

    expect([$stored->email, $stored->isVerified])->toBe(['lovelace@example.com', false])
        ->and($emails)->toHaveCount(1)
        ->and($emails[0])->toBeInstanceOf(Email::class)
        ->and($emails[0]->getTo()[0]->getAddress())->toBe('lovelace@example.com')
        ->and($emails[0]->getHtmlBody())->toContain('/profiles-desk/email-verification/verify?')
        ->and($profile->render()->crawler()->filter('input[type="password"]'))->toHaveCount(1)
        ->and(($this->loadNextPage)($this->client))->toBe(200);
});

it('sends a user whose new email is unverified to the prompt when the page asks for a verified one, whatever its panel does', function (): void {
    $this->reload($this->ada)->isVerified = true;
    $this->entityManager()->flush();

    ($this->openProfile)(AskingProfile::class, panelId: 'profiles-desk')
        ->set('data.email', 'lovelace@example.com')
        ->set('data.currentPassword', 'secret')
        ->call('save')
        ->assertRedirect('http://localhost/profiles-desk/email-verification/prompt');
});

it('sends a user whose email changed back to the prompt until its link is opened', function (): void {
    $this->reload($this->ada)->isVerified = true;
    $this->entityManager()->flush();
    $open = function (string $url): array {
        $this->client->request('GET', $url);

        return [$this->client->getResponse()->getStatusCode(), $this->client->getResponse()->headers->get('Location')];
    };

    expect($open('/verified-desk-members/members'))->toBe([200, null]);

    ($this->openProfile)(panelId: 'verified-desk-members')
        ->set('data.email', 'lovelace@example.com')
        ->set('data.currentPassword', 'secret')
        ->call('save')
        ->assertRedirect('http://localhost/verified-desk-members/email-verification/prompt');
    $link = ($this->sentEmails)()['lovelace@example.com']['link'];

    expect($open('/verified-desk-members/members'))->toBe([302, 'http://localhost/verified-desk-members/email-verification/prompt'])
        ->and($open($link))->toBe([302, 'http://localhost/verified-desk-members/members'])
        ->and($open('/verified-desk-members/members'))->toBe([200, null]);
});

it('leaves a new email unverified though the link for the old one was opened while it was saved', function (): void {
    ($this->openProfile)(HookedProfile::class)
        ->set('data.name', HookedProfile::VERIFIED_MEANWHILE_NAME)
        ->set('data.email', 'lovelace@example.com')
        ->set('data.currentPassword', 'secret')
        ->call('save')
        ->assertNotified('Saved');

    expect([$this->reload($this->ada)->email, $this->reload($this->ada)->isVerified])->toBe(['lovelace@example.com', false]);
});

it('stores nothing and ends the session when another session stored a password while a new email or password was saved', function (string $email): void {
    $profile = ($this->openProfile)(HookedProfile::class)
        ->set('data.name', HookedProfile::PASSWORD_CHANGED_MEANWHILE_NAME)
        ->set('data.email', $email)
        ->set('data.password', 'new password')
        ->set('data.passwordConfirmation', 'new password')
        ->set('data.currentPassword', 'secret');

    expect(static fn(): Testable => $profile->call('save'))->toThrow(AccessDeniedException::class)
        ->and($this->client->getResponse()->getStatusCode())->toBe(403)
        ->and($this->reload($this->ada))->toBeRecord(name: 'Ada', email: 'ada@example.com', password: 'another hash')
        ->and(($this->loadNextPage)($this->client))->toBe(302);
})->with(['both' => ['eve@example.com'], 'the password alone' => ['ada@example.com']]);

it('stores a new email of a user class that verifies none, unless another session stored a password meanwhile', function (?string $otherPassword, string $storedEmail): void {
    $this->seed($resident = new Resident('ada@example.com', $this->hash, ResidentRole::Tenant, new DateTimeImmutable('2020-01-01'), new ResidentAddress('Mill Lane'), 'Ada'));
    $save = fn(): Resident => ($this->saveAsResident)($resident, ['email' => 'eve@example.com', 'currentPassword' => 'secret'], 'profiles-desk', $otherPassword);

    $otherPassword === null ? $save() : expect($save)->toThrow(AccessDeniedException::class);

    expect($this->reload($resident)->email)->toBe($storedEmail);
})->with([
    'the same password' => [null, 'eve@example.com'],
    'another password' => ['another hash', 'ada@example.com'],
]);

it("keeps the address and emails a link to the new one and a notice to the old, neither holding the other's link", function (): void {
    $profile = ($this->openProfile)()
        ->set('data.email', 'eve@example.com')
        ->set('data.currentPassword', 'secret')
        ->call('save')
        ->assertNotified('Email address change request sent');

    $emails = ($this->sentEmails)();
    $signature = static function (string $link): string {
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);

        return $query['_hash'];
    };

    expect(array_keys($emails))->toEqualCanonicalizing(['ada@example.com', 'eve@example.com'])
        ->and($emails['eve@example.com']['link'])->toStartWith('http://localhost/account-desk/email-change-verification/verify?')
        ->and($emails['ada@example.com']['link'])->toStartWith('http://localhost/account-desk/email-change-verification/verify/block?')
        ->and($emails['ada@example.com']['body'])->toContain('eve@example.com', $signature($emails['ada@example.com']['link']))->not->toContain($signature($emails['eve@example.com']['link']))
        ->and($emails['eve@example.com']['body'])->toContain($signature($emails['eve@example.com']['link']))->not->toContain($signature($emails['ada@example.com']['link']))
        ->and($this->reload($this->ada)->email)->toBe('ada@example.com')
        ->and($profile->render()->crawler()->filter('input[type="email"]')->attr('value'))->toBe('ada@example.com')
        ->and($profile->render()->crawler()->filter('input[type="password"]'))->toHaveCount(1);
});

it('refuses a new address the user class refuses, at its field and before any email', function (): void {
    $profile = ($this->openProfile)()
        ->set('data.name', 'Ada Lovelace')
        ->set('data.email', MemberConstraints::REFUSED_EMAIL)
        ->set('data.currentPassword', 'secret')
        ->call('save');

    expect($this->client->getResponse()->getStatusCode())->toBe(422)
        ->and($profile->render()->crawler()->filter('input[type="email"]')->attr('aria-invalid'))->toBe('true')
        ->and($profile->render()->crawler()->filter(FormsSelectors::ERROR_MESSAGE)->each(static fn(Crawler $message): string => $message->text()))->toBe(['This value should not be equal to "refused@example.com".'])
        ->and(($this->sentEmails)())->toBe([])
        ->and([$this->reload($this->ada)->name, $this->reload($this->ada)->email])->toBe(['Ada', 'ada@example.com']);
});

it('refuses a new address that a constraint on the user class itself refuses, in a later group too', function (): void {
    $profile = ($this->openProfile)()
        ->set('data.name', 'Ada Lovelace')
        ->set('data.email', MemberConstraints::RESERVED_EMAIL)
        ->set('data.currentPassword', 'secret')
        ->call('save');

    expect($this->client->getResponse()->getStatusCode())->toBe(422)
        ->and($profile->render()->crawler())->toContainElement(FormsSelectors::ERROR_MESSAGE, 'This address is reserved.')
        ->and(($this->sentEmails)())->toBe([])
        ->and($this->reload($this->ada))->toBeRecord(name: 'Ada', email: 'ada@example.com');
});

it('lets a user whose stored address the user class refuses move to an allowed one, not keep it', function (): void {
    $this->seed($carol = new Account(MemberConstraints::REFUSED_EMAIL, $this->hash, 'Carol'));
    $this->client->loginUser($carol, 'account_desk');

    $profile = ($this->openProfile)(account: $carol)->set('data.name', 'Caroline')->call('save');

    expect($this->client->getResponse()->getStatusCode())->toBe(422)
        ->and($profile->render()->crawler()->filter('input[type="email"]')->attr('aria-invalid'))->toBe('true')
        ->and($this->reload($carol)->name)->toBe('Carol');

    $profile->set('data.email', 'carol@example.com')->set('data.currentPassword', 'secret')->call('save')->assertNotified('Email address change request sent');

    expect(array_keys(($this->sentEmails)()))->toEqualCanonicalizing([MemberConstraints::REFUSED_EMAIL, 'carol@example.com'])
        ->and($this->reload($carol))->toBeRecord(name: 'Caroline', email: MemberConstraints::REFUSED_EMAIL);
});

it('takes a new address as the user class holds it, and leaves the stored one as it is', function (string $email, array $recipients): void {
    $this->seed($resident = new Resident('Ada@Example.com', $this->hash, ResidentRole::Tenant, new DateTimeImmutable('2020-01-01'), new ResidentAddress('Mill Lane'), 'Ada'));

    $user = ($this->saveAsResident)($resident, ['name' => 'Ada Lovelace', 'email' => $email, 'currentPassword' => 'secret']);

    expect(array_keys(($this->sentEmails)()))->toEqualCanonicalizing($recipients)
        ->and(isset($user->events))->toBeFalse()
        ->and($this->reload($resident))->toBeRecord(name: 'Ada Lovelace', email: 'Ada@Example.com');
})->with([
    'another address' => ['Eve@Example.com', ['Ada@Example.com', 'eve@example.com']],
    'the stored one, from before the class wrote it in lower case' => ['Ada@Example.com', []],
]);

it('emails links that work: the new address completes the change, unless the old one blocked it', function (bool $isBlocked): void {
    ($this->openProfile)()->set('data.email', 'eve@example.com')->set('data.currentPassword', 'secret')->call('save');

    $emails = ($this->sentEmails)();

    if ($isBlocked) {
        $this->client->request('GET', $emails['ada@example.com']['link']);
    }

    $this->client->request('GET', $emails['eve@example.com']['link']);

    expect($this->reload($this->ada)->email)->toBe($isBlocked ? 'ada@example.com' : 'eve@example.com');
})->with([
    'blocked' => [true],
    'not blocked' => [false],
]);

it('saves the other fields of the same submit', function (): void {
    ($this->openProfile)()
        ->set('data.name', 'Ada Lovelace')
        ->set('data.email', 'eve@example.com')
        ->set('data.password', 'new password')
        ->set('data.passwordConfirmation', 'new password')
        ->set('data.currentPassword', 'secret')
        ->call('save')
        ->assertNotified('Saved');

    $stored = $this->reload($this->ada);

    expect([$stored->name, $stored->email])->toBe(['Ada Lovelace', 'ada@example.com'])
        ->and(password_verify('new password', $stored->password))->toBeTrue();
});

it('keeps the address a form lets a user clear', function (): void {
    $profile = ($this->openProfile)(HookedProfile::class, panelId: 'account-desk')
        ->set('data.name', HookedProfile::CLEARING_NAME)
        ->call('save')
        ->assertNotified('Saved');

    expect([$this->reload($this->ada)->name, $this->reload($this->ada)->email])->toBe([HookedProfile::CLEARING_NAME, 'ada@example.com'])
        ->and(($this->sentEmails)())->toBe([])
        ->and($profile->render()->crawler()->filter('input[type="email"]')->attr('value'))->toBe('ada@example.com');
});

it("renders in the simple layout, or in the panel's", function (): void {
    $simple = $this->visit('/account-desk/profile', client: $this->client);
    $full = $this->visit('/profiles-desk/profile', client: $this->client);

    expect($simple)->toContainElement(Selectors::SIMPLE_LAYOUT . ' ' . Selectors::formSubmittingTo('save'))
        ->and($full)->toContainElement(Selectors::SIDEBAR)
        ->and($full)->toContainElement(Selectors::PAGE . ' ' . Selectors::formSubmittingTo('save'));

    foreach ([[$simple, '/account-desk'], [$full, '/profiles-desk']] as [$page, $panelPath]) {
        expect($page)->toContainElement(Selectors::PAGE_HEADING, 'Profile')
            ->and($page)->toContainElement(Selectors::FORM_SUBMIT_BUTTON, 'Save changes')
            ->and($page)->toContainElement(Selectors::FORM_ACTIONS . " a[href=\"http://localhost{$panelPath}\"]", 'Cancel');
    }
});

it('keeps the layout and the template a subclass declares', function (): void {
    $page = new class extends EditProfile {
        protected static string $layout = 'App:ProfileLayout';

        protected string $template = '@App/profile.html.twig';

        public function isSimple(): bool
        {
            return true;
        }
    };

    expect([$page->getLayout(), $page->getTemplate()])->toBe(['App:ProfileLayout', '@App/profile.html.twig']);
});

it('throws for a user no manager holds', function (): void {
    $this::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken(new User('ada'), 'account_desk', ['ROLE_USER']));

    $this->createLiveComponent(EditProfile::class, ['panelId' => 'account-desk'], $this->client)->render();
})->throws(LogicException::class, 'No Doctrine manager holds the signed-in user');

it("runs its hooks in the edit page's order, none of them handed the plain password", function (): void {
    $hooks = fn(): array => $this::getContainer()->get(HookLog::class)->hooks;
    $profile = ($this->openProfile)(HookedProfile::class);
    $profile->render();

    expect($hooks())->toBe(['beforeFill', 'afterFill']);

    $profile->set('data.password', 'new password')->set('data.passwordConfirmation', 'new password')->set('data.currentPassword', 'secret')->call('save');

    expect($hooks())->toBe(['beforeValidate', 'afterValidate', 'beforeSave', 'mutateFormDataBeforeSave: bcrypt', 'handleRecordUpdate', 'afterSave']);
});

it('refuses a value its save mutator adds that no field maps, naming it', function (): void {
    $profile = ($this->openProfile)(HookedProfile::class)->set('data.name', HookedProfile::NICKNAMED_NAME);

    expect(static fn(): Testable => $profile->call('save'))->toThrow(LogicException::class, 'added [nickname] in mutateFormDataBeforeSave(), but no component of its form maps those paths, so the save would drop them. Map each with a field for a value the user may choose, or set it on the user in handleRecordUpdate(): a user can write every field, a Hidden one included.')
        ->and($this->reload($this->ada)->name)->toBe('Ada');
});
