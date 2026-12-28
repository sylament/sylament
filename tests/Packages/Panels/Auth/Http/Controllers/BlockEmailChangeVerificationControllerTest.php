<?php

declare(strict_types=1);

use Sylament\Panels\Auth\Http\Controllers\BlockEmailChangeVerificationController;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Notifications\Selectors as NotificationSelectors;
use Sylament\Tests\Fixtures\Panels\AccountDesk\Profiles\EmailChangeRequester;
use Sylament\Tests\Fixtures\Panels\AccountDesk\RequestWork;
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
});

it('blocks a pending change, so its link no longer works', function (): void {
    $links = $this->requester->request($this->ada, 'eve@example.com');
    $profile = ($this->openLink)($links['block']);

    expect($profile)->toContainElement(NotificationSelectors::TITLE, 'Email address change blocked')
        ->and($profile)->toContainElement(NotificationSelectors::BODY, 'You have successfully blocked an email address change attempt to eve@example.com. If you did not make the original request, please contact us immediately.')
        ->and($profile->filter(NotificationSelectors::TOAST)->attr(NotificationSelectors::DURATION))->toBe('0');

    ($this->openLink)($links['change']);

    expect($this->reload($this->ada)->email)->toBe('ada@example.com');
});

it('says it came too late once the address changed', function (): void {
    $links = $this->requester->request($this->ada, 'eve@example.com');
    ($this->openLink)($links['change']);
    $profile = ($this->openLink)($links['block']);

    expect($profile)->toContainElement(NotificationSelectors::TITLE, 'Failed to block email address change')
        ->and($profile)->toContainElement(NotificationSelectors::BODY, 'Unfortunately, you were unable to prevent the email address from being changed to eve@example.com, since it was already verified before you blocked it. If you did not make the original request, please contact us immediately.')
        ->and($profile->filter(NotificationSelectors::TOAST)->attr(NotificationSelectors::DURATION))->toBe('0')
        ->and($this->reload($this->ada)->email)->toBe('eve@example.com');
});

it('knows the new address by the case the user class stored it in', function (): void {
    $link = $this->requester->request($this->ada, 'Eve@Example.com')['block'];
    $this->entityManager()->createQuery('UPDATE ' . Account::class . " account SET account.email = 'eve@example.com' WHERE account.id = :id")->execute(['id' => $this->ada->id]);
    $this->client->loginUser($this->reload($this->ada), 'account_desk');

    expect(($this->openLink)($link))->toContainElement(NotificationSelectors::TITLE, 'Failed to block email address change');
});

it('tells a blocked change of the case alone from one that went through, on a second click too', function (bool $isChanged, string $title): void {
    $links = $this->requester->request($this->ada, 'Ada@Example.com');

    if ($isChanged) {
        ($this->openLink)($links['change']);
    }

    foreach (range(1, 2) as $click) {
        expect(($this->openLink)($links['block']))->toContainElement(NotificationSelectors::TITLE, $title);
    }

    expect($this->reload($this->ada)->email)->toBe($isChanged ? 'Ada@Example.com' : 'ada@example.com');
})->with([
    'blocked' => [false, 'Email address change blocked'],
    'gone through' => [true, 'Failed to block email address change'],
]);

it('answers a second click like the first', function (): void {
    $link = $this->requester->request($this->ada, 'eve@example.com')['block'];

    foreach (range(1, 2) as $click) {
        expect(($this->openLink)($link))->toContainElement(NotificationSelectors::TITLE, 'Email address change blocked');
    }
});

it("refuses another user's link, a forged and an expired one", function (Closure $link, int $status): void {
    $this->client->request('GET', $link->call($this));

    expect($this->client->getResponse()->getStatusCode())->toBe($status);
})->with([
    "another user's" => [fn(): string => $this->requester->request($this->bob, 'eve@example.com')['block'], 404],
    'forged' => [fn(): string => str_replace('verification=', 'verification=0', $this->requester->request($this->ada, 'eve@example.com')['block']), 404],
    'expired' => [fn(): string => $this->requester->requestTwoHoursAgo($this->ada, 'eve@example.com')['block'], 403],
]);

it('blocks nothing and ends the session when another session stored a password since this one loaded the user', function (): void {
    $links = $this->requester->request($this->ada, 'eve@example.com');
    $this::getContainer()->get(RequestWork::class)->work = function (): Response {
        $this->entityManager()->createQuery('UPDATE ' . Account::class . " account SET account.password = 'another hash'")->execute();

        return $this::getContainer()->get(BlockEmailChangeVerificationController::class)($this::getContainer()->get('request_stack')->getMainRequest());
    };

    $this->client->request('GET', $links['block']);

    expect($this->client->getResponse()->getStatusCode())->toBe(403);

    $this->client->request('GET', '/account-desk');

    expect($this->client->getResponse()->isRedirect('http://localhost/account-desk/login'))->toBeTrue();

    $this->client->loginUser($this->reload($this->ada), 'account_desk');
    ($this->openLink)($links['change']);

    expect($this->reload($this->ada)->email)->toBe('eve@example.com');
});

it('sends a guest to sign in on a panel with no access rule', function (): void {
    $guest = $this::getContainer()->get('test.client');
    $guest->request('GET', $this->requester->request($this->ada, 'eve@example.com', 'unruled-desk-profiles')['block']);

    expect($guest->getResponse()->isRedirect('http://localhost/account-desk/login'))->toBeTrue();
});

it('stops after six openings a minute, counting no forged link', function (): void {
    $link = $this->requester->request($this->ada, 'eve@example.com')['block'];
    $open = function (string $link): int {
        $this->client->request('GET', $link);

        return $this->client->getResponse()->getStatusCode();
    };

    expect($open($link . '0'))->toBe(404);

    foreach (range(1, 6) as $opening) {
        expect($open($link))->toBe(302);
    }

    expect($open($link))->toBe(429);
});
