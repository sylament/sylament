<?php

declare(strict_types=1);

use Sylament\Panels\Auth\AccountUsers;
use Sylament\Panels\Auth\CurrentUser;
use Sylament\Schemas\Exceptions\ValidationException;
use Sylament\Schemas\State\PropertyAccessor;
use Sylament\Support\Exceptions\Halt;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Entity\Resident;
use Sylament\Tests\Fixtures\Entity\ResidentAddress;
use Sylament\Tests\Fixtures\Entity\ResidentRole;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\AccountDesk\AccountServicesProbe;
use Sylament\Tests\Fixtures\Panels\AccountDesk\RequestWork;
use Sylament\Tests\Infrastructure\Doctrine\TestPlatform;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\UserInterface;

beforeEach(function (): void {
    // Signs an account in and runs the work as the controller of its request to the desk.
    $this->requestAs = function (Account $account, Closure $work): void {
        $client = $this::getContainer()->get('test.client');
        $client->loginUser($account, 'account_desk');
        $client->catchExceptions(false);
        $this::getContainer()->get(RequestWork::class)->work = fn() => $work($this::getContainer()->get(AccountServicesProbe::class)->users);
        $client->request('GET', '/account-desk');
    };
});

it("answers the class of the firewall's entity provider", function (): void {
    $users = $this::getContainer()->get(AccountServicesProbe::class)->users;
    $this::getContainer()->get('request_stack')->push(Request::create('/account-desk/login'));

    expect($users->getUserClass())->toBe(Account::class);
});

it("throws for a firewall whose provider is no entity provider, naming the page's property", function (): void {
    $users = $this::getContainer()->get(AccountServicesProbe::class)->users;

    expect(fn() => $users->getUserClass())->toThrow(LogicException::class, 'No firewall covers this request');

    $this::getContainer()->get('request_stack')->push(Request::create('/signin-desk/login'));

    expect(fn() => $users->getUserClass())->toThrow(static function (LogicException $exception): void {
        expect($exception->getMessage())->toContain('"signin_desk"')->toContain('$userClass');
    });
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

it('stores what the work flushed before a halt, not before a rollback or a validation error, and still answers the user', function (Exception $exception, string $storedName): void {
    $this->seed($ada = new Account('ada@example.com', 'hash', 'Ada'));

    ($this->requestAs)($ada, function (AccountUsers $users) use ($exception): void {
        $user = $users->getUser();

        expect(fn(): mixed => $users->transaction($user, function () use ($user, $exception): never {
            $user->name = 'Renamed';
            $this->entityManager()->flush();

            throw $exception;
        }))->toThrow($exception::class)
            ->and($users->getUser())->toBe($user);
    });

    expect($this->reload($ada)->name)->toBe($storedName);
})->with([
    'a halt' => [new Halt(), 'Renamed'],
    'a halt that asks for a rollback' => [new Halt()->rollBackDatabaseTransaction(), 'Ada'],
    'a validation error' => [new ValidationException(['data.name' => ['Refused.']]), 'Ada'],
]);

it('refuses a transaction of the signed-in user once another session stored a password, whatever field holds it', function (): void {
    $this->seed($resident = new Resident('ada@example.com', 'hash', ResidentRole::Tenant, new DateTimeImmutable('2020-01-01'), new ResidentAddress('Mill Lane')));
    $users = $this::getContainer()->get(AccountServicesProbe::class)->users;
    $user = $this->reload($resident);
    $this::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($user, 'account_desk', $user->getRoles()));
    $this->entityManager()->createQuery('UPDATE ' . Resident::class . " resident SET resident.passwordHash = 'another hash'")->execute();
    $hasRun = false;

    expect(function () use ($users, $user, &$hasRun): void {
        $users->transaction($user, static function () use (&$hasRun): void {
            $hasRun = true;
        });
    })->toThrow(AccessDeniedException::class)
        ->and($hasRun)->toBeFalse()
        ->and($user->getPassword())->toBe('hash');
});

it('runs a transaction of the signed-in user whose password this request stored itself', function (): void {
    $this->seed($ada = new Account('ada@example.com', 'hash', 'Ada'));

    ($this->requestAs)($ada, function (AccountUsers $users): void {
        $user = $users->getUser();
        $user->password = 'own hash';
        $this->entityManager()->createQuery('UPDATE ' . Account::class . " account SET account.password = 'own hash'")->execute();

        expect($users->transaction($user, static fn(): string => $user->getPassword()))->toBe('own hash');
    });
});

it('hands the work the new password of a user who is not the signed-in one', function (): void {
    $this->seed(new Account('ada@example.com', 'hash', 'Ada'));
    $users = $this::getContainer()->get(AccountServicesProbe::class)->users;
    $user = $users->find(Account::class, ['email' => 'ada@example.com']);
    $this->entityManager()->createQuery('UPDATE ' . Account::class . " account SET account.password = 'another hash'")->execute();

    expect($users->transaction($user, static fn(): string => $user->getPassword()))->toBe('another hash');
});

it('hands the work the user as another connection stored them since a transaction of the application read them', function (): void {
    $this->seed(new Account('ada@example.com', 'hash', 'Ada'));
    $users = $this::getContainer()->get(AccountServicesProbe::class)->users;
    $connection = $this->entityManager()->getConnection();
    $connection->beginTransaction();
    $user = $users->find(Account::class, ['email' => 'ada@example.com']);
    $this::getContainer()->get('doctrine')->getConnection('secondary')->executeStatement("UPDATE Account SET password = 'another hash'");
    $password = $users->transaction($user, static fn(): string => $user->getPassword());
    $connection->rollBack();

    expect($password)->toBe('another hash');
})->skip(TestPlatform::current() === TestPlatform::Sqlite, 'SQLite lets no other connection write while a transaction reads.');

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
