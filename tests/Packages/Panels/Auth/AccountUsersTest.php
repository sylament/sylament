<?php

declare(strict_types=1);

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Sylament\Panels\Auth\AccountUsers;
use Sylament\Panels\Auth\CurrentUser;
use Sylament\Schemas\State\PropertyAccessor;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\AccountDesk\AccountServicesProbe;
use Sylament\Tests\Fixtures\Panels\AccountDesk\RequestWork;
use Sylament\Tests\Infrastructure\Doctrine\TestPlatform;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\UserInterface;

beforeEach(function (): void {
    // Signs an account in, runs the work as the controller of its request to the desk, and answers the client.
    $this->requestAs = function (Account $account, Closure $work): KernelBrowser {
        $client = $this::getContainer()->get('test.client');
        $client->loginUser($account, 'account_desk');
        $client->catchExceptions(false);
        $this::getContainer()->get(RequestWork::class)->work = fn() => $work($this::getContainer()->get(AccountServicesProbe::class)->users);
        $client->request('GET', '/account-desk');

        return $client;
    };
});

it("answers the class of the firewall's entity provider", function (): void {
    $probe = $this::getContainer()->get(AccountServicesProbe::class);
    $this::getContainer()->get('request_stack')->push(Request::create('/account-desk/login'));

    expect($probe->users->getUserClass())->toBe(Account::class)
        ->and($probe->host->getUserClass())->toBe(Account::class);
});

it("throws for a firewall whose provider is no entity provider, naming the page's property", function (): void {
    $probe = $this::getContainer()->get(AccountServicesProbe::class);

    expect(fn() => $probe->host->getUserClass())->toThrow(LogicException::class, 'No firewall covers this request');

    $this::getContainer()->get('request_stack')->push(Request::create('/signin-desk/login'));

    expect(fn() => $probe->host->getUserClass())->toThrow(static function (LogicException $exception): void {
        expect($exception->getMessage())->toContain('"signin_desk"')->toContain('$userClass');
    })
        ->and($probe->namedHost->getUserClass())->toBe(Account::class);
});

it('writes a user through its properties, its password hashed, and finds it by them', function (): void {
    $users = $this::getContainer()->get(AccountServicesProbe::class)->users;
    $user = new Account();

    $users->write($user, 'email', 'ada@example.com');
    $users->write($user, 'password', $users->hashPassword(Account::class, 'secret'));
    $users->save($user);
    $this->entityManager()->clear();
    $found = $users->find(Account::class, ['email' => 'ada@example.com']);

    expect($found)->toBeInstanceOf(Account::class)->not->toBe($user)
        ->and($users->read($found, 'email'))->toBe('ada@example.com')
        ->and(password_verify('secret', (string) $users->read($found, 'password')))->toBeTrue()
        ->and($users->getKey($found))->toBe((string) $user->id)
        ->and($users->find(Account::class, ['email' => 'bob@example.com']))->toBeNull();
});

it('keeps the user signed in after a refused write, by validation and by the database', function (Closure $write, string $exception): void {
    $this->seed($ada = new Account('ada@example.com', 'hash', 'Ada'), new Account('bob@example.com', 'hash', 'Bob'));

    $client = ($this->requestAs)($ada, static function (AccountUsers $users) use ($write, $exception): void {
        $user = $users->getUser();

        expect(fn(): mixed => $users->restoring(fn() => $write($users, $user)))->toThrow($exception);
    });
    $client->request('GET', '/account-desk');

    expect($client->getResponse()->getStatusCode())->toBe(200)
        ->and($this->reload($ada)->email)->toBe('ada@example.com');
})->with([
    'by validation' => [static function (AccountUsers $users, Account $user): never {
        $user->email = 'eve@example.com';

        throw new DomainException('The email is refused.');
    }, DomainException::class],
    'by the database' => [static function (AccountUsers $users, Account $user): void {
        $user->email = 'bob@example.com';
        $users->save($user);
    }, UniqueConstraintViolationException::class],
]);

it("locks and re-reads the user before a transaction's work", function (): void {
    $this->seed($ada = new Account('ada@example.com', 'hash', 'Ada'));

    ($this->requestAs)($ada, function (AccountUsers $users): void {
        $user = $users->getUser();
        $this->entityManager()->createQuery('UPDATE ' . Account::class . " account SET account.name = 'Renamed'")->execute();

        $read = $users->transaction($user, static function () use ($user): string {
            $read = $user->name;
            $user->isVerified = true;

            return $read;
        });

        expect($read)->toBe('Renamed');
    });

    expect($this->reload($ada)->isVerified)->toBeTrue()
        ->and(array_filter($this->statementsRun(), static fn(string $sql): bool => str_contains($sql, 'FOR UPDATE')))->toHaveCount(match (TestPlatform::current()) {
            TestPlatform::Sqlite => 0,
            TestPlatform::MySql, TestPlatform::PostgreSql => 1,
        });
});

it('throws for a user no manager holds', function (): void {
    $users = $this::getContainer()->get(AccountServicesProbe::class)->users;
    $tokens = $this::getContainer()->get('security.token_storage');

    foreach ([new User('ada'), new Account('ada@example.com')] as $user) {
        $tokens->setToken(new UsernamePasswordToken($user, 'account_desk', ['ROLE_USER']));

        expect(fn() => $users->getUser())->toThrow(LogicException::class, $user::class);
    }
});

it('refuses a guest', function (): void {
    $users = $this::getContainer()->get(AccountServicesProbe::class)->users;

    expect(fn() => $users->getUser())->toThrow(AccessDeniedException::class);
});

it('throws naming the package it needs on a kernel without SecurityBundle or DoctrineBundle', function (): void {
    $users = new AccountUsers(new CurrentUser(new RequestStack(), new ServiceLocator([])), $this::getContainer()->get(PropertyAccessor::class), [], null, null, null);

    expect(fn(): string => $users->getUserClass())->toThrow(LogicException::class, 'symfony/security-bundle')
        ->and(fn(): UserInterface => $users->getUser())->toThrow(LogicException::class, 'symfony/security-bundle')
        ->and(fn(): string => $users->hashPassword(Account::class, 'secret'))->toThrow(LogicException::class, 'symfony/security-bundle')
        ->and(fn(): ?UserInterface => $users->find(Account::class, ['email' => 'ada@example.com']))->toThrow(LogicException::class, 'doctrine/doctrine-bundle');
});
