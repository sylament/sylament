<?php

declare(strict_types=1);

use Doctrine\ORM\Events;
use Sylament\Panels\Auth\Http\Controllers\EmailChangeVerificationController;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Notifications\Selectors as NotificationSelectors;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Profiles\EmailChangeRequester;
use Sylament\Tests\Fixtures\Panels\AccountDesk\RequestWork;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function (): void {
    $this->seed($this->ada = new Account('ada@example.com', 'hash', 'Ada'), $this->bob = new Account('bob@example.com', 'hash', 'Bob'));
    $this->client = $this::getContainer()->get('test.client');
    $this->client->loginUser($this->ada, 'account_desk');
    $this->requester = $this::getContainer()->get(EmailChangeRequester::class);

    // Opens a link as Ada and answers the profile page it lands on, with the toasts it sent.
    $this->openLink = function (string $link): Crawler {
        $this->client->request('GET', $link);

        expect($this->client->getResponse()->isRedirect('http://localhost/account-desk/profile'))->toBeTrue();

        return $this->client->followRedirect();
    };

    // Stores an address behind the back of any request.
    $this->storeEmail = function (Account $account, string $email): void {
        $this->entityManager()->createQuery('UPDATE ' . Account::class . ' account SET account.email = :email WHERE account.id = :id')->execute(['email' => $email, 'id' => $account->id]);
    };
});

it('changes the address, marks it verified and dispatches EmailChangeVerified with the previous one', function (): void {
    $this->client->request('GET', $this->requester->request($this->ada, 'eve@example.com')['change']);

    expect($this->client->getResponse()->isRedirect('http://localhost/account-desk/profile'))->toBeTrue()
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe(['ada@example.com moved to eve@example.com'])
        ->and([$this->reload($this->ada)->email, $this->reload($this->ada)->isVerified])->toBe(['eve@example.com', true]);

    $profile = $this->client->followRedirect();

    expect($profile)->toContainElement(NotificationSelectors::TITLE, 'Email address changed')
        ->and($profile)->toContainElement(NotificationSelectors::BODY, 'Your email address has been successfully changed to eve@example.com.');
});

it('dispatches nothing for the first address of a user who had none', function (): void {
    $this->seed($grace = new Account(password: 'hash', name: 'Grace'));
    $this->client->loginUser($grace, 'account_desk');

    $this->client->request('GET', $this->requester->request($grace, 'grace@example.com')['change']);

    expect($this->reload($grace)->email)->toBe('grace@example.com')
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
});

it('changes only the case of an address, also in a database that ignores case', function (): void {
    ($this->openLink)($this->requester->request($this->ada, 'Ada@Example.com')['change']);

    expect($this->reload($this->ada)->email)->toBe('Ada@Example.com');
});

it('lands on the panel where it has no profile page', function (): void {
    $this->client->request('GET', $this->requester->request($this->ada, 'eve@example.com', 'unruled-desk-profiles')['change']);

    expect($this->client->getResponse()->isRedirect('http://localhost/unruled-desk-profiles'))->toBeTrue()
        ->and($this->reload($this->ada)->email)->toBe('eve@example.com');
});

it('says the address is unavailable once it was blocked, lost, taken or used before', function (Closure $spoil): void {
    $links = $this->requester->request($this->ada, 'eve@example.com');
    $spoil->call($this, $links);

    expect(($this->openLink)($links['change']))->toContainElement(NotificationSelectors::TITLE, 'That email address is no longer available.')
        ->and($this->reload($this->ada)->email)->toBe('ada@example.com');
})->with([
    'blocked from the old address' => [function (array $links): void {
        ($this->openLink)($links['block']);
    }],
    'lost with the cache' => [function (): void {
        $this::getContainer()->get('cache.app')->clear();
    }],
    'taken by another account' => [function (): void {
        ($this->storeEmail)($this->bob, 'eve@example.com');
    }],
    'used before the user went back to the old address' => [function (array $links): void {
        ($this->openLink)($links['change']);
        ($this->storeEmail)($this->ada, 'ada@example.com');
        $this->client->loginUser($this->reload($this->ada), 'account_desk');
    }],
]);

it('says the change was rejected when the database refuses it, and keeps the user signed in', function (): void {
    $link = $this->requester->request($this->ada, 'eve@example.com')['change'];

    // Another request gives Bob the address between the look-up and the write.
    $this->entityManager()->getEventManager()->addEventListener(Events::onFlush, new readonly class ($this->storeEmail, $this->bob) {
        public function __construct(private Closure $storeEmail, private Account $bob) {}

        public function onFlush(): void
        {
            ($this->storeEmail)($this->bob, 'eve@example.com');
        }
    });

    expect(($this->openLink)($link))->toContainElement(NotificationSelectors::TITLE, 'Email address could not be changed')
        ->and($this->reload($this->ada)->email)->toBe('ada@example.com');
});

it("refuses another user's link, a forged, an expired and an already used one", function (Closure $link, int $status, string $email): void {
    $this->client->request('GET', $link->call($this));

    expect($this->client->getResponse()->getStatusCode())->toBe($status)
        ->and($this->reload($this->ada)->email)->toBe($email);
})->with([
    "another user's" => [fn(): string => $this->requester->request($this->bob, 'eve@example.com')['change'], 404, 'ada@example.com'],
    'forged' => [fn(): string => str_replace('eve%40', 'mallory%40', $this->requester->request($this->ada, 'eve@example.com')['change']), 404, 'ada@example.com'],
    'expired' => [fn(): string => $this->requester->requestTwoHoursAgo($this->ada, 'eve@example.com')['change'], 403, 'ada@example.com'],
    'already used' => [function (): string {
        $link = $this->requester->request($this->ada, 'eve@example.com')['change'];
        ($this->openLink)($link);

        return $link;
    }, 404, 'eve@example.com'],
]);

it('refuses a link whose address another request changed since this one loaded the user', function (): void {
    $link = $this->requester->request($this->ada, 'eve@example.com')['change'];
    $this::getContainer()->get(RequestWork::class)->work = function (): Response {
        ($this->storeEmail)($this->ada, 'lovelace@example.com');

        return $this::getContainer()->get(EmailChangeVerificationController::class)($this::getContainer()->get('request_stack')->getMainRequest());
    };

    $this->client->request('GET', $link);

    expect($this->client->getResponse()->getStatusCode())->toBe(404)
        ->and($this->reload($this->ada)->email)->toBe('lovelace@example.com');
});

it('changes nothing and ends the session when another session stored a password since this one loaded the user', function (): void {
    $link = $this->requester->request($this->ada, 'eve@example.com')['change'];
    $this::getContainer()->get(RequestWork::class)->work = function (): Response {
        $this->entityManager()->createQuery('UPDATE ' . Account::class . " account SET account.password = 'another hash'")->execute();

        return $this::getContainer()->get(EmailChangeVerificationController::class)($this::getContainer()->get('request_stack')->getMainRequest());
    };

    $this->client->request('GET', $link);

    expect($this->client->getResponse()->getStatusCode())->toBe(403)
        ->and($this->reload($this->ada)->email)->toBe('ada@example.com');

    $this->client->request('GET', '/account-desk');

    expect($this->client->getResponse()->isRedirect('http://localhost/account-desk/login'))->toBeTrue();
});

it('sends a guest to sign in on a panel with no access rule', function (): void {
    $guest = $this::getContainer()->get('test.client');
    $guest->request('GET', $this->requester->request($this->ada, 'eve@example.com', 'unruled-desk-profiles')['change']);

    expect($guest->getResponse()->isRedirect('http://localhost/account-desk/login'))->toBeTrue()
        ->and($this->reload($this->ada)->email)->toBe('ada@example.com');
});

it('stops after six openings a minute, counting neither a forged link nor the one that blocks the change', function (): void {
    $links = $this->requester->request($this->ada, 'bob@example.com');
    $open = function (string $link): int {
        $this->client->request('GET', $link);

        return $this->client->getResponse()->getStatusCode();
    };

    expect($open($links['change'] . '0'))->toBe(404);

    foreach (range(1, 6) as $opening) {
        expect($open($links['change']))->toBe(302);
    }

    expect($open($links['change']))->toBe(429)
        ->and((int) $this->client->getResponse()->headers->get('Retry-After'))->toBeBetween(1, 61)
        ->and($open($links['block']))->toBe(302);
});
