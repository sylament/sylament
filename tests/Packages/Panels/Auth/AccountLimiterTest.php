<?php

declare(strict_types=1);

use Sylament\Panels\Auth\AccountLimiter;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Entity\Patron;
use Sylament\Tests\Fixtures\Panels\AccountDesk\AccountServicesProbe;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

beforeEach(function (): void {
    $this->limiter = $this::getContainer()->get(AccountServicesProbe::class)->limiter;
    $this->hitFrom = function (string $address, string $action = 'register', int $maxAttempts = 2): ?int {
        $stack = $this::getContainer()->get('request_stack');
        $stack->push(Request::create('/account-desk/register', server: ['REMOTE_ADDR' => $address]));

        try {
            return $this->limiter->hitAddress($action, $maxAttempts);
        } finally {
            $stack->pop();
        }
    };
});

it('answers the wait past the limit, per address and per subject of one user class', function (): void {
    expect(($this->hitFrom)('192.0.2.1'))->toBeNull()
        ->and(($this->hitFrom)('192.0.2.1'))->toBeNull()
        ->and(($this->hitFrom)('192.0.2.1'))->toBeBetween(1, 61)
        ->and(($this->hitFrom)('192.0.2.2'))->toBeNull()
        ->and(($this->hitFrom)('192.0.2.1', 'request'))->toBeNull()
        ->and($this->limiter->hitSubject('register', Account::class, 'ada@example.com', 1))->toBeNull()
        ->and($this->limiter->hitSubject('register', Account::class, 'ada@example.com', 1))->toBeBetween(1, 61)
        ->and($this->limiter->hitSubject('register', Account::class, 'bob@example.com', 1))->toBeNull()
        ->and($this->limiter->hitSubject('reset', Account::class, 'ada@example.com', 1))->toBeNull()
        ->and($this->limiter->hitSubject('register', Patron::class, 'ada@example.com', 1))->toBeNull();
});

it('counts an IPv6 client by its /64', function (): void {
    expect(($this->hitFrom)('2001:db8:1:2::1'))->toBeNull()
        ->and(($this->hitFrom)('2001:db8:1:2:ffff::9'))->toBeNull()
        ->and(($this->hitFrom)('2001:db8:1:2:abcd:1:2:3'))->toBeInt()
        ->and(($this->hitFrom)('2001:db8:1:3::1'))->toBeNull();
});

it('counts two spellings of one email together', function (): void {
    expect($this->limiter->hitSubject('register', Account::class, 'Ada@Example.com', 2))->toBeNull()
        ->and($this->limiter->hitSubject('register', Account::class, 'ádá@example.com', 2))->toBeNull()
        ->and($this->limiter->hitSubject('register', Account::class, 'ada@example.com', 2))->toBeInt();
});

it('counts a user by its class and its key as it is spelled', function (): void {
    $account = static function (string $email): Account {
        $account = new Account($email);
        $account->id = 1;

        return $account;
    };

    expect($this->limiter->hitUser('save', $account('ada@example.com'), 1))->toBeNull()
        ->and($this->limiter->hitUser('save', $account('renamed@example.com'), 1))->toBeBetween(1, 61)
        ->and($this->limiter->hitUser('resend', $account('ada@example.com'), 1))->toBeNull()
        ->and($this->limiter->hitUser('save', new Patron('1'), 1))->toBeNull()
        ->and($this->limiter->hitUser('save', new Patron('Ab3'), 1))->toBeNull()
        ->and($this->limiter->hitUser('save', new Patron('aB3'), 1))->toBeNull();
});

it('throws naming the package without the rate limiter', function (): void {
    $limiter = new AccountLimiter(null, new RequestStack(), $this::getContainer()->get(AccountServicesProbe::class)->users);

    expect(fn(): ?int => $limiter->hitAddress('register', 2))->toThrow(LogicException::class, 'symfony/rate-limiter')
        ->and(fn(): ?int => $limiter->hitSubject('register', Account::class, 'ada@example.com', 2))->toThrow(LogicException::class, 'framework.rate_limiter');
});
