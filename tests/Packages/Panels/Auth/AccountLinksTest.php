<?php

declare(strict_types=1);

use Sylament\Panels\Auth\AccountLinks;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Fixtures\Panels\AccountDesk\AccountServicesProbe;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpFoundation\Exception\ExpiredSignedUriException;
use Symfony\Component\HttpFoundation\Exception\UnverifiedSignedUriException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\UriSigner;

it('accepts a link while its version holds and refuses it once it changed', function (): void {
    $links = $this::getContainer()->get(AccountServicesProbe::class)->links;
    $link = $links->sign('https://desk.example/password-reset/reset?email=ada%2Bx%40example.com', 'ada', 'hash-1');

    expect($link)->not->toContain('hash-1')
        ->and($links->isValid($link, 'ada', 'hash-1'))->toBeTrue()
        ->and($links->verify(Request::create($link), 'ada', 'hash-1'))->toBeNull()
        ->and($links->isValid($link, 'ada', 'hash-2'))->toBeFalse()
        ->and(fn() => $links->verify(Request::create($link), 'ada', 'hash-2'))->toThrow(UnverifiedSignedUriException::class);
});

it('refuses an expired link, one with an added parameter and one on another host', function (): void {
    $clock = new MockClock();
    $links = new AccountLinks(new UriSigner('secret', clock: $clock));
    $link = $links->sign('https://desk.example/verify?email=ada', '1');

    $clock->modify('+59 minutes');

    expect($links->isValid($link, '1'))->toBeTrue()
        ->and($links->isValid($link . '&utm_source=mail', '1'))->toBeFalse()
        ->and($links->isValid(str_replace('desk.example', 'evil.example', $link), '1'))->toBeFalse();

    $clock->modify('+2 minutes');

    expect($links->isValid($link, '1'))->toBeFalse()
        ->and(fn() => $links->verify(Request::create($link), '1'))->toThrow(ExpiredSignedUriException::class);
});

it('keeps the parts of a version apart', function (): void {
    $links = $this::getContainer()->get(AccountServicesProbe::class)->links;
    $link = $links->sign('https://desk.example/verify', '1', '2a@example.com');

    expect($links->isValid($link, '1', '2a@example.com'))->toBeTrue()
        ->and($links->isValid($link, '12', 'a@example.com'))->toBeFalse()
        ->and($links->isValid($link, '12a@example.com'))->toBeFalse();
});

it("verifies a link under a prefixed import and on a panel's domain", function (string $environment, string $panel, string $route, string $url): void {
    $this::bootKernel(['environment' => $environment]);
    $links = $this::getContainer()->get(AccountServicesProbe::class)->links;
    $link = $links->sign($this::getContainer()->get(PanelRegistry::class)->get($panel)->route($route, ['email' => 'ada@example.com']), '1');
    $client = $this::getContainer()->get('test.client');

    $client->request('GET', $link);

    expect($link)->toStartWith("{$url}?")
        ->and($client->getResponse()->getStatusCode())->toBe(200)
        ->and($links->verify($client->getRequest(), '1'))->toBeNull()
        ->and(fn() => $links->verify($client->getRequest(), '2'))->toThrow(UnverifiedSignedUriException::class);
})->with([
    'a prefixed import' => ['prefixed_panel_routes', 'account-desk', 'auth.login', 'http://localhost/en/account-desk/login'],
    "a panel's domain" => ['test', 'routing-host', 'home', 'http://host.routing.test/routing-host'],
]);

it('names a link by a hash of its signature, which does not contain it', function (): void {
    $links = $this::getContainer()->get(AccountServicesProbe::class)->links;
    $link = $links->sign('https://desk.example/verify?email=ada', '1');
    parse_str((string) parse_url($link, PHP_URL_QUERY), $query);

    expect($links->getFingerprint($link))->toBe(hash('sha256', $query['_hash']))
        ->and($links->getFingerprint($link))->not->toBe($links->getFingerprint($links->sign('https://desk.example/verify?email=bob', '1')))
        ->and(fn() => $links->getFingerprint('https://desk.example/verify?email=ada'))->toThrow(LogicException::class, 'is not signed');
});
