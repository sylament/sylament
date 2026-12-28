<?php

declare(strict_types=1);

use Sylament\Panels\Auth\Http\Controllers\EmailVerificationController;
use Sylament\Panels\Models\Contracts\MustVerifyEmail;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Entity\Patron;
use Sylament\Tests\Fixtures\Panels\AccountDesk\RequestWork;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

beforeEach(function (): void {
    $this->desk = $this::getContainer()->get(PanelRegistry::class)->get('verified-desk');
    $this->ada = new Account('ada@example.com', 'hash', 'Ada');
    $this->bob = new Account('bob@example.com', 'hash', 'Bob');
    $this->seed($this->ada, $this->bob);
    $this->client = $this::getContainer()->get('test.client');

    // Opens the URL, and answers the status and where the browser is sent.
    $this->get = function (string $url): array {
        $this->client->request('GET', $url);

        return [$this->client->getResponse()->getStatusCode(), $this->client->getResponse()->headers->get('Location')];
    };
    $this->hooks = fn(): array => $this::getContainer()->get(HookLog::class)->hooks;
});

it('marks the address verified, dispatches Verified once and lands on the page the user asked for', function (): void {
    $link = $this->desk->getVerifyEmailUrl($this->ada);
    $this->client->loginUser($this->ada, 'account_desk');

    expect(($this->get)('/verified-desk/members?tab=2'))->toBe([302, 'http://localhost/verified-desk/email-verification/prompt'])
        ->and(($this->get)($link))->toBe([302, 'http://localhost/verified-desk/members?tab=2'])
        ->and(($this->hooks)())->toBe(['verified: ada@example.com'])
        ->and($this->reload($this->ada)->hasVerifiedEmail())->toBeTrue()
        ->and(($this->get)('/verified-desk/members?tab=2'))->toBe([200, null])
        ->and(($this->get)($link))->toBe([302, 'http://localhost/verified-desk'])
        ->and(($this->hooks)())->toBe([]);
});

it('refuses a link another user opens, one for an address since changed, an expired one (403) and a forged one (404)', function (Closure $link, int $status): void {
    $url = $link->call($this, $this->desk);
    $this->client->loginUser($this->ada, 'account_desk');

    expect(($this->get)($url))->toBe([$status, null])
        ->and(($this->hooks)())->toBe([])
        ->and($this->reload($this->ada)->hasVerifiedEmail())->toBeFalse()
        ->and($this->reload($this->bob)->hasVerifiedEmail())->toBeFalse();
})->with([
    'the link of another user' => [fn(Panel $desk): string => $desk->getVerifyEmailUrl($this->bob), 404],
    'one for an address since changed' => [function (Panel $desk): string {
        $link = $desk->getVerifyEmailUrl($this->ada);
        $this->ada = $this->reload($this->ada);
        $this->ada->email = 'ada@example.org';
        $this->entityManager()->flush();

        return $link;
    }, 404],
    'an expired one' => [function (Panel $desk): string {
        Clock::set(new MockClock('-61 minutes'));

        try {
            return $desk->getVerifyEmailUrl($this->ada);
        } finally {
            Clock::set(new NativeClock());
        }
    }, 403],
    'a forged one' => [fn(Panel $desk): string => str_replace('_hash=', '_hash=x', $desk->getVerifyEmailUrl($this->ada)), 404],
    'an unsigned one' => [fn(Panel $desk): string => $desk->route('auth.email-verification.verify'), 404],
]);

it('refuses a link when another request stored a new address after the user was loaded', function (): void {
    $link = $this->desk->getVerifyEmailUrl($this->ada);
    $this->client->loginUser($this->ada, 'account_desk');
    $this::getContainer()->get(RequestWork::class)->work = function (): Response {
        $this->entityManager()->getConnection()->update('Account', ['email' => 'ada@example.org'], ['id' => $this->ada->id]);

        return $this::getContainer()->get(EmailVerificationController::class)($this::getContainer()->get('request_stack')->getCurrentRequest());
    };

    expect(($this->get)($link))->toBe([404, null])
        ->and($this->reload($this->ada))->toBeRecord(email: 'ada@example.org', isVerified: false);
});

it('verifies nothing and ends the session when another session stored a password since this one loaded the user', function (): void {
    $link = $this->desk->getVerifyEmailUrl($this->ada);
    $this->client->loginUser($this->ada, 'account_desk');
    $this::getContainer()->get(RequestWork::class)->work = function (): Response {
        $this->entityManager()->getConnection()->update('Account', ['password' => 'another hash'], ['id' => $this->ada->id]);

        return $this::getContainer()->get(EmailVerificationController::class)($this::getContainer()->get('request_stack')->getCurrentRequest());
    };

    expect(($this->get)($link))->toBe([403, null])
        ->and($this->reload($this->ada)->hasVerifiedEmail())->toBeFalse()
        ->and(($this->get)('/verified-desk'))->toBe([302, 'http://localhost/account-desk/login']);
});

it("verifies from the emailed link under an import prefix and on a panel's domain", function (string $environment, string $host, string $firewall, string $path): void {
    $this::bootKernel(['environment' => $environment]);
    $this->client = $this::getContainer()->get('test.client');
    $this->client->setServerParameter('HTTP_HOST', $host);
    $this->client->loginUser($this->ada, $firewall);
    $page = $this->visit("{$path}/email-verification/prompt", $this->client)->filter(Selectors::SIMPLE_PAGE);
    $this->client->request('POST', $page->attr('data-live-url-value') . '/mountAction', ['data' => json_encode([
        'props' => $this::liveProps($page),
        'args' => ['name' => 'resendNotification'],
    ], JSON_THROW_ON_ERROR)]);
    $email = $this::getContainer()->get('mailer.message_logger_listener')->getEvents()->getMessages()[0];
    $link = new Crawler($email->getHtmlBody())->filter('a')->attr('href');

    expect($link)->toStartWith("http://{$host}{$path}/email-verification/verify?")
        ->and(($this->get)($link))->toBe([302, "http://{$host}{$path}"])
        ->and($this->reload($this->ada)->hasVerifiedEmail())->toBeTrue();
})->with('verified desk mounts');

it('sends a guest to sign in on a panel with no access rule', function (): void {
    $link = $this::getContainer()->get(PanelRegistry::class)->get('unruled-desk')->getVerifyEmailUrl($this->ada);

    expect(($this->get)($link))->toBe([302, 'http://localhost/account-desk/login'])
        ->and($this->reload($this->ada)->hasVerifiedEmail())->toBeFalse();
});

it('stops after six openings a minute, counting the links of the signed-in user alone', function (): void {
    $links = [$this->desk->getVerifyEmailUrl($this->ada), $this->desk->getVerifyEmailUrl($this->bob)];
    $this->client->loginUser($this->ada, 'account_desk');

    expect(($this->get)($links[1]))->toBe([404, null]);

    foreach (range(1, 6) as $opening) {
        expect(($this->get)($links[0]))->toBe([302, 'http://localhost/verified-desk']);
    }

    expect(($this->get)($links[0]))->toBe([429, null])
        ->and((int) $this->client->getResponse()->headers->get('Retry-After'))->toBeBetween(1, 61);

    $this->client->loginUser($this->bob, 'account_desk');

    expect(($this->get)($links[1]))->toBe([302, 'http://localhost/verified-desk']);
});

it('throws for a user class that names no address to verify, naming the contract', function (): void {
    $this->seed($patron = new Patron('eve'));
    $this::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($this->reload($patron), 'account_desk', ['ROLE_USER']));

    expect(fn(): Response => $this::getContainer()->get(EmailVerificationController::class)(Request::create('/verified-desk/email-verification/verify')))
        ->toThrow(static function (LogicException $exception): void {
            expect($exception->getMessage())->toContain(Patron::class)->toContain(MustVerifyEmail::class);
        });
});
